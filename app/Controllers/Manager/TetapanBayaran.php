<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\PapanPemukaPegawaiModel;
use App\Models\TetapanSistemModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menu "Tetapan Bayaran" (ID 20): amaun yuran pendaftaran baharu & pembaharuan.
 */
class TetapanBayaran extends ManagerController
{
    public const MENU = 20;

    protected $helpers = ['borang'];

    public function index(): string
    {
        $pegawai = $this->wajibMenu(self::MENU);

        return view('manager/tetapan_bayaran', [
            'title'   => 'Tetapan Bayaran',
            'menu'    => 'tetapan-bayaran',
            'pegawai' => $pegawai,
            'tetapan' => model(TetapanSistemModel::class)->butiran([TetapanSistemModel::BAYARAN_BAHARU, TetapanSistemModel::BAYARAN_PEMBAHARUAN]),
            'bayaran' => model(PapanPemukaPegawaiModel::class)->bayaranBulanIni(),
        ]);
    }

    public function simpan(): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $model   = model(TetapanSistemModel::class);
        $medan   = ['baharu' => TetapanSistemModel::BAYARAN_BAHARU, 'pembaharuan' => TetapanSistemModel::BAYARAN_PEMBAHARUAN];
        $label   = ['baharu' => 'Yuran pendaftaran baharu', 'pembaharuan' => 'Yuran pembaharuan'];

        $nilai = $ralat = [];
        foreach ($medan as $nama => $kunci) {
            $mentah = trim((string) $this->request->getPost($nama));
            $amaun  = TetapanSistemModel::normalkanAmaun($mentah);
            if ($mentah === '') {
                $ralat[$nama] = 'Sila masukkan amaun ' . mb_strtolower($label[$nama]) . '.';
            } elseif ($amaun === null) {
                $ralat[$nama] = $label[$nama] . ' mesti antara RM0.01 hingga RM999,999.99 (maksimum 2 tempat perpuluhan).';
            } else {
                $nilai[$kunci] = $amaun;
            }
        }
        if ($ralat !== []) {
            return redirect()->route('manager.tetapanbayaran')->withInput()->with('errors', $ralat);
        }

        $sebelum = array_map(static fn (array $b): string => $b['nilai'], $model->butiran(array_values($medan)));
        $berubah = array_filter($nilai, static fn (string $v, string $k): bool => $v !== number_format((float) $sebelum[$k], 2, '.', ''), ARRAY_FILTER_USE_BOTH);
        if ($berubah === []) {
            return redirect()->route('manager.tetapanbayaran')->with('info', 'Tiada perubahan pada amaun bayaran.');
        }

        if (! $model->simpanBanyak($berubah, (int) $pegawai['id'])) {
            return redirect()->route('manager.tetapanbayaran')->withInput()->with('error', 'Tetapan bayaran gagal disimpan. Sila cuba lagi.');
        }
        LogSistem::catat('Kemas Kini Amaun Bayaran', 'Tetapan Bayaran', [
            'sebelum' => array_intersect_key($sebelum, $berubah),
            'selepas' => $berubah,
        ], (int) $pegawai['id']);

        return redirect()->route('manager.tetapanbayaran')->with('success', 'Amaun bayaran telah dikemas kini dan berkuat kuasa serta-merta.');
    }
}
