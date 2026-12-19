<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\MenuPegawaiModel;
use App\Models\OneOffModel;
use App\Models\PengurusanPegawaiModel;
use App\Models\RujukanModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Modul One-Off, dua menu (sama seperti sistem lama Pembekal-main, controller Oneoff):
 *  - ID 10 "Permohonan One-Off": tambah, kemas kini (semasa menunggu) & lihat permohonan
 *  - ID 24 "Kelulusan One-Off" : luluskan / tolak permohonan yang menunggu
 */
class OneOff extends ManagerController
{
    public const MENU_PERMOHONAN = 10;
    public const MENU_KELULUSAN  = 24;
    private const PER_HALAMAN    = 15;
    private const MODUL_LOG      = 'One-Off';

    protected $helpers = ['borang'];

    private function model(): OneOffModel
    {
        return model(OneOffModel::class);
    }

    private function boleh(array $pegawai, int $menuId): bool
    {
        return model(MenuPegawaiModel::class)->boleh($menuId, (int) $pegawai['role'], (int) $pegawai['id']);
    }

    private function cari(int $id, string $kembali = 'manager.oneoff'): array
    {
        return $this->model()->cari($id)
            ?? throw new RedirectException(redirect()->route($kembali)->with('warning', 'Permohonan One-Off tidak ditemui.'));
    }

    /** @return array<int, string> */
    private function bahagian(): array
    {
        return model(PengurusanPegawaiModel::class)->bahagian();
    }

    /** @return array<string, string> */
    private function bank(): array
    {
        return model(RujukanModel::class)->bank();
    }

    /* ------------------------------------------------------------------
     * Senarai
     * ------------------------------------------------------------------ */

    public function index(): string
    {
        return $this->senarai($this->wajibMenu(self::MENU_PERMOHONAN), false);
    }

    public function kelulusan(): string
    {
        return $this->senarai($this->wajibMenu(self::MENU_KELULUSAN), true);
    }

    private function senarai(array $pegawai, bool $kelulusan): string
    {
        $carian = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        // Kelulusan: lalai papar permohonan yang menunggu; "semua" = tanpa tapisan
        $status = $this->request->getGet('status') ?? ($kelulusan ? OneOffModel::MENUNGGU : '');
        $status = isset(OneOffModel::STATUS[$status]) ? (string) $status : '';
        $bahagianSemua = $this->bahagian();
        $bahagian      = (int) $this->request->getGet('bahagian');
        $bahagian      = isset($bahagianSemua[$bahagian]) ? $bahagian : 0;
        $halaman       = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senarai($carian, $status, $bahagian, $halaman, self::PER_HALAMAN);
        $jumlahMuka = max(1, (int) ceil($jumlah / self::PER_HALAMAN));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senarai($carian, $status, $bahagian, $halaman, self::PER_HALAMAN);
        }

