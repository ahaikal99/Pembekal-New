<?php

namespace App\Controllers\Pemohon;

use App\Models\MaklumatLatarBelakangModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Halaman permohonan bagi satu syarikat (vid) milik pemohon.
 * Kandungan penuh akan ditambah kemudian.
 */
class Permohonan extends PemohonController
{
    public function index(int $vid): RedirectResponse|string
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        $syarikat = model(MaklumatLatarBelakangModel::class)->milikPengguna($vid, (int) $user['id']);
        if ($syarikat === null) {
            throw PageNotFoundException::forPageNotFound('Permohonan tidak dijumpai.');
        }

        return view('pemohon/permohonan', [
            'title'    => 'Permohonan ' . $syarikat['NoRujukan'],
            'syarikat' => $syarikat,
        ]);
    }
}
