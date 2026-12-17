<?php

namespace App\Controllers;

use App\Libraries\PosterNotis as FailPoster;
use App\Models\NotisModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Hantar fail poster notis. Orang awam hanya boleh melihat poster notis yang sedang
 * disiarkan di lokasi yang boleh mereka buka; pegawai boleh melihat semua poster.
 */
class PosterNotis extends BaseController
{
    public function papar(int $id): ResponseInterface
    {
        $n = model(NotisModel::class)->cari($id);
        if ($n === null || ! $this->boleh($n)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $fail  = FailPoster::laluan($n['poster_path']);
        $jenis = $fail === null ? '' : (string) (new \finfo(FILEINFO_MIME_TYPE))->file($fail);
        if ($fail === null || ! isset(FailPoster::JENIS_SAH[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', $jenis)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=600')
            ->setBody((string) file_get_contents($fail));
    }

    private function boleh(array $n): bool
    {
        if (session()->has('pegawai')) {
            return true;
        }

        return NotisModel::keadaan($n) === 'aktif'
            && (in_array('WELCOME', $n['lokasi'], true)
                || (in_array('PUBLIC_DASHBOARD', $n['lokasi'], true) && session()->has('pemohon')));
    }
}
