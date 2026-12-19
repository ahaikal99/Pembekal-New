<?php

namespace App\Controllers\Pemohon;

use App\Libraries\LogSistem;
use App\Models\PermohonanModel;
use App\Models\SyarikatModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Cetak sijil akuan pendaftaran oleh pemilik syarikat (templat sama seperti portal pegawai).
 */
class Sijil extends PemohonController
{
    public function cetak(int $vid): RedirectResponse|string
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }
        if (model(PermohonanModel::class)->milik($vid, (int) $user['id']) === null) {
            throw PageNotFoundException::forPageNotFound('Sijil tidak dijumpai.');
        }

        $model    = model(SyarikatModel::class);
        $syarikat = $model->cari((string) $vid);
        if ($syarikat === null || ! SyarikatModel::sijilSah($syarikat)) {
            return redirect()->route('pemohon.dashboard')->with('warning', 'Sijil hanya boleh dicetak bagi pendaftaran yang masih aktif.');
        }
        LogSistem::catat('Cetak Sijil', 'Portal Pemohon', ['NoSijil' => $syarikat['NoSijil'], 'vid' => $vid], (int) $user['id']);

        return view('manager/syarikat/cetak_sijil', $model->dataSijil($syarikat));
    }
}
