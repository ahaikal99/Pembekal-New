<?php

namespace App\Models;

use App\Libraries\StatusPermohonan;
use CodeIgniter\Model;
use Throwable;

/**
 * Direktori syarikat berdaftar (jadual `master_pembekal`, hanya rekod yang mempunyai No. Sijil PAIP),
 * sama seperti Syarikat_model sistem lama. Digunakan oleh menu "Senarai Syarikat" (ID 8).
 */
class SyarikatModel extends Model
{
    protected $table         = 'master_pembekal';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [];

    /** Status (jadual status_permohonan): kod => [label, nada warna]. */
    public const STATUS = StatusPermohonan::SENARAI;

    /** Tab senarai (sama seperti sistem lama): kunci => [label, keterangan]. */
    public const TAB = [
        'semua'     => ['Semua Syarikat', 'Jumlah berdaftar'],
        'aktif'     => ['Aktif', 'Sijil masih sah'],
        'tamat'     => ['Tamat Tempoh', 'Sijil telah luput'],
        'kemaskini' => ['Dibuka Kemas Kini', 'Akses kemas kini dibuka'],
        'semakan'   => ['Semakan Kemas Kini', 'Menunggu semakan'],
    ];

    /** Pilihan bilangan rekod setiap halaman. */
    public const PER_HALAMAN = [10, 25, 50];

    private function asas(string $tab, string $carian = '', int $kategori = 0)
    {
        $b = $this->db->table('master_pembekal m')
            ->where('m.NoSijil IS NOT NULL', null, false)
            ->where('m.NoSijil <>', '');

        match ($tab) {
            'aktif'     => $b->where('m.status', StatusPermohonan::AKTIF)->where('m.StatusSyarikat', 1)->where('m.TarikhTamat >=', date('Y-m-d')),
            'tamat'     => $b->where('m.status', StatusPermohonan::TAMAT_TEMPOH),
            'kemaskini' => $b->where('m.status', StatusPermohonan::AKTIF_DIBUKA),
            'semakan'   => $b->whereIn('m.status', StatusPermohonan::SEMAKAN_KEMASKINI),
            default     => null,
        };

        if ($carian !== '') {
            $b->groupStart()
                ->like('m.NamaSyarikat', $carian)
                ->orLike('m.NoROC', $carian)
                ->orLike('m.NoROCBaru', $carian)
                ->orLike('m.NoSijil', $carian)
                ->orLike('m.NoRujukan', $carian)
                ->groupEnd();
        }
        if ($kategori > 0) {
            $b->where('m.Kategori', $kategori);
        }

        return $b;
    }

    /** @return array<string,int> bilangan setiap tab */
    public function statistik(): array
    {
        $hasil = [];
        foreach (array_keys(self::TAB) as $tab) {
            $hasil[$tab] = $this->asas($tab)->countAllResults();
        }

        return $hasil;
    }

