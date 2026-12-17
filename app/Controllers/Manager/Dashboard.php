<?php

namespace App\Controllers\Manager;

use App\Models\NotisModel;
use App\Models\PapanPemukaPegawaiModel;

/**
 * Papan pemuka portal pegawai: ringkasan permohonan, pembekal aktif, aduan & bayaran.
 */
class Dashboard extends ManagerController
{
    public function index(): string
    {
        $pegawai = $this->pegawai();
        $m       = model(PapanPemukaPegawaiModel::class);

        return view('manager/dashboard', [
            'title'      => 'Papan Pemuka',
            'menu'       => 'dashboard',
            'pegawai'    => $pegawai,
            'ringkasan'  => $m->ringkasan(),
            'status'     => $m->kiraanStatus(),
            'bulanan'    => $m->permohonanBulanan(12),
            'kategori'   => $m->aktifIkutKategori(),
            'terkini'    => $m->permohonanTerkini(8),
            'akanTamat'  => $m->akanTamat(30, 5),
            'aduan'      => $m->aduanTerbuka(),
            'bayaran'    => $m->bayaranBulanIni(),
            'notis'      => model(NotisModel::class)->aktif('MANAGER_DASHBOARD'),
        ]);
    }
}
