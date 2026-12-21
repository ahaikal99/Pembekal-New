<?php

use App\Controllers\Pemohon\Permohonan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Paparan borang permohonan (5 bahagian) dijana dengan data contoh — tanpa pangkalan data.
 *
 * @internal
 */
final class PermohonanViewTest extends CIUnitTestCase
{
    private array $lb = [
        'vid' => 7, 'NoRujukan' => 'B-76782026', 'NamaSyarikat' => 'SYARIKAT AIR JERNIH SDN. BHD.', 'nama_kategori' => 'Kontraktor',
        'nama_status' => 'Belum Hantar', 'Lock' => null, 'JenisNoPendaftaran' => '1', 'NoROC' => '123456-A', 'isNoROCBaru' => '0',
        'NoROCBaru' => '', 'NoTIN' => 'C12345678090', 'Kategori' => '1', 'JenisOrganisasi' => '1', 'TarikhPenubuhan' => '2015-06-01',
        'Keterangan' => 'PEMBEKAL', 'AlamatSyarikat' => 'NO 1', 'Poskod' => '25000', 'Negeri' => '06', 'Bandar' => '1',
        'AlamatPerniagaan' => '', 'Poskod1' => '', 'Negeri1' => '', 'Bandar1' => '', 'Email' => 'a@b.my', 'NoTel' => '095123456',
        'NoFax' => null, 'NamaPegawai' => 'ALI', 'Jawatan' => null, 'NoTelBimbit' => '0123456789',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        helper('borang');
        $this->mockSession();
        session()->set('pemohon', ['id' => 1, 'nama' => 'Nur Aisyah', 'email' => 'a@b.my']);
    }

    private function render(string $slug, array $tambahan = [], bool $bolehUbah = true, array $lb = []): string
    {
        $d = [
            'vid' => 7, 'slug' => $slug, 'title' => 'Permohonan', 'lb' => $lb + $this->lb, 'bahagian' => $bahagian = (isset($tambahan['perluBaharui']) ? Permohonan::BAHAGIAN_PEMBAHARUAN : []) + Permohonan::BAHAGIAN,
            'status' => ($tambahan['status'] ?? []) + ['latar-belakang' => true, 'perniagaan' => false, 'dokumen' => false, 'pendaftaran' => false, 'senarai-semak' => false, 'akuan' => false],
            'bolehUbah' => $bolehUbah,
        ] + $tambahan + match ($slug) {
            'pembaharuan' => ['amaun' => 50.0],
            'latar-belakang' => [
                'jenisDaftar' => [1 => ['id' => 1, 'nama' => 'NO SSM / ROC / ROB / SKM', 'kod' => 'SSM']],
                'kategori'    => [1 => 'Kontraktor'], 'organisasi' => ['1' => 'Sdn Berhad'],
                'negeri'      => ['06' => 'Pahang'], 'bandar' => [['id' => '1', 'nama' => 'Kuantan', 'negeri' => '06']],
            ],
            'perniagaan' => [
                'pn' => ['vbid' => 3, 'BankUtama' => '1'], 'bank' => ['1' => 'MAYBANK BERHAD'], 'jenisKerja' => ['5' => 'Water Treatment Plant'],
                'senarai' => [
                    'pemilik-saham' => [['vbsid' => 11, 'Nama' => 'ALI <b>BIN</b> ABU', 'ICNo' => '800101-06-5555', 'Jawatan' => 'PENGARAH', 'Pegangan' => '60']],
                    'pengarah' => [], 'projek' => [], 'pelanggan' => [],
                ],
            ],
            'dokumen'     => ['pd' => ['ssmdokumen' => '7_ssm.pdf', 'SahTempohHinggaSSM' => '2028-02-10']],
            'pendaftaran' => [
                'pd' => ['vrid' => 5, 'ST' => '0'], 'kkm' => [['vrpdid' => 1, 'Kod' => '221010', 'Bidang' => 'Kolam Kumbahan']], 'span' => [],
                'cidb' => [['vrkid' => 1, 'Gred' => '2', 'Gred_text' => 'G2', 'Kategori' => '2', 'Kategori_text' => 'CE-KEJURUTERAAN AWAM', 'Pengkhususan' => '29', 'Pengkhususan_text' => 'CE01-Jalan']],
                'rujukanKkm' => ['221010' => 'Kolam Kumbahan', '221011' => 'Pembersihan Tumpahan Minyak'], 'kategoriKkm' => ['22' => 'PERKHIDMATAN'], 'gredCidb' => ['2' => 'G2'], 'kategoriCidb' => ['2' => ['kod' => 'CE', 'nama' => 'KEJURUTERAAN AWAM']],
                'pengkhususan' => ['29' => ['kod' => 'CE01', 'nama' => 'Jalan', 'kategori' => '2']], 'kelasSpan' => ['C3'],
            ],
            'senarai-semak' => ['semak' => ['ProfailSyarikat' => '1']],
            'akuan'         => ['akuan' => null, 'belumLengkap' => ['perniagaan', 'dokumen', 'pendaftaran', 'senarai-semak']],
        };

        borang_kunci(! $bolehUbah);
        $d['kandungan'] = view('pemohon/permohonan/' . $bahagian[$slug][2], $d, ['saveData' => false]);

        // Atribut dikod oleh esc(..., 'attr') (cth. "/" -> &#x2F;); nyahkod entiti hex sahaja untuk semakan
        $html = view('pemohon/permohonan/index', $d, ['saveData' => false]);

        return preg_replace_callback('/&#x([0-9A-F]+);/i', static fn (array $m): string => mb_chr((int) hexdec($m[1])), $html);
    }

