<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Hadkan akses kepada pemohon yang telah log masuk.
 * Guna: ['filter' => 'pemohon'] atau ['filter' => 'pemohon:tetamu'] untuk halaman log masuk/daftar.
 */
class PemohonAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $logMasuk = session()->has('pemohon');

        // Akaun dinyahaktifkan / dipadam semasa sesi aktif: tamatkan sesi serta-merta
        if ($logMasuk && ! $this->akaunSah((int) session('pemohon.id'))) {
            session()->remove('pemohon');

            return in_array('tetamu', (array) $arguments, true)
                ? null
                : redirect()->route('pemohon.login')->with('warning', 'Akaun anda tidak aktif. Sila hubungi pihak PAIP.');
        }

        if (in_array('tetamu', (array) $arguments, true)) {
            // Halaman log masuk/daftar: pemohon yang sudah log masuk terus ke papan pemuka
            return $logMasuk ? redirect()->route('pemohon.dashboard') : null;
        }

        if (! $logMasuk) {
            return redirect()->route('pemohon.login')->with('warning', 'Sila log masuk untuk meneruskan.');
        }

        return null;
    }

    private function akaunSah(int $id): bool
    {
        $user = model(UserModel::class)->select('status, role')->find($id);

        return $user !== null && (int) $user['status'] === UserModel::STATUS_AKTIF && (int) $user['role'] === UserModel::ROLE_PEMOHON;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
