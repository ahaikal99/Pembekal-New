<?php

namespace App\Filters;

use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Hadkan akses kepada pemohon yang telah log masuk.
 * Guna: ['filter' => 'pemohon'] atau ['filter' => 'pemohon:tetamu'] untuk halaman log masuk/daftar.
 *
 * Tetapan Sistem (menu 21): sesi yang ditamatkan pentadbir dikeluarkan, dan pemohon yang
 * perlu menukar kata laluan hanya boleh membuka halaman Tetapan sehingga ia ditukar.
 */
class PemohonAuth implements FilterInterface
{
    /** Laluan yang dibenarkan semasa kata laluan wajib ditukar. */
    public const LALUAN_TUKAR_KATA_LALUAN = ['pemohon.tetapan', 'pemohon.tetapan.katalaluan'];

    public function before(RequestInterface $request, $arguments = null)
    {
        $logMasuk = session()->has('pemohon');

        // Akaun dinyahaktifkan / dipadam semasa sesi aktif: tamatkan sesi serta-merta
        if ($logMasuk && ! $this->akaunSah((int) session('pemohon.id'))) {
            session()->remove('pemohon');

            return in_array('tetamu', (array) $arguments, true)
                ? null
                : redirect()->route('pemohon.login')->with('warning', 'Akaun anda tidak aktif. Sila hubungi pihak PAIP.');
        }

        if (in_array('tetamu', (array) $arguments, true)) {
            // Halaman log masuk/daftar: pemohon yang sudah log masuk terus ke papan pemuka
            return $logMasuk ? redirect()->route('pemohon.dashboard') : null;
        }

        if (! $logMasuk) {
            return redirect()->route('pemohon.login')->with('warning', 'Sila log masuk untuk meneruskan.');
        }

        $versi = session('pemohon.versi');
        if (! model(TetapanSistemModel::class)->sesiSah('public', $versi === null ? null : (int) $versi)) {
            session()->remove('pemohon');

            return redirect()->route('pemohon.login')->with('warning', 'Sesi anda telah ditamatkan oleh pentadbir. Sila log masuk semula.');
        }

        return self::semakKataLaluan('public', (int) session('pemohon.id'), self::LALUAN_TUKAR_KATA_LALUAN, 'pemohon.tetapan');
    }

    /**
     * Bawa pengguna ke halaman tukar kata laluan jika kata laluan wajib ditukar
     * (paksaan pentadbir / tamat tempoh). Dilangkau jika lajur users.password_changed_at belum wujud.
     *
     * @param list<string> $dibenarkan nama laluan yang masih boleh dibuka
     */
    public static function semakKataLaluan(string $jenis, int $userId, array $dibenarkan, string $halaman): ?RedirectResponse
    {
        $tetapan = model(TetapanSistemModel::class);
        $users   = model(UserModel::class);
        if (! $tetapan->adaSyaratKataLaluan($jenis) || ! $users->adaLajurMasaTukar()) {
            return null;
        }
        if (in_array(service('router')->getMatchedRouteOptions()['as'] ?? '', $dibenarkan, true)) {
            return null;
        }

        return $tetapan->perluTukarKataLaluan($jenis, $users->masaTukarKataLaluan($userId))
            ? redirect()->route($halaman)->with('warning', 'Anda perlu menukar kata laluan sebelum meneruskan.')
            : null;
    }

    private function akaunSah(int $id): bool
    {
        $user = model(UserModel::class)->select('status, role')->find($id);

        return $user !== null && (int) $user['status'] === UserModel::STATUS_AKTIF && (int) $user['role'] === UserModel::ROLE_PEMOHON;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
