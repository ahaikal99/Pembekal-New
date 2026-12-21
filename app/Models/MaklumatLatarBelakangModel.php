<?php

namespace App\Models;

use App\Libraries\StatusPermohonan;
use CodeIgniter\Model;

/**
 * Jadual `maklumat_latar_belakang` (sistem sedia ada): maklumat syarikat yang didaftarkan.
 * Pautan kepada akaun: maklumat_latar_belakang.loid = users.id
 *
 * Kod `status`: lihat App\Libraries\StatusPermohonan (jadual status_permohonan).
 *
 * `StatusSyarikat` = 1 bersama `TarikhTamat` yang belum lepas  => pendaftaran AKTIF.
 * `rekod_kaunter.Status` = 0 (rekod terkini) => dokumen tidak lengkap, pemohon perlu kemaskini.
 */
class MaklumatLatarBelakangModel extends Model
{
    /** Langkah proses yang dipaparkan kepada pemohon. */
    public const LANGKAH = ['Dihantar', 'Semakan', 'Kelulusan', 'Bayaran', 'Aktif'];

    /** Langkah pembaharuan: dibayar dahulu, dan diluluskan terus oleh penyemak. */
    public const LANGKAH_PEMBAHARUAN = ['Bayaran', 'Dihantar', 'Kaunter', 'Semakan', 'Aktif'];

    /** Label status kepada pemohon (jadual status_permohonan; drop_statuspengesahan tidak lagi tepat). */
    public static function labelStatus(mixed $kod, ?string $lalai): string
    {
        return match (true) {
            ! is_numeric($kod)                         => (string) $lalai,
            in_array((int) $kod, StatusPermohonan::PERLU_KEMASKINI, true) => 'Perlu Kemaskini',
            default                                    => StatusPermohonan::SENARAI[(int) $kod][0] ?? (string) $lalai,
        };
    }

    /** Status permohonan yang masih dalam proses (ulasan kemaskini masih relevan). */
    private const STATUS_DALAM_PROSES = [
        StatusPermohonan::DRAF, StatusPermohonan::DIHANTAR, StatusPermohonan::DITERIMA,
    ];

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

        $dipulangkan = array_filter($rows, static fn (array $r): bool => in_array((int) $r['status'], StatusPermohonan::PERLU_KEMASKINI, true));
        $ulasan      = (new PermohonanModel($this->db))->ulasanDipulangkan(array_column($dipulangkan, 'vid'));

        $resit       = (new BayaranModel($this->db))->resitTerkini(array_column($rows, 'vid'), $userId);

        return array_map(fn (array $r): array => $this->bentukItem($r, $ulasan[(int) $r['vid']] ?? null) + ['resit_bid' => $resit[(int) $r['vid']] ?? null], $rows);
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

    /** Jadual berkaitan yang menyimpan vid (selain jadual utama). */
    private const JADUAL_ANAK = ['master_pembekal', 'maklumat_pendaftaran', 'maklumat_perniagaan', 'maklumat_semak'];

