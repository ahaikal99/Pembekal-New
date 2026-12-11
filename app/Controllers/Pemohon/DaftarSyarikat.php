<?php

namespace App\Controllers\Pemohon;

use App\Controllers\BaseController;
use App\Models\MaklumatLatarBelakangModel;
use App\Models\RujukanModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Pendaftaran syarikat baharu oleh pemohon.
 *
 * Aliran:
 *  1. Pemohon masukkan No. syarikat dan tekan "Semak" (semakan pada maklumat_latar_belakang.NoROC).
 *  2. Jika belum wujud, borang maklumat syarikat dipaparkan
 *     (No. syarikat format baru, No. TIN, nama syarikat, kategori, jenis pendaftaran).
 *
 * No. syarikat yang telah disemak disimpan dalam sesi supaya tidak boleh diubah pada langkah 2.
 */
class DaftarSyarikat extends BaseController
{
    private const SESI           = 'daftar_syarikat';
    private const TEMPOH_SESI    = 1800; // 30 minit
    private const HAD_SEMAK_MINIT = 15;

    public function index(): string
    {
        $rujukan = model(RujukanModel::class);

        return view('pemohon/daftar_syarikat', [
            'title'     => 'Daftar Syarikat',
            'noRoc'     => $this->noRocDisemak(),
            'kategori'  => $rujukan->kategori(),
            'jenis'     => $rujukan->jenisPendaftaran(),
        ]);
    }

    /** Langkah 1: semak No. syarikat. */
    public function semak(): RedirectResponse
    {
        $kembali = redirect()->route('pemohon.syarikat.daftar')->withInput();

        $kunci = 'semak-roc-' . session('pemohon.id');
        if (service('throttler')->check($kunci, self::HAD_SEMAK_MINIT, MINUTE) === false) {
            return $kembali->with('semak_ralat', 'Terlalu banyak semakan. Sila cuba semula selepas seminit.');
        }

        $noRoc = $this->normalkan((string) $this->request->getPost('no_roc'));

        if (! $this->validateData(['no_roc' => $noRoc], [
            'no_roc' => [
                'rules'  => 'required|max_length[50]|regex_match[/^[A-Z0-9][A-Z0-9\-\/]{2,49}$/]',
                'errors' => [
                    'required'    => 'Sila masukkan No. syarikat.',
                    'max_length'  => 'No. syarikat terlalu panjang.',
                    'regex_match' => 'No. syarikat hanya boleh mengandungi huruf, nombor, "-" dan "/".',
                ],
            ],
        ])) {
            return $kembali->with('semak_ralat', $this->validator->getError('no_roc'));
        }

        if (model(MaklumatLatarBelakangModel::class)->noRocWujud($noRoc)) {
            session()->remove(self::SESI);

            return $kembali->with('semak_wujud', $noRoc);
        }

        session()->set(self::SESI, ['no_roc' => $noRoc, 'masa' => time()]);

        return redirect()->route('pemohon.syarikat.daftar');
    }

    /** Batal semakan untuk menukar No. syarikat. */
    public function tukar(): RedirectResponse
    {
        session()->remove(self::SESI);

        return redirect()->route('pemohon.syarikat.daftar');
    }

