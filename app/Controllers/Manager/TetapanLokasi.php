<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\LokasiModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Menu "Tetapan Negeri & Bandar" (ID 25): senarai negeri & bandar untuk borang alamat
 * (sama seperti Utiliti::lokasi sistem lama).
 */
class TetapanLokasi extends ManagerController
{
    public const MENU        = 25;
    private const MODUL_LOG  = 'Tetapan Negeri & Bandar';
    public const PER_HALAMAN = [10, 25, 50, 100];

    /** jenis => label */
    public const JENIS = ['negeri' => 'Negeri', 'bandar' => 'Bandar'];

    protected $helpers = ['borang'];

    private function model(): LokasiModel
    {
        return model(LokasiModel::class);
    }

    private function senarai(string $jenis): RedirectResponse
    {
        return redirect()->route('manager.lokasi.jenis', [$jenis]);
    }

    public function index(string $jenis = 'negeri'): string|RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! isset(self::JENIS[$jenis])) {
            return redirect()->route('manager.lokasi');
        }

        $pilihanNegeri = $this->model()->pilihanNegeri();
        $carian = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $data   = [
            'title'         => 'Tetapan Negeri & Bandar',
            'menu'          => 'lokasi',
            'pegawai'       => $pegawai,
            'jenis'         => $jenis,
            'statistik'     => $this->model()->statistik(),
            'pilihanNegeri' => $pilihanNegeri,
            'carian'        => $carian,
            'negeri'        => '',
            'halaman'       => 1,
            'jumlahMuka'    => 1,
            'perHalaman'    => 0,
        ];

        if ($jenis === 'negeri') {
            $data['senarai'] = $this->model()->senaraiNegeri($carian);
            $data['jumlah']  = count($data['senarai']);

            return view('manager/lokasi', $data);
        }

        $negeri  = (string) $this->request->getGet('negeri');
        $negeri  = isset($pilihanNegeri[$negeri]) ? $negeri : '';
        $per     = (int) $this->request->getGet('per');
        $per     = in_array($per, self::PER_HALAMAN, true) ? $per : 25;
        $halaman = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senaraiBandar($carian, $negeri, $halaman, $per);
        $jumlahMuka = max(1, (int) ceil($jumlah / $per));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senaraiBandar($carian, $negeri, $halaman, $per);
        }

        return view('manager/lokasi', ['senarai' => $senarai, 'jumlah' => $jumlah, 'negeri' => $negeri, 'halaman' => $halaman, 'jumlahMuka' => $jumlahMuka, 'perHalaman' => $per] + $data);
    }

    public function simpan(string $jenis): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! isset(self::JENIS[$jenis])) {
            return redirect()->route('manager.lokasi');
        }

        $post  = fn (string $k): string => trim((string) $this->request->getPost($k));
        $gagal = fn (array $ralat): RedirectResponse => $this->senarai($jenis)->withInput()->with('errors', $ralat)->with('buka_dialog', 'dialog-' . $jenis);
        $ralat = [];

        if ($jenis === 'negeri') {
            $kodAsal   = $post('id');
            $kemaskini = $kodAsal !== '';
            if ($kemaskini && $this->model()->cariNegeri($kodAsal) === null) {
                return $this->senarai($jenis)->with('warning', 'Rekod negeri tidak ditemui.');
            }

            // Kod negeri tidak boleh diubah (dirujuk oleh rekod syarikat & bandar)
            $kod  = $kemaskini ? $kodAsal : $post('Kod_Negeri');
            $data = ['Negeri' => $post('Negeri'), 'Sortid' => $post('Sortid') === '' ? 0 : (int) $post('Sortid')];
            if (! $kemaskini) {
                if (preg_match('/^\d{2}$/', $kod) !== 1) {
                    $ralat['Kod_Negeri'] = 'Kod negeri mestilah 2 digit nombor (cth. 17).';
                } elseif ($this->model()->cariNegeri($kod) !== null) {
                    $ralat['Kod_Negeri'] = 'Kod negeri ' . $kod . ' telah wujud.';
                }
            }
            if ($data['Negeri'] === '' || mb_strlen($data['Negeri']) > 50) {
                $ralat['Negeri'] = 'Nama negeri wajib diisi (maksimum 50 aksara).';
            } elseif ($this->model()->namaNegeriWujud($data['Negeri'], $kemaskini ? $kod : null)) {
                $ralat['Negeri'] = 'Negeri ' . $data['Negeri'] . ' telah wujud.';
            }
            if (preg_match('/^\d{0,3}$/', $post('Sortid')) !== 1) {
                $ralat['Sortid'] = 'Susunan mestilah nombor antara 0 hingga 999.';
            }
            if ($ralat !== []) {
                return $gagal($ralat);
            }

            $kemaskini ? $this->model()->kemaskiniNegeri($kod, $data) : $this->model()->tambahNegeri(['Kod_Negeri' => $kod] + $data);
            $log   = ['Kod_Negeri' => $kod] + $data;
            $label = $data['Negeri'];
        } else {
            $id        = (int) $post('id');
            $kemaskini = $id > 0;
            if ($kemaskini && $this->model()->cariBandar($id) === null) {
                return $this->senarai($jenis)->with('warning', 'Rekod bandar tidak ditemui.');
            }

            $data = ['Daerah' => $post('Daerah'), 'nid' => $post('nid')];
            if ($this->model()->cariNegeri($data['nid']) === null) {
                $ralat['nid'] = 'Sila pilih negeri yang sah.';
            }
            if ($data['Daerah'] === '' || mb_strlen($data['Daerah']) > 50) {
                $ralat['Daerah'] = 'Nama bandar wajib diisi (maksimum 50 aksara).';
            } elseif ($ralat === [] && $this->model()->namaBandarWujud($data['Daerah'], $data['nid'], $kemaskini ? $id : null)) {
                $ralat['Daerah'] = 'Bandar ' . $data['Daerah'] . ' telah wujud dalam negeri tersebut.';
            }
            if ($ralat !== []) {
                return $gagal($ralat);
            }

            $log   = $data + ['did' => $this->model()->simpanBandar($data, $kemaskini ? $id : null)];
            $label = $data['Daerah'];
        }

        LogSistem::catat(($kemaskini ? 'Kemas Kini ' : 'Tambah ') . self::JENIS[$jenis], self::MODUL_LOG, $log, (int) $pegawai['id']);

        return $this->senarai($jenis)->with('success', self::JENIS[$jenis] . ' ' . $label . ' berjaya ' . ($kemaskini ? 'dikemas kini.' : 'ditambah.'));
    }

    public function padam(string $jenis, string $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! isset(self::JENIS[$jenis])) {
            return redirect()->route('manager.lokasi');
        }

        $rekod = $jenis === 'negeri' ? $this->model()->cariNegeri($id) : (ctype_digit($id) ? $this->model()->cariBandar((int) $id) : null);
        if ($rekod === null) {
            return $this->senarai($jenis)->with('warning', 'Rekod ' . strtolower(self::JENIS[$jenis]) . ' tidak ditemui.');
        }

        $aktiviti = 'Padam ' . self::JENIS[$jenis];
        $halangan = $jenis === 'negeri' ? $this->model()->halanganPadamNegeri($id) : $this->model()->halanganPadamBandar((int) $id);
        if ($halangan !== null) {
            LogSistem::catat($aktiviti, self::MODUL_LOG, $rekod, (int) $pegawai['id'], 'failed');

            return $this->senarai($jenis)->with('error', $halangan);
        }

        $ok = $jenis === 'negeri' ? $this->model()->padamNegeri($id) : $this->model()->padamBandar((int) $id);
        LogSistem::catat($aktiviti, self::MODUL_LOG, $rekod, (int) $pegawai['id'], $ok ? 'success' : 'failed');

        return $this->senarai($jenis)->with($ok ? 'success' : 'error', self::JENIS[$jenis] . ($ok ? ' berjaya dipadam.' : ' gagal dipadam.'));
    }
}
