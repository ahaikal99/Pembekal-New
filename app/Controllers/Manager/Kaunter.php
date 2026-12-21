<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\KaunterModel;
use App\Models\MenuPegawaiModel;
use App\Models\RujukanModel;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Kaunter: menu "Tindakan Kaunter" (ID 2, termasuk tab Belum Dihantar) dan
 * "Telah Diterima Kaunter" (ID 3). Pegawai kaunter menyemak dokumen fizikal
 * permohonan yang telah dihantar dan mengesahkan penerimaannya (status 1 -> 2, pembaharuan 8 -> 9).
 */
class Kaunter extends ManagerController
{
    public const MENU_TINDAKAN = 2;
    public const MENU_DITERIMA = 3;
    private const MODUL_LOG    = 'Kaunter';

    private function model(): KaunterModel
    {
        return model(KaunterModel::class);
    }

    /** @return list<int> menu kaunter yang boleh diakses */
    private function aksesKaunter(array $pegawai): array
    {
        $m = model(MenuPegawaiModel::class);

        return array_values(array_filter(
            [self::MENU_TINDAKAN, self::MENU_DITERIMA],
            static fn (int $id) => $m->boleh($id, (int) $pegawai['role'], (int) $pegawai['id']),
        ));
    }

    private static function tolak(): never
    {
        throw new RedirectException(redirect()->route('manager.dashboard')->with('warning', 'Anda tidak mempunyai akses kepada halaman tersebut.'));
    }

    private static function laluanTab(string $tab): string
    {
        return match ($tab) {
            'diterima' => url_to('manager.kaunter.diterima'),
            'belum'    => url_to('manager.kaunter.belum'),
            default    => url_to('manager.kaunter'),
        };
    }

    public function index(): string
    {
        return $this->senarai('tindakan');
    }

    public function diterima(): string
    {
        return $this->senarai('diterima');
    }

    public function belum(): string
    {
        return $this->senarai('belum');
    }

    private function senarai(string $tab): string
    {
        $pegawai = $this->wajibMenu(KaunterModel::TAB[$tab][3]);
        $akses   = $this->aksesKaunter($pegawai);

        $semuaKategori = array_column(model(RujukanModel::class)->kategori(), 'nama', 'id');
        $carian   = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $kategori = (int) $this->request->getGet('kategori');
        $kategori = isset($semuaKategori[$kategori]) ? $kategori : 0;
        $per      = (int) $this->request->getGet('per');
        $per      = in_array($per, KaunterModel::PER_HALAMAN, true) ? $per : KaunterModel::PER_HALAMAN[0];
        $halaman  = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senarai($tab, $carian, $kategori, $halaman, $per);
        $jumlahMuka = max(1, (int) ceil($jumlah / $per));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senarai($tab, $carian, $kategori, $halaman, $per);
        }

