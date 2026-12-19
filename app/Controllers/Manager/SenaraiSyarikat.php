<?php

namespace App\Controllers\Manager;

use App\Models\MenuPegawaiModel;
use App\Models\RujukanModel;
use App\Models\SyarikatModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menu "Senarai Syarikat" (ID 8): direktori syarikat berdaftar (master_pembekal yang
 * mempunyai No. Sijil PAIP), dengan tab Semua / Aktif / Tamat Tempoh / Dibuka Kemas Kini /
 * Semakan Kemas Kini seperti sistem lama (controller Syarikat).
 */
class SenaraiSyarikat extends ManagerController
{
    public const MENU = 8;

    private function model(): SyarikatModel
    {
        return model(SyarikatModel::class);
    }

    /** @return array<int,string> */
    private function kategori(): array
    {
        return array_column(model(RujukanModel::class)->kategori(), 'nama', 'id');
    }

    public function index(string $tab = 'semua'): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! isset(SyarikatModel::TAB[$tab])) {
            return redirect()->route('manager.syarikat');
        }

        $this->model()->tandakanTamatTempoh();

        $semuaKategori = $this->kategori();
        $carian   = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $kategori = (int) $this->request->getGet('kategori');
        $kategori = isset($semuaKategori[$kategori]) ? $kategori : 0;
        $per      = (int) $this->request->getGet('per');
        $per      = in_array($per, SyarikatModel::PER_HALAMAN, true) ? $per : SyarikatModel::PER_HALAMAN[0];
        $halaman  = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senarai($tab, $carian, $kategori, $halaman, $per);
        $jumlahMuka = max(1, (int) ceil($jumlah / $per));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senarai($tab, $carian, $kategori, $halaman, $per);
        }

        return view('manager/syarikat/index', [
            'title'      => 'Senarai Syarikat',
            'menu'       => 'syarikat',
            'pegawai'    => $pegawai,
            'tab'        => $tab,
            'statistik'  => $this->model()->statistik(),
            'senarai'    => $senarai,
            'jumlah'     => $jumlah,
            'halaman'    => $halaman,
            'jumlahMuka' => $jumlahMuka,
            'perHalaman' => $per,
            'carian'     => $carian,
            'kategori'   => $kategori,
            'pilihanKategori' => $semuaKategori,
        ]);
    }

    public function lihat(string $vid): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $syarikat = ctype_digit($vid) ? $this->model()->cari($vid) : null;
        if ($syarikat === null) {
            return redirect()->route('manager.syarikat')->with('warning', 'Syarikat tidak ditemui.');
        }

        $senarai = url_to('manager.syarikat');
        $rujukan = (string) $this->request->getServer('HTTP_REFERER');

        return view('manager/syarikat/lihat', [
            'title'        => (string) $syarikat['NamaSyarikat'],
            'menu'         => 'syarikat',
            'pegawai'      => $pegawai,
            'syarikat'     => $syarikat,
            'bolehPengguna' => model(MenuPegawaiModel::class)->boleh(Pengguna::MENU, (int) $pegawai['role'], (int) $pegawai['id']),
            'kembali'      => preg_match('#^' . preg_quote($senarai, '#') . '(/[a-z]+)?/?(\?.*)?$#', $rujukan) ? $rujukan : $senarai,
        ]);
    }
}
