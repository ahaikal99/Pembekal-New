<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Jadual `users` sedia ada (dikongsi dengan sistem lama).
 *
 * Nota keselamatan: column `password_text` TIDAK boleh ditulis oleh sistem ini.
 */
class UserModel extends Model
{
    /** Role "Pengguna" (orang awam / pemohon) dalam jadual `roles`. */
    public const ROLE_PEMOHON = 3;

    public const STATUS_AKTIF = 1;

    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false; // jadual menggunakan timestamp unix sendiri

    protected $allowedFields = [
        'first_name', 'last_name', 'username', 'email_address', 'pending_email_address', 'phone',
        'password', 'timezone', 'language', 'role', 'online_date', 'status', 'is_verified',
        'oauth_identifier', 'registered_month_year', 'registered_at', 'registration_source',
        'last_login', 'last_activity', 'updated_at', 'password_changed_at',
    ];

    /** @var bool|null cache: lajur users.password_changed_at wujud (db_change.txt [10]) */
    private static ?bool $adaMasaTukar = null;

    /** Lajur users.password_changed_at wujud? Kod berfungsi sebelum dan selepas db_change [10]. */
    public function adaLajurMasaTukar(): bool
    {
        try {
            return self::$adaMasaTukar ??= $this->db->fieldExists('password_changed_at', 'users');
        } catch (\Throwable) {
            return self::$adaMasaTukar = false;
        }
    }

    /** Tambah masa tukar kata laluan (unix) pada data kemas kini, jika lajurnya wujud. */
    public function denganMasaTukar(array $data, ?int $masa = null): array
    {
        return $this->adaLajurMasaTukar() ? $data + ['password_changed_at' => $masa ?? time()] : $data;
    }

    /** users.password_changed_at (0 jika tiada / lajur belum wujud). */
    public function masaTukarKataLaluan(int $id): int
    {
        if (! $this->adaLajurMasaTukar()) {
            return 0;
        }
        $r = $this->db->table('users')->select('password_changed_at')->where('id', $id)->get()->getRowArray();

        return (int) ($r['password_changed_at'] ?? 0);
    }

    /** Peraturan validasi nama penuh. */
    public static function peraturanNama(): array
    {
        return [
            'rules'  => 'required|min_length[3]|max_length[150]|regex_match[/^[\p{L}\s\'\.\-@\/]+$/u]',
            'errors' => [
                'required'    => 'Sila masukkan nama penuh.',
                'min_length'  => 'Nama penuh terlalu pendek.',
                'max_length'  => 'Nama penuh tidak boleh melebihi 150 aksara.',
                'regex_match' => 'Nama penuh hanya boleh mengandungi huruf dan simbol \' . - @ /',
            ],
        ];
    }

    /** Peraturan validasi no. telefon (selepas dinormalkan). */
    public static function peraturanTelefon(): array
    {
        return [
            'rules'  => 'required|regex_match[/^(01[0-9]{8,9}|0[2-9][0-9]{7,8})$/]',
            'errors' => [
                'required'    => 'Sila masukkan no. telefon.',
                'regex_match' => 'No. telefon tidak sah. Contoh: 0123456789',
            ],
        ];
    }

    /** Peraturan kekuatan kata laluan baharu. */
    public static function peraturanKataLaluan(): array
    {
        return [
            'rules'  => 'required|min_length[8]|max_length[72]|regex_match[/[A-Z]/]|regex_match[/[a-z]/]|regex_match[/[0-9]/]',
            'errors' => [
                'required'    => 'Sila masukkan kata laluan.',
                'min_length'  => 'Kata laluan mestilah sekurang-kurangnya 8 aksara.',
                'max_length'  => 'Kata laluan tidak boleh melebihi 72 aksara.',
                'regex_match' => 'Kata laluan mesti mengandungi huruf besar, huruf kecil dan nombor.',
            ],
        ];
    }

    /** Peraturan kata laluan pegawai: seperti pemohon, ditambah sekurang-kurangnya satu simbol (sistem lama). */
    public static function peraturanKataLaluanPegawai(): array
    {
        return [
            'rules'  => 'required|min_length[8]|max_length[72]|regex_match[/[A-Z]/]|regex_match[/[a-z]/]|regex_match[/[0-9]/]|regex_match[/[^A-Za-z0-9]/]',
            'errors' => [
                'required'    => 'Sila masukkan kata laluan baharu.',
                'min_length'  => 'Kata laluan mestilah sekurang-kurangnya 8 aksara.',
                'max_length'  => 'Kata laluan tidak boleh melebihi 72 aksara.',
                'regex_match' => 'Kata laluan mesti mengandungi huruf besar, huruf kecil, nombor dan simbol.',
            ],
        ];
    }

    /** Buang ruang, sengkang dan kod negara (+60 / 60) daripada no. telefon. */
    public static function normalkanTelefon(string $telefon): string
    {
        $digit = preg_replace('/\D+/', '', $telefon);

        return str_starts_with($digit, '60') ? substr($digit, 1) : $digit;
    }

