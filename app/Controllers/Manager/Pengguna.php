<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\PenggunaPemohonModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menu "Pengguna" (ID 11): urus akaun pemohon (role 3).
 */
class Pengguna extends ManagerController
{
    public const MENU         = 11;
    private const PER_HALAMAN = 15;

    protected $helpers = ['borang'];

    private function model(): PenggunaPemohonModel
    {
        return model(PenggunaPemohonModel::class);
    }

    public function index(): string
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $carian  = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $status  = in_array($this->request->getGet('status'), PenggunaPemohonModel::STATUS, true) ? (string) $this->request->getGet('status') : 'semua';
        $halaman = max(1, (int) $this->request->getGet('halaman'));

        $hasil       = $this->model()->senarai($carian, $status, self::PER_HALAMAN, $halaman);
        $jumlahMuka  = max(1, (int) ceil($hasil['jumlah'] / self::PER_HALAMAN));
        if ($halaman > $jumlahMuka) {
            $halaman = $jumlahMuka;
            $hasil   = $this->model()->senarai($carian, $status, self::PER_HALAMAN, $halaman);
        }

        return view('manager/pengguna/index', [
            'title'      => 'Pengguna',
            'menu'       => 'pengguna',
            'pegawai'    => $pegawai,
            'statistik'  => $this->model()->statistik(),
            'pengguna'   => $hasil['baris'],
            'jumlah'     => $hasil['jumlah'],
            'carian'     => $carian,
            'status'     => $status,
            'halaman'    => $halaman,
            'jumlahMuka' => $jumlahMuka,
            'perHalaman' => self::PER_HALAMAN,
        ]);
    }

    /** Tambah akaun pemohon baharu (aktif). */
    public function tambah(): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $data    = [
            'nama'                => UserModel::normalkanNama((string) $this->request->getPost('nama')),
            'emel'                => mb_strtolower(trim((string) $this->request->getPost('emel'))),
            'telefon'             => UserModel::normalkanTelefon((string) $this->request->getPost('telefon')),
            'password'            => (string) $this->request->getPost('password'),
            'password_pengesahan' => (string) $this->request->getPost('password_pengesahan'),
        ];
        $gagal = fn (array $ralat) => redirect()->route('manager.pengguna')->withInput()->with('errors', $ralat)->with('buka_dialog', 'dialog-tambah');

        if (! $this->validateData($data, [
            'nama'                => UserModel::peraturanNama(),
            'emel'                => ['rules' => 'required|valid_email|max_length[255]', 'errors' => ['required' => 'Sila masukkan e-mel.', 'valid_email' => 'Format e-mel tidak sah.', 'max_length' => 'E-mel terlalu panjang.']],
            'telefon'             => UserModel::peraturanTelefon(),
            'password'            => UserModel::peraturanKataLaluan(),
            'password_pengesahan' => ['rules' => 'required|matches[password]', 'errors' => ['required' => 'Sila sahkan kata laluan.', 'matches' => 'Pengesahan kata laluan tidak sepadan.']],
        ])) {
            return $gagal($this->validator->getErrors());
        }
        if ($this->model()->emelDigunakan($data['emel'], 0)) {
            return $gagal(['emel' => 'E-mel ini telah didaftarkan oleh akaun lain.']);
        }

        $id = model(UserModel::class)->daftarPemohon($data['nama'], $data['emel'], $data['telefon'], $data['password']);
        if ($id <= 0) {
            return $gagal(['emel' => 'Akaun gagal disimpan. Sila cuba lagi.']);
        }
        LogSistem::catat('Tambah Akaun Pengguna', 'Pengguna', ['target_user_id' => $id, 'email' => $data['emel']], (int) $pegawai['id']);

        return redirect()->to(url_to('manager.pengguna.lihat', $id))
            ->with('success', 'Akaun pengguna telah ditambah. Maklumkan e-mel dan kata laluan kepada pengguna secara selamat.');
    }

    public function lihat(int $id): string|RedirectResponse
    {
        $pegawai  = $this->wajibMenu(self::MENU);
        $pengguna = $this->model()->cari($id);
        if ($pengguna === null) {
            return redirect()->route('manager.pengguna')->with('warning', 'Pengguna tidak ditemui.');
        }

        return view('manager/pengguna/lihat', [
            'title'    => 'Maklumat Pengguna',
            'menu'     => 'pengguna',
            'pegawai'  => $pegawai,
            'pengguna' => $pengguna,
            'syarikat' => $this->model()->syarikat($id),
            'riwayat'  => $this->model()->statusTerkini($id),
            'kembali'  => $this->urlKembali(),
            // Pintasan dari ikon tindakan di senarai: ?buka=kemaskini|nyahaktif
            'buka'     => in_array($this->request->getGet('buka'), ['kemaskini', 'nyahaktif'], true) ? 'dialog-' . $this->request->getGet('buka') : null,
        ]);
    }

    public function kemaskini(int $id): RedirectResponse
    {
        $pegawai  = $this->wajibMenu(self::MENU);
        $pengguna = $this->model()->cari($id);
        if ($pengguna === null) {
            return redirect()->route('manager.pengguna')->with('warning', 'Pengguna tidak ditemui.');
        }
        $kembali = redirect()->to(url_to('manager.pengguna.lihat', $id));

        $data = [
            'nama'    => UserModel::normalkanNama((string) $this->request->getPost('nama')),
            'emel'    => mb_strtolower(trim((string) $this->request->getPost('emel'))),
            'telefon' => UserModel::normalkanTelefon((string) $this->request->getPost('telefon')),
        ];
        $telefon = UserModel::peraturanTelefon();
        if (! $this->validateData($data, [
            'nama'    => UserModel::peraturanNama(),
            'emel'    => ['rules' => 'required|valid_email|max_length[255]', 'errors' => ['required' => 'Sila masukkan e-mel.', 'valid_email' => 'Format e-mel tidak sah.']],
            'telefon' => ['rules' => str_replace('required|', 'permit_empty|', $telefon['rules']), 'errors' => $telefon['errors']],
        ])) {
            return $kembali->withInput()->with('errors', $this->validator->getErrors())->with('buka_dialog', 'dialog-kemaskini');
        }
        if ($this->model()->emelDigunakan($data['emel'], $id)) {
            return $kembali->withInput()->with('errors', ['emel' => 'E-mel ini telah digunakan oleh akaun lain.'])->with('buka_dialog', 'dialog-kemaskini');
        }

        $this->model()->kemaskini($id, $data['nama'], $data['emel'], $data['telefon']);

        $berubah = array_keys(array_filter([
            'nama'    => $data['nama'] !== $pengguna['first_name'],
            'emel'    => $data['emel'] !== $pengguna['email_address'],
            'telefon' => $data['telefon'] !== (string) $pengguna['phone'],
        ]));
        LogSistem::catat('Kemas Kini Maklumat Pengguna', 'Pengguna', ['target_user_id' => $id, 'medan' => $berubah], (int) $pegawai['id']);

        return $kembali->with('success', 'Maklumat pengguna telah dikemas kini.');
    }

    /**
     * Nyahaktifkan (sebab wajib) atau aktifkan semula akaun pemohon.
     * Akaun tidak aktif tidak boleh log masuk dan sesi aktifnya ditamatkan.
     */
    public function tukarStatus(int $id): RedirectResponse
    {
        $pegawai  = $this->wajibMenu(self::MENU);
        $pengguna = $this->model()->cari($id);
        if ($pengguna === null) {
            return redirect()->route('manager.pengguna')->with('warning', 'Pengguna tidak ditemui.');
        }
        $kembali  = redirect()->to(url_to('manager.pengguna.lihat', $id));
        $tindakan = (string) $this->request->getPost('tindakan');
        $aktifNow = (int) $pengguna['status'] === UserModel::STATUS_AKTIF;

        if (! in_array($tindakan, ['nyahaktif', 'aktif'], true)) {
            return $kembali->with('error', 'Tindakan tidak sah.');
        }
        if (($tindakan === 'aktif') === $aktifNow) {
            return $kembali->with('info', $aktifNow ? 'Akaun ini sudah aktif.' : 'Akaun ini sudah tidak aktif.');
        }

        $sebab = preg_replace('/\s+/u', ' ', trim((string) $this->request->getPost('sebab')));
        if ($tindakan === 'nyahaktif' && ! $this->validateData(['sebab' => $sebab], [
            'sebab' => ['rules' => 'required|min_length[5]|max_length[255]', 'errors' => [
                'required'   => 'Sila nyatakan sebab akaun dinyahaktifkan.',
                'min_length' => 'Sebab terlalu ringkas (sekurang-kurangnya 5 aksara).',
                'max_length' => 'Sebab tidak boleh melebihi 255 aksara.',
            ]],
        ])) {
            return $kembali->withInput()->with('errors', $this->validator->getErrors())->with('buka_dialog', 'dialog-nyahaktif');
        }

        if (! $this->model()->tukarStatus($id, $tindakan === 'aktif')) {
            return $kembali->with('error', 'Status akaun gagal dikemas kini. Sila cuba lagi.');
        }
        LogSistem::catat(
            $tindakan === 'aktif' ? PenggunaPemohonModel::LOG_AKTIF : PenggunaPemohonModel::LOG_NYAHAKTIF,
            'Pengguna',
            ['target_user_id' => $id, 'email' => $pengguna['email_address'], 'sebab' => $tindakan === 'nyahaktif' ? $sebab : '', 'oleh' => (string) $pegawai['nama']],
            (int) $pegawai['id']
        );

        return $kembali->with('success', $tindakan === 'aktif'
            ? 'Akaun telah diaktifkan semula. Pengguna boleh log masuk seperti biasa.'
            : 'Akaun telah dinyahaktifkan. Pengguna tidak lagi boleh log masuk dan sesi aktifnya telah ditamatkan.');
    }

    public function setSemulaKataLaluan(int $id): RedirectResponse
    {
        $pegawai  = $this->wajibMenu(self::MENU);
        $pengguna = $this->model()->cari($id);
        if ($pengguna === null) {
            return redirect()->route('manager.pengguna')->with('warning', 'Pengguna tidak ditemui.');
        }
        $kembali = redirect()->to(url_to('manager.pengguna.lihat', $id));

        $data = [
            'password'            => (string) $this->request->getPost('password'),
            'password_pengesahan' => (string) $this->request->getPost('password_pengesahan'),
        ];
        if (! $this->validateData($data, [
            'password'            => UserModel::peraturanKataLaluan(),
            'password_pengesahan' => ['rules' => 'required|matches[password]', 'errors' => ['required' => 'Sila sahkan kata laluan baharu.', 'matches' => 'Pengesahan kata laluan tidak sepadan.']],
        ])) {
            return $kembali->with('errors', $this->validator->getErrors())->with('buka_dialog', 'dialog-kata-laluan');
        }

        model(UserModel::class)->tukarKataLaluan($id, $data['password']);
        LogSistem::catat('Set Semula Kata Laluan Pengguna', 'Pengguna', ['target_user_id' => $id], (int) $pegawai['id']);

        return $kembali->with('success', 'Kata laluan pengguna telah ditetapkan semula. Maklumkan kata laluan baharu kepada pengguna secara selamat.');
    }

    /** Kembali ke senarai dengan carian/tapisan asal (hanya URL senarai pengguna dalaman, bukan halaman maklumat). */
    private function urlKembali(): string
    {
        $senarai = url_to('manager.pengguna');
        $rujukan = (string) $this->request->getServer('HTTP_REFERER');

        return preg_match('#^' . preg_quote($senarai, '#') . '/?(\?.*)?$#', $rujukan) ? $rujukan : $senarai;
    }
}
