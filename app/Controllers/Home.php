<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

class Home extends BaseController
{
    /**
     * Landing page utama: pilihan Portal Pemohon (public) atau Portal Pegawai (manager).
     */
    public function index(): string
    {
        return view('landing/index', [
            'title' => 'Sistem Pendaftaran Pembekal',
        ]);
    }

    /**
     * Halaman sementara untuk portal yang belum dibangunkan.
     */
    public function akanDatang(string $portal): string
    {
        $portals = [
            'manager' => 'Portal Pegawai',
        ];

        if (! isset($portals[$portal])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('landing/akan_datang', [
            'title'  => $portals[$portal],
            'portal' => $portals[$portal],
        ]);
    }
}
