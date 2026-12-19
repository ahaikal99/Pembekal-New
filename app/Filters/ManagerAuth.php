<?php

namespace App\Filters;

use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Hadkan akses portal pegawai (/manager) kepada pegawai yang telah log masuk.
 * Guna: ['filter' => 'manager'] atau ['filter' => 'manager:tetamu'] untuk halaman log masuk.
 * Sesi pegawai ('pegawai') berasingan daripada sesi pemohon ('pemohon').
 *
 * Tetapan Sistem (menu 21): sesi yang ditamatkan pentadbir dikeluarkan, dan pegawai yang
 * perlu menukar kata laluan hanya boleh membuka halaman Tetapan sehingga ia ditukar.
 */
class ManagerAuth implements FilterInterface
{
    /** Laluan yang dibenarkan semasa kata laluan wajib ditukar. */
    public const LALUAN_TUKAR_KATA_LALUAN = ['manager.tetapan', 'manager.tetapan.katalaluan'];

    public function before(RequestInterface $request, $arguments = null)
    {
        $logMasuk = session()->has('pegawai');

        if (in_array('tetamu', (array) $arguments, true)) {
            return $logMasuk ? redirect()->route('manager.dashboard') : null;
        }

        if (! $logMasuk) {
            return redirect()->route('manager.login')->with('warning', 'Sila log masuk untuk meneruskan.');
        }

        $tetapan = model(TetapanSistemModel::class);
        $versi   = session('pegawai.versi');
        if (! $tetapan->sesiSah('manager', $versi === null ? null : (int) $versi)) {
            session()->remove('pegawai');

            return redirect()->route('manager.login')->with('warning', 'Sesi anda telah ditamatkan oleh pentadbir. Sila log masuk semula.');
        }

        return PemohonAuth::semakKataLaluan('manager', (int) session('pegawai.id'), self::LALUAN_TUKAR_KATA_LALUAN, 'manager.tetapan');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