    public function testSemuaBahagianDipaparkan(): void
    {
        foreach (Permohonan::BAHAGIAN as $slug => [$tajuk]) {
            $html = $this->render($slug);
            $n    = array_search($slug, array_keys(Permohonan::BAHAGIAN), true) + 1;

            $this->assertStringContainsString('Bahagian ' . $n . ' daripada ' . count(Permohonan::BAHAGIAN), $html, $slug);
            $this->assertStringContainsString(esc($tajuk), $html, $slug);
            $this->assertStringContainsString('aria-current="step"', $html, $slug);
            $this->assertStringContainsString('B-76782026', $html, $slug);
        }
    }

    public function testNotisPembaharuanDiHadapan(): void
    {
        $bayar = 'href="' . url_to('pemohon.bayaran', 7) . '"';
        $lb    = ['status' => '99', 'Lock' => '1', 'TarikhTamat' => '2026-12-19', 'NoSijil' => '2020-0001-A'];
        $html  = $this->render('pembaharuan', ['perluBaharui' => true], false, $lb);
        foreach (['Bahagian 1 daripada 7', 'telah tamat tempoh', '19/12/2026', 'RM 50.00', 'Belum dibayar', $bayar] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertLessThan(strpos($html, 'Maklumat Latar Belakang'), strpos($html, 'Notis Pembaharuan'));

        $html = $this->render('akuan', ['perluBaharui' => true], false, $lb);
        $this->assertStringContainsString($bayar, $html);
        $this->assertStringNotContainsString('Permohonan telah dihantar', $html);

        // Telah dibayar (status 7): borang dibuka, penghantaran belum dibina
        $lb   = ['status' => '7', 'Lock' => '0'] + $lb;
        $html = $this->render('pembaharuan', ['perluBaharui' => false, 'status' => ['pembaharuan' => true]], true, $lb);
        $this->assertStringContainsString('Bayaran pembaharuan telah diterima', $html);
        $this->assertStringNotContainsString($bayar, $html);
        $html = $this->render('akuan', ['perluBaharui' => false, 'belumLengkap' => []], true, $lb);
        $this->assertStringContainsString('belum dibuka', $html);
        $this->assertStringNotContainsString('Hantar Permohonan', $html);
    }

    public function testLatarBelakangMedanUtama(): void
    {
        $html = $this->render('latar-belakang');

        $this->assertStringContainsString('name="NoTIN"', $html);
        $this->assertStringContainsString('data-tapis-sasaran="f-Bandar1"', $html);
        $this->assertStringContainsString('data-induk="06"', $html);
        $this->assertStringContainsString('data-tunjuk-jika="isNoROCBaru=1"', $html);
        $this->assertStringContainsString('Simpan &amp; Seterusnya', $html);
    }

    public function testPerniagaanSenaraiDanEscape(): void
    {
        $html = $this->render('perniagaan');

        $this->assertStringContainsString('ALI &lt;b&gt;BIN&lt;/b&gt; ABU', $html);
        $this->assertStringNotContainsString('<b>BIN</b>', $html);
        $this->assertStringContainsString('id="dialog-pemilik-saham"', $html);
        $this->assertStringContainsString('/perniagaan/pemilik-saham/11/padam', $html);
        $this->assertStringContainsString('Belum ada pengarah.', $html);

        // Pemilik saham sudah diisi: amaran hilang. Pengarah (Sdn Bhd) masih kosong: amaran dipaparkan sekali.
        $this->assertSame(1, substr_count($html, 'Wajib sekurang-kurangnya satu.'));
        $this->assertSame(2, substr_count($html, '<span class="sr-only">(wajib)</span>'));
    }

    public function testDokumenDanPendaftaran(): void
    {
        $dok = $this->render('dokumen');
        $this->assertStringContainsString('/dokumen/ssm/fail', $dok);
        $this->assertStringContainsString('Sah hingga 10 Feb 2028', $dok);
        $this->assertStringContainsString('enctype="multipart/form-data"', $dok);
        // SSM telah dimuat naik: padam sahaja (tiada ganti / borang muat naik); KKM belum: muat naik sahaja
        $this->assertStringNotContainsString('Ganti', $dok);
        $this->assertStringContainsString(url_to('pemohon.permohonan.dokumen.padam', 7, 'ssm'), $dok);
        $this->assertStringNotContainsString('action="' . url_to('pemohon.permohonan.dokumen', 7, 'ssm') . '"', $dok);
        $this->assertStringContainsString('action="' . url_to('pemohon.permohonan.dokumen', 7, 'kkm') . '"', $dok);
        $this->assertStringNotContainsString(url_to('pemohon.permohonan.dokumen.padam', 7, 'kkm'), $dok);

        $pd = $this->render('pendaftaran');
        $this->assertStringContainsString('221010', $pd);
        $this->assertStringContainsString('id="senarai-kkm"', $pd);
        $this->assertStringContainsString('data-tapis-senarai="senarai-kkm"', $pd);
        $this->assertStringContainsString('22 — PERKHIDMATAN', $pd);
        // Kod yang telah ditambah tidak boleh dipilih lagi; kod lain boleh
        $this->assertMatchesRegularExpression('/value="221010" [^>]*checked disabled/', $pd);
        $this->assertStringContainsString('name="kkm_kod[]" value="221011"', $pd);

        // CIDB: senarai pengkhususan bertapis ikut kategori; "telah ditambah" ditentukan oleh gred yang dipilih
        $this->assertStringContainsString('name="cidb_pengkhususan[]" value="29"', $pd);
        $this->assertStringContainsString('data-kunci="f-cidb_gred"', $pd);
        $this->assertStringContainsString('data-sedia-ada="2"', $pd);
        $this->assertStringContainsString('data-tunjuk-jika="ST=1"', $pd);
    }

    public function testAkuanDanHantar(): void
    {
        // Belum lengkap: senarai bahagian, tiada borang hantar
        $html = $this->render('akuan');
        $this->assertStringContainsString('Permohonan belum lengkap', $html);
        $this->assertStringNotContainsString('name="setuju_akuan"', $html);

        // Semua lengkap: surat perakuan & borang hantar dengan pengesahan
        $semua = array_fill_keys(['latar-belakang', 'perniagaan', 'dokumen', 'pendaftaran', 'senarai-semak'], true);
        $html  = $this->render('akuan', ['status' => $semua, 'belumLengkap' => []]);
        $this->assertStringContainsString('Surat Perakuan dan Akuan Pembekal', $html);
        $this->assertStringContainsString('name="setuju_akuan"', $html);
        $this->assertStringContainsString('/permohonan/7/akuan', $html);
        $this->assertStringContainsString('data-simpan="Hantar permohonan ini?"', $html);
        $this->assertStringContainsString('Hantar Permohonan', $html);

        // Telah dihantar
        $html = $this->render('akuan', ['akuan' => ['nama_penuh' => 'ALI BIN ABU', 'jawatan' => 'PENGARAH', 'tarikhmasa' => '2026-12-13 10:30:00'], 'belumLengkap' => []], false, ['Lock' => '1']);
        $this->assertStringContainsString('Permohonan telah dihantar', $html);
        $this->assertStringContainsString('13 Disember 2026, 10:30 am', $html);
        $this->assertStringContainsString('ALI BIN ABU', $html);
        $this->assertStringNotContainsString('name="setuju_akuan"', $html);
    }

    public function testHantarSemulaTidakPerluKaunter(): void
    {
        $sebelum = $this->render('akuan', ['belumLengkap' => []], true, ['Lock' => '0', 'status' => 4]);
        $selepas = $this->render('akuan', ['belumLengkap' => []], false, ['Lock' => '1', 'status' => 2]);

        $this->assertStringContainsString('dihantar semula terus kepada Penyemak', $sebelum);
        $this->assertStringContainsString('akan disemak oleh Penyemak', $selepas);
        $this->assertStringNotContainsString('ke kaunter PAIP', $sebelum . $selepas);
        $this->assertStringContainsString('ke kaunter PAIP', $this->render('akuan', ['belumLengkap' => []], false, ['Lock' => '1', 'status' => 1]));
    }

    public function testDipulangkanMemaparkanUlasanPenyemak(): void
    {
        $html = $this->render('dokumen', ['dipulangkan' => ['ulasan' => 'Sijil <b>SSM</b> tamat', 'tarikhmasa' => '2026-12-19 10:00:00']], true, ['Lock' => '0', 'nama_status' => 'Ditolak']);

        $this->assertStringContainsString('Perlu Kemaskini', $html);
        $this->assertStringContainsString('Sijil &lt;b&gt;SSM&lt;/b&gt; tamat', $html);
        $this->assertStringContainsString('19/12/2026', $html);
        $this->assertStringNotContainsString('Ditolak', $html);
        $this->assertStringNotContainsString('ulasan penyemak', $this->render('dokumen'));
    }

    public function testModPaparanSahaja(): void
    {
        $html = $this->render('perniagaan', [], false, ['Lock' => '1']);

        $this->assertStringContainsString('Mod paparan sahaja.', $html);
        $this->assertStringNotContainsString('data-buka-dialog="dialog-pemilik-saham"', $html);
        $this->assertStringNotContainsString('/padam"', $html);
        $this->assertStringNotContainsString('<dialog', $html);
        $this->assertMatchesRegularExpression('/name="DaganganTahunanSyarikat"[^>]*disabled/', $html);
    }

    public function testRalatDanDialogDibukaSemula(): void
    {
        $_SESSION['errors']      = ['NoTIN' => 'Format No. TIN tidak sah.'];
        $_SESSION['buka_dialog'] = 'dialog-pemilik-saham';

        $html = $this->render('latar-belakang');
        $this->assertStringContainsString('Format No. TIN tidak sah.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('data-buka-dialog-auto="dialog-pemilik-saham"', $html);

        unset($_SESSION['errors'], $_SESSION['buka_dialog']);
    }

    public function testCetakPermohonanPemohon(): void
    {
        $muka = $this->render('latar-belakang');
        $this->assertStringContainsString(url_to('pemohon.permohonan.cetak', 7), $muka);
        $this->assertStringNotContainsString('/cetak/akuan-rasuah', $muka);   // borang di Senarai Semak sahaja
        $semakHtml = $this->render('senarai-semak');
        // Akuan & Hantar: butang Cetak Permohonan (selain di kepala halaman) sebelum dan selepas dihantar
        $pautan = 'href="' . url_to('pemohon.permohonan.cetak', 7) . '"';
        $this->assertSame(2, substr_count($this->render('akuan', ['akuan' => null, 'belumLengkap' => []]), $pautan));
        $this->assertSame(2, substr_count($this->render('akuan', ['akuan' => null, 'belumLengkap' => []], false), $pautan));
        $this->assertStringContainsString(base_url('assets/dokumen/ikrar-bebas-rasuah.pdf'), $semakHtml);
        $this->assertStringNotContainsString('/cetak/akuan-rasuah', $semakHtml);
        $this->assertFileExists(FCPATH . 'assets/dokumen/ikrar-bebas-rasuah.pdf');
        $this->assertStringContainsString(url_to('pemohon.permohonan.cetak.borang', 7, 'perakuan'), $semakHtml);

        $p = $this->lb + ['nama_bandar' => 'Kuantan', 'nama_negeri' => 'Pahang'];
        $perakuan = view('pemohon/permohonan/cetak_perakuan', ['p' => $p]);
        foreach (['PERAKUAN/PLEDGE', 'B-76782026', 'Nama Syarikat : SYARIKAT AIR JERNIH SDN. BHD.(123456-A)', 'Nama / Name : ALI', 'Tarikh / Date : ' . date('d/m/Y'), '(Pemilik Syarikat / Owner)', 'Senior Manager Project Management and Procurement'] as $teks) {
            $this->assertStringContainsString($teks, $perakuan);
        }

        $html = view('manager/syarikat/cetak_permohonan', [
            'modPemohon' => true, 'syarikat' => [], 'pegawai' => ['nama' => 'Nur Aisyah'],
            'p' => $this->lb + ['nama_bandar' => 'Kuantan', 'nama_bandar1' => '', 'Hantar' => '2026-12-01 10:00:00'],
            'perniagaan' => [], 'senarai' => [], 'daftar' => [], 'kkm' => [], 'cidb' => [], 'span' => [],
            'semak' => ['ProfailSyarikat' => '1', 'ProfailSyarikat_Kaunter' => '0', 'ProfailSyarikat_Penyemak' => '0'],
            'pihakKetiga' => [], 'keputusan' => ['jenis' => 'LENGKAP', 'ulasan' => 'x', 'nama_penuh' => 'P', 'tarikhmasa' => '2026-12-02'], 'keputusanPelulus' => null,
            'rekod' => [], 'bank' => [], 'jenisKerja' => [],
        ]);
        foreach (['A. MAKLUMAT LATAR BELAKANG', 'E. SENARAI SEMAK DOKUMEN SOKONGAN', 'Jawapan pemohon', 'Dicetak oleh Nur Aisyah', 'B-76782026'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        foreach (['SEMAKAN PIHAK KETIGA', 'G. KEPUTUSAN', 'Kaunter', 'Penyemak', 'No. Sijil'] as $teks) {
            $this->assertStringNotContainsString($teks, $html);
        }
    }
}
