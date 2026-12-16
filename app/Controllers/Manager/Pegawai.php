<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\MenuPegawaiModel;
use App\Models\PengurusanPegawaiModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menu "Pegawai" (ID 12): urus akaun pegawai portal /manager.
 *
 * Kawalan:
 * - Pegawai tidak boleh menukar peranan, menyahaktif atau set semula kata laluan akaun sendiri
 *   (kata laluan sendiri ditukar di Tetapan).
 * - Hanya Super Admin boleh mencipta / mengubah akaun Super Admin atau memberi peranan Super Admin.
 * - Super Admin aktif terakhir tidak boleh diturunkan peranan atau dinyahaktifkan.
 */
class Pegawai extends ManagerController
{
    public const MENU         = 12;
    private const PER_HALAMAN = 15;
    private const MODUL_LOG   = 'Pegawai';

    protected $helpers = ['borang'];

    private function model(): PengurusanPegawaiModel
    {
        return model(PengurusanPegawaiModel::class);
    }

    private static function superAdmin(array $pegawai): bool
    {
        return (int) $pegawai['role'] === PengurusanPegawaiModel::ROLE_SUPER_ADMIN;
    }

    /** Pilihan peranan yang boleh diberi oleh pegawai semasa. */
    private function pilihanPeranan(array $pegawai): array
    {
        $peranan = array_map(static fn (array $p): string => $p['nama'], $this->model()->peranan());
        if (! self::superAdmin($pegawai)) {
            unset($peranan[PengurusanPegawaiModel::ROLE_SUPER_ADMIN]);
        }

        return $peranan;
    }

    public function index(): string
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $peranan = $this->model()->peranan();
        $carian  = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $role    = (int) $this->request->getGet('peranan');
        $role    = isset($peranan[$role]) ? $role : 0;
        $status  = in_array($this->request->getGet('status'), PengurusanPegawaiModel::STATUS, true) ? (string) $this->request->getGet('status') : 'semua';
        $halaman = max(1, (int) $this->request->getGet('halaman'));

        $hasil      = $this->model()->senarai($carian, $role, $status, self::PER_HALAMAN, $halaman);
        $jumlahMuka = max(1, (int) ceil($hasil['jumlah'] / self::PER_HALAMAN));
        if ($halaman > $jumlahMuka) {
            $halaman = $jumlahMuka;
            $hasil   = $this->model()->senarai($carian, $role, $status, self::PER_HALAMAN, $halaman);
        }

