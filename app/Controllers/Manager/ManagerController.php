<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Models\UserModel;
use CodeIgniter\HTTP\Exceptions\RedirectException;

/**
 * Asas halaman portal pegawai yang memerlukan log masuk.
 */
abstract class ManagerController extends BaseController
{
    /**
     * Akaun pegawai semasa. Jika akaun telah dinyahaktifkan atau bukan lagi pegawai,
     * sesi ditamatkan dan pengguna dibawa ke halaman log masuk.
     */
    protected function pegawai(): array
    {
        $user = model(UserModel::class)->find(session('pegawai.id'));

        if ($user === null || (int) $user['status'] !== UserModel::STATUS_AKTIF || ! in_array((int) $user['role'], UserModel::ROLE_PEGAWAI, true)) {
            session()->remove('pegawai');

            throw new RedirectException(redirect()->route('manager.login')->with('warning', 'Sesi anda telah tamat. Sila log masuk semula.'));
        }

        return session('pegawai');
    }
}
