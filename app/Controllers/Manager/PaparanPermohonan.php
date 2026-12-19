<?php

namespace App\Controllers\Manager;

use App\Libraries\DokumenPermohonan;
use App\Libraries\LampiranAduan;
use App\Models\PenyemakModel;
use App\Models\PermohonanModel;
use App\Models\RujukanModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Paparan penuh permohonan untuk pegawai (Penyemak & Pelulus): data bagi view
 * manager/penyemak/lihat dan penghidangan fail sijil pemohon.
 */
trait PaparanPermohonan
{
    /** Data paparan permohonan (latar belakang hingga rekod urusan). */
    protected function dataPaparan(array $p): array
    {
        $vid     = (int) $p['vid'];
        $pm      = model(PermohonanModel::class);
        $ps      = model(PenyemakModel::class);
        $rujukan = model(RujukanModel::class);

        $perniagaan = $pm->perniagaan($vid);
        $vbid       = (int) ($perniagaan['vbid'] ?? 0);
        $daftar     = $pm->pendaftaran($vid);
        $vrid       = (int) ($daftar['vrid'] ?? 0);
        $jenis      = array_keys(PermohonanModel::SENARAI);

        return [
            'p'           => $p,
            'perniagaan'  => $perniagaan,
            'senarai'     => array_combine($jenis, array_map(static fn (string $j) => $vbid > 0 ? $pm->senarai($j, $vbid) : [], $jenis)),
            'daftar'      => $daftar,
            'kkm'         => $vrid > 0 ? $pm->kodKkm($vrid) : [],
            'cidb'        => $vrid > 0 ? $ps->cidb($vrid) : [],
            'span'        => $vrid > 0 ? $pm->span($vrid) : [],
            'semak'       => $pm->semak($vid),
            'pihakKetiga' => $ps->pihakKetiga($vid),
            'keputusan'   => $ps->keputusanTerkini($vid),
            'keputusanPelulus' => $ps->keputusanPelulus($vid),
            'rekod'       => $ps->rekodUrusan($vid),
            'bank'        => $rujukan->bank(),
            'jenisKerja'  => $rujukan->jenisKerja(),
        ];
    }

    /** Hidang fail sijil yang dimuat naik pemohon (paparan dalam pelayar). */
    protected function hidangDokumen(array $p, string $jenis): ResponseInterface
    {
        if (! isset(PermohonanModel::DOKUMEN[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $namaFail = (string) (model(PermohonanModel::class)->pendaftaran((int) $p['vid'])[PermohonanModel::DOKUMEN[$jenis][2]] ?? '');
        $laluan   = $namaFail !== '' ? (new DokumenPermohonan())->laluan($namaFail) : null;
        $mime     = $laluan !== null ? (new LampiranAduan())->jenisSebenar($laluan) : '';
        if ($laluan === null || ! isset(LampiranAduan::JENIS_SAH[$mime])) {
            throw PageNotFoundException::forPageNotFound('Fail tidak dijumpai.');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . rawurlencode(basename($laluan)) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox")
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) file_get_contents($laluan));
    }
}
