<?php

namespace App\Controllers\Manager;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Profil pegawai: paparan maklumat akaun & penempatan, kemas kini no. telefon.
 * Nama, ID Pekerja dan e-mel (identiti log masuk) tidak boleh diubah sendiri.
 */
class Profil extends ManagerController
{
    protected $helpers = ['borang'];

    public function index(): string
    {
        $pegawai = $this->pegawai();

        return view('manager/profil', [
            'title'   => 'Profil',
            'menu'    => 'profil',
            'pegawai' => $pegawai,
            'akaun'   => model(UserModel::class)->maklumatPegawai((int) $pegawai['id']),
        ]);
    }

    public function simpan(): RedirectResponse
    {
        $pegawai = $this->pegawai();
        $telefon = UserModel::normalkanTelefon((string) $this->request->getPost('telefon'));

        if (! $this->validateData(['telefon' => $telefon], ['telefon' => UserModel::peraturanTelefon()])) {
            return redirect()->route('manager.profil')->withInput()->with('errors', $this->validator->getErrors());
        }

        model(UserModel::class)->update((int) $pegawai['id'], ['phone' => $telefon, 'updated_at' => time()]);

        return redirect()->route('manager.profil')->with('success', 'No. telefon telah dikemas kini.');
    }
}
