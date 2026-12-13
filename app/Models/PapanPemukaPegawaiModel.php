<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Data papan pemuka portal pegawai (baca sahaja).
 *
 * Kod status (drop_statuspengesahan, pangkalan data sedia ada):
 *   0 Belum Hantar | 1 Terima Permohonan (Proses Semak) | 2 Semakan Selesai (Proses Kelulusan)
 *   3 Telah Diluluskan | 4 Ditolak | 5 Terima Hardcopy / Selesai | 6 Sudah Bayar
 *   8 Semakan Pembaharuan | 9 Kemaskini Pembaharuan
 * Pembekal AKTIF = StatusSyarikat 1 dan TarikhTamat belum lepas (sama seperti portal pemohon).
 */
class PapanPemukaPegawaiModel extends Model
{
    protected $table      = 'maklumat_latar_belakang';
    protected $primaryKey = 'vid';
    protected $returnType = 'array';

    /** Susunan & label ringkas status bagi carta aliran permohonan. */
    public const STATUS = [
        1 => 'Proses semak',
        2 => 'Proses kelulusan',
        3 => 'Diluluskan',
        5 => 'Terima hardcopy / selesai',
        6 => 'Sudah bayar',
        4 => 'Ditolak',
        8 => 'Semakan pembaharuan',
        9 => 'Kemaskini pembaharuan',
        0 => 'Draf (belum dihantar)',
    ];

    /** Kiraan utama (kad KPI). */
    public function ringkasan(): array
    {
        $hariIni = date('Y-m-d');
        $r = $this->db->query(
            'SELECT
                SUM(status = 1) AS semak,
                SUM(status = 2) AS kelulusan,
                SUM(StatusSyarikat = 1 AND TarikhTamat >= ?) AS aktif,
                SUM(StatusSyarikat = 1 AND TarikhTamat BETWEEN ? AND ?) AS tamat30,
                SUM(TarikhPendaftaran >= ?) AS baharu_bulan_ini
             FROM maklumat_latar_belakang',
            [$hariIni, $hariIni, date('Y-m-d', strtotime('+30 days')), date('Y-m-01')]
        )->getRowArray();

        return array_map('intval', $r ?? []);
    }

    /** @return array<int,int> kod status => bilangan */
    public function kiraanStatus(): array
    {
        $hasil = [];
        foreach ($this->db->query('SELECT status, COUNT(*) AS n FROM maklumat_latar_belakang WHERE status IS NOT NULL GROUP BY status')->getResultArray() as $r) {
            $hasil[(int) $r['status']] = (int) $r['n'];
        }

        return $hasil;
    }

    /**
     * Permohonan baharu (TarikhPendaftaran) bagi 12 bulan terakhir, termasuk bulan tanpa permohonan.
     *
     * @return list<array{bulan:string, bil:int}> bulan = 'Y-m'
     */
    public function permohonanBulanan(int $bulan = 12): array
    {
        $mula = date('Y-m-01', strtotime('first day of -' . ($bulan - 1) . ' months'));
        $ada  = [];
        foreach ($this->db->query(
            "SELECT DATE_FORMAT(TarikhPendaftaran, '%Y-%m') AS bln, COUNT(*) AS n
             FROM maklumat_latar_belakang WHERE TarikhPendaftaran >= ? GROUP BY bln",
            [$mula]
        )->getResultArray() as $r) {
            $ada[$r['bln']] = (int) $r['n'];
        }

        $hasil = [];
        for ($i = $bulan - 1; $i >= 0; $i--) {
            $b       = date('Y-m', strtotime('first day of -' . $i . ' months'));
            $hasil[] = ['bulan' => $b, 'bil' => $ada[$b] ?? 0];
        }

        return $hasil;
    }

    /** @return list<array{kategori:string, bil:int}> pembekal aktif mengikut kategori */
    public function aktifIkutKategori(): array
    {
        return array_map(static fn (array $r): array => ['kategori' => (string) $r['kategori'], 'bil' => (int) $r['n']], $this->db->query(
            'SELECT COALESCE(k.Kategori, "Tiada kategori") AS kategori, COUNT(*) AS n
             FROM maklumat_latar_belakang m LEFT JOIN drop_kategori k ON k.dkid = m.Kategori
             WHERE m.StatusSyarikat = 1 AND m.TarikhTamat >= ?
             GROUP BY kategori ORDER BY n DESC',
            [date('Y-m-d')]
        )->getResultArray());
    }

    /** Permohonan terkini yang sedang diproses (semakan / kelulusan). */
    public function permohonanTerkini(int $had = 8): array
    {
        return $this->db->table('maklumat_latar_belakang m')
            ->select('m.vid, m.NoRujukan, m.NamaSyarikat, m.status, m.Hantar, m.TarikhPendaftaran, k.Kategori AS kategori, k.Kod AS kod_kategori')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->whereIn('m.status', [1, 2])
            ->orderBy('m.Hantar', 'DESC')
            ->orderBy('m.vid', 'DESC')
            ->get($had)
            ->getResultArray();
    }

    /** Pembekal aktif yang akan tamat tempoh dalam tempoh terdekat. */
    public function akanTamat(int $hari = 30, int $had = 5): array
    {
        $hariIni = date('Y-m-d');

        return $this->db->table('maklumat_latar_belakang')
            ->select('vid, NamaSyarikat, NoSijil, TarikhTamat')
            ->where('StatusSyarikat', 1)
            ->where('TarikhTamat >=', $hariIni)
            ->where('TarikhTamat <=', date('Y-m-d', strtotime('+' . $hari . ' days')))
            ->orderBy('TarikhTamat')
            ->get($had)
            ->getResultArray();
    }

    /** Aduan (helpdesk) yang masih terbuka. */
    public function aduanTerbuka(): int
    {
        return $this->db->table('tickets')->where('status', TiketModel::STATUS_TERBUKA)->countAllResults();
    }

    /** Bayaran berjaya (bilyuran status '00') bagi bulan semasa. */
    public function bayaranBulanIni(): array
    {
        $r = $this->db->query(
            "SELECT COUNT(*) AS bil, COALESCE(SUM(Caj), 0) AS amaun FROM bilyuran
             WHERE status = '00' AND COALESCE(TarikhMasa, Tarikh) >= ?",
            [date('Y-m-01 00:00:00')]
        )->getRowArray();

        return ['bil' => (int) ($r['bil'] ?? 0), 'amaun' => (float) ($r['amaun'] ?? 0)];
    }
}
