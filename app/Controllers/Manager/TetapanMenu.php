<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\MenuPegawaiModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Tetapan Menu: tentukan menu sidebar yang boleh diakses mengikut peranan atau
 * pegawai tertentu (tetapan khas). Hanya Administrator atau pegawai dengan menu 16.
 */
class TetapanMenu extends ManagerController
{
    private function model(): MenuPegawaiModel
    {
        return model(MenuPegawaiModel::class);
    }

    public function ikutPeranan(?int $role = null): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(MenuPegawaiModel::TETAPAN_MENU);
        $senarai = $this->model()->senaraiPeranan();
        $role ??= MenuPegawaiModel::PERANAN_ADMIN;

        $dipilih = current(array_filter($senarai, static fn (array $r): bool => $r['id'] === $role));
        if ($dipilih === false) {
            return redirect()->route('manager.tetapanmenu');
        }

        return view('manager/tetapan_menu', [
            'title'    => 'Tetapan Menu',
            'menu'     => 'tetapan-menu',
            'pegawai'  => $pegawai,
            'skop'     => 'peranan',
            'peranan'  => $senarai,
            'dipilih'  => $dipilih,
            'akses'    => MenuPegawaiModel::tapis($this->model()->menuPeranan($role)),
            'dikunci'  => MenuPegawaiModel::dikunci($role),
            'katalog'  => MenuPegawaiModel::katalog(),
        ]);
    }

    public function ikutPegawai(?int $id = null): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(MenuPegawaiModel::TETAPAN_MENU);
        $carian  = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $sasaran = $id !== null ? $this->model()->cariSatuPegawai($id) : null;

        if ($id !== null && $sasaran === null) {
            return redirect()->route('manager.tetapanmenu.pegawai')->with('warning', 'Pegawai tidak ditemui.');
        }

        $khas  = $sasaran !== null && $this->model()->adaTetapanKhas((int) $sasaran['id']);
        $role  = (int) ($sasaran['role'] ?? 0);
        $akses = $sasaran === null ? [] : ($khas ? $this->model()->menuPengguna((int) $sasaran['id']) : $this->model()->menuPeranan($role));

        return view('manager/tetapan_menu', [
            'title'         => 'Tetapan Menu',
            'menu'          => 'tetapan-menu',
            'pegawai'       => $pegawai,
            'skop'          => 'pegawai',
            'carian'        => $carian,
            'hasil'         => mb_strlen($carian) >= 2 ? $this->model()->cariPegawai($carian) : $this->model()->pegawaiTetapanKhas(),
            'sasaran'       => $sasaran,
            'khas'          => $khas,
            'aksesPeranan'  => $sasaran === null ? [] : MenuPegawaiModel::tapis($this->model()->menuPeranan($role)),
            'akses'         => MenuPegawaiModel::tapis($akses),
            'dikunci'       => $sasaran === null ? [] : MenuPegawaiModel::dikunci($role),
            'katalog'       => MenuPegawaiModel::katalog(),
        ]);
    }

    public function simpan(): RedirectResponse
    {
        $pegawai = $this->wajibMenu(MenuPegawaiModel::TETAPAN_MENU);
        $skop    = $this->request->getPost('skop') === 'pegawai' ? 'pegawai' : 'peranan';
        $sasaran = (int) $this->request->getPost('sasaran');
        $menu    = MenuPegawaiModel::tapis((array) ($this->request->getPost('menu') ?? []));
        $saya    = (int) $pegawai['id'];

        if ($skop === 'peranan') {
            $ada = in_array($sasaran, array_column($this->model()->senaraiPeranan(), 'id'), true);
            if (! $ada) {
                return redirect()->route('manager.tetapanmenu')->with('error', 'Peranan tidak sah.');
            }
            $kembali = redirect()->route('manager.tetapanmenu.peranan', [$sasaran]);

            // Elak pegawai mengunci diri sendiri daripada Tetapan Menu
            if ($sasaran === (int) $pegawai['role'] && ! $this->model()->adaTetapanKhas($saya)
                && ! in_array(MenuPegawaiModel::TETAPAN_MENU, array_merge($menu, MenuPegawaiModel::dikunci($sasaran)), true)) {
                return $kembali->with('error', 'Anda tidak boleh membuang akses Tetapan Menu daripada peranan anda sendiri.');
            }

            $this->model()->simpanPeranan($sasaran, $menu);
            LogSistem::catat('Kemas Kini Tetapan Menu Peranan', 'Tetapan Menu', ['role_id' => $sasaran, 'menu_ids' => $menu], $saya);

            return $kembali->with('success', 'Akses menu peranan telah dikemas kini.');
        }

        $user = $this->model()->cariSatuPegawai($sasaran);
        if ($user === null) {
            return redirect()->route('manager.tetapanmenu.pegawai')->with('error', 'Pegawai tidak ditemui.');
        }
        $role    = (int) $user['role'];
        $khas    = $this->request->getPost('khas') === '1';
        $q       = trim((string) $this->request->getPost('q'));
        $kembali = redirect()->to(url_to('manager.tetapanmenu.pegawai.pilih', $sasaran) . ($q !== '' ? '?q=' . rawurlencode($q) : ''));

        if ($sasaran === $saya) {
            $akhir = $khas ? array_merge($menu, MenuPegawaiModel::dikunci($role)) : $this->model()->berkesan($role, -1);
            if (! in_array(MenuPegawaiModel::TETAPAN_MENU, $akhir, true)) {
                return $kembali->with('error', 'Anda tidak boleh membuang akses Tetapan Menu daripada akaun anda sendiri.');
            }
        }

        $this->model()->simpanPengguna($sasaran, $role, $menu, $khas);
        LogSistem::catat('Kemas Kini Tetapan Menu Pengguna', 'Tetapan Menu', ['user_id' => $sasaran, 'override' => $khas, 'menu_ids' => $khas ? $menu : []], $saya);

        return $kembali->with('success', $khas ? 'Tetapan khas pegawai telah disimpan.' : 'Pegawai kini mengikut akses peranannya.');
    }
}
