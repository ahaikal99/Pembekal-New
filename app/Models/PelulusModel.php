<?php

namespace App\Models;

use App\Libraries\StatusPermohonan;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Pelulus: keputusan akhir permohonan (menu 6 "Tindakan Pelulus", termasuk tab Dibuka Kemas Kini &
 * Semakan Kemas Kini, dan menu 7 "Telah Diluluskan"). Port Pelulus / Permohonan_model::
 * simpan_tindakan_pelulus sistem lama:
 *
 *   3  Telah Disemak      : LULUS -> 5 Telah Diluluskan (pemohon membuat bayaran)
 *                           TOLAK -> 4 Dibuka Untuk Kemaskini (Lock 0, dipulangkan kepada pemohon)
 *   13 / 14 Kemas kini    : LULUS -> 6 Aktif | TOLAK -> 12 Dibuka Untuk Kemaskini (Aktif) (Lock 0)
 *
 * Direkod dalam hantar_permohonan (jenis LULUS / TOLAK, status = status baharu).
 * Jadual MyISAM: kemas kini pertama bersyarat pada status semasa.
 */
class PelulusModel extends Model
{
    protected $table         = 'maklumat_latar_belakang';
    protected $primaryKey    = 'vid';
    protected $returnType    = 'array';
    protected $allowedFields = [];

    public const STATUS_DISEMAK           = StatusPermohonan::DISEMAK;
    public const STATUS_DIPULANGKAN       = StatusPermohonan::DIPULANG;
    public const STATUS_DILULUSKAN        = StatusPermohonan::DILULUSKAN;
    public const STATUS_AKTIF             = StatusPermohonan::AKTIF;
    public const STATUS_DIBUKA_KEMASKINI  = StatusPermohonan::AKTIF_DIBUKA;
    public const STATUS_SEMAKAN_KEMASKINI = StatusPermohonan::SEMAKAN_KEMASKINI; // senarai kod

    /** Semua status yang menunggu keputusan pelulus. */
    public const STATUS_MENUNGGU = [self::STATUS_DISEMAK, ...self::STATUS_SEMAKAN_KEMASKINI];

    public const KEPUTUSAN = ['LULUS', 'TOLAK'];

    /** tab => [label, keterangan, status (kod atau senarai kod), menu] */
    public const TAB = [
        'tindakan'   => ['Tindakan Pelulus', 'Disemak lengkap, menunggu keputusan', self::STATUS_DISEMAK, 6],
        'diluluskan' => ['Telah Diluluskan', 'Diluluskan, menunggu bayaran', self::STATUS_DILULUSKAN, 7],
        'kemaskini'  => ['Dibuka Kemas Kini', 'Syarikat berdaftar mengemas kini maklumat', self::STATUS_DIBUKA_KEMASKINI, 6],
        'semakan'    => ['Semakan Kemas Kini', 'Kemas kini dihantar, menunggu keputusan', self::STATUS_SEMAKAN_KEMASKINI, 6],
    ];

    public const PER_HALAMAN = [10, 25, 50];

    private function asas(string $tab, string $carian = '', int $kategori = 0): BaseBuilder
    {
        $status = self::TAB[$tab][2];
        $b      = $this->db->table('maklumat_latar_belakang m')->whereIn('m.status', (array) $status);

        // Seperti sistem lama: bagi tindakan, kedua-dua jadual mesti pada status yang sama
        if ($tab === 'tindakan' || $tab === 'semakan') {
            $b->join('master_pembekal p', 'p.vid = m.vid')->where('p.status = m.status', null, false);
        }
        // Kemas kini hanya bagi syarikat berdaftar (mempunyai No. Sijil)
        if ($tab === 'kemaskini' || $tab === 'semakan') {
            $b->where('m.NoSijil IS NOT NULL', null, false)->where('m.NoSijil <>', '');
        }

        if ($carian !== '') {
            $b->groupStart()
                ->like('m.NamaSyarikat', $carian)->orLike('m.NoROC', $carian)->orLike('m.NoROCBaru', $carian)
                ->orLike('m.NoSijil', $carian)->orLike('m.NoRujukan', $carian)
                ->groupEnd();
        }
        if ($kategori > 0) {
            $b->where('m.Kategori', $kategori);
        }

        return $b;
    }

    /** @return array<string,int> */
    public function statistik(): array
    {
        $hasil = [];
        foreach (array_keys(self::TAB) as $tab) {
            $hasil[$tab] = $this->asas($tab)->countAllResults();
        }

        return $hasil;
    }

