<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Libraries\LogSistem;
use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Log masuk & log keluar portal pegawai (/manager).
 * Pegawai log masuk menggunakan ID Pekerja (users.username) atau e-mel, seperti sistem lama.
 */
class Auth extends BaseController
{
    private const HAD_LOGIN_AKAUN = 5;
    private const HAD_LOGIN_IP    = 20;

    /** Super Admin boleh log masuk walaupun portal pegawai ditutup (elak semua terkunci di luar). */
    public const ROLE_KECUALI_TUTUP = 1;

    public function login(): string
    {
        $p = model(TetapanSistemModel::class)->penutupan('manager');

        return view('manager/auth/login', ['title' => 'Log Masuk Pegawai', 'ditutup' => $p['tutup'] ? $p['mesej'] : null]);
    }

    public function prosesLogin(): RedirectResponse
    {
        $gagal = fn (string $mesej) => redirect()->route('manager.login')->withInput()->with('error', $mesej);

        if (! $this->validate([
            'identiti' => ['rules' => 'required|max_length[255]', 'errors' => ['required' => 'Sila masukkan ID Pekerja atau e-mel.']],
            'password' => ['rules' => 'required|max_length[255]', 'errors' => ['required' => 'Sila masukkan kata laluan.']],
        ])) {
            return redirect()->route('manager.login')->withInput()->with('errors', $this->validator->getErrors());
        }

        $identiti = trim((string) $this->request->getPost('identiti'));
        $ip       = $this->request->getIPAddress();

        $throttler = service('throttler');
        if ($throttler->check('mgr-login-ip-' . md5($ip), self::HAD_LOGIN_IP, MINUTE) === false
            || $throttler->check('mgr-login-akaun-' . md5($ip . '|' . mb_strtolower($identiti)), self::HAD_LOGIN_AKAUN, MINUTE) === false) {
            return $gagal('Terlalu banyak cubaan log masuk. Sila cuba semula selepas seminit.');
        }

        $users = model(UserModel::class);
        $user  = $users->cariPegawai($identiti);

        // Sentiasa jalankan password_verify supaya masa respons tidak mendedahkan kewujudan akaun
        $hash = $user['password'] ?? '$2y$12$' . str_repeat('x', 53);
        $sah  = password_verify((string) $this->request->getPost('password'), $hash);

        if ($user === null || ! $sah) {
            LogSistem::catat('Log masuk sistem', 'Log Masuk', ['portal' => 'pegawai', 'sebab' => $user === null ? 'Akaun tidak wujud' : 'Kata laluan salah']
                // ID tidak dikenali mungkin kata laluan yang tersalah taip: simpan 3 aksara pertama sahaja
                + ($user === null ? ['identiti' => mb_substr($identiti, 0, 3) . '***'] : []), (int) ($user['id'] ?? 0), 'failed');

            return $gagal('ID Pekerja / e-mel atau kata laluan tidak sah.');
        }
        if ((int) $user['status'] !== UserModel::STATUS_AKTIF) {
            LogSistem::catat('Log masuk sistem', 'Log Masuk', ['portal' => 'pegawai', 'sebab' => 'Akaun tidak aktif'], (int) $user['id'], 'failed');

            return $gagal('Akaun anda tidak aktif. Sila hubungi pentadbir sistem.');
        }
        $tetapan = model(TetapanSistemModel::class);
        $tutup   = $tetapan->penutupan('manager');
        if ($tutup['tutup'] && (int) $user['role'] !== self::ROLE_KECUALI_TUTUP) {
            LogSistem::catat('Log masuk sistem', 'Log Masuk', ['portal' => 'pegawai', 'sebab' => 'Portal ditutup'], (int) $user['id'], 'failed');

            return $gagal($tutup['mesej']);
        }

        $kemaskini = ['last_login' => time(), 'last_activity' => time(), 'online_date' => date('Y-m-d')];
        if (password_needs_rehash($user['password'], PASSWORD_BCRYPT)) {
            $kemaskini['password'] = password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT);
        }
        $users->update($user['id'], $kemaskini);

        // Elak session fixation
        session()->regenerate(true);
        session()->set('pegawai', [
            'id'       => (int) $user['id'],
            'nama'     => trim((string) $user['first_name']),
            'username' => (string) $user['username'],
            'email'    => (string) $user['email_address'],
            'role'     => (int) $user['role'],
            'peranan'  => (string) ($user['nama_peranan'] ?? ''),
            'versi'    => $tetapan->versiSesi('manager'),
        ]);

        LogSistem::catat('Log masuk sistem', 'Log Masuk', ['portal' => 'pegawai'], (int) $user['id']);

        return redirect()->route('manager.dashboard')->with('success', 'Selamat datang, ' . trim((string) $user['first_name']) . '.');
    }

    public function logout(): RedirectResponse
    {
        if (session()->has('pegawai')) {
            LogSistem::catat('Log keluar sistem', 'Log Keluar', ['portal' => 'pegawai'], (int) session('pegawai.id'));
        }
        session()->remove('pegawai');
        session()->regenerate(true);

        return redirect()->route('manager.login')->with('success', 'Anda telah log keluar.');
    }
}
