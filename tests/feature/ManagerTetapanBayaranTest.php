<?php

use App\Models\MenuPegawaiModel;
use App\Models\TetapanSistemModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Tetapan Bayaran portal pegawai (tanpa pangkalan data).
 *
 * @internal
 */
final class ManagerTetapanBayaranTest extends CIUnitTestCase
{
    public function testNormalkanAmaun(): void
    {
        $this->assertSame('50.00', TetapanSistemModel::normalkanAmaun('50'));
        $this->assertSame('1234.50', TetapanSistemModel::normalkanAmaun('RM 1,234.5'));
        $this->assertSame('999999.99', TetapanSistemModel::normalkanAmaun('999999.99'));
        foreach (['', '0', '0.00', '0.001', '1000000', '-5', 'abc', '5e2'] as $tidakSah) {
            $this->assertNull(TetapanSistemModel::normalkanAmaun($tidakSah), $tidakSah);
        }
    }

    public function testHalamanTetapanBayaran(): void
    {
        helper('borang');
        $this->mockSession();
        $pg = ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin'];
        session()->set('pegawai', $pg);
        Factories::injectMock('models', MenuPegawaiModel::class, new class () extends MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return [1, 16, 20];
            }
        });

        $html = view('manager/tetapan_bayaran', [
            'title' => 'Tetapan Bayaran', 'menu' => 'tetapan-bayaran', 'pegawai' => $pg,
            'tetapan' => [
                TetapanSistemModel::BAYARAN_BAHARU      => ['nilai' => '50.00', 'dikemaskini' => null, 'oleh' => null],
                TetapanSistemModel::BAYARAN_PEMBAHARUAN => ['nilai' => '30', 'dikemaskini' => '2026-12-14 09:12:00', 'oleh' => 'ALI <b>'],
            ],
            'bayaran' => ['bil' => 2, 'amaun' => 100.0],
        ]);

        $this->assertStringContainsString('name="baharu"', $html);
        $this->assertStringContainsString('value="30.00"', $html);
        $this->assertStringContainsString('Nilai lalai sistem', $html);
        $this->assertStringContainsString('oleh ALI &lt;b&gt;', $html);
        $this->assertStringContainsString('RM 100.00', $html);
        $this->assertMatchesRegularExpression('/<ul id="[^"]+"[^>]*>(?:(?!<\/ul>).)*aria-current="page"[^>]*>(?:(?!<\/a>).)*Tetapan Bayaran/s', html_entity_decode($html)); // kumpulan Tetapan terbuka, menu aktif
    }
}
