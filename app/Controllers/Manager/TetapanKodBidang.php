<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\KodBidangModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menu "Tetapan Kod Bidang" (ID 14): urus kod bidang KKM, CIDB & SPAN yang dipilih
 * pemohon dalam borang permohonan (sama seperti Utiliti::kod_bidang sistem lama).
 */
class TetapanKodBidang extends ManagerController
{
    public const MENU         = 14;
    private const MODUL_LOG   = 'Tetapan Kod Bidang';
    public const PER_HALAMAN  = [10, 25, 50, 100];

    protected $helpers = ['borang'];

    private function model(): KodBidangModel
    {
        return model(KodBidangModel::class);
    }

    private function senarai(string $jenis): RedirectResponse
    {
        return redirect()->route('manager.kodbidang.jenis', [$jenis]);
    }

    public function index(string $jenis = 'kkm'): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! isset(KodBidangModel::JENIS[$jenis])) {
            return redirect()->route('manager.kodbidang');
        }

        $kumpulan = $this->model()->kumpulan($jenis);
        $carian   = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $tapis    = (string) $this->request->getGet('kumpulan');
        $tapis    = isset($kumpulan[$tapis]) ? $tapis : '';
        $per      = (int) $this->request->getGet('per');
        $per      = in_array($per, self::PER_HALAMAN, true) ? $per : 25;
        $halaman  = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senarai($jenis, $carian, $tapis, $halaman, $per);
        $jumlahMuka = max(1, (int) ceil($jumlah / $per));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senarai($jenis, $carian, $tapis, $halaman, $per);
        }

        return view('manager/kod_bidang', [
            'title'      => 'Tetapan Kod Bidang',
            'menu'       => 'kod-bidang',
            'pegawai'    => $pegawai,
            'jenis'      => $jenis,
            'statistik'  => $this->model()->statistik(),
            'kumpulan'   => $kumpulan,
            'senarai'    => $senarai,
            'jumlah'     => $jumlah,
            'halaman'    => $halaman,
            'jumlahMuka' => $jumlahMuka,
            'perHalaman' => $per,
            'carian'     => $carian,
            'tapis'      => $tapis,
        ]);
    }

    public function simpan(string $jenis): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! isset(KodBidangModel::JENIS[$jenis])) {
            return redirect()->route('manager.kodbidang');
        }

        $id        = (int) $this->request->getPost('id');
        $kemaskini = $id > 0;
        $label     = KodBidangModel::JENIS[$jenis][0];
        if ($kemaskini && $this->model()->cari($jenis, $id) === null) {
            return $this->senarai($jenis)->with('warning', 'Rekod kod bidang tidak ditemui.');
        }

        $post  = fn (string $k): string => trim((string) $this->request->getPost($k));
        $ralat = [];
        if ($jenis === 'kkm') {
            $data = ['bidang' => $post('bidang'), 'subBidang' => $post('subBidang'), 'pecahanSubBidang' => $post('pecahanSubBidang'), 'keterangan' => $post('keterangan')];
            if (! isset($this->model()->kumpulan('kkm')[$data['bidang']])) {
                $ralat['bidang'] = 'Sila pilih bidang yang sah.';
            }
            if (preg_match('/^\d{2}$/', $data['subBidang']) !== 1) {
                $ralat['subBidang'] = 'Sub bidang mestilah 2 digit nombor (cth. 01).';
            }
            if (preg_match('/^\d{2}$/', $data['pecahanSubBidang']) !== 1) {
                $ralat['pecahanSubBidang'] = 'Pecahan sub bidang mestilah 2 digit nombor (cth. 01).';
            }
            if ($data['keterangan'] === '' || mb_strlen($data['keterangan']) > 255) {
                $ralat['keterangan'] = 'Keterangan wajib diisi (maksimum 255 aksara).';
            }
            $kod = $data['bidang'] . $data['subBidang'] . $data['pecahanSubBidang'];
        } elseif ($jenis === 'cidb') {
            $data = ['pengkhususan' => mb_strtoupper($post('pengkhususan')), 'deskripsi' => $post('deskripsi'), 'kategori' => $post('kategori')];
            if (preg_match('/^[A-Z0-9]{1,5}$/', $data['pengkhususan']) !== 1) {
                $ralat['pengkhususan'] = 'Kod pengkhususan wajib diisi (huruf / nombor, maksimum 5 aksara).';
            }
            if (! isset($this->model()->kumpulan('cidb')[$data['kategori']])) {
                $ralat['kategori'] = 'Sila pilih kategori CIDB yang sah.';
            }
            if ($data['deskripsi'] === '' || mb_strlen($data['deskripsi']) > 255) {
                $ralat['deskripsi'] = 'Deskripsi wajib diisi (maksimum 255 aksara).';
            }
            $kod = $data['pengkhususan'];
        } else {
            $data = ['Kelas' => mb_strtoupper($post('Kelas'))];
            if ($data['Kelas'] === '' || mb_strlen($data['Kelas']) > 50) {
                $ralat['Kelas'] = 'Kelas SPAN wajib diisi (maksimum 50 aksara).';
            }
            $kod = $data['Kelas'];
        }

        if ($ralat === [] && $this->model()->pendua($jenis, $data, $kemaskini ? $id : null)) {
            $ralat[array_key_first($data)] = 'Kod ' . $kod . ' telah wujud.';
        }

        $aktiviti = ($kemaskini ? 'Kemas Kini' : 'Tambah') . ' Kod Bidang ' . $label;
        if ($ralat !== []) {
            return $this->senarai($jenis)->withInput()->with('errors', $ralat)->with('buka_dialog', 'dialog-kod');
        }

        $id = $this->model()->simpan($jenis, $data, $kemaskini ? $id : null);
        LogSistem::catat($aktiviti, self::MODUL_LOG, $data + ['id' => $id], (int) $pegawai['id']);

        return $this->senarai($jenis)->with('success', 'Kod bidang ' . $label . ' (' . $kod . ') berjaya ' . ($kemaskini ? 'dikemas kini.' : 'ditambah.'));
    }

    public function padam(string $jenis, int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! isset(KodBidangModel::JENIS[$jenis])) {
            return redirect()->route('manager.kodbidang');
        }

        $rekod = $this->model()->cari($jenis, $id);
        if ($rekod === null) {
            return $this->senarai($jenis)->with('warning', 'Rekod kod bidang tidak ditemui.');
        }

        $ok = $this->model()->padam($jenis, $id);
        LogSistem::catat('Padam Kod Bidang ' . KodBidangModel::JENIS[$jenis][0], self::MODUL_LOG, $rekod, (int) $pegawai['id'], $ok ? 'success' : 'failed');

        return $this->senarai($jenis)->with($ok ? 'success' : 'error', $ok ? 'Kod bidang berjaya dipadam.' : 'Kod bidang gagal dipadam.');
    }
}
