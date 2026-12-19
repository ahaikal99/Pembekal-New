<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\MenuPegawaiModel;
use App\Models\PermohonanModel;
use App\Models\TetapanSistemModel;
use App\Models\PenyemakModel;
use App\Models\RujukanModel;
use App\Models\SyarikatModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Menu "Senarai Syarikat" (ID 8): direktori syarikat berdaftar (master_pembekal yang
 * mempunyai No. Sijil PAIP), dengan tab Semua / Aktif / Tamat Tempoh / Dibuka Kemas Kini /
 * Semakan Kemas Kini seperti sistem lama (controller Syarikat).
 */
class SenaraiSyarikat extends ManagerController
{
    use PaparanPermohonan;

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

        $data = [
            'title'        => (string) $syarikat['NamaSyarikat'],
            'menu'         => 'syarikat',
            'pegawai'      => $pegawai,
            'syarikat'     => $syarikat,
            'bolehPengguna' => model(MenuPegawaiModel::class)->boleh(Pengguna::MENU, (int) $pegawai['role'], (int) $pegawai['id']),
            'kembali'      => preg_match('#^' . preg_quote($senarai, '#') . '(/[a-z]+)?/?(\?.*)?$#', $rujukan) ? $rujukan : $senarai,
        ];

        // Paparan penuh mengikut bahagian (sama seperti semakan permohonan, baca sahaja)
        $p = model(PenyemakModel::class)->cari((int) $syarikat['vid']);
        if ($p === null) {
            return view('manager/syarikat/lihat', $data);
        }

        return view('manager/penyemak/lihat', $this->dataPaparan($p) + $data + [
            'peranan'       => 'syarikat',
            'boleh'         => false,
            'bolehLulus'    => false,
            'laluanDokumen' => static fn (string $j): string => url_to('manager.syarikat.dokumen', (int) $syarikat['vid'], $j),
        ]);
    }

    /** Fail sijil yang dimuat naik oleh syarikat. */
    public function dokumen(string $vid, string $jenis): ResponseInterface
    {
        $this->wajibMenu(self::MENU);
        $p = ctype_digit($vid) && $this->model()->cari($vid) !== null ? model(PenyemakModel::class)->cari((int) $vid) : null;
        if ($p === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->hidangDokumen($p, $jenis);
    }

    /** Cetak sijil akuan pendaftaran syarikat (halaman cetakan A4, sama seperti sijil sistem lama). */
    public function cetakSijil(string $vid): string|RedirectResponse
    {
        $pegawai  = $this->wajibMenu(self::MENU);
        $syarikat = ctype_digit($vid) ? $this->model()->cari($vid) : null;
        if ($syarikat === null) {
            return redirect()->route('manager.syarikat')->with('warning', 'Syarikat tidak ditemui.');
        }

        $pm         = model(PermohonanModel::class);
        $vbid       = (int) ($pm->perniagaan((int) $syarikat['vid'])['vbid'] ?? 0);
        $tetapan    = model(TetapanSistemModel::class);
        LogSistem::catat('Cetak Sijil', 'Senarai Syarikat', ['NoSijil' => $syarikat['NoSijil'], 'vid' => (int) $syarikat['vid']], (int) $pegawai['id']);

        return view('manager/syarikat/cetak_sijil', [
            'syarikat'     => $syarikat,
            'pemilik'      => $vbid > 0 ? $pm->senarai('pemilik-saham', $vbid) : [],
            'namaKetua'    => $tetapan->dapat('sijil_nama_ketua') ?: "YH. DATO' SAIFUL ZAINI BIN MOHD BOKHARI, <i>DIMP.</i>",
            'jawatanKetua' => $tetapan->dapat('sijil_jawatan_ketua') ?: 'KETUA PEGAWAI EKSEKUTIF',
        ]);
    }

    /** Cetak maklumat permohonan penuh syarikat (semua bahagian). */
    public function cetakPermohonan(string $vid): string|RedirectResponse
    {
        $pegawai  = $this->wajibMenu(self::MENU);
        $syarikat = ctype_digit($vid) ? $this->model()->cari($vid) : null;
        $p        = $syarikat !== null ? model(PenyemakModel::class)->cari((int) $syarikat['vid']) : null;
        if ($p === null) {
            return redirect()->route('manager.syarikat')->with('warning', 'Maklumat permohonan syarikat tidak ditemui.');
        }

        LogSistem::catat('Cetak Permohonan', 'Senarai Syarikat', ['NoSijil' => $syarikat['NoSijil'], 'vid' => (int) $syarikat['vid']], (int) $pegawai['id']);

        return view('manager/syarikat/cetak_permohonan', $this->dataPaparan($p) + [
            'syarikat' => $syarikat,
            'pegawai'  => $pegawai,
        ]);
    }
}
