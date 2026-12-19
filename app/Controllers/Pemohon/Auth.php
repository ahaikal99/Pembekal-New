<?php

namespace App\Controllers\Pemohon;

use App\Controllers\BaseController;
use App\Libraries\LogSistem;
use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Log masuk, pendaftaran dan log keluar pemohon (orang awam).
 */
class Auth extends BaseController
{
    /** Had cubaan log masuk: per (IP + e-mel) dan per IP. */
    private const HAD_LOGIN_AKAUN = 5;
    private const HAD_LOGIN_IP    = 20;

    /** Had pendaftaran akaun baharu per IP dalam sejam. */
    private const HAD_DAFTAR_IP = 5;

    private UserModel $users;

    public function __construct()
    {
        $this->users = model(UserModel::class);
    }

    // ------------------------------------------------------------------
    // Log masuk
    // ------------------------------------------------------------------

    /** Portal pemohon ditutup (Tetapan Sistem)? Pulangkan mesej penutupan, atau null. */
    private static function ditutup(): ?string
    {
        $p = model(TetapanSistemModel::class)->penutupan('public');

        return $p['tutup'] ? $p['mesej'] : null;
    }

    public function login(): string
    {
        return view('auth/login', ['title' => 'Log Masuk', 'ditutup' => self::ditutup()]);
    }

    public function prosesLogin(): RedirectResponse
    {
        $gagal = fn (string $mesej) => redirect()->route('pemohon.login')->withInput()->with('error', $mesej);
        if (($tutup = self::ditutup()) !== null) {
            return $gagal($tutup);
        }

        if (! $this->validate([
            'email'    => ['label' => 'E-mel', 'rules' => 'required|valid_email|max_length[255]'],
            'password' => ['label' => 'Kata laluan', 'rules' => 'required|max_length[255]'],
        ], [
            'email'    => ['required' => 'Sila masukkan e-mel.', 'valid_email' => 'Format e-mel tidak sah.'],
            'password' => ['required' => 'Sila masukkan kata laluan.'],
        ])) {
            return redirect()->route('pemohon.login')->withInput()->with('errors', $this->validator->getErrors());
        }

        $emel = mb_strtolower(trim((string) $this->request->getPost('email')));
        $ip   = $this->request->getIPAddress();

        $throttler = service('throttler');
        if ($throttler->check('login-ip-' . md5($ip), self::HAD_LOGIN_IP, MINUTE) === false
            || $throttler->check('login-akaun-' . md5($ip . '|' . $emel), self::HAD_LOGIN_AKAUN, MINUTE) === false) {
            return $gagal('Terlalu banyak cubaan log masuk. Sila cuba semula selepas seminit.');
        }

        $user = $this->users->cariPemohonIkutEmel($emel);

        // Sentiasa jalankan password_verify supaya masa respons tidak mendedahkan kewujudan akaun
        $hash = $user['password'] ?? '$2y$12$' . str_repeat('x', 53);
        $sah  = password_verify((string) $this->request->getPost('password'), $hash);

        if ($user === null || ! $sah) {
            LogSistem::catat('Log masuk sistem', 'Log Masuk', ['portal' => 'pemohon', 'sebab' => $user === null ? 'Akaun tidak wujud' : 'Kata laluan salah', 'emel' => $emel], (int) ($user['id'] ?? 0), 'failed');

            return $gagal('E-mel atau kata laluan tidak sah.');
        }

        if ((int) $user['status'] !== UserModel::STATUS_AKTIF) {
            LogSistem::catat('Log masuk sistem', 'Log Masuk', ['portal' => 'pemohon', 'sebab' => 'Akaun tidak aktif'], (int) $user['id'], 'failed');

            return $gagal('Akaun anda tidak aktif. Sila hubungi pihak PAIP.');
        }

        $kemaskini = ['last_login' => time(), 'last_activity' => time(), 'online_date' => date('Y-m-d')];
        if (password_needs_rehash($user['password'], PASSWORD_BCRYPT)) {
            $kemaskini['password'] = password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT);
        }
        $this->users->update($user['id'], $kemaskini);

