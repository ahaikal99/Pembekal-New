<?php

namespace App\Controllers\Pemohon;

use App\Libraries\DokumenPermohonan;
use App\Libraries\LampiranAduan;
use App\Libraries\StatusPermohonan;
use App\Models\BayaranModel;
use App\Models\PermohonanModel;
use App\Models\RujukanModel;
use App\Models\TetapanSistemModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Borang permohonan syarikat (5 bahagian + akuan):
 *   1. Maklumat Latar Belakang  2. Maklumat Perniagaan  3. Dokumen
 *   4. Maklumat Pendaftaran      5. Senarai Semak          6. Akuan & Hantar
 *
 * Setiap bahagian disimpan berasingan (POST -> redirect). Semua tindakan memastikan
 * syarikat milik pengguna semasa dan permohonan belum dikunci (dihantar).
 */
class Permohonan extends PemohonController
{
    /** slug => [tajuk, keterangan, fail paparan] — susunan langkah */
    public const BAHAGIAN = [
        'latar-belakang' => ['Maklumat Latar Belakang', 'Butiran pendaftaran, alamat dan perhubungan syarikat.', 'latar_belakang'],
        'perniagaan'     => ['Maklumat Perniagaan', 'Kewangan syarikat, pemilik saham, pengarah, projek dan pelanggan utama.', 'perniagaan'],
        'dokumen'        => ['Dokumen', 'Muat naik sijil-sijil yang dimiliki oleh syarikat.', 'dokumen'],
        'pendaftaran'    => ['Maklumat Pendaftaran', 'Kod bidang KKM, gred CIDB, permit SPAN dan lesen Suruhanjaya Tenaga.', 'pendaftaran'],
        'senarai-semak'  => ['Senarai Semak', 'Sahkan dokumen sokongan yang akan diserahkan ke kaunter PAIP.', 'senarai_semak'],
        'akuan'          => ['Akuan & Hantar', 'Baca perakuan, sahkan maklumat dan hantar permohonan kepada PAIP.', 'akuan'],
    ];

    /** Bahagian pertama tambahan bagi pendaftaran yang tamat tempoh / pembaharuan yang baru dibayar. */
    public const BAHAGIAN_PEMBAHARUAN = ['pembaharuan' => ['Notis Pembaharuan', 'Pemberitahuan dan bayaran pembaharuan pendaftaran syarikat.', 'pembaharuan']];

    /** Bahagian borang yang mesti lengkap sebelum permohonan boleh dihantar. */
    private const BAHAGIAN_BORANG = ['latar-belakang', 'perniagaan', 'dokumen', 'pendaftaran', 'senarai-semak'];

    protected $helpers = ['borang'];

    // ==================================================================
    // Paparan
    // ==================================================================

    /** Bawa ke bahagian pertama yang belum lengkap. */
    public function index(int $vid): RedirectResponse
    {
        $lb     = $this->syarikat($vid);
        $status = $this->model()->statusBahagian($vid, $lb);
        $slug   = match (true) {
            BayaranModel::perluBaharui($lb)   => 'pembaharuan',
            PermohonanModel::bolehUbah($lb)   => array_key_first(array_filter($status, static fn (bool $v): bool => ! $v)) ?? array_key_first(self::BAHAGIAN),
            default                           => 'akuan', // telah dihantar: papar ringkasan penghantaran
        };

        session()->keepFlashdata(['success', 'error', 'warning', 'info']);

        return redirect()->to(url_to('pemohon.permohonan.bahagian', $vid, $slug));
    }

