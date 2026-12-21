<?php

use App\Libraries\AmaunPerkataan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BayaranViewTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->mockSession();
        session()->set('pemohon', ['id' => 1, 'nama' => 'Nur Aisyah', 'email' => 'a@b.my']);
    }

    public function testHalamanBayaran(): void
    {
        $d    = ['title' => 'Bayaran', 'lb' => ['vid' => 7, 'NamaSyarikat' => 'A <b>B</b>', 'NoRujukan' => 'B-1'], 'amaun' => 50.0, 'tutup' => null, 'tempoh' => 3];
        $html = view('pemohon/bayaran/index', $d, ['saveData' => false]);
        $this->assertStringContainsString('Bayar Sekarang', $html);
        $this->assertStringContainsString('RM 50.00', $html);
        $this->assertStringNotContainsString('<b>B</b>', $html);

        $this->assertStringContainsString('Yuran pembaharuan pendaftaran pembekal', view('pemohon/bayaran/index', ['pembaharuan' => true] + $d, ['saveData' => false]));

        $html = view('pemohon/bayaran/index', ['tutup' => 'Pembayaran ditutup'] + $d, ['saveData' => false]);
        $this->assertStringContainsString('Pembayaran ditutup', $html);
        $this->assertStringNotContainsString('Bayar Sekarang', $html);
    }

    public function testSimulasiDanResit(): void
    {
        $bil = ['bid' => 9, 'NamaSyarikat' => 'S', 'NoRujukan' => 'B-1', 'Caj' => '50', 'NoResit' => 'SIM0000009', 'TarikhMasa' => '2026-12-20 10:00:00'];
        $this->assertStringContainsString('tiada wang sebenar', view('pemohon/bayaran/simulasi', ['title' => 'x', 'bil' => $bil], ['saveData' => false]));

        $html = view('pemohon/bayaran/resit', ['title' => 'x', 'bil' => $bil, 'lb' => ['NoSijil' => '2026-0285-A', 'TarikhTamat' => '2029-12-20']], ['saveData' => false]);
        foreach (['SIM0000009', '2026-0285-A', '20/12/2029', 'bukan bayaran sebenar'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
    }

    public function testSejarahPembayaran(): void
    {
        $b    = ['bid' => 9, 'vid' => 7, 'NamaSyarikat' => 'S <b>X</b>', 'NoRujukan' => 'B-1', 'Jenis' => '2', 'Caj' => '50', 'status' => '00', 'NoResit' => 'SIM0000009', 'masa' => '2026-12-20 10:00:00'];
        $html = view('pemohon/bayaran/sejarah', ['title' => 'x', 'senarai' => [$b, ['bid' => 8, 'Jenis' => '1', 'status' => '99', 'NoResit' => null] + $b]], ['saveData' => false]);
        foreach (['20/12/2026, 10:00 AM', 'Yuran pembaharuan', 'Yuran pendaftaran', 'SIM0000009', 'Berjaya', 'Gagal', 'S &lt;b&gt;X&lt;/b&gt;', url_to('pemohon.bayaran.resit.cetak', 9)] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertStringNotContainsString(url_to('pemohon.bayaran.resit.cetak', 8), $html);
        $this->assertStringContainsString('Belum ada pembayaran', view('pemohon/bayaran/sejarah', ['title' => 'x', 'senarai' => []], ['saveData' => false]));
    }

    public function testResitPembaharuan(): void
    {
        $bil  = ['bid' => 9, 'vid' => 7, 'Jenis' => '2', 'NamaSyarikat' => 'S', 'NoRujukan' => 'B-1', 'Caj' => '50', 'NoResit' => 'SIM0000009', 'TarikhMasa' => '2026-12-20 10:00:00'];
        $html = view('pemohon/bayaran/resit', ['title' => 'x', 'bil' => $bil, 'lb' => ['status' => '7', 'NoSijil' => 'S-1', 'TarikhTamat' => '2026-12-19']], ['saveData' => false]);
        $this->assertStringContainsString('Kemas Kini Permohonan', $html);
        $this->assertStringNotContainsString('Sah sehingga', $html);
    }

    public function testResitRasmi(): void
    {
        $bil = ['bid' => 9, 'NamaSyarikat' => 'S <b>X</b>', 'NoROC' => '1-A', 'NoRujukan' => 'B-1', 'Jenis' => '1', 'Caj' => '50', 'NoResit' => 'P3000009', 'TransaksiID' => 'P3000009',
            'TarikhMasa' => '2026-12-20 10:00:00', 'Mula' => '2026-12-20', 'Tamat' => '2029-12-20'];
        $p    = ['NoROCBaru' => '', 'NoSijil' => '2026-0285-A', 'AlamatSyarikat' => 'NO 1', 'Poskod' => '25000', 'nama_bandar' => 'Kuantan', 'nama_negeri' => 'Pahang', 'nama_kategori' => 'Kontraktor'];
        $html = view('pemohon/bayaran/cetak_resit', ['bil' => $bil, 'p' => $p, 'perkataan' => 'Lima puluh sahaja'], ['saveData' => false]);
        foreach (['RESIT RASMI', 'P3000009', '25000 Kuantan', '20/12/2026 hingga 20/12/2029', 'Lima puluh sahaja', 'S &lt;b&gt;X&lt;/b&gt;'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertStringNotContainsString('SIMULASI', $html);
        $this->assertStringNotContainsString('2026-0285-A', $html);

        $html = view('pemohon/bayaran/cetak_resit', ['bil' => ['NoResit' => 'SIM0000009'] + $bil, 'p' => null, 'perkataan' => 'x'], ['saveData' => false]);
        $this->assertStringContainsString('SIMULASI', $html);
    }

    public function testAmaunDalamPerkataan(): void
    {
        foreach ([
            '50'        => 'Lima puluh sahaja',
            '11.05'     => 'Sebelas dan sen lima sahaja',
            '119.90'    => 'Seratus sembilan belas dan sen sembilan puluh sahaja',
            '1010'      => 'Seribu sepuluh sahaja',
            '121000'    => 'Seratus dua puluh satu ribu sahaja',
            '999999.99' => 'Sembilan ratus sembilan puluh sembilan ribu sembilan ratus sembilan puluh sembilan dan sen sembilan puluh sembilan sahaja',
        ] as $amaun => $teks) {
            $this->assertSame($teks, AmaunPerkataan::ringgit((float) $amaun));
        }
    }
}
