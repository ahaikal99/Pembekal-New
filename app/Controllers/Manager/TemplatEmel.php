<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\TemplatEmelModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menu "Templat Emel" (ID 22): subjek, kandungan & status emel automatik portal.
 */
class TemplatEmel extends ManagerController
{
    public const MENU       = 22;
    private const MODUL_LOG = 'Templat Emel';

    protected $helpers = ['borang'];

    private function model(): TemplatEmelModel
    {
        return model(TemplatEmelModel::class);
    }

    public function index(?string $kunci = null): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $semua   = $this->model()->semua();
        $kunci ??= array_key_first($semua);
        if (! isset($semua[$kunci])) {
            return redirect()->route('manager.templatemel')->with('warning', 'Templat emel tidak ditemui.');
        }

        return view('manager/templat_emel', [
            'title'   => 'Templat Emel',
            'menu'    => 'templat-emel',
            'pegawai' => $pegawai,
            'semua'   => $semua,
            'templat' => $semua[$kunci],
            'bingkai' => TemplatEmelModel::bungkus('{{KANDUNGAN}}'),
        ]);
    }

    public function simpan(string $kunci): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $templat = $this->model()->semua()[$kunci] ?? null;
        if ($templat === null) {
            return redirect()->route('manager.templatemel')->with('warning', 'Templat emel tidak ditemui.');
        }
        $halaman = redirect()->to(url_to('manager.templatemel.pilih', $kunci));

        $subjek    = trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('subjek')));
        $kandungan = trim(str_replace("\r\n", "\n", (string) $this->request->getPost('kandungan')));
        $aktif     = (bool) $this->request->getPost('aktif');

        $ralat = [];
        if ($subjek === '') {
            $ralat['subjek'] = 'Sila masukkan subjek emel.';
        } elseif (mb_strlen($subjek) > 255) {
            $ralat['subjek'] = 'Subjek tidak boleh melebihi 255 aksara.';
        } elseif (($salah = TemplatEmelModel::placeholderTidakSah($kunci, $subjek)) !== []) {
            $ralat['subjek'] = 'Placeholder tidak dikenali dalam subjek: {{' . implode('}}, {{', $salah) . '}}.';
        }
        if ($kandungan === '') {
            $ralat['kandungan'] = 'Sila masukkan kandungan emel.';
        } elseif (mb_strlen($kandungan) > 60000) {
            $ralat['kandungan'] = 'Kandungan tidak boleh melebihi 60,000 aksara.';
        } elseif (($bahaya = TemplatEmelModel::htmlTidakSelamat($kandungan)) !== null) {
            $ralat['kandungan'] = $bahaya;
        } elseif (($salah = TemplatEmelModel::placeholderTidakSah($kunci, $kandungan)) !== []) {
            $ralat['kandungan'] = 'Placeholder tidak dikenali: {{' . implode('}}, {{', $salah) . '}}. Gunakan placeholder yang disenaraikan sahaja.';
        }
        if ($ralat !== []) {
            return $halaman->withInput()->with('errors', $ralat);
        }

        if ($subjek === $templat['subjek'] && $kandungan === $templat['kandungan'] && $aktif === $templat['aktif'] && $templat['dikemaskini'] !== null) {
            return $halaman->with('info', 'Tiada perubahan pada templat ini.');
        }
        if (! $this->model()->simpan($kunci, $subjek, $kandungan, $aktif, (int) $pegawai['id'])) {
            return $halaman->withInput()->with('error', 'Templat emel gagal disimpan. Sila cuba lagi.');
        }

        $medan = array_keys(array_filter(['subjek' => $subjek !== $templat['subjek'], 'kandungan' => $kandungan !== $templat['kandungan'], 'aktif' => $aktif !== $templat['aktif']]));
        LogSistem::catat('Kemas Kini Templat Emel', self::MODUL_LOG, ['templat' => $kunci, 'medan' => $medan, 'aktif' => $aktif], (int) $pegawai['id']);

        return $halaman->with('success', $aktif ? 'Templat emel telah disimpan.' : 'Templat emel telah disimpan. Emel ini tidak akan dihantar selagi ia tidak aktif.');
    }

    public function pulihAsal(string $kunci): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $templat = $this->model()->semua()[$kunci] ?? null;
        $asal    = TemplatEmelModel::katalog()[$kunci] ?? null;
        if ($templat === null || $asal === null) {
            return redirect()->route('manager.templatemel')->with('warning', 'Templat emel tidak ditemui.');
        }
        $halaman = redirect()->to(url_to('manager.templatemel.pilih', $kunci));

        if (! $this->model()->simpan($kunci, $asal['subjek'], $asal['kandungan'], $templat['aktif'], (int) $pegawai['id'])) {
            return $halaman->with('error', 'Templat gagal dipulihkan. Sila cuba lagi.');
        }
        LogSistem::catat('Pulih Templat Emel Asal', self::MODUL_LOG, ['templat' => $kunci], (int) $pegawai['id']);

        return $halaman->with('success', 'Subjek dan kandungan templat telah dipulihkan kepada asal.');
    }
}