    /** Langkah 2: sahkan maklumat syarikat. */
    public function simpan(): RedirectResponse
    {
        $noRoc = $this->noRocDisemak();
        if ($noRoc === null) {
            return redirect()->route('pemohon.syarikat.daftar')
                ->with('semak_ralat', 'Sesi semakan telah tamat. Sila semak No. syarikat semula.');
        }

        $rujukan  = model(RujukanModel::class);
        $syarikat = model(MaklumatLatarBelakangModel::class);

        $data = [
            'no_roc_baru' => preg_replace('/\D+/', '', (string) $this->request->getPost('no_roc_baru')),
            'no_tin'      => $this->normalkan((string) $this->request->getPost('no_tin')),
            'nama'        => mb_strtoupper(preg_replace('/\s+/u', ' ', trim((string) $this->request->getPost('nama')))),
            'kategori'    => (string) $this->request->getPost('kategori'),
            'jenis'       => (string) $this->request->getPost('jenis'),
        ];

        $idKategori = implode(',', array_column($rujukan->kategori(), 'id'));
        $senaraiJenis = array_column($rujukan->jenisPendaftaran(), null, 'id');
        $idJenis = implode(',', array_keys($senaraiJenis));

        $peraturan = [
            'jenis' => [
                'rules'  => "required|in_list[{$idJenis}]",
                'errors' => ['required' => 'Sila pilih jenis pendaftaran.', 'in_list' => 'Jenis pendaftaran tidak sah.'],
            ],
            'kategori' => [
                'rules'  => "required|in_list[{$idKategori}]",
                'errors' => ['required' => 'Sila pilih kategori.', 'in_list' => 'Kategori tidak sah.'],
            ],
            'nama' => [
                'rules'  => 'required|min_length[3]|max_length[255]',
                'errors' => [
                    'required'   => 'Sila masukkan nama syarikat.',
                    'min_length' => 'Nama syarikat terlalu pendek.',
                    'max_length' => 'Nama syarikat terlalu panjang.',
                ],
            ],
            'no_tin' => [
                'rules'  => 'required|regex_match[/^[A-Z]{1,2}[0-9]{8,13}$/]',
                'errors' => [
                    'required'    => 'Sila masukkan No. TIN.',
                    'regex_match' => 'Format No. TIN tidak sah. Contoh: C12345678090 atau IG12345678090',
                ],
            ],
            'no_roc_baru' => [
                'rules'  => 'permit_empty|regex_match[/^[0-9]{12}$/]',
                'errors' => ['regex_match' => 'No. syarikat format baru mestilah 12 digit. Contoh: 202301045678'],
            ],
        ];

        $ralat = [];
        if (! $this->validateData($data, $peraturan)) {
            $ralat = $this->validator->getErrors();
        }

        // Semakan tambahan berdasarkan jenis pendaftaran yang dipilih
        $jenis = $senaraiJenis[(int) $data['jenis']] ?? null;
        if ($jenis !== null) {
            if ($jenis['regex'] !== '' && @preg_match($jenis['regex'], $noRoc) === 0) {
                $ralat['jenis'] = 'No. syarikat ' . $noRoc . ' tidak sepadan dengan jenis pendaftaran ini. ' . $jenis['mesej'];
            }
            if ($jenis['kod'] === 'SSM' && $data['no_roc_baru'] === '' && ! isset($ralat['no_roc_baru'])) {
                $ralat['no_roc_baru'] = 'Sila masukkan No. syarikat format baru (12 digit) bagi pendaftaran SSM.';
            }
        }
        if (! isset($ralat['no_roc_baru']) && $syarikat->noRocBaruWujud($data['no_roc_baru'])) {
            $ralat['no_roc_baru'] = 'No. syarikat format baru ini telah didaftarkan.';
        }

        // Semak semula: mungkin telah didaftarkan sejak semakan langkah 1
        if ($syarikat->noRocWujud($noRoc)) {
            session()->remove(self::SESI);

            return redirect()->route('pemohon.syarikat.daftar')->with('semak_wujud', $noRoc);
        }

        if ($ralat !== []) {
            return redirect()->route('pemohon.syarikat.daftar')->withInput()->with('errors', $ralat);
        }

        // Cipta rekod dalam 5 jadual (satu transaksi)
        try {
            $baharu = $syarikat->daftarBaharu((int) session('pemohon.id'), [
                'no_roc'      => $noRoc,
                'no_roc_baru' => $data['no_roc_baru'],
                'no_tin'      => $data['no_tin'],
                'nama'        => $data['nama'],
                'kategori'    => (int) $data['kategori'],
                'jenis'       => (int) $data['jenis'],
            ]);
        } catch (\RuntimeException $e) {
            if ($syarikat->noRocWujud($noRoc)) {
                session()->remove(self::SESI);

                return redirect()->route('pemohon.syarikat.daftar')->with('semak_wujud', $noRoc);
            }
            log_message('error', 'Daftar syarikat gagal (loid {loid}, ROC {roc}): {msg}', [
                'loid' => session('pemohon.id'), 'roc' => $noRoc, 'msg' => $e->getMessage(),
            ]);

            return redirect()->route('pemohon.syarikat.daftar')->withInput()
                ->with('error', 'Pendaftaran tidak dapat disimpan. Sila cuba sebentar lagi.');
        }

        session()->remove(self::SESI);

        return redirect()->route('pemohon.permohonan', [$baharu['vid']])
            ->with('success', 'Syarikat berjaya didaftarkan. No. rujukan: ' . $baharu['no_rujukan']);
    }

    // ------------------------------------------------------------------

    /** No. syarikat yang telah lulus semakan langkah 1 (jika sesi masih sah). */
    private function noRocDisemak(): ?string
    {
        $sesi = session(self::SESI);

        if (! is_array($sesi) || (time() - (int) ($sesi['masa'] ?? 0)) > self::TEMPOH_SESI) {
            session()->remove(self::SESI);

            return null;
        }

        return (string) $sesi['no_roc'];
    }

    /** Huruf besar & buang semua ruang. */
    private function normalkan(string $nilai): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', $nilai));
    }
}