        return view('manager/oneoff/index', [
            'title'        => $kelulusan ? 'Kelulusan One-Off' : 'Permohonan One-Off',
            'menu'         => $kelulusan ? 'oneoff-kelulusan' : 'oneoff',
            'pegawai'      => $pegawai,
            'kelulusan'    => $kelulusan,
            'bolehTambah'  => $this->boleh($pegawai, self::MENU_PERMOHONAN),
            'statistik'    => $this->model()->statistik(),
            'senarai'      => $senarai,
            'jumlah'       => $jumlah,
            'halaman'      => $halaman,
            'jumlahMuka'   => $jumlahMuka,
            'perHalaman'   => self::PER_HALAMAN,
            'carian'       => $carian,
            'status'       => $status,
            'bahagian'     => $bahagian,
            'pilihanBahagian' => $bahagianSemua,
        ]);
    }

    /* ------------------------------------------------------------------
     * Lihat & keputusan
     * ------------------------------------------------------------------ */

    public function lihat(int $id): string|RedirectResponse
    {
        $pegawai      = $this->pegawai();
        $bolehMohon   = $this->boleh($pegawai, self::MENU_PERMOHONAN);
        $bolehLulus   = $this->boleh($pegawai, self::MENU_KELULUSAN);
        if (! $bolehMohon && ! $bolehLulus) {
            return redirect()->route('manager.dashboard')->with('warning', 'Anda tidak mempunyai akses kepada halaman tersebut.');
        }
        $kelulusan = $bolehLulus && ($this->request->getGet('dari') === 'kelulusan' || ! $bolehMohon);
        $laluan    = $kelulusan ? 'manager.oneoff.kelulusan' : 'manager.oneoff';
        $rekod     = $this->cari($id, $laluan);
        $menunggu  = trim((string) $rekod['Status']) === OneOffModel::MENUNGGU;

        $senarai = url_to($laluan);
        $rujukan = (string) $this->request->getServer('HTTP_REFERER');

        return view('manager/oneoff/lihat', [
            'title'      => 'Permohonan One-Off',
            'menu'       => $kelulusan ? 'oneoff-kelulusan' : 'oneoff',
            'pegawai'    => $pegawai,
            'rekod'      => $rekod,
            'kelulusan'  => $kelulusan,
            'bolehPutus' => $bolehLulus && $menunggu,
            'bolehUbah'  => $bolehMohon && $menunggu,
            'kembali'    => preg_match('#^' . preg_quote($senarai, '#') . '/?(\?.*)?$#', $rujukan) ? $rujukan : $senarai,
        ]);
    }

    public function putuskan(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU_KELULUSAN);
        $rekod   = $this->cari($id, 'manager.oneoff.kelulusan');
        $kembali = redirect()->to(url_to('manager.oneoff.lihat', $id) . '?dari=kelulusan');

        $keputusan = (string) $this->request->getPost('keputusan');
        $catatan   = trim(str_replace("\r\n", "\n", (string) $this->request->getPost('catatan')));
        $ralat     = [];
        if (! in_array($keputusan, [OneOffModel::LULUS, OneOffModel::TOLAK], true)) {
            $ralat['keputusan'] = 'Sila pilih keputusan Lulus atau Tolak.';
        }
        if ($keputusan === OneOffModel::TOLAK && $catatan === '') {
            $ralat['catatan'] = 'Sila nyatakan sebab permohonan ditolak.';
        }
        if (mb_strlen($catatan) > 2000) {
            $ralat['catatan'] = 'Ulasan tidak boleh melebihi 2,000 aksara.';
        }
        if ($ralat !== []) {
            return $kembali->withInput()->with('errors', $ralat);
        }

        if (! $this->model()->putuskan($id, $keputusan, $catatan, (string) $pegawai['username'])) {
            return $kembali->with('error', 'Keputusan gagal disimpan. Permohonan ini mungkin telah diputuskan oleh pegawai lain.');
        }
        LogSistem::catat($keputusan === OneOffModel::LULUS ? 'Luluskan Permohonan One-Off' : 'Tolak Permohonan One-Off', self::MODUL_LOG, [
            'pooid' => $id, 'syarikat' => $rekod['SyarikatIndividu'], 'no_pendaftaran' => $rekod['NoPendaftaran'], 'catatan' => $catatan,
        ], (int) $pegawai['id']);

        return redirect()->route('manager.oneoff.kelulusan')->with('success', 'Permohonan ' . $rekod['SyarikatIndividu'] . ' telah ' . ($keputusan === OneOffModel::LULUS ? 'diluluskan.' : 'ditolak.'));
    }

    /* ------------------------------------------------------------------
     * Tambah & kemas kini
     * ------------------------------------------------------------------ */

    public function baru(): string
    {
        return $this->borang($this->wajibMenu(self::MENU_PERMOHONAN), null);
    }

    public function ubah(int $id): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU_PERMOHONAN);
        $rekod   = $this->cari($id);
        if (trim((string) $rekod['Status']) !== OneOffModel::MENUNGGU) {
            return redirect()->to(url_to('manager.oneoff.lihat', $id))->with('warning', 'Permohonan yang telah diputuskan tidak boleh dikemas kini.');
        }

        return $this->borang($pegawai, $rekod);
    }

    private function borang(array $pegawai, ?array $rekod): string
    {
        return view('manager/oneoff/borang', [
            'title'    => $rekod === null ? 'Tambah Permohonan One-Off' : 'Kemas Kini Permohonan One-Off',
            'menu'     => 'oneoff',
            'pegawai'  => $pegawai,
            'rekod'    => $rekod,
            'bahagian' => $this->bahagian(),
            'bank'     => $this->bank(),
        ]);
    }

    public function simpan(?int $id = null): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU_PERMOHONAN);
        $asal    = $id === null ? null : $this->cari($id);
        if ($asal !== null && trim((string) $asal['Status']) !== OneOffModel::MENUNGGU) {
            return redirect()->to(url_to('manager.oneoff.lihat', $id))->with('warning', 'Permohonan yang telah diputuskan tidak boleh dikemas kini.');
        }

        $teks  = fn (string $k): string => trim(str_replace("\r\n", "\n", (string) $this->request->getPost($k)));
        $besar = static fn (string $s): string => mb_strtoupper((string) preg_replace('/[ \t]+/u', ' ', $s));
        $d     = [
            'bahagian'       => (int) $this->request->getPost('bahagian'),
            'nama'           => $besar($teks('nama')),
            'no_pendaftaran' => (string) preg_replace('/\s+/u', '', $besar($teks('no_pendaftaran'))),
            'tujuan'         => $besar($teks('tujuan')),
            'telefon'        => UserModel::normalkanTelefon($teks('telefon')),
            'emel'           => mb_strtolower($teks('emel')),
            'alamat'         => $besar($teks('alamat')),
            'bank'           => (int) $this->request->getPost('bank'),
            'no_akaun'       => (string) preg_replace('/[\s\-]+/', '', $teks('no_akaun')),
        ];

        $ralat = [];
        if (! $this->validateData(array_map('strval', $d), [
            'nama'           => ['rules' => 'required|max_length[255]', 'errors' => ['required' => 'Sila masukkan nama syarikat / individu.', 'max_length' => 'Nama tidak boleh melebihi 255 aksara.']],
            'no_pendaftaran' => ['rules' => 'required|max_length[50]|regex_match[/^[A-Z0-9][A-Z0-9\-\/().]*$/]', 'errors' => [
                'required'    => 'Sila masukkan no. pendaftaran (MyKad / ROC / ROB).',
                'max_length'  => 'No. pendaftaran tidak boleh melebihi 50 aksara.',
                'regex_match' => 'No. pendaftaran hanya boleh mengandungi huruf, nombor dan simbol - / ( ) .',
            ]],
            'tujuan'   => ['rules' => 'required|max_length[2000]', 'errors' => ['required' => 'Sila nyatakan sebab / tujuan pendaftaran.', 'max_length' => 'Sebab / tujuan tidak boleh melebihi 2,000 aksara.']],
            'telefon'  => UserModel::peraturanTelefon(),
            'emel'     => ['rules' => 'required|valid_email|max_length[50]', 'errors' => ['required' => 'Sila masukkan e-mel.', 'valid_email' => 'Format e-mel tidak sah.', 'max_length' => 'E-mel tidak boleh melebihi 50 aksara.']],
            'alamat'   => ['rules' => 'required|max_length[1000]', 'errors' => ['required' => 'Sila masukkan alamat.', 'max_length' => 'Alamat tidak boleh melebihi 1,000 aksara.']],
            'no_akaun' => ['rules' => 'required|regex_match[/^[0-9]{5,20}$/]', 'errors' => ['required' => 'Sila masukkan no. akaun bank.', 'regex_match' => 'No. akaun bank mesti 5 hingga 20 digit nombor.']],
        ])) {
            $ralat = $this->validator->getErrors();
        }
        if (! isset($this->bahagian()[$d['bahagian']])) {
            $ralat['bahagian'] = 'Sila pilih bahagian.';
        }
        if (! isset($this->bank()[(string) $d['bank']])) {
            $ralat['bank'] = 'Sila pilih bank.';
        }
        if (! isset($ralat['no_pendaftaran']) && $this->model()->adaMenunggu($d['no_pendaftaran'], (int) $id)) {
            $ralat['no_pendaftaran'] = 'Terdapat permohonan One-Off lain bagi no. pendaftaran ini yang masih menunggu kelulusan.';
        }

        $halamanBorang = $id === null ? url_to('manager.oneoff.baru') : url_to('manager.oneoff.ubah', $id);
        if ($ralat !== []) {
            return redirect()->to($halamanBorang)->withInput()->with('errors', $ralat);
        }

        if ($id === null) {
            $id = $this->model()->tambah($d, (string) $pegawai['username']);
            if ($id <= 0) {
                return redirect()->to($halamanBorang)->withInput()->with('error', 'Permohonan gagal disimpan. Sila cuba lagi.');
            }
            LogSistem::catat('Tambah Permohonan One-Off', self::MODUL_LOG, ['pooid' => $id, 'syarikat' => $d['nama'], 'no_pendaftaran' => $d['no_pendaftaran']], (int) $pegawai['id']);

            return redirect()->to(url_to('manager.oneoff.lihat', $id))->with('success', 'Permohonan One-Off telah disimpan dan menunggu kelulusan.');
        }

        if (! $this->model()->kemaskini($id, $d)) {
            return redirect()->to(url_to('manager.oneoff.lihat', $id))->with('error', 'Permohonan gagal dikemas kini. Ia mungkin telah diputuskan oleh pegawai lain.');
        }
        $lajurAsal = ['bahagian' => (int) $asal['Bahagian'], 'nama' => $asal['SyarikatIndividu'], 'no_pendaftaran' => $asal['NoPendaftaran'], 'tujuan' => $asal['SebabPendaftaran'],
            'telefon' => $asal['NoTel'], 'emel' => $asal['Email'], 'alamat' => $asal['Alamat'], 'bank' => (int) $asal['JenisBank'], 'no_akaun' => $asal['NoAkaunBank']];
        LogSistem::catat('Kemas Kini Permohonan One-Off', self::MODUL_LOG, [
            'pooid' => $id, 'syarikat' => $d['nama'], 'medan' => array_keys(array_filter($d, static fn ($v, $k) => $v !== $lajurAsal[$k], ARRAY_FILTER_USE_BOTH)),
        ], (int) $pegawai['id']);

        return redirect()->to(url_to('manager.oneoff.lihat', $id))->with('success', 'Permohonan One-Off telah dikemas kini.');
    }
}
