<?php

use App\Models\MenuPegawaiModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Tetapan Menu & sidebar pegawai yang ditapis mengikut akses (tanpa pangkalan data).
 *
 * @internal
 */
final class ManagerTetapanMenuTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('borang');
        $this->mockSession();
        session()->set('pegawai', ['id' => 9, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 5, 'peranan' => 'Penyemak']);
        Factories::injectMock('models', MenuPegawaiModel::class, new class () extends MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return [1, 4, 5, 16];
            }
        });
    }

    public function testIdKatalogUnikDanSamaDenganSistemLama(): void
    {
        $ids = MenuPegawaiModel::idSah();
        $this->assertSame(count($ids), count(array_unique($ids)));
        $this->assertEqualsCanonicalizing([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26], $ids);
    }

    public function testTapisBuangIdTidakSahDanMenuDikunci(): void
    {
        $this->assertSame([4, 16], MenuPegawaiModel::tapis(['16', 4, 13, 99, 'x', 4]));   // 13 sudah tiada dalam katalog
        $this->assertSame([1, 16], MenuPegawaiModel::dikunci(1));                       // Administrator: Tetapan Menu sentiasa
        $this->assertSame([1], MenuPegawaiModel::dikunci(5));
    }

    public function testSidebarHanyaPaparMenuYangDibenarkan(): void
    {
        $html = view('manager/profil', ['title' => 'Profil', 'menu' => 'profil', 'pegawai' => session('pegawai'), 'akaun' => []], ['saveData' => false]);

        $this->assertStringContainsString('Tindakan Penyemak', $html);
        $this->assertStringContainsString('Tetapan Menu', $html);
        $this->assertStringNotContainsString('Tindakan Kaunter', $html);
        $this->assertStringNotContainsString('Senarai Syarikat', $html);
        $this->assertStringNotContainsString('Log Sistem', $html);
        $this->assertStringNotContainsString('>Pembekal<', $html);                     // seksyen tanpa menu dibenarkan disorok
    }

    public function testHalamanTetapanMenuPeranan(): void
    {
        $html = view('manager/tetapan_menu', [
            'title' => 'Tetapan Menu', 'menu' => 'tetapan-menu', 'pegawai' => session('pegawai'), 'skop' => 'peranan',
            'peranan' => [['id' => 5, 'nama' => 'Penyemak', 'keterangan' => '', 'pegawai' => 49, 'menu' => 3]],
            'dipilih' => ['id' => 5, 'nama' => 'Penyemak', 'keterangan' => '', 'pegawai' => 49, 'menu' => 3],
            'akses' => [4, 5], 'dikunci' => [1], 'katalog' => MenuPegawaiModel::katalog(),
        ]);

        $this->assertMatchesRegularExpression('/value="4" class="peer sr-only" data-menu-id="4" checked/', $html);
        $this->assertMatchesRegularExpression('/value="1" class="peer sr-only" data-menu-id="1" checked disabled data-dikunci/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-menu-id="2" checked/', $html);
        $this->assertStringContainsString('name="skop" value="peranan"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);               // Tetapan Menu aktif di sidebar
    }
}