        $this->mulaSesi($user);
        LogSistem::catat('Log masuk sistem', 'Log Masuk', ['portal' => 'pemohon'], (int) $user['id']);

        return redirect()->route('pemohon.dashboard')->with('success', 'Selamat datang, ' . $user['first_name'] . '.');
    }

    // ------------------------------------------------------------------
    // Daftar
    // ------------------------------------------------------------------

    public function daftar(): string
    {
        return view('auth/daftar', ['title' => 'Daftar Akaun', 'ditutup' => self::ditutup()]);
    }

    public function prosesDaftar(): RedirectResponse
    {
        if (($tutup = self::ditutup()) !== null) {
            return redirect()->route('pemohon.daftar')->withInput()->with('error', $tutup);
        }

        // Normalkan input sebelum validasi
        $data = [
            'nama'                => UserModel::normalkanNama((string) $this->request->getPost('nama')),
            'email'               => mb_strtolower(trim((string) $this->request->getPost('email'))),
            'telefon'             => UserModel::normalkanTelefon((string) $this->request->getPost('telefon')),
            'password'            => (string) $this->request->getPost('password'),
            'password_pengesahan' => (string) $this->request->getPost('password_pengesahan'),
        ];

        $peraturan = [
            'nama' => UserModel::peraturanNama(),
            'email' => [
                'rules'  => 'required|valid_email|max_length[255]|is_unique[users.email_address]|is_unique[users.username]',
                'errors' => [
                    'required'    => 'Sila masukkan e-mel.',
                    'valid_email' => 'Format e-mel tidak sah.',
                    'max_length'  => 'E-mel terlalu panjang.',
                    'is_unique'   => 'E-mel ini telah didaftarkan. Sila log masuk atau gunakan e-mel lain.',
                ],
            ],
            'telefon' => UserModel::peraturanTelefon(),
            'password' => UserModel::peraturanKataLaluan(),
            'password_pengesahan' => [
                'rules'  => 'required|matches[password]',
                'errors' => [
                    'required' => 'Sila sahkan kata laluan.',
                    'matches'  => 'Pengesahan kata laluan tidak sepadan.',
                ],
            ],
        ];

        if (! $this->validateData($data, $peraturan)) {
            return redirect()->route('pemohon.daftar')->withInput()->with('errors', $this->validator->getErrors());
        }

        if (service('throttler')->check('daftar-ip-' . md5($this->request->getIPAddress()), self::HAD_DAFTAR_IP, HOUR) === false) {
            return redirect()->route('pemohon.daftar')->withInput()
                ->with('error', 'Terlalu banyak pendaftaran dari rangkaian anda. Sila cuba semula kemudian.');
        }

        $id = $this->users->daftarPemohon($data['nama'], $data['email'], $data['telefon'], $data['password']);
        LogSistem::catat('Daftar Akaun Pemohon', 'Pendaftaran Akaun', ['nama' => $data['nama'], 'emel' => $data['email']], $id);

        return redirect()->route('pemohon.login')
            ->with('success', 'Pendaftaran berjaya. Sila log masuk menggunakan e-mel dan kata laluan anda.');
    }

    // ------------------------------------------------------------------
    // Log keluar
    // ------------------------------------------------------------------

    public function logout(): RedirectResponse
    {
        if (session()->has('pemohon')) {
            LogSistem::catat('Log keluar sistem', 'Log Keluar', ['portal' => 'pemohon'], (int) session('pemohon.id'));
        }
        session()->remove('pemohon');
        session()->regenerate(true);

        return redirect()->route('pemohon.login')->with('success', 'Anda telah log keluar.');
    }

    // ------------------------------------------------------------------

    private function mulaSesi(array $user): void
    {
        // Elak session fixation
        session()->regenerate(true);
        session()->set('pemohon', [
            'id'    => (int) $user['id'],
            'nama'  => $user['first_name'],
            'email' => $user['email_address'],
            'versi' => model(TetapanSistemModel::class)->versiSesi('public'),
        ]);
    }
}