    /**
     * Cipta pendaftaran syarikat baharu (draf, status 0 "Belum Hantar").
     *
     * Mencipta rekod dalam 5 jadual:
     *   maklumat_latar_belakang (utama, menjana vid), master_pembekal,
     *   maklumat_pendaftaran, maklumat_perniagaan, maklumat_semak (semua menyimpan vid).
     * Nilai lalai mengikut rekod draf yang dicipta oleh sistem lama (cth. vid 4089).
     *
     * PENTING: kelima-lima jadual ini MyISAM (tiada sokongan transaksi). Oleh itu:
     *  - Transaksi InnoDB hanya pada running_permohonan (kunci FOR UPDATE) — ini juga
     *    menyusun pendaftaran serentak supaya semakan No. syarikat berganda selamat.
     *  - Jika mana-mana insert gagal, rekod yang telah dicipta dipadam secara manual
     *    dan nombor rujukan dikembalikan (rollback).
     *
     * @param array{no_roc:string, no_roc_baru:string, no_tin:string, nama:string, kategori:int, jenis:int} $d
     *
     * @return array{vid:int, no_rujukan:string}
     *
     * @throws \RuntimeException jika No. syarikat telah wujud atau mana-mana insert gagal
     */
    public function daftarBaharu(int $loid, array $d): array
    {
        $db  = $this->db;
        $vid = 0;
        $db->transException(true)->transStart();

        try {
            // No. rujukan: B-{current_no}{tahun}, kemudian naikkan current_no (baris dikunci)
            $baris = $db->query('SELECT id, current_no FROM running_permohonan ORDER BY id LIMIT 1 FOR UPDATE')->getRowArray();
            if ($baris === null) {
                throw new \RuntimeException('Jadual running_permohonan kosong.');
            }

            // Semak semula selepas kunci diperoleh (elak pendaftaran berganda serentak)
            if ($this->noRocWujud($d['no_roc'])) {
                throw new \RuntimeException('No. syarikat telah didaftarkan.');
            }

            $noRujukan = 'B-' . (int) $baris['current_no'] . date('Y');
            $db->query('UPDATE running_permohonan SET current_no = current_no + 1 WHERE id = ?', [$baris['id']]);

            $tarikhKosong = '0000-00-00';
            $umum = [
                'loid'                 => $loid,
                'NamaSyarikat'         => $d['nama'],
                'NoROC'                => $d['no_roc'],
                'NoROCBaru'            => $d['no_roc_baru'] !== '' ? $d['no_roc_baru'] : null,
                'NoTIN'                => $d['no_tin'],
                'Kategori'             => $d['kategori'],
                'JenisNoPendaftaran'   => $d['jenis'],
                'NoRujukan'            => $noRujukan,
                'TarikhPendaftaran'    => date('Y-m-d'),
                'JenisPermohonan'      => 1,
                'status'               => 0,
                'TarikhLuputSahlaku'   => $tarikhKosong,
                'TarikhKemaskini'      => $tarikhKosong,
                'BerdaftarDenganGST'   => 0,
                'NoPendaftaranGST'     => '',
                'Keterangan'           => '',
                'Daerah'               => 0,
                'ssmValidDate'         => $tarikhKosong,
                'cidbValidDate'        => $tarikhKosong,
                'kkmValidDate'         => $tarikhKosong,
                'tnbValidDate'         => $tarikhKosong,
                'pkkValidDate'         => $tarikhKosong,
                'spkkValidDate'        => $tarikhKosong,
                'spanValidDate'        => $tarikhKosong,
                'StatusKemaskiniCheck' => '',
                'StatusSyarikat_lama'  => '',
                'StatusSyarikat'       => 0,
                'mid'                  => 0,
                'TarikhDidaftarkan'    => $tarikhKosong,
                'TarikhMula'           => $tarikhKosong,
                'TarikhTamat'          => $tarikhKosong,
                'SSM'                  => 0,
                'KKM'                  => 0,
                'CIDB'                 => 0,
                'PKK'                  => 0,
                'SPKK'                 => 0,
                'ST'                   => 0,
                'SPAN'                 => 0,
                'PemohonCheck'         => 0,
            ];

            // 1) Jadual utama
            $db->table('maklumat_latar_belakang')->insert($umum + ['isNoROCBaru' => 0, 'Luput' => 0]);
            $vid = (int) $db->insertID();
            if ($vid <= 0) {
                throw new \RuntimeException('Gagal mendapatkan vid baharu.');
            }

            // 2) Salinan induk pembekal
            $db->table('master_pembekal')->insert($umum + ['vid' => (string) $vid, 'runcheckbil' => 1]);

            // 3) Maklumat pendaftaran (lesen/sijil) — kosong, diisi kemudian
            $db->table('maklumat_pendaftaran')->insert(PermohonanModel::lalaiPendaftaran($vid));

            // 4) Maklumat perniagaan — kosong
            $db->table('maklumat_perniagaan')->insert(['vid' => (string) $vid, 'cawanganBank' => '']);

            // 5) Senarai semak dokumen — kosong
            $db->table('maklumat_semak')->insert(['vid' => (string) $vid]);

            $db->transComplete();
        } catch (\Throwable $e) {
            // Rollback manual bagi jadual MyISAM, kemudian kembalikan nombor rujukan (InnoDB)
            if ($vid > 0) {
                $this->padamRekod($vid);
            }
            $db->transRollback();

            throw $e instanceof \RuntimeException ? $e : new \RuntimeException($e->getMessage(), 0, $e);
        } finally {
            $db->transException(false);
        }

        return ['vid' => $vid, 'no_rujukan' => $noRujukan];
    }

    /** Padam rekod pendaftaran dalam kelima-lima jadual (digunakan untuk rollback manual). */
    private function padamRekod(int $vid): void
    {
        foreach (self::JADUAL_ANAK as $jadual) {
            try {
                $this->db->table($jadual)->where('vid', (string) $vid)->delete();
            } catch (\Throwable $e) {
                log_message('critical', 'Rollback manual gagal: {jadual} vid {vid}: {msg}', ['jadual' => $jadual, 'vid' => $vid, 'msg' => $e->getMessage()]);
            }
        }
        try {
            $this->db->table('maklumat_latar_belakang')->where('vid', $vid)->delete();
        } catch (\Throwable $e) {
            log_message('critical', 'Rollback manual gagal: maklumat_latar_belakang vid {vid}: {msg}', ['vid' => $vid, 'msg' => $e->getMessage()]);
        }
    }

