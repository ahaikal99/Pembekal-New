<?php

use App\Controllers\Pemohon\Sijil;
use App\Models\PermohonanModel;
use App\Models\SyarikatModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Cetak sijil: pemilik sahaja, dan pendaftaran aktif sahaja.
 *
 * @internal
 */
final class PemohonSijilTest extends CIUnitTestCase
{
    private function cetak(?array $milik, ?array $syarikat): RedirectResponse|string
    {
        $this->mockSession();
        session()->set('pemohon', ['id' => 5, 'nama' => 'ALI', 'email' => 'a@b.my']);

        $user = $this->createMock(UserModel::class);
        $user->method('find')->willReturn(['id' => 5, 'status' => UserModel::STATUS_AKTIF, 'role' => UserModel::ROLE_PEMOHON]);
        $pm = $this->createMock(PermohonanModel::class);
        $pm->expects($this->once())->method('milik')->with(7, 5)->willReturn($milik);
        $sy = $this->createMock(SyarikatModel::class);
        $sy->method('cari')->willReturn($syarikat);
        $sy->method('dataSijil')->willReturnCallback(static fn (array $s): array => ['syarikat' => $s, 'pemilik' => [], 'namaKetua' => 'K', 'jawatanKetua' => 'KPE']);
        Factories::injectMock('models', UserModel::class, $user);
        Factories::injectMock('models', PermohonanModel::class, $pm);
        Factories::injectMock('models', SyarikatModel::class, $sy);

        $c = new Sijil();
        $c->initController(service('request'), service('response'), service('logger'));

        return $c->cetak(7);
    }

    private static function syarikat(string $tamat): array
    {
        return ['vid' => '7', 'NoSijil' => '2026-0285-A', 'NamaSyarikat' => 'AIR JERNIH', 'NoROC' => '1-A', 'NoROCBaru' => '', 'AlamatSyarikat' => 'NO 1', 'Poskod' => '25000', 'Bandar' => '1',
            'nama_bandar' => 'Kuantan', 'nama_negeri' => 'Pahang', 'nama_kategori' => 'Kontraktor', 'TarikhDidaftarkan' => '2024-01-01', 'TarikhMula' => '2024-01-01', 'TarikhTamat' => $tamat, 'StatusSyarikat' => '1'];
    }

    public function testPemilikBolehMencetakSijilAktif(): void
    {
        $html = $this->cetak(['vid' => 7], self::syarikat('2099-01-01'));
        $this->assertIsString($html);
        $this->assertStringContainsString('2026-0285-A', $html);
        $this->assertStringContainsString('AIR JERNIH', $html);
    }

    public function testSijilTamatTempohDitolak(): void
    {
        $this->assertInstanceOf(RedirectResponse::class, $this->cetak(['vid' => 7], self::syarikat('2020-01-01')));
    }

    public function testBukanPemilikDitolak(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->cetak(null, self::syarikat('2099-01-01'));
    }
}
