<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Libraries\PenghantarEmel;
use App\Models\TemplatEmelModel;
use App\Models\TetapanSistemModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menu "Tetapan SMTP" (ID 23): pelayan & identiti pengirim emel automatik, serta emel ujian.
 * Kunci tetapan sama dengan sistem lama (system_settings: smtp_*).
 */
class TetapanSmtp extends ManagerController
{
    public const MENU       = 23;
    private const MODUL_LOG = 'Tetapan SMTP';

    protected $helpers = ['borang'];

    private function model(): TetapanSistemModel
    {
        return model(TetapanSistemModel::class);
    }

    public function index(): string
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $smtp    = $this->model()->smtp();
        $butiran = $this->model()->butiran(['smtp_host']);

        return view('manager/tetapan_smtp', [
            'title'       => 'Tetapan SMTP',
            'menu'        => 'tetapan-smtp',
            'pegawai'     => $pegawai,
            'smtp'        => ['kata_laluan' => ''] + $smtp,     // kata laluan tidak dihantar ke paparan
            'adaKataLaluan' => $smtp['kata_laluan'] !== '',
            'lengkap'     => TetapanSistemModel::smtpLengkap($smtp),
            'dikemaskini' => $butiran['smtp_host']['dikemaskini'],
            'oleh'        => $butiran['smtp_host']['oleh'],
        ]);
    }

    public function simpan(): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $asal    = $this->model()->smtp();
        $teks    = fn (string $k): string => trim((string) $this->request->getPost($k));

        $d = [
            'host'     => mb_strtolower((string) preg_replace('#^(ssl|tls)://#i', '', $teks('host'))),
            'port'     => $teks('port'),
            'kripto'   => $teks('kripto'),
            'pengguna' => $teks('pengguna'),
            'emel'     => mb_strtolower($teks('emel')),
            'nama'     => (string) preg_replace('/\s+/u', ' ', $teks('nama')),
            'masa'     => $teks('masa'),
        ];
        $kataLaluan = (string) $this->request->getPost('kata_laluan');
        // Kata laluan tidak disimpan dalam input lama (sesi) jika borang dikembalikan kerana ralat
        $this->request->setGlobal('post', array_diff_key((array) $this->request->getPost(), ['kata_laluan' => true]));

        $ralat = [];
        if (! $this->validateData($d, [
            'host'     => ['rules' => 'required|max_length[255]|regex_match[/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)*$/]', 'errors' => [
                'required' => 'Sila masukkan host SMTP.', 'max_length' => 'Host SMTP terlalu panjang.', 'regex_match' => 'Host SMTP tidak sah. Contoh: smtp.gmail.com',
            ]],
            'port'     => ['rules' => 'required|is_natural_no_zero|less_than_equal_to[65535]', 'errors' => [
                'required' => 'Sila masukkan port.', 'is_natural_no_zero' => 'Port mesti nombor antara 1 hingga 65535.', 'less_than_equal_to' => 'Port mesti nombor antara 1 hingga 65535.',
            ]],
            'kripto'   => ['rules' => 'permit_empty|in_list[tls,ssl]', 'errors' => ['in_list' => 'Sila pilih enkripsi.']],
            'pengguna' => ['rules' => 'required|max_length[255]', 'errors' => ['required' => 'Sila masukkan username SMTP.', 'max_length' => 'Username SMTP terlalu panjang.']],
            'emel'     => ['rules' => 'required|valid_email|max_length[255]', 'errors' => ['required' => 'Sila masukkan alamat emel pengirim.', 'valid_email' => 'Alamat emel pengirim tidak sah.', 'max_length' => 'Alamat emel pengirim terlalu panjang.']],
            'nama'     => ['rules' => 'required|max_length[100]', 'errors' => ['required' => 'Sila masukkan nama pengirim.', 'max_length' => 'Nama pengirim tidak boleh melebihi 100 aksara.']],
            'masa'     => ['rules' => 'required|is_natural|greater_than_equal_to[5]|less_than_equal_to[60]', 'errors' => [
                'required' => 'Sila masukkan had masa.', 'is_natural' => 'Had masa mesti antara 5 hingga 60 saat.',
                'greater_than_equal_to' => 'Had masa mesti antara 5 hingga 60 saat.', 'less_than_equal_to' => 'Had masa mesti antara 5 hingga 60 saat.',
            ]],
        ])) {
            $ralat = $this->validator->getErrors();
        }

        // Kata laluan kosong = kekalkan kata laluan sedia ada
        if ($d['host'] === 'smtp.gmail.com') {
            $kataLaluan = (string) preg_replace('/\s+/', '', $kataLaluan);
            $semak      = $kataLaluan !== '' ? $kataLaluan : $asal['kata_laluan'];
            if ($semak !== '' && strlen($semak) !== 16) {
                $ralat['kata_laluan'] = 'Gmail memerlukan Google App Password 16 aksara (bukan kata laluan akaun biasa). Nilai ini mempunyai ' . strlen($semak) . ' aksara.';
            }
        }
        if (strlen($kataLaluan) > 255) {
            $ralat['kata_laluan'] = 'Kata laluan SMTP terlalu panjang.';
        }
        if ($kataLaluan === '' && $asal['kata_laluan'] === '') {
            $ralat['kata_laluan'] ??= 'Sila masukkan kata laluan SMTP.';
        }
        if ($ralat !== []) {
            return redirect()->route('manager.tetapansmtp')->withInput()->with('errors', $ralat);
        }

        $baharu = ['host' => $d['host'], 'port' => (string) (int) $d['port'], 'kripto' => $d['kripto'], 'pengguna' => $d['pengguna'], 'emel' => $d['emel'], 'nama' => $d['nama'], 'masa' => (string) (int) $d['masa']];
        if ($kataLaluan !== '') {
            $baharu['kata_laluan'] = $kataLaluan;
        }
        $berubah = array_filter($baharu, static fn (string $v, string $k): bool => $v !== (string) $asal[$k], ARRAY_FILTER_USE_BOTH);
        if ($berubah === []) {
            return redirect()->route('manager.tetapansmtp')->with('info', 'Tiada perubahan pada tetapan SMTP.');
        }

        $simpan = ['smtp_protocol' => 'smtp'];
        foreach ($berubah as $medan => $v) {
            $simpan[TetapanSistemModel::SMTP[$medan]] = $v;
        }
        if (! $this->model()->simpanBanyak($simpan, (int) $pegawai['id'])) {
            return redirect()->route('manager.tetapansmtp')->withInput()->with('error', 'Tetapan SMTP gagal disimpan. Sila cuba lagi.');
        }
        // Kata laluan tidak direkodkan dalam log
        LogSistem::catat('Kemas Kini Tetapan SMTP', self::MODUL_LOG, [
            'medan' => array_keys($berubah), 'host' => $d['host'], 'port' => (int) $d['port'], 'username' => $d['pengguna'],
        ], (int) $pegawai['id']);

        return redirect()->route('manager.tetapansmtp')->with('success', 'Tetapan SMTP telah disimpan. Hantar emel ujian untuk memastikan ia berfungsi.');
    }

    public function uji(): RedirectResponse
    {
        $pegawai  = $this->wajibMenu(self::MENU);
        $penerima = mb_strtolower(trim((string) $this->request->getPost('penerima')));
        if (! filter_var($penerima, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('manager.tetapansmtp')->withInput()->with('errors', ['penerima' => 'Sila masukkan alamat emel ujian yang sah.']);
        }

        $penghantar = Factories::libraries(PenghantarEmel::class);
        $berjaya    = $penghantar->hantar(
            $penerima,
            'Ujian SMTP Sistem Pembekal PAIP',
            TemplatEmelModel::bungkus('<h2>Ujian SMTP berjaya</h2><p>Ini ialah emel ujian daripada Tetapan SMTP Sistem Pembekal PAIP.</p><p>Dihantar oleh ' . esc((string) $pegawai['nama']) . ' pada ' . date('d/m/Y, g:i a') . '.</p>')
        );
        LogSistem::catat('Hantar Emel Ujian SMTP', self::MODUL_LOG, ['penerima' => $penerima, 'ralat' => $berjaya ? null : $penghantar->ralat()], (int) $pegawai['id'], $berjaya ? 'success' : 'failed');

        return $berjaya
            ? redirect()->route('manager.tetapansmtp')->with('success', 'Emel ujian telah dihantar ke ' . $penerima . '. Semak peti masuk (dan folder spam).')
            : redirect()->route('manager.tetapansmtp')->withInput()->with('error', 'Emel ujian gagal dihantar. ' . $penghantar->ralat());
    }
}
