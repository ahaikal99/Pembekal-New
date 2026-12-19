<?php

namespace App\Controllers\Manager;

use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Tetapan akaun pegawai: tukar kata laluan.
 */
class Tetapan extends ManagerController
{
    private const HAD_CUBAAN = 5; // per 5 minit

    protected $helpers = ['borang'];

    public function index(): string
    {
        $pegawai = $this->pegawai();

        return view('manager/tetapan', [
            'title'   => 'Tetapan',
            'menu'    => 'tetapan',
            'pegawai' => $pegawai,
            'akaun'   => model(UserModel::class)->maklumatPegawai((int) $pegawai['id']),
            'wajibTukar' => self::wajibTukar('manager', (int) $pegawai['id']),
        ]);
    }

    public function tukarKataLaluan(): RedirectResponse
    {
        $pegawai = $this->pegawai();
        $users   = model(UserModel::class);
        $user    = $users->find((int) $pegawai['id']);
        $kembali = static fn (array $ralat) => redirect()->route('manager.tetapan')->with('errors', $ralat);

        if (service('throttler')->check('mgr-tukar-kl-' . $user['id'], self::HAD_CUBAAN, MINUTE * 5) === false) {
            return $kembali(['kata_laluan_semasa' => 'Terlalu banyak cubaan. Sila cuba semula selepas 5 minit.']);
        }

        $data = [
            'kata_laluan_semasa'  => (string) $this->request->getPost('kata_laluan_semasa'),
            'password'            => (string) $this->request->getPost('password'),
            'password_pengesahan' => (string) $this->request->getPost('password_pengesahan'),
        ];
        if (! $this->validateData($data, [
            'kata_laluan_semasa'  => ['rules' => 'required|max_length[255]', 'errors' => ['required' => 'Sila masukkan kata laluan semasa.']],
            'password'            => UserModel::peraturanKataLaluanPegawai(),
            'password_pengesahan' => ['rules' => 'required|matches[password]', 'errors' => ['required' => 'Sila sahkan kata laluan baharu.', 'matches' => 'Pengesahan kata laluan tidak sepadan.']],
        ])) {
            return $kembali($this->validator->getErrors());
        }

        if (! password_verify($data['kata_laluan_semasa'], (string) $user['password'])) {
            return $kembali(['kata_laluan_semasa' => 'Kata laluan semasa tidak tepat.']);
        }
        if (password_verify($data['password'], (string) $user['password'])) {
            return $kembali(['password' => 'Kata laluan baharu mestilah berbeza daripada kata laluan semasa.']);
        }

        $users->tukarKataLaluanPegawai((int) $user['id'], $data['password']);
        session()->regenerate(true);

        return redirect()->route('manager.tetapan')->with('success', 'Kata laluan telah ditukar. Gunakan kata laluan baharu untuk log masuk seterusnya.');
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
