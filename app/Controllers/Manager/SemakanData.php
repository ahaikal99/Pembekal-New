<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\SemakanDataModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Menu "Semakan Data" (ID 26): senarai semua rekod master_pembekal, dan penetapan
 * semula pengguna (loid) & status bagi rekod yang dipilih.
 */
class SemakanData extends ManagerController
{
    public const MENU = 26;

    public function index(): string
    {
        $pegawai = $this->wajibMenu(self::MENU);

        $carian  = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $per     = (int) $this->request->getGet('per');
        $per     = in_array($per, SemakanDataModel::PER_HALAMAN, true) ? $per : SemakanDataModel::PER_HALAMAN[0];

        $model      = model(SemakanDataModel::class);
        $jumlah     = $model->jumlah($carian);
        $jumlahMuka = max(1, (int) ceil($jumlah / $per));
        $halaman    = min($jumlahMuka, max(1, (int) $this->request->getGet('halaman')));

        return view('manager/semakan_data', [
            'title'      => 'Semakan Data',
            'menu'       => 'semakan-data',
            'pegawai'    => $pegawai,
            'carian'     => $carian,
            'senarai'    => $model->senarai($carian, $halaman, $per),
            'jumlah'     => $jumlah,
            'halaman'    => $halaman,
            'jumlahMuka' => $jumlahMuka,
            'perHalaman' => $per,
            'pilihanStatus' => $model->pilihanStatus(),
        ]);
    }

    /** Semakan satu rekod: A. master_pembekal, B. maklumat_latar_belakang (boleh lebih daripada satu baris). */
    public function semak(string $id): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $model   = model(SemakanDataModel::class);
        $rekod   = $model->cari((int) $id);
        if ($rekod === null) {
            return redirect()->route('manager.semakandata')->with('warning', 'Rekod tidak ditemui.');
        }

