<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Models\MenuPegawaiModel;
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

        // Peranan mungkin ditukar oleh pentadbir semasa sesi aktif
        if ((int) session('pegawai.role') !== (int) $user['role']) {
            session()->set('pegawai.role', (int) $user['role']);
        }

        return session('pegawai');
    }

    /**
     * Pastikan pegawai mempunyai akses kepada menu (Tetapan Menu). Jika tiada, kembali ke
     * papan pemuka dengan amaran.
     */
    protected function wajibMenu(int $menuId): array
    {
        $pegawai = $this->pegawai();

        if (! model(MenuPegawaiModel::class)->boleh($menuId, (int) $pegawai['role'], (int) $pegawai['id'])) {
            \App\Libraries\LogSistem::catat('Akses Ditolak', 'Kawalan Akses', ['menu' => $menuId, 'uri' => $this->request->getUri()->getPath()], (int) $pegawai['id'], 'failed');

            throw new RedirectException(redirect()->route('manager.dashboard')->with('warning', 'Anda tidak mempunyai akses kepada halaman tersebut.'));
        }

        return $pegawai;
    }
}
