<?php

namespace App\Controllers\Pemohon;

use App\Controllers\BaseController;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Asas bagi halaman pemohon yang memerlukan log masuk.
 */
abstract class PemohonController extends BaseController
{
    /**
     * Akaun pemohon semasa. Null jika akaun telah dipadam, dinyahaktifkan atau bukan pemohon.
     */
    protected function pengguna(): ?array
    {
        $user = model(UserModel::class)->find(session('pemohon.id'));

        if ($user === null || (int) $user['status'] !== UserModel::STATUS_AKTIF || (int) $user['role'] !== UserModel::ROLE_PEMOHON) {
            return null;
        }

        return $user;
    }

    /** Tamatkan sesi apabila akaun tidak lagi sah. */
    protected function tamatSesi(): RedirectResponse
    {
        session()->remove('pemohon');

        return redirect()->route('pemohon.login')->with('warning', 'Sesi anda telah tamat. Sila log masuk semula.');
    }
}