    /** Satu syarikat milik pengguna (untuk halaman permohonan). */
    public function milikPengguna(int $vid, int $userId): ?array
    {
        $r = $this->db->table($this->table . ' m')
            ->select('m.vid, m.NoRujukan, m.NamaSyarikat, m.NoROC, m.NoROCBaru, m.NoTIN, m.TarikhPendaftaran, m.status,
                      k.Kategori AS nama_kategori, k.Kod AS kod_kategori, j.JenisNoPendaftaran AS nama_jenis, s.status AS nama_status')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->join('drop_jenisnopendaftaran j', 'j.dnpid = m.JenisNoPendaftaran', 'left')
            ->join('drop_statuspengesahan s', 's.dspid = m.status', 'left')
            ->where('m.vid', $vid)
            ->where('m.loid', $userId)
            ->get()
            ->getRowArray();

        return $r ?: null;
    }

    /** @param array|null $pulangan ulasan terkini Penyemak / Pelulus (jenis, ulasan, tarikhmasa) bagi permohonan yang dipulangkan */
    private function bentukItem(array $r, ?array $pulangan = null): array
    {
        $kod        = $r['status'] === null ? null : (int) $r['status'];
        $tarikhTmt  = $this->tarikhSah($r['TarikhTamat']);
        $aktif      = (int) $r['StatusSyarikat'] === 1 && $tarikhTmt !== null && $tarikhTmt >= date('Y-m-d');
        $kemaskini  = ! $aktif
            && $r['kaunter_status'] !== null && (int) $r['kaunter_status'] === 0
            && in_array($kod ?? 0, self::STATUS_DALAM_PROSES, true);
        $dipulangkan = ! $aktif && in_array($kod, StatusPermohonan::PERLU_KEMASKINI, true);
        $perluBayar  = ! $aktif && BayaranModel::perluBayar($r);
        $bukaBaharui = ! $aktif && $kod === StatusPermohonan::BAHARU_KEMASKINI;
        $pembaharuan = ! $aktif && in_array($kod, StatusPermohonan::PEMBAHARUAN, true);
        $pernahSijil = in_array($kod, [5, 6, StatusPermohonan::TAMAT_TEMPOH], true) || trim((string) $r['NoSijil']) !== '';

        // Keadaan utama kad (menentukan warna & tindakan)
        $keadaan = match (true) {
            $aktif                   => 'aktif',
            $kemaskini, $dipulangkan, $bukaBaharui => 'kemaskini',
            $perluBayar              => 'bayaran',
            in_array($kod, [8, 9, 11], true) => 'proses', // pembaharuan: sudah ada No. Sijil
            $pernahSijil             => 'tamat',
            in_array($kod, [1, 2, 3], true) => 'proses',
            default                  => 'draf',
        };

        // Kedudukan dalam langkah proses (indeks LANGKAH / LANGKAH_PEMBAHARUAN yang sedang berjalan)
        $langkah = match (true) {
            $pembaharuan => [StatusPermohonan::BAHARU_DIHANTAR => 2, StatusPermohonan::BAHARU_DITERIMA => 3][$kod] ?? 1,
            $aktif || $keadaan === 'tamat' => 4,
            $perluBayar || $kod === 11     => 3,
            $kod === 3                     => 2,
            in_array($kod, [1, 2, 4], true) => 1,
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
            'status_label'   => self::labelStatus($kod, $r['nama_status'] ?? ''),
            'keadaan'        => $keadaan,
            'langkah'        => $langkah,
            'langkah_nama'   => $pembaharuan ? self::LANGKAH_PEMBAHARUAN : self::LANGKAH,
            'perlu_baharui'  => $keadaan === 'tamat' && BayaranModel::perluBaharui($r),
            'ulasan'         => match (true) {
                $dipulangkan => trim((string) ($pulangan['ulasan'] ?? '')),
                $kemaskini   => $this->teksUlasan((string) $r['kaunter_ulasan']),
                default      => null,
            },
            'ulasan_oleh'    => match (true) {
                ! $dipulangkan                           => 'pegawai',
                ($pulangan['jenis'] ?? '') === 'TOLAK' => 'pelulus',
                default                                  => 'penyemak',
            },
            'ulasan_tarikh'  => match (true) {
                $dipulangkan => $this->tarikhSah($pulangan['tarikhmasa'] ?? null),
                $kemaskini   => $this->tarikhSah(substr((string) $r['kaunter_tarikh'], 0, 10)),
                default      => null,
            },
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