    public function bahagian(int $vid, string $slug): string
    {
        $lb           = $this->syarikat($vid);
        $perluBaharui = BayaranModel::perluBaharui($lb);
        $bahagian     = ($perluBaharui || in_array((int) $lb['status'], StatusPermohonan::PEMBAHARUAN, true) ? self::BAHAGIAN_PEMBAHARUAN : []) + self::BAHAGIAN;
        if (! isset($bahagian[$slug])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $m = $this->model();
        $m->pastikanRekod($vid);
        $rujukan = model(RujukanModel::class);

        $data = [
            'title'     => $bahagian[$slug][0] . ' · ' . $lb['NoRujukan'],
            'vid'       => $vid,
            'slug'      => $slug,
            'lb'        => $lb,
            'bahagian'  => $bahagian,
            'status'    => $m->statusBahagian($vid, $lb),
            // Tamat tempoh: borang hanya dibuka selepas bayaran pembaharuan
            'bolehUbah' => ! $perluBaharui && PermohonanModel::bolehUbah($lb),
            'perluBaharui' => $perluBaharui,
            'dipulangkan' => null,
        ];
        if ($data['bolehUbah'] && in_array((int) $lb['status'], StatusPermohonan::PERLU_KEMASKINI, true)) {
            $data['dipulangkan'] = $m->ulasanDipulangkan([$vid])[$vid] ?? ['jenis' => '', 'ulasan' => '', 'tarikhmasa' => ''];
        }

        if (isset($bahagian['pembaharuan'])) {
            $data['status']['pembaharuan'] = ! $perluBaharui;
        }
        if ($perluBaharui) {
            $data['status']['akuan'] = false; // Lock 1 di sini bermaksud tamat tempoh, bukan telah dihantar
        }

        switch ($slug) {
            case 'pembaharuan':
                $data['amaun'] = (float) model(TetapanSistemModel::class)->dapat(TetapanSistemModel::BAYARAN_PEMBAHARUAN);
                break;

            case 'latar-belakang':
                $data += [
                    'jenisDaftar' => array_column($rujukan->jenisPendaftaran(), null, 'id'),
                    'kategori'    => array_column($rujukan->kategori(), 'nama', 'id'),
                    'organisasi'  => $rujukan->jenisOrganisasi(),
                    'negeri'      => $rujukan->negeri(),
                    'bandar'      => $rujukan->bandar(),
                ];
                break;

            case 'perniagaan':
                $pn   = $m->perniagaan($vid);
                $vbid = (int) ($pn['vbid'] ?? 0);
                $data += [
                    'pn'         => $pn,
                    'bank'       => $rujukan->bank(),
                    'jenisKerja' => $rujukan->jenisKerja(),
                    'senarai'    => array_map(static fn (string $j): array => $m->senarai($j, $vbid), array_combine(array_keys(PermohonanModel::SENARAI), array_keys(PermohonanModel::SENARAI))),
                ];
                break;

            case 'dokumen':
                $data['pd'] = $m->pendaftaran($vid);
                break;

            case 'pendaftaran':
                $pd   = $m->pendaftaran($vid);
                $vrid = (int) ($pd['vrid'] ?? 0);
                $data += [
                    'pd'           => $pd,
                    'kkm'          => $m->kodKkm($vrid),
                    'cidb'         => $m->cidb($vrid),
                    'span'         => $m->span($vrid),
                    'rujukanKkm'   => $rujukan->kodKkm(),
                    'kategoriKkm'  => $rujukan->kategoriKkm(),
                    'gredCidb'     => $rujukan->cidbGred(),
                    'kategoriCidb' => $rujukan->cidbKategori(),
                    'pengkhususan' => $rujukan->cidbPengkhususan(),
                    'kelasSpan'    => $rujukan->kelasSpan(),
                ];
                break;

            case 'senarai-semak':
                $data['semak'] = $m->semak($vid);
                break;

            case 'akuan':
                $data['akuan']       = $m->akuan($vid);
                $data['belumLengkap'] = array_values(array_filter(self::BAHAGIAN_BORANG, static fn (string $s): bool => ! $data['status'][$s]));
                break;
        }

        // Kandungan bahagian dijana dahulu; medan dikunci jika permohonan telah dihantar
        borang_kunci(! $data['bolehUbah']);
        $data['kandungan'] = view('pemohon/permohonan/' . $bahagian[$slug][2], $data, ['saveData' => false]);

        return view('pemohon/permohonan/index', $data, ['saveData' => false]);
    }

    /**
     * Cetak maklumat permohonan (A4): bahagian yang diisi oleh pemohon sahaja —
     * tanpa semakan pihak ketiga / keputusan; senarai semak hanya jawapan pemohon.
     */
    public function cetak(int $vid): string
    {
        $lb   = $this->syarikat($vid);
        $m    = $this->model();
        $p    = model(PenyemakModel::class)->cari($vid) ?? $lb;
        $pn   = $m->perniagaan($vid);
        $vbid = (int) ($pn['vbid'] ?? 0);
        $pd   = $m->pendaftaran($vid);
        $vrid = (int) ($pd['vrid'] ?? 0);
        $rujukan = model(RujukanModel::class);
        $jenis   = array_keys(PermohonanModel::SENARAI);

        return view('manager/syarikat/cetak_permohonan', [
            'modPemohon'  => true,
            'syarikat'    => [],
            'pegawai'     => ['nama' => (string) ($this->pengguna()['first_name'] ?? '')],
            'p'           => $p,
            'perniagaan'  => $pn,
            'senarai'     => array_combine($jenis, array_map(static fn (string $j): array => $vbid > 0 ? $m->senarai($j, $vbid) : [], $jenis)),
            'daftar'      => $pd,
            'kkm'         => $vrid > 0 ? $m->kodKkm($vrid) : [],
            'cidb'        => $vrid > 0 ? model(PenyemakModel::class)->cidb($vrid) : [],
            'span'        => $vrid > 0 ? $m->span($vrid) : [],
            'semak'       => $m->semak($vid),
            'pihakKetiga' => [],
            'keputusan'   => null,
            'keputusanPelulus' => null,
            'rekod'       => [],
            'bank'        => $rujukan->bank(),
            'jenisKerja'  => $rujukan->jenisKerja(),
        ]);
    }

    /** Borang untuk ditandatangani & diserahkan ke kaunter (Ikrar Bebas Rasuah: PDF rasmi untuk dimuat turun). */
    public const BORANG_CETAK = ['perakuan' => 'Perakuan Pendaftaran'];

    public function cetakBorang(int $vid, string $jenis): string
    {
        if (! isset(self::BORANG_CETAK[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $lb = $this->syarikat($vid);

        // Perakuan mengikut templat rasmi PAIP (Surat-Akuan.pdf)
        return view('pemohon/permohonan/cetak_perakuan', ['p' => model(PenyemakModel::class)->cari($vid) ?? $lb]);
    }

    // ==================================================================
    // 1. Maklumat latar belakang
    // ==================================================================

    public function simpanLatarBelakang(int $vid): RedirectResponse
    {
        $lb      = $this->syarikatBolehUbah($vid);
        $rujukan = model(RujukanModel::class);
        $teks    = fn (string $k): string => trim(preg_replace('/\s+/u', ' ', (string) $this->request->getPost($k)));
        $besar   = static fn (string $v): string => mb_strtoupper($v);

        $d = [
            'JenisNoPendaftaran' => $teks('JenisNoPendaftaran'),
            'isNoROCBaru'        => $teks('isNoROCBaru'),
            'NoROCBaru'          => strtoupper(str_replace(' ', '', $teks('NoROCBaru'))),
            'NoTIN'              => strtoupper(str_replace(' ', '', $teks('NoTIN'))),
            'Kategori'           => $teks('Kategori'),
            'JenisOrganisasi'    => $teks('JenisOrganisasi'),
            'TarikhPenubuhan'    => $teks('TarikhPenubuhan'),
            'NamaSyarikat'       => $besar($teks('NamaSyarikat')),
            'Keterangan'         => $besar($teks('Keterangan')),
            'AlamatSyarikat'     => $besar($teks('AlamatSyarikat')),
            'Poskod'             => $teks('Poskod'),
            'Negeri'             => $teks('Negeri'),
            'Bandar'             => $teks('Bandar'),
            'AlamatPerniagaan'   => $besar($teks('AlamatPerniagaan')),
            'Poskod1'            => $teks('Poskod1'),
            'Negeri1'            => $teks('Negeri1'),
            'Bandar1'            => $teks('Bandar1'),
            'Email'              => strtolower($teks('Email')),
            'NoTel'              => $teks('NoTel'),
            'NoFax'              => $teks('NoFax'),
            'NamaPegawai'        => $besar($teks('NamaPegawai')),
            'Jawatan'            => $besar($teks('Jawatan')),
            'NoTelBimbit'        => $teks('NoTelBimbit'),
        ];

        $senarai  = static fn (array $a): string => implode(',', array_keys($a));
        $jenis    = array_column($rujukan->jenisPendaftaran(), null, 'id');
        $negeri   = $rujukan->negeri();
        $bandar   = array_column($rujukan->bandar(), null, 'id');
        $telefon  = 'regex_match[/^[0-9+\-\s]{7,20}$/]';
        $ralatTel = 'Format nombor telefon tidak sah.';

        $peraturan = [
            'JenisNoPendaftaran' => ['required|in_list[' . $senarai($jenis) . ']', ['required' => 'Sila pilih jenis no. pendaftaran.', 'in_list' => 'Pilihan tidak sah.']],
            'isNoROCBaru'        => ['required|in_list[0,1]', ['required' => 'Sila pilih Ya atau Tidak.', 'in_list' => 'Pilihan tidak sah.']],
            'NoTIN'              => ['required|regex_match[/^[A-Z]{1,2}[0-9]{8,13}$/]', ['required' => 'Sila masukkan No. TIN.', 'regex_match' => 'Format No. TIN tidak sah. Contoh: C12345678090']],
            'Kategori'           => ['required|in_list[' . implode(',', array_column($rujukan->kategori(), 'id')) . ']', ['required' => 'Sila pilih kategori.', 'in_list' => 'Pilihan tidak sah.']],
            'JenisOrganisasi'    => ['required|in_list[' . $senarai($rujukan->jenisOrganisasi()) . ']', ['required' => 'Sila pilih jenis organisasi.', 'in_list' => 'Pilihan tidak sah.']],
            'TarikhPenubuhan'    => ['required|valid_date[Y-m-d]', ['required' => 'Sila masukkan tarikh penubuhan.', 'valid_date' => 'Tarikh tidak sah.']],
            'NamaSyarikat'       => ['required|min_length[3]|max_length[255]', ['required' => 'Sila masukkan nama syarikat.', 'min_length' => 'Nama syarikat terlalu pendek.', 'max_length' => 'Nama syarikat terlalu panjang.']],
            'Keterangan'         => ['required|max_length[255]', ['required' => 'Sila nyatakan skop perniagaan.', 'max_length' => 'Maksimum 255 aksara.']],
            'Email'              => ['required|valid_email|max_length[50]', ['required' => 'Sila masukkan e-mel syarikat.', 'valid_email' => 'Format e-mel tidak sah.', 'max_length' => 'E-mel terlalu panjang (maksimum 50 aksara).']],
            'NoTel'              => ['required|' . $telefon, ['required' => 'Sila masukkan no. telefon pejabat.', 'regex_match' => $ralatTel]],
            'NoFax'              => ['permit_empty|' . $telefon, ['regex_match' => 'Format nombor faks tidak sah.']],
            'NamaPegawai'        => ['required|max_length[255]', ['required' => 'Sila masukkan nama pegawai utama.']],
            'Jawatan'            => ['required|max_length[50]', ['required' => 'Sila masukkan jawatan.', 'max_length' => 'Maksimum 50 aksara.']],
            'NoTelBimbit'        => ['required|' . $telefon, ['required' => 'Sila masukkan no. telefon bimbit.', 'regex_match' => $ralatTel]],
        ];
        foreach (['' => 'syarikat', '1' => 'perniagaan'] as $s => $nama) {
            $peraturan['Alamat' . ($s === '' ? 'Syarikat' : 'Perniagaan')] = ['required|max_length[255]', ['required' => "Sila masukkan alamat {$nama}.", 'max_length' => 'Maksimum 255 aksara.']];
            $peraturan['Poskod' . $s] = ['required|regex_match[/^[0-9]{5}$/]', ['required' => 'Sila masukkan poskod.', 'regex_match' => 'Poskod mestilah 5 digit.']];
            $peraturan['Negeri' . $s] = ['required|in_list[' . $senarai($negeri) . ']', ['required' => 'Sila pilih negeri.', 'in_list' => 'Pilihan tidak sah.']];
            $peraturan['Bandar' . $s] = ['required|in_list[' . $senarai($bandar) . ']', ['required' => 'Sila pilih bandar.', 'in_list' => 'Pilihan tidak sah.']];
        }

        $ralat = $this->sahkan($d, $peraturan);

        // Semakan bersyarat
        if ($d['isNoROCBaru'] === '1' && ! isset($ralat['NoROCBaru'])) {
            $kodJenis = $jenis[(int) $d['JenisNoPendaftaran']]['kod'] ?? '';
            if ($d['NoROCBaru'] === '') {
                $ralat['NoROCBaru'] = 'Sila masukkan No. daftar baru.';
            } elseif ($kodJenis === 'SSM' && preg_match('/^[0-9]{12}$/', $d['NoROCBaru']) !== 1) {
                $ralat['NoROCBaru'] = 'No. SSM format baru mestilah 12 digit. Contoh: 202301045678';
            } elseif (preg_match('/^[A-Z0-9\-\/]{3,30}$/', $d['NoROCBaru']) !== 1) {
                $ralat['NoROCBaru'] = 'No. daftar baru hanya boleh mengandungi huruf, nombor, "-" dan "/".';
            } elseif ($this->model()->noRocBaruDigunakan($d['NoROCBaru'], $vid)) {
                $ralat['NoROCBaru'] = 'No. daftar baru ini telah digunakan oleh syarikat lain.';
            }
        }
        if (! isset($ralat['TarikhPenubuhan']) && $d['TarikhPenubuhan'] > date('Y-m-d')) {
            $ralat['TarikhPenubuhan'] = 'Tarikh penubuhan tidak boleh melebihi hari ini.';
        }
        foreach (['' => 'Bandar', '1' => 'Bandar1'] as $s => $mBandar) {
            if (! isset($ralat[$mBandar]) && $d[$mBandar] !== '' && ($bandar[$d[$mBandar]]['negeri'] ?? '') !== $d['Negeri' . $s]) {
                $ralat[$mBandar] = 'Bandar tidak berada dalam negeri yang dipilih.';
            }
        }

        if ($ralat !== []) {
            return $this->gagal($vid, 'latar-belakang', $ralat);
        }

        if ($d['isNoROCBaru'] === '0') {
            $d['NoROCBaru'] = trim((string) $lb['NoROCBaru']) !== '' ? $lb['NoROCBaru'] : null;
        }
        $d['isNoROCBaru'] = (int) $d['isNoROCBaru'];
        $d['NoFax']       = $d['NoFax'] !== '' ? $d['NoFax'] : null;

        $this->model()->simpanLatarBelakang($vid, $d);

        return $this->berjaya($vid, 'latar-belakang', 'Maklumat latar belakang telah disimpan.');
    }

    // ==================================================================
    // 2. Maklumat perniagaan
    // ==================================================================

    public function simpanPerniagaan(int $vid): RedirectResponse
    {
        $this->syarikatBolehUbah($vid);
        $teks = fn (string $k): string => trim(preg_replace('/\s+/u', ' ', (string) $this->request->getPost($k)));
        $wang = fn (string $k): string => preg_replace('/[^0-9.]/', '', $teks($k));

        $d = [
            'DaganganTahunanSyarikat' => $wang('DaganganTahunanSyarikat'),
            'ModalBerbayar'           => $wang('ModalBerbayar'),
            'BankUtama'               => $teks('BankUtama'),
            'cawanganBank'            => mb_strtoupper($teks('cawanganBank')),
            'NoAkaun'                 => str_replace(' ', '', $teks('NoAkaun')),
            'KemudahanKredit'         => $teks('KemudahanKredit'),
            'TarafBumiputra'          => $teks('TarafBumiputra'),
            'PeratusanMilikBumiputra' => $wang('PeratusanMilikBumiputra'),
        ];

        $ralat = $this->sahkan($d, [
            'DaganganTahunanSyarikat' => ['required|decimal|max_length[20]', ['required' => 'Sila masukkan dagangan tahunan.', 'decimal' => 'Masukkan nilai dalam RM.', 'max_length' => 'Nilai terlalu besar.']],
            'ModalBerbayar'           => ['required|decimal|max_length[20]', ['required' => 'Sila masukkan modal berbayar.', 'decimal' => 'Masukkan nilai dalam RM.', 'max_length' => 'Nilai terlalu besar.']],
            'BankUtama'               => ['required|in_list[' . implode(',', array_keys(model(RujukanModel::class)->bank())) . ']', ['required' => 'Sila pilih bank utama.', 'in_list' => 'Pilihan tidak sah.']],
            'cawanganBank'            => ['required|max_length[100]', ['required' => 'Sila masukkan cawangan bank.', 'max_length' => 'Maksimum 100 aksara.']],
            'NoAkaun'                 => ['required|regex_match[/^[0-9\-]{5,30}$/]', ['required' => 'Sila masukkan no. akaun bank.', 'regex_match' => 'No. akaun hanya boleh mengandungi nombor dan "-".']],
            'KemudahanKredit'         => ['required|in_list[Ya,Tidak]', ['required' => 'Sila pilih Ya atau Tidak.', 'in_list' => 'Pilihan tidak sah.']],
            'TarafBumiputra'          => ['required|in_list[Ya,Tidak]', ['required' => 'Sila pilih Ya atau Tidak.', 'in_list' => 'Pilihan tidak sah.']],
            'PeratusanMilikBumiputra' => ['required|decimal|less_than_equal_to[100]', ['required' => 'Sila masukkan peratusan (0 jika tiada).', 'decimal' => 'Masukkan nombor antara 0 hingga 100.', 'less_than_equal_to' => 'Peratusan tidak boleh melebihi 100.']],
        ]);

        if ($ralat !== []) {
            return $this->gagal($vid, 'perniagaan', $ralat);
        }

        $this->model()->simpanPerniagaan($vid, $d);

        return $this->berjaya($vid, 'perniagaan', 'Maklumat kewangan telah disimpan.');
    }

    /** Tambah / kemas kini pemilik saham, pengarah, projek atau pelanggan. */
    public function simpanSenarai(int $vid, string $jenis): RedirectResponse
    {
        if (! isset(PermohonanModel::SENARAI[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->syarikatBolehUbah($vid);

        $vbid = (int) ($this->model()->perniagaan($vid)['vbid'] ?? 0);
        $id   = (int) $this->request->getPost('id') ?: null;
        $teks = fn (string $k): string => trim(preg_replace('/\s+/u', ' ', (string) $this->request->getPost($k)));
        $nama = ['pemilik-saham' => 'pemilik saham', 'pengarah' => 'pengarah', 'projek' => 'projek', 'pelanggan' => 'pelanggan'][$jenis];
        $wajib = static fn (string $label): array => ['required' => "Sila masukkan {$label}."];
        $ic   = ['required|max_length[50]', $wajib('no. kad pengenalan / pasport') + ['max_length' => 'Maksimum 50 aksara.']];

        [$input, $peraturan, $simpan] = match ($jenis) {
            'pemilik-saham' => [
                $i = ['ps_nama' => mb_strtoupper($teks('ps_nama')), 'ps_ic' => strtoupper($teks('ps_ic')), 'ps_jawatan' => mb_strtoupper($teks('ps_jawatan')), 'ps_pegangan' => preg_replace('/[^0-9.]/', '', $teks('ps_pegangan'))],
                [
                    'ps_nama'     => ['required|max_length[255]', $wajib('nama')],
                    'ps_ic'       => $ic,
                    'ps_jawatan'  => ['required|max_length[255]', $wajib('jawatan')],
                    'ps_pegangan' => ['required|decimal|greater_than[0]|less_than_equal_to[100]', $wajib('peratus pegangan') + ['decimal' => 'Masukkan nombor.', 'greater_than' => 'Mestilah lebih daripada 0.', 'less_than_equal_to' => 'Tidak boleh melebihi 100.']],
                ],
                fn () => ['Nama' => $i['ps_nama'], 'ICNo' => $i['ps_ic'], 'Jawatan' => $i['ps_jawatan'], 'Pegangan' => $i['ps_pegangan']],
            ],
            'pengarah' => [
                $i = ['pg_nama' => mb_strtoupper($teks('pg_nama')), 'pg_ic' => strtoupper($teks('pg_ic')), 'pg_jawatan' => mb_strtoupper($teks('pg_jawatan'))],
                [
                    'pg_nama'    => ['required|max_length[255]', $wajib('nama')],
                    'pg_ic'      => ['required|max_length[50]', $wajib('no. kad pengenalan / pasport')],
                    'pg_jawatan' => ['required|max_length[25]', $wajib('jawatan') + ['max_length' => 'Maksimum 25 aksara.']],
                ],
                fn () => ['Nama' => $i['pg_nama'], 'ICNo' => $i['pg_ic'], 'Jawatan' => $i['pg_jawatan']],
            ],
            'projek' => [
                $i = ['pj_jenis' => mb_strtoupper($teks('pj_jenis')), 'pj_kerja' => $teks('pj_kerja'), 'pj_pemaju' => mb_strtoupper($teks('pj_pemaju')),
                    'pj_nilai' => preg_replace('/[^0-9.]/', '', $teks('pj_nilai')), 'pj_mula' => $teks('pj_mula'), 'pj_siap' => $teks('pj_siap')],
                [
                    'pj_jenis'  => ['required|max_length[255]', $wajib('nama / jenis projek')],
                    'pj_kerja'  => ['required|in_list[' . implode(',', array_keys(model(RujukanModel::class)->jenisKerja())) . ']', ['required' => 'Sila pilih jenis kerja.', 'in_list' => 'Pilihan tidak sah.']],
                    'pj_pemaju' => ['required|max_length[100]', $wajib('pemaju / klien') + ['max_length' => 'Maksimum 100 aksara.']],
                    'pj_nilai'  => ['required|decimal|max_length[20]', $wajib('nilai projek') + ['decimal' => 'Masukkan nilai dalam RM.']],
                    'pj_mula'   => ['required|valid_date[Y-m-d]', ['required' => 'Sila pilih tarikh mula.', 'valid_date' => 'Tarikh tidak sah.']],
                    'pj_siap'   => ['required|valid_date[Y-m-d]', ['required' => 'Sila pilih tarikh siap.', 'valid_date' => 'Tarikh tidak sah.']],
                ],
                fn () => ['JenisProjek' => $i['pj_jenis'], 'JenisKerja' => $i['pj_kerja'], 'Pemaju' => $i['pj_pemaju'], 'NilaiRM' => $i['pj_nilai'], 'Mula' => $i['pj_mula'], 'Siap' => $i['pj_siap']],
            ],
            'pelanggan' => [
                $i = ['pl_nama' => mb_strtoupper($teks('pl_nama')), 'pl_projek' => mb_strtoupper($teks('pl_projek'))],
                [
                    'pl_nama'   => ['required|max_length[255]', $wajib('nama pelanggan')],
                    'pl_projek' => ['required|max_length[255]', $wajib('projek yang dijalankan')],
                ],
                fn () => ['Nama' => $i['pl_nama'], 'Projek' => $i['pl_projek']],
            ],
        };

        $ralat = $this->sahkan($input, $peraturan);
        if ($jenis === 'projek' && ! isset($ralat['pj_mula']) && ! isset($ralat['pj_siap']) && $input['pj_siap'] < $input['pj_mula']) {
            $ralat['pj_siap'] = 'Tarikh siap tidak boleh lebih awal daripada tarikh mula.';
        }
        if ($ralat !== []) {
            return $this->gagal($vid, 'perniagaan', $ralat, 'dialog-' . $jenis);
        }

        if (! $this->model()->simpanSenarai($jenis, $vbid, $simpan(), $id)) {
            return $this->kembali($vid, 'perniagaan', '#senarai-' . $jenis)->with('error', 'Rekod tidak dijumpai.');
        }

        return $this->kembali($vid, 'perniagaan', '#senarai-' . $jenis)
            ->with('success', ucfirst($nama) . ($id ? ' telah dikemas kini.' : ' telah ditambah.'));
    }

    public function padamSenarai(int $vid, string $jenis, int $id): RedirectResponse
    {
        if (! isset(PermohonanModel::SENARAI[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->syarikatBolehUbah($vid);

        $vbid = (int) ($this->model()->perniagaan($vid)['vbid'] ?? 0);
        $ok   = $this->model()->padamSenarai($jenis, $vbid, $id);

        return $this->kembali($vid, 'perniagaan', '#senarai-' . $jenis)
            ->with($ok ? 'success' : 'error', $ok ? 'Rekod telah dipadam.' : 'Rekod tidak dijumpai.');
    }

    // ==================================================================
    // 3. Dokumen
    // ==================================================================

    public function muatNaikDokumen(int $vid, string $jenis): RedirectResponse
    {
        if (! isset(PermohonanModel::DOKUMEN[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->syarikatBolehUbah($vid);

        // Tiada fungsi ganti: sijil sedia ada perlu dipadam dahulu
        if (trim((string) ($this->model()->pendaftaran($vid)[PermohonanModel::DOKUMEN[$jenis][2]] ?? '')) !== '') {
            return $this->kembali($vid, 'dokumen', '#dokumen-' . $jenis)
                ->with('warning', 'Sijil ' . PermohonanModel::DOKUMEN[$jenis][1] . ' telah dimuat naik. Sila padam sijil sedia ada sebelum memuat naik yang baharu.');
        }

        $fail       = $this->request->getFile('fail');
        $tiadaTamat = $this->request->getPost('tiada_tarikh') === '1';
        $tarikh     = $tiadaTamat ? PermohonanModel::TIADA_TARIKH_TAMAT : trim((string) $this->request->getPost('tarikh_tamat'));
        $pustaka    = new DokumenPermohonan();

        $sijil = 'Sijil ' . PermohonanModel::DOKUMEN[$jenis][1] . ': ';
        $ralat = [];
        if (($m = $pustaka->sahkan($fail)) !== null) {
            $ralat['fail_' . $jenis] = $sijil . $m;
        }
        if (! $tiadaTamat && ! $this->tarikhSah($tarikh)) {
            $ralat['tarikh_' . $jenis] = $sijil . ($tarikh === '' ? 'Sila pilih tarikh tamat tempoh, atau tandakan "Tiada tarikh tamat".' : 'Tarikh tamat tempoh tidak sah.');
        }
        if ($ralat !== []) {
            return $this->gagal($vid, 'dokumen', $ralat, null, '#dokumen-' . $jenis);
        }

        try {
            $namaFail = $pustaka->simpan($fail, $vid, $jenis);
        } catch (\Throwable $e) {
            log_message('error', 'Muat naik dokumen gagal (vid {vid}, {jenis}): {msg}', ['vid' => $vid, 'jenis' => $jenis, 'msg' => $e->getMessage()]);

            return $this->kembali($vid, 'dokumen', '#dokumen-' . $jenis)->with('error', 'Fail tidak dapat disimpan. Sila cuba semula.');
        }

        $this->model()->simpanDokumen($vid, $jenis, $namaFail, $tarikh);

        return $this->kembali($vid, 'dokumen', '#dokumen-' . $jenis)
            ->with('success', 'Sijil ' . PermohonanModel::DOKUMEN[$jenis][1] . ' telah dimuat naik.');
    }

    public function padamDokumen(int $vid, string $jenis): RedirectResponse
    {
        if (! isset(PermohonanModel::DOKUMEN[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->syarikatBolehUbah($vid);

        $this->model()->padamDokumen($vid, $jenis);
        (new DokumenPermohonan())->padam($vid, $jenis);

        return $this->kembali($vid, 'dokumen', '#dokumen-' . $jenis)
            ->with('success', 'Sijil ' . PermohonanModel::DOKUMEN[$jenis][1] . ' telah dipadam.');
    }

    /** Papar fail sijil (hanya kepada pemilik syarikat). */
    public function lihatDokumen(int $vid, string $jenis): ResponseInterface
    {
        if (! isset(PermohonanModel::DOKUMEN[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->syarikat($vid);

        $namaFail = (string) ($this->model()->pendaftaran($vid)[PermohonanModel::DOKUMEN[$jenis][2]] ?? '');
        $laluan   = $namaFail !== '' ? (new DokumenPermohonan())->laluan($namaFail) : null;
        if ($laluan === null) {
            throw PageNotFoundException::forPageNotFound('Fail tidak dijumpai.');
        }

        $mime = (new LampiranAduan())->jenisSebenar($laluan);
        if (! isset(LampiranAduan::JENIS_SAH[$mime])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . rawurlencode(basename($laluan)) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox")
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) file_get_contents($laluan));
    }

    // ==================================================================
    // 4. Maklumat pendaftaran
    // ==================================================================

    /** Tambah kod KKM / CIDB / SPAN, atau simpan maklumat lesen ST. */
    public function simpanPendaftaran(int $vid, string $jenis): RedirectResponse
    {
        if (! in_array($jenis, ['kkm', 'cidb', 'span', 'st'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->syarikatBolehUbah($vid);

        $m       = $this->model();
        $rujukan = model(RujukanModel::class);
        $vrid    = (int) ($m->pendaftaran($vid)['vrid'] ?? 0);
        $post    = fn (string $k): string => trim((string) $this->request->getPost($k));
        $sauh    = '#pendaftaran-' . $jenis;

        switch ($jenis) {
            case 'kkm':
                // Beberapa kod boleh dipilih sekali gus (kkm_kod[])
                $senarai = $rujukan->kodKkm();
                $dipilih = $this->request->getPost('kkm_kod');
                $dipilih = array_values(array_unique(array_filter(
                    array_map(static fn ($k): string => preg_match('/^\d{6}$/', trim((string) $k)) === 1 ? trim((string) $k) : '', is_array($dipilih) ? $dipilih : [$dipilih]),
                    static fn (string $k): bool => isset($senarai[$k]),
                )));
                if ($dipilih === []) {
                    return $this->gagal($vid, 'pendaftaran', ['kkm_kod' => 'Sila pilih sekurang-kurangnya satu kod bidang daripada senarai.'], 'dialog-kkm');
                }

                $ditambah = [];
                foreach (array_slice($dipilih, 0, 100) as $kod) {
                    if ($m->tambahKkm($vrid, $kod, $senarai[$kod]) === null) {
                        $ditambah[] = $kod;
                    }
                }
                if ($ditambah === []) {
                    return $this->gagal($vid, 'pendaftaran', ['kkm_kod' => 'Kod bidang yang dipilih telah ditambah sebelum ini.'], 'dialog-kkm');
                }

                return $this->kembali($vid, 'pendaftaran', $sauh)->with('success', count($ditambah) === 1
                    ? 'Kod bidang ' . $ditambah[0] . ' telah ditambah.'
                    : count($ditambah) . ' kod bidang telah ditambah.');

            case 'cidb':
                // Satu gred & kategori, satu atau lebih pengkhususan (cidb_pengkhususan[])
                $gred = $rujukan->cidbGred();
                $kat  = $rujukan->cidbKategori();
                $pk   = $rujukan->cidbPengkhususan();
                $g    = $post('cidb_gred');
                $kt   = $post('cidb_kategori');
                $pilih = $this->request->getPost('cidb_pengkhususan');
                $pilih = array_values(array_unique(array_filter(
                    array_map(static fn ($v): string => trim((string) $v), is_array($pilih) ? $pilih : [$pilih]),
                    static fn (string $v): bool => isset($pk[$v]) && $pk[$v]['kategori'] === $kt,
                )));

                $ralat = [];
                if (! isset($gred[$g])) {
                    $ralat['cidb_gred'] = 'Sila pilih gred.';
                }
                if (! isset($kat[$kt])) {
                    $ralat['cidb_kategori'] = 'Sila pilih kategori.';
                }
                if (! isset($ralat['cidb_kategori']) && $pilih === []) {
                    $ralat['cidb_pengkhususan'] = 'Sila pilih sekurang-kurangnya satu pengkhususan bagi kategori ini.';
                }
                if ($ralat !== []) {
                    return $this->gagal($vid, 'pendaftaran', $ralat, 'dialog-cidb');
                }

                $k        = $kat[$kt];
                $ditambah = 0;
                foreach (array_slice($pilih, 0, 100) as $id) {
                    $p = $pk[$id];
                    $r = $m->tambahCidb($vrid, [
                        'Gred'              => $g,
                        'Gred_text'         => $gred[$g],
                        'Kategori'          => $kt,
                        'Kategori_kod'      => $k['kod'],
                        'Kategori_text'     => mb_strtoupper($k['kod'] . '-' . $k['nama']),
                        'Pengkhususan'      => $id,
                        'Pengkhususan_text' => mb_substr($p['kod'] . '-' . $p['nama'], 0, 100),
                    ]);
                    if ($r === null) {
                        $ditambah++;
                    }
                }
                if ($ditambah === 0) {
                    return $this->gagal($vid, 'pendaftaran', ['cidb_pengkhususan' => 'Pengkhususan yang dipilih telah ditambah bagi gred ' . $gred[$g] . '.'], 'dialog-cidb');
                }

                return $this->kembali($vid, 'pendaftaran', $sauh)->with('success', $ditambah === 1
                    ? 'Rekod CIDB telah ditambah.'
                    : $ditambah . ' rekod CIDB telah ditambah.');

            case 'span':
                $d = ['span_kelas' => $post('span_kelas'), 'span_permit' => strtoupper(str_replace(' ', '', $post('span_permit'))), 'span_tarikh' => $post('span_tarikh')];
                $ralat = [];
                if (! in_array($d['span_kelas'], $rujukan->kelasSpan(), true)) {
                    $ralat['span_kelas'] = 'Sila pilih kelas permit.';
                }
                if ($d['span_permit'] === '' || strlen($d['span_permit']) > 100) {
                    $ralat['span_permit'] = 'Sila masukkan no. permit SPAN.';
                }
                if (! $this->tarikhSah($d['span_tarikh'])) {
                    $ralat['span_tarikh'] = 'Sila pilih tarikh tamat permit.';
                }
                if ($ralat === [] && ($r = $m->tambahSpan($vrid, $d['span_kelas'], $d['span_permit'], $d['span_tarikh'])) !== null) {
                    $ralat['span_permit'] = $r;
                }
                if ($ralat !== []) {
                    return $this->gagal($vid, 'pendaftaran', $ralat, 'dialog-span');
                }

                return $this->kembali($vid, 'pendaftaran', $sauh)->with('success', 'Permit SPAN telah ditambah.');

            default: // st
                $d = ['ST' => $post('ST'), 'NoLesenST' => strtoupper(trim($post('NoLesenST'))), 'SahTempohHinggaTNB' => $post('SahTempohHinggaTNB'), 'KelasTNB' => $post('KelasTNB')];
                $ralat = [];
                if (! in_array($d['ST'], ['0', '1'], true)) {
                    $ralat['ST'] = 'Sila pilih Ya atau Tidak.';
                } elseif ($d['ST'] === '1') {
                    if ($d['NoLesenST'] === '' || strlen($d['NoLesenST']) > 100) {
                        $ralat['NoLesenST'] = 'Sila masukkan no. lesen ST.';
                    }
                    if (! $this->tarikhSah($d['SahTempohHinggaTNB'])) {
                        $ralat['SahTempohHinggaTNB'] = 'Sila pilih tarikh tamat lesen.';
                    }
                    if (! in_array($d['KelasTNB'], ['A', 'B', 'C', 'D'], true)) {
                        $ralat['KelasTNB'] = 'Sila pilih kelas.';
                    }
                }
                if ($ralat !== []) {
                    return $this->gagal($vid, 'pendaftaran', $ralat);
                }
                if ($d['ST'] === '0') {
                    $d = ['ST' => '0', 'NoLesenST' => null, 'SahTempohHinggaTNB' => null, 'KelasTNB' => null];
                }
                $m->simpanSt($vrid, $d);

                return $this->berjaya($vid, 'pendaftaran', 'Maklumat lesen Suruhanjaya Tenaga telah disimpan.');
        }
    }

    public function padamPendaftaran(int $vid, string $jenis, int $id): RedirectResponse
    {
        if (! in_array($jenis, ['kkm', 'cidb', 'span'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->syarikatBolehUbah($vid);

        $vrid = (int) ($this->model()->pendaftaran($vid)['vrid'] ?? 0);
        $ok   = $this->model()->padamPendaftaran($jenis, $vrid, $id);

        return $this->kembali($vid, 'pendaftaran', '#pendaftaran-' . $jenis)
            ->with($ok ? 'success' : 'error', $ok ? 'Rekod telah dipadam.' : 'Rekod tidak dijumpai.');
    }

    // ==================================================================
    // 5. Senarai semak
    // ==================================================================

    public function simpanSenaraiSemak(int $vid): RedirectResponse
    {
        $this->syarikatBolehUbah($vid);

        $data = [];
        foreach (PermohonanModel::SEMAK as [, , $medan]) {
            foreach (array_keys($medan) as $m) {
                $v = (string) $this->request->getPost($m);
                if (in_array($v, ['0', '1'], true)) {
                    $data[$m] = $v;
                }
            }
        }
        if ($data !== []) {
            $this->model()->simpanSemak($vid, $data);
        }

        $jumlah = array_sum(array_map(static fn (array $b): int => count($b[2]), PermohonanModel::SEMAK));
        if (count($data) < $jumlah) {
            // Belum lengkap: kekal di halaman ini walaupun "Simpan & Seterusnya" ditekan
            return $this->kembali($vid, 'senarai-semak')
                ->with('warning', 'Disimpan. Masih ada ' . ($jumlah - count($data)) . ' dokumen yang belum dijawab.');
        }

        return $this->berjaya($vid, 'senarai-semak', 'Senarai semak telah disimpan.');
    }

    // ==================================================================
    // 6. Akuan & hantar
    // ==================================================================

    public function hantar(int $vid): RedirectResponse
    {
        $lb = $this->syarikatBolehUbah($vid);
        $m  = $this->model();

        $status = $m->statusBahagian($vid, $lb);
        $belum  = array_filter(self::BAHAGIAN_BORANG, static fn (string $s): bool => ! $status[$s]);
        if ($belum !== []) {
            return $this->kembali($vid, 'akuan')->with('error', 'Permohonan belum boleh dihantar. Sila lengkapkan: '
                . implode(', ', array_map(static fn (string $s): string => self::BAHAGIAN[$s][0], $belum)) . '.');
        }

        $d = [
            'nama_penuh'   => mb_strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $this->request->getPost('nama_penuh')))),
            'jawatan'      => mb_strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $this->request->getPost('jawatan')))),
            'setuju_akuan' => (string) $this->request->getPost('setuju_akuan'),
        ];
        $ralat = $this->sahkan($d, [
            'setuju_akuan' => ['required|in_list[1]', ['required' => 'Sila tandakan persetujuan terhadap surat perakuan.', 'in_list' => 'Sila tandakan persetujuan terhadap surat perakuan.']],
            'nama_penuh'   => ['required|min_length[3]|max_length[255]', ['required' => 'Sila masukkan nama penuh pengesah.', 'min_length' => 'Nama penuh terlalu pendek.', 'max_length' => 'Nama penuh terlalu panjang.']],
            'jawatan'      => ['required|max_length[225]', ['required' => 'Sila masukkan jawatan pengesah dalam syarikat.', 'max_length' => 'Jawatan terlalu panjang.']],
        ]);
        if ($ralat !== []) {
            return $this->gagal($vid, 'akuan', $ralat);
        }

        $semasa = (int) $lb['status'];
        if (! $m->hantar($vid, (int) $lb['loid'], $d['nama_penuh'], $d['jawatan'], $semasa)) {
            return $this->kembali($vid, 'akuan')->with('warning', 'Permohonan ini telah dihantar sebelum ini.');
        }

        return $this->kembali($vid, 'akuan')
            ->with('success', 'Permohonan ' . (in_array($semasa, StatusPermohonan::PEMBAHARUAN, true) ? 'pembaharuan ' : '') . $lb['NoRujukan'] . match ($semasa) {
                StatusPermohonan::DIPULANG        => ' telah dihantar semula kepada Penyemak untuk semakan.',
                StatusPermohonan::BAHARU_DIPULANG => ' telah dihantar semula. Sila serahkan dokumen fizikal ke kaunter PAIP.',
                default                           => ' telah dihantar. Sila serahkan dokumen fizikal ke kaunter PAIP.',
            });
    }

    // ==================================================================
    // Pembantu
    // ==================================================================

    private function model(): PermohonanModel
    {
        return model(PermohonanModel::class);
    }

    /** Syarikat milik pengguna semasa (404 jika bukan miliknya). */
    private function syarikat(int $vid): array
    {
        $user = $this->pengguna();
        if ($user === null) {
            throw new RedirectException($this->tamatSesi());
        }

        $lb = $this->model()->milik($vid, (int) $user['id']);
        if ($lb === null) {
            throw PageNotFoundException::forPageNotFound('Permohonan tidak dijumpai.');
        }

        return $lb;
    }

    /** Seperti syarikat(), tetapi tolak jika permohonan telah dikunci. */
    private function syarikatBolehUbah(int $vid): array
    {
        $lb = $this->syarikat($vid);
        if (BayaranModel::perluBaharui($lb)) {
            throw new RedirectException(redirect()->to(url_to('pemohon.permohonan', $vid))
                ->with('warning', 'Pendaftaran telah tamat tempoh. Sila buat bayaran pembaharuan sebelum mengemas kini maklumat.'));
        }
        if (! PermohonanModel::bolehUbah($lb)) {
            \App\Libraries\LogSistem::catat('Ubah Permohonan Yang Telah Dikunci', 'Permohonan', ['vid' => $vid, 'uri' => $this->request->getUri()->getPath()], (int) $lb['loid'], 'failed');

            throw new RedirectException(
                redirect()->to(url_to('pemohon.permohonan', $vid))
                    ->with('warning', 'Permohonan ini telah dihantar dan tidak boleh diubah.')
            );
        }

        return $lb;
    }

    /**
     * Jalankan pengesahan. $peraturan: medan => [rules, mesej].
     *
     * @return array<string,string> ralat
     */
    private function sahkan(array $data, array $peraturan): array
    {
        $rules = [];
        foreach ($peraturan as $medan => [$r, $mesej]) {
            $rules[$medan] = ['rules' => $r, 'errors' => $mesej];
        }

        return $this->validateData($data, $rules) ? [] : $this->validator->getErrors();
    }

    private function tarikhSah(string $t): bool
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $t);

        return $d !== false && $d->format('Y-m-d') === $t;
    }

    private function kembali(int $vid, string $slug, string $sauh = ''): RedirectResponse
    {
        return redirect()->to(url_to('pemohon.permohonan.bahagian', $vid, $slug) . $sauh);
    }

    /** Selepas simpan: kekal di bahagian ini atau ke bahagian seterusnya (butang "Simpan & Seterusnya"). */
    private function berjaya(int $vid, string $slug, string $mesej): RedirectResponse
    {
        $slugs = array_keys(self::BAHAGIAN);
        $i     = (int) array_search($slug, $slugs, true);
        $ke    = $this->request->getPost('seterusnya') === '1' && isset($slugs[$i + 1]) ? $slugs[$i + 1] : $slug;

        return $this->kembali($vid, $ke)->with('success', $mesej);
    }

    private function gagal(int $vid, string $slug, array $ralat, ?string $dialog = null, string $sauh = ''): RedirectResponse
    {
        $r = $this->kembali($vid, $slug, $sauh)->withInput()->with('errors', $ralat);

        return $dialog !== null ? $r->with('buka_dialog', $dialog) : $r;
    }
}