        return view('manager/pegawai/index', [
            'title'          => 'Pegawai',
            'menu'           => 'pegawai',
            'pegawai'        => $pegawai,
            'statistik'      => $this->model()->statistik(),
            'peranan'        => $peranan,
            'senarai'        => $hasil['baris'],
            'jumlah'         => $hasil['jumlah'],
            'carian'         => $carian,
            'tapisPeranan'   => $role,
            'status'         => $status,
            'halaman'        => $halaman,
            'jumlahMuka'     => $jumlahMuka,
            'perHalaman'     => self::PER_HALAMAN,
            'pilihanPeranan' => $this->pilihanPeranan($pegawai),
            'bahagian'       => $this->model()->bahagian(),
            'jawatan'        => $this->model()->jawatan(),
        ]);
    }

    public function lihat(int $id): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $sasaran = $this->model()->cari($id);
        if ($sasaran === null) {
            return redirect()->route('manager.pegawai')->with('warning', 'Pegawai tidak ditemui.');
        }
        $menu    = model(MenuPegawaiModel::class);
        $senarai = url_to('manager.pegawai');
        $rujukan = (string) $this->request->getServer('HTTP_REFERER');

        return view('manager/pegawai/lihat', [
            'title'          => 'Maklumat Pegawai',
            'menu'           => 'pegawai',
            'pegawai'        => $pegawai,
            'sasaran'        => $sasaran,
            'diriSendiri'    => (int) $sasaran['id'] === (int) $pegawai['id'],
            'bolehUrus'      => self::superAdmin($pegawai) || (int) $sasaran['role'] !== PengurusanPegawaiModel::ROLE_SUPER_ADMIN,
            'akses'          => [
                'khas' => $menu->adaTetapanKhas($id),
                'bil'  => count($menu->berkesan((int) $sasaran['role'], $id)),
            ],
            'bolehTetapanMenu' => $menu->boleh(MenuPegawaiModel::TETAPAN_MENU, (int) $pegawai['role'], (int) $pegawai['id']),
            'bolehLog'         => $menu->boleh(\App\Controllers\Manager\LogSistem::MENU, (int) $pegawai['role'], (int) $pegawai['id']),
            'aktiviti'       => $this->model()->aktivitiTerkini($id),
            'pilihanPeranan' => $this->pilihanPeranan($pegawai),
            'bahagian'       => $this->model()->bahagian(),
            'jawatan'        => $this->model()->jawatan(),
            'kembali'        => preg_match('#^' . preg_quote($senarai, '#') . '/?(\?.*)?$#', $rujukan) ? $rujukan : $senarai,
            'buka'           => in_array($this->request->getGet('buka'), ['kemaskini', 'nyahaktif'], true) ? 'dialog-' . $this->request->getGet('buka') : null,
        ]);
    }

    /** Data borang tambah / kemas kini yang telah dinormalkan. */
    private function dataBorang(): array
    {
        $bahagian = (int) $this->request->getPost('bahagian');
        $jawatan  = (int) $this->request->getPost('jawatan');

        return [
            'nama'       => UserModel::normalkanNama((string) $this->request->getPost('nama')),
            'id_pekerja' => trim((string) $this->request->getPost('id_pekerja')),
            'emel'       => mb_strtolower(trim((string) $this->request->getPost('emel'))),
            'telefon'    => UserModel::normalkanTelefon((string) $this->request->getPost('telefon')),
            'peranan'    => (int) $this->request->getPost('peranan'),
            'bahagian'   => $bahagian > 0 ? $bahagian : null,
            'jawatan'    => $jawatan > 0 ? $jawatan : null,
            'gred'       => mb_strtoupper(trim((string) $this->request->getPost('gred'))),
        ];
    }

    /**
     * Validasi borang. Pulangkan senarai ralat (kosong jika sah).
     *
     * @return array<string, string>
     */
    private function sahkan(array $data, array $pegawai, int $kecuali): array
    {
        $telefon = UserModel::peraturanTelefon();
        if (! $this->validateData(array_map(static fn ($v) => (string) $v, $data), [
            'nama'       => UserModel::peraturanNama(),
            'id_pekerja' => ['rules' => 'required|regex_match[/^[A-Za-z0-9._\-]{2,50}$/]', 'errors' => [
                'required'    => 'Sila masukkan ID Pekerja.',
                'regex_match' => 'ID Pekerja hanya boleh mengandungi huruf, nombor, titik, sengkang atau garis bawah (2–50 aksara).',
            ]],
            'emel'    => ['rules' => 'required|valid_email|max_length[255]', 'errors' => ['required' => 'Sila masukkan e-mel.', 'valid_email' => 'Format e-mel tidak sah.', 'max_length' => 'E-mel terlalu panjang.']],
            'telefon' => ['rules' => str_replace('required|', 'permit_empty|', $telefon['rules']), 'errors' => $telefon['errors']],
            'gred'    => ['rules' => 'permit_empty|max_length[10]|regex_match[/^[A-Z0-9 \-\/]+$/]', 'errors' => ['max_length' => 'Gred tidak boleh melebihi 10 aksara.', 'regex_match' => 'Gred hanya boleh mengandungi huruf dan nombor.']],
        ])) {
            return $this->validator->getErrors();
        }

        $ralat = [];
        if (! isset($this->pilihanPeranan($pegawai)[$data['peranan']])) {
            $ralat['peranan'] = $data['peranan'] === PengurusanPegawaiModel::ROLE_SUPER_ADMIN
                ? 'Hanya Super Admin boleh memberi peranan Super Admin.'
                : 'Sila pilih peranan.';
        }
        if ($data['bahagian'] !== null && ! isset($this->model()->bahagian()[$data['bahagian']])) {
            $ralat['bahagian'] = 'Bahagian tidak sah.';
        }
        if ($data['jawatan'] !== null && ! isset($this->model()->jawatan()[$data['jawatan']])) {
            $ralat['jawatan'] = 'Jawatan tidak sah.';
        }
        if ($this->model()->identitiDigunakan($data['id_pekerja'], $kecuali)) {
            $ralat['id_pekerja'] = 'ID Pekerja ini telah digunakan oleh akaun lain.';
        }
        if ($this->model()->identitiDigunakan($data['emel'], $kecuali)) {
            $ralat['emel'] = 'E-mel ini telah digunakan oleh akaun lain.';
        }

        return $ralat;
    }

    public function tambah(): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $data    = $this->dataBorang();
        $gagal   = static fn (array $ralat) => redirect()->route('manager.pegawai')->withInput()->with('errors', $ralat)->with('buka_dialog', 'dialog-tambah');

        $ralat = $this->sahkan($data, $pegawai, 0);
        $kl    = ['password' => (string) $this->request->getPost('password'), 'password_pengesahan' => (string) $this->request->getPost('password_pengesahan')];
        if (! $this->validateData($kl, [
            'password'            => UserModel::peraturanKataLaluanPegawai(),
            'password_pengesahan' => ['rules' => 'required|matches[password]', 'errors' => ['required' => 'Sila sahkan kata laluan.', 'matches' => 'Pengesahan kata laluan tidak sepadan.']],
        ])) {
            $ralat += $this->validator->getErrors();
        }
        if ($ralat !== []) {
            return $gagal($ralat);
        }

        $id = $this->model()->tambah($data, $kl['password']);
        if ($id <= 0) {
            return $gagal(['id_pekerja' => 'Akaun gagal disimpan. Sila cuba lagi.']);
        }
        LogSistem::catat('Tambah Akaun Pegawai', self::MODUL_LOG, ['target_user_id' => $id, 'id_pekerja' => $data['id_pekerja'], 'email' => $data['emel'], 'peranan' => $data['peranan']], (int) $pegawai['id']);

        return redirect()->to(url_to('manager.pegawai.lihat', $id))
            ->with('success', 'Akaun pegawai telah ditambah. Maklumkan ID Pekerja dan kata laluan kepada pegawai secara selamat.');
    }

    public function kemaskini(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $sasaran = $this->model()->cari($id);
        if ($sasaran === null) {
            return redirect()->route('manager.pegawai')->with('warning', 'Pegawai tidak ditemui.');
        }
        $kembali = redirect()->to(url_to('manager.pegawai.lihat', $id));
        $halang  = $this->halangan($pegawai, $sasaran);
        if ($halang !== null) {
            return $kembali->with('error', $halang);
        }

        $data       = $this->dataBorang();
        $diri       = $id === (int) $pegawai['id'];
        $roleAsal   = (int) $sasaran['role'];
        if ($diri) {
            $data['peranan'] = $roleAsal;   // peranan sendiri tidak boleh ditukar
        }
        $ralat = $this->sahkan($data, $pegawai, $id);
        if ($diri) {
            unset($ralat['peranan']);
        }
        if (! isset($ralat['peranan']) && $roleAsal === PengurusanPegawaiModel::ROLE_SUPER_ADMIN && $data['peranan'] !== $roleAsal
            && (int) $sasaran['status'] === UserModel::STATUS_AKTIF && $this->model()->bilSuperAdminAktifLain($id) === 0) {
            $ralat['peranan'] = 'Ini satu-satunya Super Admin aktif. Lantik Super Admin lain dahulu sebelum menukar peranan ini.';
        }
        if ($ralat !== []) {
            return $kembali->withInput()->with('errors', $ralat)->with('buka_dialog', 'dialog-kemaskini');
        }

        $this->model()->kemaskini($id, $data);

        $asal = [
            'nama' => $sasaran['first_name'], 'id_pekerja' => $sasaran['username'], 'emel' => $sasaran['email_address'], 'telefon' => (string) $sasaran['phone'],
            'peranan' => $roleAsal, 'bahagian' => $sasaran['BahagianID'] !== null && $sasaran['BahagianID'] !== '' ? (int) $sasaran['BahagianID'] : null,
            'jawatan' => $sasaran['JawatanID'] !== null ? (int) $sasaran['JawatanID'] : null, 'gred' => (string) $sasaran['GredJawatan'],
        ];
        $berubah = array_keys(array_filter($data, static fn ($v, $k) => $v !== $asal[$k], ARRAY_FILTER_USE_BOTH));
        $butiran = ['target_user_id' => $id, 'medan' => $berubah];
        if (in_array('peranan', $berubah, true)) {
            $butiran['peranan'] = ['sebelum' => $roleAsal, 'selepas' => $data['peranan']];
        }
        LogSistem::catat('Kemas Kini Maklumat Pegawai', self::MODUL_LOG, $butiran, (int) $pegawai['id']);

        if ($diri) {
            session()->set('pegawai.nama', $data['nama']);
            session()->set('pegawai.username', $data['id_pekerja']);
            session()->set('pegawai.email', $data['emel']);
        }

        return $kembali->with('success', 'Maklumat pegawai telah dikemas kini.');
    }

    public function tukarStatus(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $sasaran = $this->model()->cari($id);
        if ($sasaran === null) {
            return redirect()->route('manager.pegawai')->with('warning', 'Pegawai tidak ditemui.');
        }
        $kembali  = redirect()->to(url_to('manager.pegawai.lihat', $id));
        $tindakan = (string) $this->request->getPost('tindakan');
        $aktifNow = (int) $sasaran['status'] === UserModel::STATUS_AKTIF;

        if (! in_array($tindakan, ['nyahaktif', 'aktif'], true)) {
            return $kembali->with('error', 'Tindakan tidak sah.');
        }
        if ($id === (int) $pegawai['id']) {
            return $kembali->with('error', 'Anda tidak boleh menukar status akaun anda sendiri.');
        }
        $halang = $this->halangan($pegawai, $sasaran);
        if ($halang !== null) {
            return $kembali->with('error', $halang);
        }
        if (($tindakan === 'aktif') === $aktifNow) {
            return $kembali->with('info', $aktifNow ? 'Akaun ini sudah aktif.' : 'Akaun ini sudah tidak aktif.');
        }
        if ($tindakan === 'nyahaktif' && (int) $sasaran['role'] === PengurusanPegawaiModel::ROLE_SUPER_ADMIN && $this->model()->bilSuperAdminAktifLain($id) === 0) {
            return $kembali->with('error', 'Ini satu-satunya Super Admin aktif dan tidak boleh dinyahaktifkan.');
        }

        if (! $this->model()->tukarStatus($id, $tindakan === 'aktif')) {
            return $kembali->with('error', 'Status akaun gagal dikemas kini. Sila cuba lagi.');
        }
        LogSistem::catat(
            $tindakan === 'aktif' ? 'Aktifkan Semula Akaun Pegawai' : 'Nyahaktif Akaun Pegawai',
            self::MODUL_LOG,
            ['target_user_id' => $id, 'id_pekerja' => $sasaran['username'], 'oleh' => (string) $pegawai['nama']],
            (int) $pegawai['id']
        );

        return $kembali->with('success', $tindakan === 'aktif'
            ? 'Akaun telah diaktifkan semula. Pegawai boleh log masuk seperti biasa.'
            : 'Akaun telah dinyahaktifkan. Pegawai tidak lagi boleh log masuk dan sesi aktifnya telah ditamatkan.');
    }

    public function setSemulaKataLaluan(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $sasaran = $this->model()->cari($id);
        if ($sasaran === null) {
            return redirect()->route('manager.pegawai')->with('warning', 'Pegawai tidak ditemui.');
        }
        $kembali = redirect()->to(url_to('manager.pegawai.lihat', $id));
        if ($id === (int) $pegawai['id']) {
            return redirect()->route('manager.tetapan')->with('info', 'Tukar kata laluan anda sendiri di halaman Tetapan.');
        }
        $halang = $this->halangan($pegawai, $sasaran);
        if ($halang !== null) {
            return $kembali->with('error', $halang);
        }

        $data = [
            'password'            => (string) $this->request->getPost('password'),
            'password_pengesahan' => (string) $this->request->getPost('password_pengesahan'),
        ];
        if (! $this->validateData($data, [
            'password'            => UserModel::peraturanKataLaluanPegawai(),
            'password_pengesahan' => ['rules' => 'required|matches[password]', 'errors' => ['required' => 'Sila sahkan kata laluan baharu.', 'matches' => 'Pengesahan kata laluan tidak sepadan.']],
        ])) {
            return $kembali->with('errors', $this->validator->getErrors())->with('buka_dialog', 'dialog-kata-laluan');
        }

        model(UserModel::class)->tukarKataLaluanPegawai($id, $data['password']);
        LogSistem::catat('Set Semula Kata Laluan Pegawai', self::MODUL_LOG, ['target_user_id' => $id, 'id_pekerja' => $sasaran['username']], (int) $pegawai['id']);

        return $kembali->with('success', 'Kata laluan pegawai telah ditetapkan semula. Maklumkan kata laluan baharu kepada pegawai secara selamat.');
    }

    /** Pegawai bukan Super Admin tidak boleh mengubah akaun Super Admin. */
    private function halangan(array $pegawai, array $sasaran): ?string
    {
        return ! self::superAdmin($pegawai) && (int) $sasaran['role'] === PengurusanPegawaiModel::ROLE_SUPER_ADMIN
            ? 'Hanya Super Admin boleh mengubah akaun Super Admin.'
            : null;
    }
}
