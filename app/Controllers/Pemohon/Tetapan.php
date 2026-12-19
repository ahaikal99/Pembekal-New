<?php

namespace App\Controllers\Pemohon;

use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Tetapan akaun pemohon: tukar kata laluan.
 */
class Tetapan extends PemohonController
{
    /** Had cubaan tukar kata laluan (mengelak tekaan kata laluan semasa). */
    private const HAD_CUBAAN = 5;

    public function index(): RedirectResponse|string
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        return view('pemohon/tetapan', [
            'title'      => 'Tetapan',
            'user'       => $user,
            'wajibTukar' => self::wajibTukar('public', (int) $user['id']),
        ]);
    }

    public function tukarKataLaluan(): RedirectResponse
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        $kembali = static fn () => redirect()->to(url_to('pemohon.tetapan') . '#kata-laluan');

        if (service('throttler')->check('tukar-kl-' . $user['id'], self::HAD_CUBAAN, MINUTE * 5) === false) {
            return $kembali()->with('errors', ['kata_laluan_semasa' => 'Terlalu banyak cubaan. Sila cuba semula selepas 5 minit.']);
        }

        $data = [
            'kata_laluan_semasa' => (string) $this->request->getPost('kata_laluan_semasa'),
            'password'           => (string) $this->request->getPost('password'),
            'password_pengesahan' => (string) $this->request->getPost('password_pengesahan'),
        ];

        if (! $this->validateData($data, [
            'kata_laluan_semasa'  => ['rules' => 'required|max_length[255]', 'errors' => ['required' => 'Sila masukkan kata laluan semasa.']],
            'password'            => UserModel::peraturanKataLaluan(),
            'password_pengesahan' => [
                'rules'  => 'required|matches[password]',
                'errors' => ['required' => 'Sila sahkan kata laluan baharu.', 'matches' => 'Pengesahan kata laluan tidak sepadan.'],
            ],
        ])) {
            return $kembali()->with('errors', $this->validator->getErrors());
        }

        if (! password_verify($data['kata_laluan_semasa'], $user['password'])) {
            return $kembali()->with('errors', ['kata_laluan_semasa' => 'Kata laluan semasa tidak tepat.']);
        }

        if (password_verify($data['password'], $user['password'])) {
            return $kembali()->with('errors', ['password' => 'Kata laluan baharu mestilah berbeza daripada kata laluan semasa.']);
        }

        model(UserModel::class)->tukarKataLaluan((int) $user['id'], $data['password']);

        // Jana semula ID sesi selepas perubahan kelayakan
        session()->regenerate(true);

        return $kembali()->with('success', 'Kata laluan berjaya ditukar.');
    }

    /** Kata laluan wajib ditukar (Tetapan Sistem: paksaan pentadbir / tamat tempoh)? */
    private static function wajibTukar(string $jenis, int $id): bool
    {
        $tetapan = model(TetapanSistemModel::class);
        $users   = model(UserModel::class);

        return $tetapan->adaSyaratKataLaluan($jenis) && $users->adaLajurMasaTukar()
            && $tetapan->perluTukarKataLaluan($jenis, $users->masaTukarKataLaluan($id));
    }
}
