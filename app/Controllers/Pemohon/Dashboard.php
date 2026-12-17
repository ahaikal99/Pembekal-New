<?php

namespace App\Controllers\Pemohon;

use App\Models\MaklumatLatarBelakangModel;
use App\Models\NotisModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Papan pemuka pemohon selepas log masuk.
 */
class Dashboard extends PemohonController
{
    public function index(): RedirectResponse|string
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        return view('pemohon/dashboard', [
            'title'      => 'Dashboard',
            'user'       => $user,
            'permohonan' => model(MaklumatLatarBelakangModel::class)->senaraiUntukPengguna((int) $user['id']),
            'notis'      => model(NotisModel::class)->aktif('PUBLIC_DASHBOARD'),
        ]);
    }
}