        return view('manager/semakan_data_semak', [
            'title'   => 'Semakan',
            'menu'    => 'semakan-data',
            'pegawai' => $pegawai,
            'rekod'   => $rekod,
            'latar'   => $model->latarBelakang($rekod),
            'pilihanStatus' => $model->pilihanStatus(),
        ]);
    }

    /** Carian akaun pemohon aktif bagi popup "Tetapkan Semula User" (JSON). */
    public function cariPengguna(): ResponseInterface
    {
        $this->wajibMenu(self::MENU);
        $carian = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);

        return $this->response->setJSON($carian === '' ? [] : array_map(static fn (array $u): array => [
            'id' => (int) $u['id'], 'nama' => trim((string) $u['first_name']), 'emel' => (string) $u['email_address'],
        ], model(SemakanDataModel::class)->cariPengguna($carian)));
    }

    /** Tetapkan semula pengguna (loid) bagi baris yang ditanda sahaja. */
    public function tetapkanPengguna(string $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $model   = model(SemakanDataModel::class);
        $rekod   = $model->cari((int) $id);
        if ($rekod === null) {
            return redirect()->route('manager.semakandata')->with('warning', 'Rekod tidak ditemui.');
        }
        $kembali = redirect()->route('manager.semakandata.semak', [(int) $id]);

        $baris = $this->barisDitanda($model, $rekod);
        if ($baris === []) {
            return $kembali->with('error', 'Sila tandakan sekurang-kurangnya satu rekod.');
        }
        $loid     = $this->request->getPost('loid');
        $pengguna = is_string($loid) && ctype_digit($loid) ? $model->pengguna((int) $loid) : null;
        if ($pengguna === null) {
            return $kembali->with('error', 'Sila pilih akaun pemohon yang aktif.');
        }

        $baharu = (int) $pengguna['id'];
        $ubah   = $gagal = $bil = [];
        foreach ($baris as [$jadual, $kunci, $r]) {
            $lama = (int) $r['loid'];
            if ($lama !== $baharu) {
                $butiran = ['jadual' => $jadual, 'vid' => (int) $r['vid'], 'loid_lama' => $lama];
                if (! $model->tukarLoid($jadual, $kunci, $lama, $baharu)) {
                    $gagal[] = $butiran;
                    continue;
                }
                $ubah[] = $butiran;
            }
            // Portal pemohon membaca pemilik daripada maklumat_latar_belakang: bil yuran mengikut baris itu
            if ($jadual === 'maklumat_latar_belakang') {
                array_push($bil, ...$model->tukarLoidBil((int) $r['vid'], $baharu));
            }
        }
        if ($ubah === [] && $gagal === [] && $bil === []) {
            return $kembali->with('warning', 'Tiada perubahan. Rekod yang ditanda sudah menggunakan akaun tersebut.');
        }

        LogSistem::catat('Tetapkan Semula Pengguna', 'Semakan Data', ['loid_baharu' => $baharu, 'diubah' => $ubah, 'bil' => $bil, 'gagal' => $gagal], (int) $pegawai['id'], $gagal === [] ? 'success' : 'failed');
        if ($gagal !== []) {
            return $kembali->with('error', count($ubah) . ' rekod dikemas kini, ' . count($gagal) . ' rekod gagal kerana datanya telah berubah. Sila semak semula.');
        }

        return $kembali->with('success', count($ubah) . ' rekod' . ($bil !== [] ? ' dan ' . count($bil) . ' bil yuran' : '') . ' ditetapkan kepada ' . trim((string) $pengguna['first_name']) . ' (ID ' . $baharu . ').');
    }

    /** Set semula status (berserta StatusSyarikat & Lock mengikut jadual status_permohonan) bagi baris yang ditanda. */
    public function setStatus(string $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $model   = model(SemakanDataModel::class);
        $rekod   = $model->cari((int) $id);
        if ($rekod === null) {
            return redirect()->route('manager.semakandata')->with('warning', 'Rekod tidak ditemui.');
        }
        $kembali = redirect()->route('manager.semakandata.semak', [(int) $id]);

        $baris = $this->barisDitanda($model, $rekod);
        if ($baris === []) {
            return $kembali->with('error', 'Sila tandakan sekurang-kurangnya satu rekod.');
        }
        $kod     = $this->request->getPost('status');
        $pilihan = is_string($kod) && ctype_digit($kod) ? ($model->pilihanStatus()[(int) $kod] ?? null) : null;
        if ($pilihan === null) {
            return $kembali->with('error', 'Sila pilih status yang sah.');
        }

        $baharu = ['status' => (int) $kod, 'StatusSyarikat' => $pilihan['StatusSyarikat'], 'Lock' => $pilihan['Lock']];
        $ubah   = $gagal = [];
        foreach ($baris as [$jadual, $kunci, $r]) {
            $lama = $r['status'] === null ? null : (int) $r['status'];
            if ($lama === $baharu['status'] && (int) $r['StatusSyarikat'] === $baharu['StatusSyarikat'] && (string) $r['Lock'] === $baharu['Lock']) {
                continue;
            }
            $butiran = ['jadual' => $jadual, 'vid' => (int) $r['vid'], 'status_lama' => $lama, 'StatusSyarikat_lama' => $r['StatusSyarikat'], 'Lock_lama' => $r['Lock']];
            $model->setStatus($jadual, $kunci, $lama, $baharu) ? $ubah[] = $butiran : $gagal[] = $butiran;
        }
        if ($ubah === [] && $gagal === []) {
            return $kembali->with('warning', 'Tiada perubahan. Rekod yang ditanda sudah berstatus ' . $pilihan['label'] . '.');
        }

        LogSistem::catat('Set Semula Status', 'Semakan Data', ['baharu' => $baharu, 'diubah' => $ubah, 'gagal' => $gagal], (int) $pegawai['id'], $gagal === [] ? 'success' : 'failed');
        if ($gagal !== []) {
            return $kembali->with('error', count($ubah) . ' rekod dikemas kini, ' . count($gagal) . ' rekod gagal kerana datanya telah berubah. Sila semak semula.');
        }

        return $kembali->with('success', count($ubah) . ' rekod ditukar kepada status ' . (int) $kod . ' (' . $pilihan['label'] . ').');
    }

    /**
     * Baris yang ditanda pada halaman semakan. Hanya baris yang dipaparkan bagi rekod ini diterima.
     *
     * @return list<array{0:string, 1:int, 2:array}> [jadual, nilai kunci, rekod]
     */
    private function barisDitanda(SemakanDataModel $model, array $rekod): array
    {
        $pilihLatar = array_map('intval', array_filter((array) $this->request->getPost('latar'), 'is_scalar'));
        $baris      = $this->request->getPost('master') === '1' ? [['master_pembekal', (int) $rekod['id'], $rekod]] : [];
        foreach ($model->latarBelakang($rekod) as $l) {
            if (in_array((int) $l['vid'], $pilihLatar, true)) {
                $baris[] = ['maklumat_latar_belakang', (int) $l['vid'], $l];
            }
        }

        return $baris;
    }
}