    /** Bilangan menunggu keputusan pelulus (tindakan + semakan kemas kini); 0 jika gagal. */
    public function bilMenunggu(): int
    {
        try {
            return $this->asas('tindakan')->countAllResults() + $this->asas('semakan')->countAllResults();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function sqlRekod(string $lajur, array $jenis): string
    {
        return '(SELECT h.' . $lajur . ' FROM hantar_permohonan h WHERE h.vid = CAST(m.vid AS CHAR) AND h.jenis IN ('
            . implode(', ', array_map(fn (string $j) => $this->db->escape($j), $jenis)) . ') ORDER BY h.id DESC LIMIT 1)';
    }

    /** @return array{0: list<array>, 1: int} */
    public function senarai(string $tab, string $carian, int $kategori, int $halaman, int $perHalaman): array
    {
        $jumlah = $this->asas($tab, $carian, $kategori)->countAllResults();

        $b = $this->asas($tab, $carian, $kategori)
            ->select('m.vid, m.NamaSyarikat, m.NoROC, m.NoROCBaru, m.NoSijil, m.NoRujukan, m.Kategori, m.TarikhKemaskini, m.status, k.Kategori AS nama_kategori')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left');

        if ($tab === 'tindakan') {
            $b->select($this->sqlRekod('tarikhmasa', ['LENGKAP']) . ' AS tarikh_rekod, ' . $this->sqlRekod('nama_penuh', ['LENGKAP']) . ' AS nama_pegawai_rekod', false)
                ->orderBy('tarikh_rekod IS NULL', 'ASC', false)->orderBy('tarikh_rekod', 'ASC', false);   // paling lama menunggu dahulu
        } elseif ($tab === 'diluluskan') {
            $b->select($this->sqlRekod('tarikhmasa', ['LULUS']) . ' AS tarikh_rekod, ' . $this->sqlRekod('nama_penuh', ['LULUS']) . ' AS nama_pegawai_rekod', false)
                ->orderBy('tarikh_rekod', 'DESC', false);
        } elseif ($tab === 'semakan') {
            $b->orderBy('m.TarikhKemaskini', 'ASC');
        } else {
            $b->orderBy('m.TarikhKemaskini', 'DESC');
        }

        $baris = $b->orderBy('m.vid', 'DESC')->limit($perHalaman, ($halaman - 1) * $perHalaman)->get()->getResultArray();

        return [$baris, $jumlah];
    }

    /** Status baharu bagi keputusan pelulus, atau null jika status semasa tidak boleh diputuskan. */
    public static function statusBaharu(int $semasa, string $keputusan): ?array
    {
        $lulus = $keputusan === 'LULUS';

        return match (true) {
            $semasa === self::STATUS_DISEMAK => $lulus
                ? ['status' => self::STATUS_DILULUSKAN, 'StatusSyarikat' => 0, 'Lock' => '1']
                : ['status' => self::STATUS_DIPULANGKAN, 'StatusSyarikat' => 0, 'Lock' => '0'],
            in_array($semasa, self::STATUS_SEMAKAN_KEMASKINI, true) => $lulus
                ? ['status' => self::STATUS_AKTIF, 'StatusSyarikat' => 1, 'Lock' => '1']
                : ['status' => self::STATUS_DIBUKA_KEMASKINI, 'StatusSyarikat' => 1, 'Lock' => '0'],
            default => null,
        };
    }

    /**
     * @param array{loid:int, nama_penuh:string, jawatan:string, bahagian:string, role:int} $pegawai
     *
     * @return int|false status baharu, atau false jika permohonan tidak lagi menunggu keputusan pelulus
     */
    public function simpanKeputusan(int $vid, int $statusSemasa, string $keputusan, string $ulasan, array $pegawai): int|false
    {
        $status = self::statusBaharu($statusSemasa, $keputusan);
        if ($status === null || ! in_array($keputusan, self::KEPUTUSAN, true)) {
            return false;
        }

        $this->db->table('maklumat_latar_belakang')->where('vid', $vid)->where('status', $statusSemasa)->update($status);
        if ($this->db->affectedRows() !== 1) {
            return false;
        }

        $this->db->table('master_pembekal')->where('vid', (string) $vid)->update($status);
        $this->db->table('hantar_permohonan')->insert([
            'vid'        => (string) $vid,
            'loid'       => (string) $pegawai['loid'],
            'nama_penuh' => mb_strtoupper($pegawai['nama_penuh']),
            'jawatan'    => $pegawai['jawatan'],
            'bahagian'   => $pegawai['bahagian'],
            'jenis'      => $keputusan,
            'role'       => $pegawai['role'],
            'ulasan'     => $ulasan,
            'status'     => $status['status'],
            'tarikhmasa' => date('Y-m-d H:i:s'),
        ]);

        return $status['status'];
    }
}
