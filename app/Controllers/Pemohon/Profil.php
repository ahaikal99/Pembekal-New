<?php

namespace App\Controllers\Pemohon;

use App\Models\MaklumatLatarBelakangModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Profil pemohon: papar maklumat akaun & kemas kini nama / no. telefon.
 */
class Profil extends PemohonController
{
    public function index(): RedirectResponse|string
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        return view('pemohon/profil', [
            'title'           => 'Profil',
            'user'            => $user,
            'jumlahSyarikat'  => count(model(MaklumatLatarBelakangModel::class)->senaraiUntukPengguna((int) $user['id'])),
        ]);
    }

    public function simpan(): RedirectResponse
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        $data = [
            'nama'    => UserModel::normalkanNama((string) $this->request->getPost('nama')),
            'telefon' => UserModel::normalkanTelefon((string) $this->request->getPost('telefon')),
        ];

        if (! $this->validateData($data, [
            'nama'    => UserModel::peraturanNama(),
            'telefon' => UserModel::peraturanTelefon(),
        ])) {
            return redirect()->route('pemohon.profil')->withInput()->with('errors', $this->validator->getErrors());
        }

        model(UserModel::class)->kemaskiniProfil((int) $user['id'], $data['nama'], $data['telefon']);

        // Kemas kini nama dalam sesi (dipaparkan di header)
        session()->set('pemohon', ['nama' => $data['nama']] + session('pemohon'));

        return redirect()->route('pemohon.profil')->with('success', 'Profil berjaya dikemas kini.');
    }
}