    /**
     * @return array{0: list<array>, 1: int} baris & jumlah
     */
    public function senarai(string $tab, string $carian, int $kategori, int $halaman, int $perHalaman): array
    {
        $jumlah = $this->asas($tab, $carian, $kategori)->countAllResults();
        $baris  = $this->asas($tab, $carian, $kategori)
            ->select('m.id, m.vid, m.NamaSyarikat, m.NoROC, m.NoROCBaru, m.NoSijil, m.NoRujukan, m.Kategori, m.TarikhMula, m.TarikhTamat,
                      m.TarikhPendaftaran, m.status, m.StatusSyarikat, m.Lock, k.Kategori AS nama_kategori')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->orderBy('m.TarikhPendaftaran', 'DESC')
            ->orderBy('m.id', 'DESC')
            ->limit($perHalaman, ($halaman - 1) * $perHalaman)
            ->get()->getResultArray();

        return [$baris, $jumlah];
    }

    /** Satu syarikat (mesti mempunyai No. Sijil) berserta label rujukan & pemilik akaun. */
    public function cari(string $vid): ?array
    {
        $r = $this->asas('semua')
            ->select('m.*, k.Kategori AS nama_kategori, o.JenisOrganisasi AS nama_organisasi, n.Negeri AS nama_negeri, n1.Negeri AS nama_negeri1,
                      d.Daerah AS nama_bandar, d1.Daerah AS nama_bandar1, dd.Daerah AS nama_daerah, u.id AS id_pemohon, u.first_name AS nama_pemohon, u.email_address AS emel_pemohon, u.status AS status_pemohon', false)
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->join('drop_jenisorganisasi o', 'o.djoid = m.JenisOrganisasi', 'left')
            ->join('drop_negeri n', 'n.Kod_Negeri = m.Negeri', 'left')
            ->join('drop_negeri n1', 'n1.Kod_Negeri = m.Negeri1', 'left')
            // Bandar/Bandar1: did drop_daerah_umum (borang baharu) atau teks (data lama); Daerah: did (data lama)
            ->join('drop_daerah_umum d', "m.Bandar REGEXP '^[0-9]+$' AND d.did = m.Bandar", 'left', false)
            ->join('drop_daerah_umum d1', "m.Bandar1 REGEXP '^[0-9]+$' AND d1.did = m.Bandar1", 'left', false)
            ->join('drop_daerah_umum dd', 'dd.did = m.Daerah', 'left')
            ->join('users u', 'u.id = m.loid', 'left')
            ->where('m.vid', $vid)
            ->get()->getRowArray();

        return $r ?: null;
    }

    /** Data paparan sijil akuan pendaftaran (manager/syarikat/cetak_sijil), untuk portal pegawai & pemohon. */
    public function dataSijil(array $syarikat): array
    {
        $pm      = model(PermohonanModel::class);
        $vbid    = (int) ($pm->perniagaan((int) $syarikat['vid'])['vbid'] ?? 0);
        $tetapan = model(TetapanSistemModel::class);

        return [
            'syarikat'     => $syarikat,
            'pemilik'      => $vbid > 0 ? $pm->senarai('pemilik-saham', $vbid) : [],
            'namaKetua'    => $tetapan->dapat('sijil_nama_ketua') ?: "YH. DATO' SAIFUL ZAINI BIN MOHD BOKHARI, <i>DIMP.</i>",
            'jawatanKetua' => $tetapan->dapat('sijil_jawatan_ketua') ?: 'KETUA PEGAWAI EKSEKUTIF',
        ];
    }

    /** Sijil masih sah (sama seperti lencana "Aktif" sistem lama). */
    public static function sijilSah(array $r, ?string $hariIni = null): bool
    {
        return (string) $r['TarikhTamat'] >= ($hariIni ?? date('Y-m-d')) && (int) $r['StatusSyarikat'] === 1;
    }

    /**
     * Syarat SQL: berstatus Aktif (6) tetapi TarikhTamat telah lepas (hari terakhir sijil masih sah).
     * StatusSyarikat negatif (kod khas sistem lama) tidak terlibat.
     */
    private function syaratLuput(): string
    {
        return '`status` = ' . StatusPermohonan::AKTIF . " AND `StatusSyarikat` >= 0 AND `TarikhTamat` > '1000-01-01' AND `TarikhTamat` < " . $this->db->escape(date('Y-m-d'));
    }

    /** @return list<int> vid yang memenuhi syarat dalam mana-mana satu daripada dua jadual */
    private function vidLuput(): array
    {
        $syarat = $this->syaratLuput();

        return array_values(array_unique(array_map('intval', array_column($this->db->query(
            "SELECT `vid` FROM `maklumat_latar_belakang` WHERE {$syarat} UNION ALL SELECT `vid` FROM `master_pembekal` WHERE {$syarat}"
        )->getResultArray(), 'vid'))));
    }

    /**
     * Semakan sahaja: syarikat aktif yang perlu ditukar kepada Telah Tamat Tempoh.
     *
     * @return array{0: list<array>, 1: int} [senarai paling lama luput dahulu, jumlah]
     */
    public function belumDitandaTamat(int $had = 100): array
    {
        $vid = $this->vidLuput();
        if ($vid === []) {
            return [[], 0];
        }

        return [$this->db->table('maklumat_latar_belakang')->select('vid, NamaSyarikat, NoSijil, TarikhTamat')
            ->whereIn('vid', $vid)->orderBy('TarikhTamat')->orderBy('vid')->get($had)->getResultArray(), count($vid)];
    }

    /** Tukar semua syarikat aktif yang luput kepada status 99, StatusSyarikat 0, Lock 1. @return list<int> vid yang ditukar */
    public function kemasKiniTamatTempoh(): array
    {
        $vid = $this->vidLuput();
        if ($vid !== []) {
            $syarat = $this->syaratLuput();
            $tukar  = '`status` = ' . StatusPermohonan::TAMAT_TEMPOH . ", `StatusSyarikat` = 0, `Lock` = '1'";
            $this->db->query("UPDATE `maklumat_latar_belakang` SET {$tukar} WHERE {$syarat}");
            $this->db->query("UPDATE `master_pembekal` SET {$tukar} WHERE {$syarat}");
        }

        return $vid;
    }

    /**
     * Tandakan syarikat aktif yang tarikh tamatnya telah lepas sebagai Telah Tamat Tempoh (99)
     * (Permohonan_model::tandakan_tamat_tempoh sistem lama). Sekali sehari, dan hanya
     * selepas migrasi status baharu (system_settings.status_jadual_baharu = 1).
     */
    public function tandakanTamatTempoh(): int
    {
        try {
            $tetapan = $this->db->table('system_settings');
            $migrasi = $tetapan->where('setting_key', 'status_jadual_baharu')->get()->getRowArray();
            if (($migrasi['setting_value'] ?? '') !== '1') {
                return 0;
            }

            $hariIni  = date('Y-m-d');
            $kunci    = 'status_tamat_tempoh_terakhir';
            $terakhir = $this->db->table('system_settings')->where('setting_key', $kunci)->get()->getRowArray();
            if ($terakhir !== null && $terakhir['setting_value'] === $hariIni) {
                return 0;
            }

            $jumlah = count($this->kemasKiniTamatTempoh());

            $baris = ['setting_value' => $hariIni, 'updated_at' => date('Y-m-d H:i:s')];
            $terakhir !== null
                ? $this->db->table('system_settings')->where('setting_key', $kunci)->update($baris)
                : $this->db->table('system_settings')->insert($baris + ['setting_key' => $kunci]);

            return $jumlah;
        } catch (Throwable $e) {
            log_message('error', 'Tandakan tamat tempoh gagal: {msg}', ['msg' => $e->getMessage()]);

            return 0;
        }
    }
}
