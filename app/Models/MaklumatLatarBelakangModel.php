<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Jadual `maklumat_latar_belakang` (sistem sedia ada): maklumat syarikat yang didaftarkan.
 * Pautan kepada akaun: maklumat_latar_belakang.loid = users.id
 *
 * Kod `status` (drop_statuspengesahan):
 *   0 Belum Hantar | 1 Terima Permohonan (Proses Semak) | 2 Semakan Selesai (Proses Kelulusan)
 *   3 Telah Diluluskan | 4 Ditolak | 5 Terima Hardcopy / Selesai | 6 Sudah Bayar
 *   8 Semakan Pembaharuan | 9 Kemaskini Pembaharuan
 *
 * `StatusSyarikat` = 1 bersama `TarikhTamat` yang belum lepas  => pendaftaran AKTIF.
 * `rekod_kaunter.Status` = 0 (rekod terkini) => dokumen tidak lengkap, pemohon perlu kemaskini.
 */
class MaklumatLatarBelakangModel extends Model
{
    /** Langkah proses yang dipaparkan kepada pemohon. */
    public const LANGKAH = ['Dihantar', 'Semakan', 'Kelulusan', 'Bayaran', 'Aktif'];

    /** Status permohonan yang masih dalam proses (ulasan kemaskini masih relevan). */
    private const STATUS_DALAM_PROSES = [0, 1, 2, 8, 9];

    protected $table         = 'maklumat_latar_belakang';
    protected $primaryKey    = 'vid';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = []; // baca sahaja buat masa ini

    /**
     * Senarai syarikat yang didaftarkan oleh akaun ini, lengkap dengan keadaan proses.
     */
    public function senaraiUntukPengguna(int $userId): array
    {
        $kaunterTerkini = '(SELECT MAX(rk2.rkid) FROM rekod_kaunter rk2 WHERE rk2.NoRujukan = m.NoRujukan)';

        $rows = $this->db->table($this->table . ' m')
            ->select('m.vid, m.NoRujukan, m.NamaSyarikat, m.NoROC, m.NoROCBaru, m.TarikhPendaftaran, m.status,
                      m.StatusSyarikat, m.TarikhTamat, m.NoSijil,
                      k.Kategori AS nama_kategori, k.Kod AS kod_kategori, s.status AS nama_status,
                      rk.Status AS kaunter_status, rk.Ulasan AS kaunter_ulasan, rk.TarikhSemak AS kaunter_tarikh')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->join('drop_statuspengesahan s', 's.dspid = m.status', 'left')
            ->join('rekod_kaunter rk', "rk.rkid = {$kaunterTerkini} AND m.NoRujukan <> ''", 'left', false)
            ->where('m.loid', $userId)
            ->orderBy('m.TarikhPendaftaran', 'DESC')
            ->orderBy('m.vid', 'DESC')
            ->get()
            ->getResultArray();

        return array_map(fn (array $r): array => $this->bentukItem($r), $rows);
    }

    /** Semak sama ada No. syarikat (NoROC) telah wujud. Perbandingan tanpa mengira huruf besar/kecil & ruang. */
    public function noRocWujud(string $noRoc): bool
    {
        $sql = 'SELECT 1 FROM maklumat_latar_belakang WHERE UPPER(TRIM(NoROC)) = ? LIMIT 1';

        return $this->db->query($sql, [mb_strtoupper(trim($noRoc))])->getRow() !== null;
    }

    /** Semak sama ada No. syarikat format baru (NoROCBaru) telah wujud. */
    public function noRocBaruWujud(string $noRocBaru): bool
    {
        $sql = 'SELECT 1 FROM maklumat_latar_belakang WHERE TRIM(NoROCBaru) = ? LIMIT 1';

        return trim($noRocBaru) !== '' && $this->db->query($sql, [trim($noRocBaru)])->getRow() !== null;
    }

    private function bentukItem(array $r): array
    {
        $kod        = $r['status'] === null ? null : (int) $r['status'];
        $tarikhTmt  = $this->tarikhSah($r['TarikhTamat']);
        $aktif      = (int) $r['StatusSyarikat'] === 1 && $tarikhTmt !== null && $tarikhTmt >= date('Y-m-d');
        $kemaskini  = ! $aktif
            && $r['kaunter_status'] !== null && (int) $r['kaunter_status'] === 0
            && in_array($kod ?? 0, self::STATUS_DALAM_PROSES, true);
        $pernahSijil = in_array($kod, [5, 6], true) || trim((string) $r['NoSijil']) !== '';

        // Keadaan utama kad (menentukan warna & tindakan)
        $keadaan = match (true) {
            $aktif                   => 'aktif',
            $kemaskini               => 'kemaskini',
            $kod === 4               => 'ditolak',
            $pernahSijil             => 'tamat',
            in_array($kod, [1, 2, 3, 8, 9], true) => 'proses',
            default                  => 'draf',
        };

        // Kedudukan dalam langkah proses (indeks LANGKAH yang sedang berjalan)
        $langkah = match (true) {
            $aktif || $keadaan === 'tamat' => 4,
            $kod === 3                     => 3,
            $kod === 2, $kod === 4         => 2,
            in_array($kod, [1, 8, 9], true) => 1,
            default                        => 0,
        };

        return [
            'vid'            => (int) $r['vid'],
            'no_rujukan'     => trim((string) $r['NoRujukan']),
            'nama_syarikat'  => trim((string) $r['NamaSyarikat']),
            'no_ssm'         => trim((string) ($r['NoROCBaru'] ?: $r['NoROC'])),
            'kategori'       => (string) ($r['nama_kategori'] ?? ''),
            'kategori_kod'   => (string) ($r['kod_kategori'] ?? ''),
            'tarikh_daftar'  => $this->tarikhSah($r['TarikhPendaftaran']),
            'tarikh_tamat'   => $tarikhTmt,
            'no_sijil'       => trim((string) $r['NoSijil']),
            'status_kod'     => $kod,
            'status_label'   => (string) ($r['nama_status'] ?? ''),
            'keadaan'        => $keadaan,
            'langkah'        => $langkah,
            'ulasan'         => $kemaskini ? $this->teksUlasan((string) $r['kaunter_ulasan']) : null,
            'ulasan_tarikh'  => $kemaskini ? $this->tarikhSah(substr((string) $r['kaunter_tarikh'], 0, 10)) : null,
        ];
    }

    private function tarikhSah(?string $tarikh): ?string
    {
        return ($tarikh && $tarikh !== '0000-00-00' && strtotime($tarikh)) ? substr($tarikh, 0, 10) : null;
    }

    /**
     * Ulasan kaunter disimpan sebagai HTML. Tukar kepada teks biasa (baris dikekalkan)
     * supaya boleh dipaparkan dengan selamat menggunakan esc() + nl2br().
     */
    private function teksUlasan(string $html): string
    {
        $teks = preg_replace('#<\s*(br|/p|/li|/div|/tr)\s*/?>#i', "\n", $html);
        $teks = preg_replace('#<\s*li[^>]*>#i', '• ', $teks);
        $teks = html_entity_decode(strip_tags($teks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = preg_replace("/[ \t\x{00A0}]+/u", ' ', $teks);
        $teks = preg_replace("/\n\s*\n+/", "\n", $teks);

        return trim($teks);
    }
}
