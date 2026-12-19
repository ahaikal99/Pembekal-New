<?php

namespace App\Models;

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

    public const STATUS_AKTIF             = 6;
    public const STATUS_TAMAT_TEMPOH      = 7;
    public const STATUS_DIBUKA_KEMASKINI  = 9;
    public const STATUS_SEMAKAN_KEMASKINI = 10;

    /** Status permohonan (status_helper sistem lama): kod => [label, nada warna]. */
    public const STATUS = [
        0  => ['Draf', 'amber'],
        1  => ['Sudah Dihantar', 'sky'],
        2  => ['Telah Diterima', 'indigo'],
        3  => ['Telah Disemak', 'violet'],
        4  => ['Perlu Kemaskini Semula', 'orange'],
        5  => ['Telah Diluluskan', 'blue'],
        6  => ['Aktif', 'emerald'],
        7  => ['Tamat Tempoh', 'red'],
        8  => ['Ditolak', 'rose'],
        9  => ['Dibuka Kemas Kini', 'amber'],
        10 => ['Semakan Kemas Kini', 'blue'],
    ];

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
            'aktif'     => $b->where('m.status', self::STATUS_AKTIF)->where('m.StatusSyarikat', 1)->where('m.TarikhTamat >=', date('Y-m-d')),
            'tamat'     => $b->where('m.status', self::STATUS_TAMAT_TEMPOH),
            'kemaskini' => $b->where('m.status', self::STATUS_DIBUKA_KEMASKINI),
            'semakan'   => $b->where('m.status', self::STATUS_SEMAKAN_KEMASKINI),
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
     * Tandakan syarikat aktif yang tarikh tamatnya telah lepas sebagai Tamat Tempoh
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

            $syarat = '`status` = ' . self::STATUS_AKTIF . " AND `TarikhTamat` IS NOT NULL AND `TarikhTamat` > '1000-01-01' AND `TarikhTamat` < " . $this->db->escape($hariIni);
            $this->db->query('UPDATE `maklumat_latar_belakang` SET `status` = ' . self::STATUS_TAMAT_TEMPOH . ", `StatusSyarikat` = 0 WHERE {$syarat}");
            $this->db->query('UPDATE `master_pembekal` SET `status` = ' . self::STATUS_TAMAT_TEMPOH . ", `StatusSyarikat` = 0 WHERE {$syarat}");
            $jumlah = $this->db->affectedRows();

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
