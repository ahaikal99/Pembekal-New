<?php

namespace App\Controllers\Manager;

use App\Models\LogSistemModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menu "Log Sistem" (ID 17): audit trail aktiviti pemohon & pegawai (baca sahaja).
 */
class LogSistem extends ManagerController
{
    public const MENU         = 17;
    private const PER_HALAMAN = 25;

    private function model(): LogSistemModel
    {
        return model(LogSistemModel::class);
    }

    public function index(): string
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $modul   = $this->model()->senaraiModul();
        $get     = $this->request->getGet();

        $tapis = [
            'q'      => mb_substr(trim((string) ($get['q'] ?? '')), 0, 100),
            'modul'  => in_array($get['modul'] ?? '', $modul, true) ? (string) $get['modul'] : '',
            'jenis'  => in_array($get['jenis'] ?? '', LogSistemModel::JENIS, true) ? (string) $get['jenis'] : 'semua',
            'dari'   => LogSistemModel::normalkanTarikh($get['dari'] ?? ''),
            'hingga' => LogSistemModel::normalkanTarikh($get['hingga'] ?? ''),
        ];
        if ($tapis['dari'] !== '' && $tapis['hingga'] !== '' && $tapis['dari'] > $tapis['hingga']) {
            [$tapis['dari'], $tapis['hingga']] = [$tapis['hingga'], $tapis['dari']];
        }
        $halaman = max(1, (int) ($get['halaman'] ?? 1));

        $hasil      = $this->model()->senarai($tapis, self::PER_HALAMAN, $halaman);
        $jumlahMuka = max(1, (int) ceil($hasil['jumlah'] / self::PER_HALAMAN));
        if ($halaman > $jumlahMuka) {
            $halaman = $jumlahMuka;
            $hasil   = $this->model()->senarai($tapis, self::PER_HALAMAN, $halaman);
        }

        return view('manager/log_sistem/index', [
            'title'      => 'Log Sistem',
            'menu'       => 'log-sistem',
            'pegawai'    => $pegawai,
            'statistik'  => $this->model()->statistik(),
            'senaraiModul' => $modul,
            'log'        => $hasil['baris'],
            'jumlah'     => $hasil['jumlah'],
            'tapis'      => $tapis,
            'halaman'    => $halaman,
            'jumlahMuka' => $jumlahMuka,
            'perHalaman' => self::PER_HALAMAN,
        ]);
    }

    public function lihat(int $lid): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $log     = $this->model()->cari($lid);
        if ($log === null) {
            return redirect()->route('manager.logsistem')->with('warning', 'Rekod log tidak ditemui.');
        }

        $senarai = url_to('manager.logsistem');
        $rujukan = (string) $this->request->getServer('HTTP_REFERER');

        return view('manager/log_sistem/lihat', [
            'title'   => 'Butiran Log',
            'menu'    => 'log-sistem',
            'pegawai' => $pegawai,
            'log'     => $log,
            'butiran' => LogSistemModel::butiran($log['activity_detail']),
            'json'    => LogSistemModel::butiranJson($log['activity_detail']),
            // Paparan butiran: json (lalai) atau jadual
            'papar'   => $this->request->getGet('papar') === 'jadual' ? 'jadual' : 'json',
            'kembali' => preg_match('#^' . preg_quote($senarai, '#') . '/?(\?.*)?$#', $rujukan) ? $rujukan : $senarai,
        ]);
    }
}
