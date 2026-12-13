<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Hadkan akses portal pegawai (/manager) kepada pegawai yang telah log masuk.
 * Guna: ['filter' => 'manager'] atau ['filter' => 'manager:tetamu'] untuk halaman log masuk.
 * Sesi pegawai ('pegawai') berasingan daripada sesi pemohon ('pemohon').
 */
class ManagerAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $logMasuk = session()->has('pegawai');

        if (in_array('tetamu', (array) $arguments, true)) {
            return $logMasuk ? redirect()->route('manager.dashboard') : null;
        }

        if (! $logMasuk) {
            return redirect()->route('manager.login')->with('warning', 'Sila log masuk untuk meneruskan.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
