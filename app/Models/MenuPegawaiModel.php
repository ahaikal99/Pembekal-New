<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Akses menu portal pegawai (Tetapan Menu).
 *
 * Menggunakan jadual & ID menu yang SAMA dengan sistem lama (Pembekal-main, Menu_model)
 * supaya tetapan dikongsi oleh kedua-dua sistem:
 *   menu_permissions       (menu_id, role_id)   akses mengikut peranan
 *   user_menu_overrides    (user_id, updated_at) pegawai yang menggunakan tetapan khas
 *   user_menu_permissions  (user_id, menu_id)   menu bagi tetapan khas
 * Jika pegawai mempunyai tetapan khas, ia menggantikan sepenuhnya akses peranannya.
 */
class MenuPegawaiModel extends Model
{
    protected $table      = 'menu_permissions';
    protected $returnType = 'array';

    public const PAPAN_PEMUKA = 1;
    public const TETAPAN_MENU = 16;
    public const PERANAN_ADMIN = 1;

    /** Keterangan ringkas peranan pegawai (jadual roles tiada lajur keterangan). */
    public const KETERANGAN_PERANAN = [
        1 => 'Akses penuh sistem',
        2 => 'Ejen sokongan',
        4 => 'Kaunter & penerimaan dokumen',
        5 => 'Semakan permohonan',
        6 => 'Kelulusan permohonan',
        7 => 'Ketua bahagian',
        8 => 'Pengurusan kanan',
    ];

    /** @var array<string, list<int>> cache kebenaran berkesan bagi satu permintaan */
    private static array $cache = [];