    /** Normalkan nama: buang ruang berlebihan. */
    public static function normalkanNama(string $nama): string
    {
        return preg_replace('/\s+/u', ' ', trim($nama));
    }

    /**
     * Cari akaun pemohon (role Pengguna) berdasarkan e-mel.
     */
    public function cariPemohonIkutEmel(string $emel): ?array
    {
        return $this->where('email_address', $emel)
            ->where('role', self::ROLE_PEMOHON)
            ->first();
    }

    /**
     * Peranan pegawai yang boleh log masuk ke portal pegawai (/manager):
     * 1 Super Admin, 2 Agent, 4 Kaunter, 5 Penyemak, 6 Pelulus, 7 Ketua Bahagian, 8 Pengurus Kanan.
     */
    public const ROLE_PEGAWAI = [1, 2, 4, 5, 6, 7, 8];

    /**
     * Cari akaun pegawai berdasarkan ID Pekerja (username) atau e-mel (seperti sistem lama).
     * Nama peranan (roles.name) disertakan sebagai `nama_peranan`.
     */
    public function cariPegawai(string $identiti): ?array
    {
        $r = $this->db->table('users u')
            ->select('u.*, r.name AS nama_peranan')
            ->join('roles r', 'r.id = u.role', 'left')
            ->whereIn('u.role', self::ROLE_PEGAWAI)
            ->groupStart()
                ->where('u.username', $identiti)
                ->orWhere('u.email_address', $identiti)
            ->groupEnd()
            ->orderBy('u.status', 'DESC')
            ->get(1)
            ->getRowArray();

        return $r ?: null;
    }

    /**
     * Daftar akaun pemohon baharu. Kata laluan di-hash menggunakan bcrypt
     * (serasi dengan hash `$2y$` sedia ada dalam jadual).
     */
    public function daftarPemohon(string $nama, string $emel, string $telefon, string $kataLaluan): int
    {
        $sekarang = time();

        return (int) $this->insert($this->denganMasaTukar([
            'first_name'            => $nama,
            'last_name'             => null,
            'username'              => $emel,
            'email_address'         => $emel,
            'pending_email_address' => '',
            'phone'                 => $telefon,
            'password'              => password_hash($kataLaluan, PASSWORD_BCRYPT),
            'timezone'              => 'Asia/Kuala_Lumpur',
            'language'              => 'malay',
            'role'                  => self::ROLE_PEMOHON,
            'online_date'           => date('Y-m-d', $sekarang),
            'status'                => self::STATUS_AKTIF,
            'is_verified'           => 0,
            'oauth_identifier'      => '',
            'registered_month_year' => date('m-Y', $sekarang),
            'registered_at'         => $sekarang,
            'registration_source'   => 1,
        ], $sekarang), true);
    }

    /** Kemas kini nama & no. telefon pemohon. */
    public function kemaskiniProfil(int $id, string $nama, string $telefon): bool
    {
        return $this->update($id, ['first_name' => $nama, 'phone' => $telefon, 'updated_at' => time()]);
    }

    /**
     * Tukar kata laluan (bcrypt). Column `password_text` sengaja TIDAK disentuh.
     */
    public function tukarKataLaluan(int $id, string $kataLaluanBaru): bool
    {
        return $this->update($id, $this->denganMasaTukar(['password' => password_hash($kataLaluanBaru, PASSWORD_BCRYPT), 'updated_at' => time()]));
    }

    /**
     * Tukar kata laluan pegawai. Lajur lama `password_text` (kata laluan teks biasa daripada
     * sistem terdahulu) dikosongkan supaya kata laluan tidak kekal terdedah.
     */
    public function tukarKataLaluanPegawai(int $id, string $kataLaluanBaru): bool
    {
        return $this->db->table('users')->where('id', $id)->update($this->denganMasaTukar([
            'password'      => password_hash($kataLaluanBaru, PASSWORD_BCRYPT),
            'password_text' => null,
            'updated_at'    => time(),
        ]));
    }

    /** Maklumat penuh pegawai untuk halaman profil (peranan, bahagian, jawatan). */
    public function maklumatPegawai(int $id): ?array
    {
        $r = $this->db->table('users u')
            ->select('u.id, u.first_name, u.username, u.email_address, u.phone, u.role, u.status, u.GredJawatan,
                      u.last_login, u.registered_at, u.updated_at, r.name AS nama_peranan,
                      b.Label AS nama_bahagian, j.Label AS nama_jawatan')
            ->join('roles r', 'r.id = u.role', 'left')
            ->join('bahagian b', 'b.BahagianID = u.BahagianID', 'left')
            ->join('jawatan j', 'j.JenisPegawaiID = u.JawatanID', 'left')
            ->where('u.id', $id)
            ->get()
            ->getRowArray();

        return $r ?: null;
    }
}
