<?php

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
}