    /**
     * Katalog menu sidebar. ID mesti kekal sama dengan sistem lama.
     * Item: id, label, ikon (laluan SVG 24x24), laluan (nama route; tiada = akan datang), kunci (penanda menu aktif), nota.
     * Kumpulan: kumpulan, ikon, item[].
     *
     * @return array<string, list<array>>
     */
    public static function katalog(): array
    {
        return [
            'Utama' => [
                ['id' => 1, 'label' => 'Papan Pemuka', 'ikon' => 'M3 13h8V3H3zM13 21h8V11h-8zM13 3v6h8V3zM3 21h8v-6H3z', 'laluan' => 'manager.dashboard', 'kunci' => 'dashboard', 'nota' => 'Sentiasa dipaparkan'],
            ],
            'Permohonan' => [
                ['kumpulan' => 'Kaunter', 'ikon' => 'M3 7h18v13H3zM3 7l2-4h14l2 4M8 11h8', 'item' => [
                    ['id' => 2, 'label' => 'Tindakan Kaunter', 'laluan' => 'manager.kaunter', 'kunci' => 'kaunter', 'nota' => 'Termasuk tab Belum Dihantar'],
                    ['id' => 3, 'label' => 'Telah Diterima Kaunter', 'laluan' => 'manager.kaunter.diterima', 'kunci' => 'kaunter-diterima'],
                ]],
                ['kumpulan' => 'Penyemak', 'ikon' => 'M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9', 'item' => [
                    ['id' => 4, 'label' => 'Tindakan Penyemak', 'laluan' => 'manager.penyemak', 'kunci' => 'penyemak', 'nota' => 'Termasuk tab Kemas Kini & Semakan Kemas Kini'],
                    ['id' => 5, 'label' => 'Telah Disemak', 'laluan' => 'manager.penyemak.disemak', 'kunci' => 'penyemak-disemak'],
                ]],
                ['kumpulan' => 'Pelulus', 'ikon' => 'M9 12l2 2 4-4M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z', 'item' => [
                    ['id' => 6, 'label' => 'Tindakan Pelulus', 'laluan' => 'manager.pelulus', 'kunci' => 'pelulus', 'nota' => 'Termasuk tab Kemas Kini & Semakan Kemas Kini'],
                    ['id' => 7, 'label' => 'Telah Diluluskan', 'laluan' => 'manager.pelulus.diluluskan', 'kunci' => 'pelulus-diluluskan'],
                ]],
                ['kumpulan' => 'One-Off', 'ikon' => 'M4 5h16v14H4zM4 9h16M9 9v10', 'item' => [
                    ['id' => 10, 'label' => 'Permohonan One-Off', 'laluan' => 'manager.oneoff', 'kunci' => 'oneoff', 'nota' => 'Tambah & lihat permohonan'],
                    ['id' => 24, 'label' => 'Kelulusan One-Off', 'laluan' => 'manager.oneoff.kelulusan', 'kunci' => 'oneoff-kelulusan', 'nota' => 'Lulus / tolak permohonan'],
                ]],
            ],
            'Pembekal' => [
                ['id' => 8, 'label' => 'Senarai Syarikat', 'laluan' => 'manager.syarikat', 'kunci' => 'syarikat', 'nota' => 'Direktori pembekal berdaftar', 'ikon' => 'M4 21V7l8-4 8 4v14M9 21v-5h6v5'],
                ['id' => 9, 'label' => 'Carian', 'laluan' => 'manager.carian', 'kunci' => 'carian', 'ikon' => 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm10 2-4.35-4.35', 'nota' => 'SSM, CIDB, KKM, SPAN'],
            ],
            'Data' => [
                ['id' => 26, 'label' => 'Semakan Data', 'laluan' => 'manager.semakandata', 'kunci' => 'semakan-data', 'nota' => 'Senarai data master pembekal', 'ikon' => 'M4 6c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3ZM4 6v12c0 1.7 3.6 3 8 3M4 12c0 1.7 3.6 3 8 3M20 6v5M15 18l2 2 4-4'],
            ],
            'Pengguna & Sokongan' => [
                ['id' => 11, 'label' => 'Pengguna', 'laluan' => 'manager.pengguna', 'kunci' => 'pengguna', 'ikon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8', 'nota' => 'Akaun pemohon'],
                ['id' => 12, 'label' => 'Pegawai', 'laluan' => 'manager.pegawai', 'kunci' => 'pegawai', 'ikon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0M12 16v5', 'nota' => 'Akaun pegawai'],
                ['id' => 19, 'label' => 'Tiket Bantuan', 'laluan' => 'manager.tiket', 'kunci' => 'tiket', 'nota' => 'Aduan & pertanyaan pemohon', 'ikon' => 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z'],
            ],
            'Konfigurasi' => [
                ['id' => 14, 'label' => 'Tetapan Kod Bidang', 'laluan' => 'manager.kodbidang', 'kunci' => 'kod-bidang', 'ikon' => 'M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8ZM7.5 7.5h.01', 'nota' => 'KKM, CIDB, SPAN'],
                ['id' => 25, 'label' => 'Tetapan Negeri & Bandar', 'laluan' => 'manager.lokasi', 'kunci' => 'lokasi', 'ikon' => 'M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21Zm0-9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z', 'nota' => 'Senarai untuk borang alamat'],
                ['id' => 15, 'label' => 'Notis Pengumuman', 'laluan' => 'manager.notis', 'kunci' => 'notis', 'ikon' => 'M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1ZM16 9a4 4 0 0 1 0 6'],
                ['id' => 17, 'label' => 'Log Sistem', 'laluan' => 'manager.logsistem', 'kunci' => 'log-sistem', 'ikon' => 'M9 3h6v4H9zM7 5H5v16h14V5h-2M9 12h6M9 16h4', 'nota' => 'Audit trail'],
                ['id' => 18, 'label' => 'Log Emel', 'ikon' => 'M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z'],
                ['kumpulan' => 'Tetapan', 'ikon' => 'M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6', 'item' => [
                    ['id' => 16, 'label' => 'Tetapan Menu', 'laluan' => 'manager.tetapanmenu', 'kunci' => 'tetapan-menu', 'nota' => 'Administrator sentiasa ada akses'],
                    ['id' => 20, 'label' => 'Tetapan Bayaran', 'laluan' => 'manager.tetapanbayaran', 'kunci' => 'tetapan-bayaran', 'nota' => 'Amaun yuran pendaftaran & pembaharuan'],
                    ['id' => 21, 'label' => 'Tetapan Sistem', 'laluan' => 'manager.tetapansistem', 'kunci' => 'tetapan-sistem', 'nota' => 'Buka / tutup portal, sesi & kata laluan'],
                    ['id' => 22, 'label' => 'Templat Emel', 'laluan' => 'manager.templatemel', 'kunci' => 'templat-emel', 'nota' => 'Subjek & kandungan emel automatik'],
                    ['id' => 23, 'label' => 'Tetapan SMTP', 'laluan' => 'manager.tetapansmtp', 'kunci' => 'tetapan-smtp', 'nota' => 'Pelayan emel & emel ujian'],
                ]],
            ],
        ];
    }

    /** @return list<int> semua ID menu yang sah */
    public static function idSah(): array
    {
        $ids = [];
        foreach (self::katalog() as $item) {
            foreach ($item as $i) {
                foreach ($i['item'] ?? [$i] as $s) {
                    $ids[] = (int) $s['id'];
                }
            }
        }

        return $ids;
    }

    /** Menu yang sentiasa diberi (tidak boleh dibuang) bagi sesuatu peranan. */
    public static function dikunci(int $role): array
    {
        return $role === self::PERANAN_ADMIN ? [self::PAPAN_PEMUKA, self::TETAPAN_MENU] : [self::PAPAN_PEMUKA];
    }

    /** Hanya ID dalam katalog, unik & tersusun. */
    public static function tapis(array $ids): array
    {
        $ids = array_values(array_unique(array_intersect(array_map('intval', $ids), self::idSah())));
        sort($ids);

        return $ids;
    }

    /** @return list<int> */
    public function menuPeranan(int $role): array
    {
        return array_map('intval', array_column(
            $this->db->table('menu_permissions')->select('menu_id')->where('role_id', (string) $role)->get()->getResultArray(),
            'menu_id'
        ));
    }

    public function adaTetapanKhas(int $userId): bool
    {
        return $this->db->table('user_menu_overrides')->where('user_id', $userId)->countAllResults() > 0;
    }

    /** @return list<int> */
    public function menuPengguna(int $userId): array
    {
        return array_map('intval', array_column(
            $this->db->table('user_menu_permissions')->select('menu_id')->where('user_id', $userId)->get()->getResultArray(),
            'menu_id'
        ));
    }

    /** @return list<int> menu yang boleh diakses (tetapan khas jika ada, jika tidak ikut peranan) + menu dikunci */
    public function berkesan(int $role, int $userId): array
    {
        $kunci = $role . ':' . $userId;
        if (! isset(self::$cache[$kunci])) {
            $menu = $this->adaTetapanKhas($userId) ? $this->menuPengguna($userId) : $this->menuPeranan($role);
            self::$cache[$kunci] = self::tapis(array_merge($menu, self::dikunci($role)));
        }

        return self::$cache[$kunci];
    }

    public function boleh(int $menuId, int $role, int $userId): bool
    {
        return in_array($menuId, $this->berkesan($role, $userId), true);
    }

    public function simpanPeranan(int $role, array $ids): void
    {
        $ids = self::tapis(array_merge($ids, self::dikunci($role)));
        $this->db->transStart();
        $this->db->table('menu_permissions')->where('role_id', (string) $role)->delete();
        if ($ids !== []) {
            $this->db->table('menu_permissions')->insertBatch(array_map(static fn (int $id): array => ['menu_id' => $id, 'role_id' => (string) $role], $ids));
        }
        $this->db->transComplete();
        self::$cache = [];
    }

    /** $khas = false membuang tetapan khas (pegawai kembali mengikut peranan). */
    public function simpanPengguna(int $userId, int $role, array $ids, bool $khas): void
    {
        $ids = self::tapis(array_merge($ids, self::dikunci($role)));
        $this->db->transStart();
        $this->db->table('user_menu_permissions')->where('user_id', $userId)->delete();
        $this->db->table('user_menu_overrides')->where('user_id', $userId)->delete();
        if ($khas) {
            $this->db->table('user_menu_overrides')->insert(['user_id' => $userId, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->db->table('user_menu_permissions')->insertBatch(array_map(static fn (int $id): array => ['user_id' => $userId, 'menu_id' => $id], $ids));
        }
        $this->db->transComplete();
        self::$cache = [];
    }

    /**
     * Peranan pegawai dengan bilangan akaun aktif dan bilangan menu.
     *
     * @return list<array{id:int, nama:string, keterangan:string, pegawai:int, menu:int}>
     */
    public function senaraiPeranan(): array
    {
        $menu = [];
        foreach ($this->db->table('menu_permissions')->select('role_id, menu_id')->get()->getResultArray() as $r) {
            if (in_array((int) $r['menu_id'], self::idSah(), true)) {
                $menu[(int) $r['role_id']][(int) $r['menu_id']] = true;
            }
        }

        $hasil = [];
        foreach ($this->db->table('roles r')
            ->select('r.id, r.name, COUNT(u.id) AS bil')
            ->join('users u', 'u.role = r.id AND u.status = 1', 'left')
            ->whereIn('r.id', UserModel::ROLE_PEGAWAI)
            ->groupBy('r.id, r.name')
            ->orderBy('r.id')
            ->get()->getResultArray() as $r) {
            $id      = (int) $r['id'];
            $hasil[] = [
                'id'         => $id,
                'nama'       => (string) $r['name'],
                'keterangan' => self::KETERANGAN_PERANAN[$id] ?? '',
                'pegawai'    => (int) $r['bil'],
                'menu'       => count(self::tapis(array_merge(array_keys($menu[$id] ?? []), self::dikunci($id)))),
            ];
        }

        return $hasil;
    }

    /** Cari pegawai (nama, ID Pekerja atau e-mel). */
    public function cariPegawai(string $carian, int $had = 20): array
    {
        $carian = trim($carian);

        return $this->db->table('users u')
            ->select('u.id, u.first_name, u.username, u.email_address, u.role, u.status, r.name AS nama_peranan, (o.user_id IS NOT NULL) AS ada_khas')
            ->join('roles r', 'r.id = u.role', 'left')
            ->join('user_menu_overrides o', 'o.user_id = u.id', 'left')
            ->whereIn('u.role', UserModel::ROLE_PEGAWAI)
            ->groupStart()
                ->like('u.first_name', $carian)
                ->orLike('u.username', $carian)
                ->orLike('u.email_address', $carian)
            ->groupEnd()
            ->orderBy('u.status', 'DESC')
            ->orderBy('u.first_name')
            ->get($had)
            ->getResultArray();
    }

    /** @return list<array> pegawai yang mempunyai tetapan khas */
    public function pegawaiTetapanKhas(): array
    {
        return $this->db->table('user_menu_overrides o')
            ->select('u.id, u.first_name, u.username, u.email_address, u.role, u.status, r.name AS nama_peranan, 1 AS ada_khas')
            ->join('users u', 'u.id = o.user_id')
            ->join('roles r', 'r.id = u.role', 'left')
            ->whereIn('u.role', UserModel::ROLE_PEGAWAI)
            ->orderBy('u.first_name')
            ->get()
            ->getResultArray();
    }

    public function cariSatuPegawai(int $id): ?array
    {
        $r = $this->db->table('users u')
            ->select('u.id, u.first_name, u.username, u.email_address, u.role, u.status, r.name AS nama_peranan')
            ->join('roles r', 'r.id = u.role', 'left')
            ->where('u.id', $id)
            ->whereIn('u.role', UserModel::ROLE_PEGAWAI)
            ->get()->getRowArray();

        return $r ?: null;
    }
}
