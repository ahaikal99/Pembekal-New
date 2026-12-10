<?php

namespace App\Filters;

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

        if (in_array('tetamu', (array) $arguments, true)) {
            // Halaman log masuk/daftar: pemohon yang sudah log masuk terus ke papan pemuka
            return $logMasuk ? redirect()->route('pemohon.dashboard') : null;
        }

        if (! $logMasuk) {
            return redirect()->route('pemohon.login')->with('warning', 'Sila log masuk untuk meneruskan.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