        return view('manager/kaunter/index', [
            'title'      => KaunterModel::TAB[$tab][0],
            'menu'       => $tab === 'diterima' ? 'kaunter-diterima' : 'kaunter',
            'pegawai'    => $pegawai,
            'tab'        => $tab,
            'tabBoleh'   => array_keys(array_filter(KaunterModel::TAB, static fn (array $t) => in_array($t[3], $akses, true))),
            'laluanTab'  => self::laluanTab(...),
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

    /** Muatkan permohonan untuk halaman semak & semak akses mengikut statusnya. @return array{0: array, 1: array} */
    private function permohonan(string $vid): array
    {
        $pegawai = $this->pegawai();
        $akses   = $this->aksesKaunter($pegawai);
        if ($akses === []) {
            self::tolak();
        }

        $p = ctype_digit($vid) ? $this->model()->cari((int) $vid) : null;
        if ($p === null || ! in_array((int) $p['status'], [...KaunterModel::STATUS_DIHANTAR, ...KaunterModel::STATUS_DITERIMA], true)) {
            throw new RedirectException(redirect()->to(self::laluanTab(in_array(self::MENU_TINDAKAN, $akses, true) ? 'tindakan' : 'diterima'))
                ->with('warning', $p === null ? 'Permohonan tidak ditemui.' : 'Permohonan ini belum dihantar oleh pemohon.'));
        }

        // Dihantar: hanya pegawai Tindakan Kaunter. Diterima: Tindakan atau Telah Diterima Kaunter.
        if (in_array((int) $p['status'], KaunterModel::STATUS_DIHANTAR, true) && ! in_array(self::MENU_TINDAKAN, $akses, true)) {
            self::tolak();
        }

        return [$pegawai, $p];
    }

    public function semak(string $vid): string
    {
        [$pegawai, $p] = $this->permohonan($vid);
        $diterima = in_array((int) $p['status'], KaunterModel::STATUS_DITERIMA, true);
        $akses    = $this->aksesKaunter($pegawai);

        return view('manager/kaunter/semak', [
            'title'      => 'Senarai Semak Kaunter',
            'menu'       => $diterima && in_array(self::MENU_DITERIMA, $akses, true) ? 'kaunter-diterima' : 'kaunter',
            'pegawai'    => $pegawai,
            'p'          => $p,
            'semak'      => $this->model()->semak((int) $p['vid']),
            'penerimaan' => $diterima ? $this->model()->penerimaan((int) $p['vid']) : null,
            'diterima'   => $diterima,
            'kembali'    => self::laluanTab($diterima && in_array(self::MENU_DITERIMA, $akses, true) ? 'diterima' : 'tindakan'),
        ]);
    }

    public function sahTerima(string $vid): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU_TINDAKAN);
        $p       = ctype_digit($vid) ? $this->model()->cari((int) $vid) : null;
        if ($p === null) {
            return redirect()->route('manager.kaunter')->with('warning', 'Permohonan tidak ditemui.');
        }
        $kembali = redirect()->route('manager.kaunter.semak', [(int) $p['vid']]);

        $input   = (array) $this->request->getPost('semakan');
        $semakan = [];
        $kosong  = [];
        foreach (KaunterModel::medanSemak() as $medan) {
            $v = (string) ($input[$medan] ?? '');
            if ($v === '1' || $v === '0') {
                $semakan[$medan] = (int) $v;
            } else {
                $kosong[] = $medan;
            }
        }
        if ($kosong !== []) {
            return $kembali->withInput()->with('warning', 'Sila tandakan Ya atau Tidak bagi semua ' . count(KaunterModel::medanSemak()) . ' dokumen (' . count($kosong) . ' belum ditanda).')
                ->with('semak_kosong', $kosong);
        }

        $butiran = $this->model()->butiranPegawai((int) $pegawai['id']);
        $hasil   = $this->model()->sahTerima((int) $p['vid'], $semakan, [
            'loid'       => (int) $pegawai['id'],
            'nama_penuh' => (string) $pegawai['nama'],
            'jawatan'    => $butiran['jawatan'] !== '' ? $butiran['jawatan'] : (string) ($pegawai['peranan'] ?? ''),
            'bahagian'   => $butiran['bahagian'],
            'role'       => (int) $pegawai['role'],
        ]);

        LogSistem::catat('Sah Terima Dokumen Permohonan', self::MODUL_LOG, ['vid' => (int) $p['vid'], 'syarikat' => $p['NamaSyarikat'], 'hasil' => $hasil, 'semakan_kaunter' => $semakan], (int) $pegawai['id'], $hasil === 'success' ? 'success' : 'failed');

        return match ($hasil) {
            'success'  => redirect()->route('manager.kaunter')->with('success', 'Penerimaan dokumen ' . $p['NamaSyarikat'] . ' berjaya disahkan.'),
            'received' => $kembali->with('info', 'Dokumen permohonan ini telah diterima sebelum ini.'),
            default    => $kembali->with('error', 'Permohonan ini tidak lagi menunggu penerimaan kaunter.'),
        };
    }
}
