<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Papan pemuka portal pegawai dijana dengan data contoh (tanpa pangkalan data).
 *
 * @internal
 */
final class ManagerDashboardViewTest extends CIUnitTestCase
{
    public function testPapanPemukaDipaparkan(): void
    {
        $this->mockSession();
        \CodeIgniter\Config\Factories::injectMock('models', \App\Models\MenuPegawaiModel::class, new class () extends \App\Models\MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return [1, 8, 10, 24, 16];
            }
        });
        $pg = ['id' => 1, 'nama' => 'Siti <b>Najihah</b>', 'username' => 'K00123', 'email' => 'x@paip.com.my', 'role' => 5, 'peranan' => 'Penyemak'];
        session()->set('pegawai', $pg);

        $bulanan = [];
        for ($i = 11; $i >= 0; $i--) {
            $bulanan[] = ['bulan' => date('Y-m', strtotime('first day of -' . $i . ' months')), 'bil' => $i === 0 ? 6 : 30];
        }

        $html = view('manager/dashboard', [
            'title' => 'Papan Pemuka', 'menu' => 'dashboard', 'pegawai' => $pg,
            'ringkasan' => ['kaunter' => 120, 'semak' => 46, 'kelulusan' => 7, 'aktif' => 1101, 'tamat30' => 42, 'baharu_bulan_ini' => 6],
            'status'    => [0 => 348, 1 => 127, 2 => 46, 5 => 2048],
            'bulanan'   => $bulanan,
            'kategori'  => [['kategori' => 'Kontraktor', 'bil' => 286]],
            'terkini'   => [['vid' => 1, 'NoRujukan' => 'B-76742026', 'NamaSyarikat' => 'CIPTA MEGAH ENTERPRISE', 'status' => 1, 'Hantar' => '2026-12-03 11:47:22', 'TarikhPendaftaran' => '2026-12-03', 'kategori' => 'Kontraktor', 'kod_kategori' => 'A']],
            'akanTamat' => [['vid' => 2, 'NamaSyarikat' => 'RADIFLEET SDN BHD', 'NoSijil' => '2023-0239-E', 'TarikhTamat' => date('Y-m-d', strtotime('+1 day'))]],
            'aduan'     => 76,
            'bayaran'   => ['bil' => 2, 'amaun' => 100.0],
        ]);

        $this->assertStringContainsString('Permohonan perlu tindakan', $html);
        $this->assertStringContainsString('>173<', $html);                     // 120 kaunter + 46 penyemak + 7 pelulus
        $this->assertStringContainsString('46 menunggu penyemak', $html);
        $this->assertStringContainsString('Menunggu kaunter', $html);
        $this->assertStringContainsString('Telah Diterima Kaunter', $html);
        $this->assertStringContainsString('1,101', $html);
        $this->assertStringContainsString('CIPTA MEGAH ENTERPRISE', $html);
        $this->assertStringContainsString('RM 100.00', $html);
        $this->assertStringContainsString('RADIFLEET SDN BHD', $html);
        $this->assertStringContainsString('348</span> draf belum dihantar', $html); // draf diasingkan daripada bar status
        $this->assertStringContainsString('vector-effect="non-scaling-stroke"', $html); // carta kawasan
        $this->assertStringContainsString('aria-current="page"', $html);      // menu aktif
        $this->assertStringContainsString('<caption>Permohonan baharu', $html); // jadual pembaca skrin
        $this->assertStringNotContainsString('<b>Najihah</b>', $html);         // nama di-escape
    }
}
