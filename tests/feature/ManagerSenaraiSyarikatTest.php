<?php

use App\Models\MenuPegawaiModel;
use App\Models\PenyemakModel;
use App\Models\PermohonanModel;
use App\Models\RujukanModel;
use App\Models\SyarikatModel;
use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Senarai Syarikat (8), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerSenaraiSyarikatTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $tapis = [];
    public static array $menu  = [1, 8, 11];
    public static int $tandakan = 0;
    public static bool $penuh   = false; // ada data permohonan (paparan mengikut bahagian)

    protected function setUp(): void
    {
        parent::setUp();
        self::$tapis    = [];
        self::$menu     = [1, 8, 11];
        self::$tandakan = 0;
        self::$penuh    = false;

        $filters                    = config(\Config\Filters::class);
        $filters->globals['before'] = array_filter($filters->globals['before'], static fn ($f, $k) => $f !== 'csrf' && $k !== 'csrf', ARRAY_FILTER_USE_BOTH);
        Factories::injectMock('config', \Config\Filters::class, $filters);

        Factories::injectMock('models', UserModel::class, new class () extends UserModel {
            public function __construct() {}

            public function select($select = '*', ?bool $escape = null)
            {
                return $this;
            }

            public function find($id = null)
            {
                return ['id' => 1, 'status' => 1, 'role' => 1];
            }

            public function adaLajurMasaTukar(): bool
            {
                return false;
            }
        });
        Factories::injectMock('models', MenuPegawaiModel::class, new class () extends MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return ManagerSenaraiSyarikatTest::$menu;
            }
        });
        Factories::injectMock('models', RujukanModel::class, new class () extends RujukanModel {
            public function __construct() {}

            public function kategori(): array
            {
                return [['id' => 1, 'nama' => 'Kontraktor', 'kod' => 'A'], ['id' => 3, 'nama' => 'Pembekal/Pengilang', 'kod' => 'C']];
            }

            public function bank(): array
            {
                return [];
            }

            public function jenisKerja(): array
            {
                return [];
            }
        });
        Factories::injectMock('models', TetapanSistemModel::class, new class () extends TetapanSistemModel {
            public function __construct() {}

            public function dapat(string $kunci): string
            {
                return $kunci === 'sijil_jawatan_ketua' ? 'KETUA PEGAWAI EKSEKUTIF' : '';
            }
        });
        Factories::injectMock('models', PermohonanModel::class, new class () extends PermohonanModel {
            public function __construct() {}

            public function perniagaan(int $vid): array
            {
                return [];
            }

            public function pendaftaran(int $vid): array
            {
                return ['vrid' => 0, 'ssmdokumen' => '', 'kkmdokumen' => ''];
            }

            public function semak(int $vid): array
            {
                return [];
            }
        });
        Factories::injectMock('models', PenyemakModel::class, new class () extends PenyemakModel {
            public function __construct() {}

            public function cari(int $vid): ?array
            {
                return ManagerSenaraiSyarikatTest::$penuh && $vid === 4080 ? [
                    'vid' => 4080, 'NamaSyarikat' => 'BUGHATS <b>ENTERPRISE</b>', 'NoROC' => '002345-K', 'NoROCBaru' => '202001002345', 'NoSijil' => '2026-264-A', 'NoRujukan' => 'B-76672026',
                    'NoTIN' => '', 'TarikhPenubuhan' => '', 'Keterangan' => '', 'AlamatSyarikat' => 'LOT 1, JALAN BESAR', 'Poskod' => '25000', 'AlamatPerniagaan' => '', 'Poskod1' => '',
                    'Email' => 'bughats@x.my', 'NoTel' => '', 'NoFax' => '', 'NamaPegawai' => 'ROSLINDA', 'Jawatan' => '', 'NoTelBimbit' => '', 'status' => 6, 'status_master' => 6,
                    'nama_bandar' => 'Kuantan', 'nama_bandar1' => '', 'nama_kategori' => 'Kontraktor', 'nama_pemohon' => 'ROSLINDA', 'emel_pemohon' => 'r@x.my',
                ] : null;
            }

            public function pihakKetiga(int $vid): array
            {
                return [];
            }

            public function keputusanTerkini(int $vid): ?array
            {
                return null;
            }

            public function keputusanPelulus(int $vid): ?array
            {
                return null;
            }

            public function rekodUrusan(int $vid): array
            {
                return [];
            }
        });
        Factories::injectMock('models', SyarikatModel::class, new class () extends SyarikatModel {
            public function __construct() {}

            public function tandakanTamatTempoh(): int
            {
                ManagerSenaraiSyarikatTest::$tandakan++;

                return 0;
            }

            public function statistik(): array
            {
                return ['semua' => 120, 'aktif' => 80, 'tamat' => 30, 'kemaskini' => 6, 'semakan' => 4];
            }

            public function senarai(string $tab, string $carian, int $kategori, int $halaman, int $perHalaman): array
            {
                ManagerSenaraiSyarikatTest::$tapis[] = [$tab, $carian, $kategori, $halaman, $perHalaman];

                return [[self::baris()], 120];
            }

            public function cari(string $vid): ?array
            {
                return $vid === '4080' ? self::baris() + [
                    'NoTIN' => 'C123', 'TarikhPenubuhan' => '2010-01-01', 'NamaSyarkatInduk' => '', 'AlamatSyarikat' => 'LOT 1, JALAN BESAR', 'Poskod' => '25000', 'Bandar' => '',
                    'AlamatPerniagaan' => '', 'Poskod1' => '', 'Bandar1' => '', 'NamaPegawai' => 'ROSLINDA', 'Jawatan' => 'PENGURUS', 'Email' => 'bughats@x.my', 'NoTel' => '0179170892',
                    'NoTelBimbit' => '', 'NoTel2' => '', 'NoFax' => '', 'LamanWeb' => '', 'TarikhKemaskini' => null,
                    'ssmValidDate' => '2020-01-01', 'cidbValidDate' => '2030-05-01', 'kkmValidDate' => null, 'spanValidDate' => '0000-00-00', 'pkkValidDate' => null, 'spkkValidDate' => null, 'tnbValidDate' => null,
                    'nama_organisasi' => 'Enterprise', 'nama_negeri' => 'Pahang', 'nama_negeri1' => null, 'nama_bandar' => null, 'nama_bandar1' => null, 'nama_daerah' => 'Kuantan',
                    'id_pemohon' => 9599, 'nama_pemohon' => 'ROSLINDA', 'emel_pemohon' => 'r@x.my', 'status_pemohon' => 1,
                ] : null;
            }

            private static function baris(): array
            {
                return [
                    'id' => 1, 'vid' => '4080', 'NamaSyarikat' => 'BUGHATS <b>ENTERPRISE</b>', 'NoROC' => '002345-K', 'NoROCBaru' => '202001002345', 'NoSijil' => '2026-264-A',
                    'NoRujukan' => 'B-76672026', 'Kategori' => 1, 'TarikhMula' => '2026-11-25', 'TarikhTamat' => '2029-11-25', 'TarikhPendaftaran' => '2026-11-23',
                    'status' => 6, 'StatusSyarikat' => 1, 'Lock' => '1', 'nama_kategori' => 'Kontraktor',
                ];
            }
        });
    }

    private function pegawai(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin']]);
    }

    public function testSenaraiDanTab(): void
    {
        $html = $this->pegawai()->get('manager/syarikat')->getBody();
        $this->assertStringContainsString('BUGHATS &lt;b&gt;ENTERPRISE&lt;/b&gt;', $html);
        $this->assertStringContainsString('2026-264-A', $html);
        $this->assertStringContainsString('25 Nov 2029', $html);
        foreach (['Semua Syarikat', 'Aktif', 'Tamat Tempoh', 'Dibuka Kemas Kini', 'Semakan Kemas Kini'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertStringContainsString('href="' . url_to('manager.syarikat.lihat', 4080) . '"', $html);
        $this->assertSame(['semua', '', 0, 1, 10], self::$tapis[0]);
        $this->assertSame(1, self::$tandakan);

        $this->pegawai()->get('manager/syarikat/aktif?q=bug&kategori=3&per=25&halaman=2');
        $this->assertSame(['aktif', 'bug', 3, 2, 25], self::$tapis[1]);

        // Nilai tidak sah diabaikan
        $this->pegawai()->get('manager/syarikat/tamat?kategori=9&per=1000');
        $this->assertSame(['tamat', '', 0, 1, 10], self::$tapis[2]);

        $this->pegawai()->get('manager/syarikat/entah')->assertRedirectTo(url_to('manager.syarikat'));
    }

    public function testLihatSyarikat(): void
    {
        $html = $this->pegawai()->get('manager/syarikat/4080')->getBody();
        $this->assertStringContainsString('BUGHATS &lt;b&gt;ENTERPRISE&lt;/b&gt;', $html);
        $this->assertStringContainsString('202001002345 (002345-K)', $html);
        $this->assertStringContainsString('Kuantan', $html);
        $this->assertStringContainsString('Masih sah', $html);
        $this->assertStringContainsString('(luput)', $html);           // SSM 2020
        $this->assertStringNotContainsString('0000-00-00', $html);
        $this->assertStringContainsString(url_to('manager.pengguna.lihat', 9599), $html);

        self::$menu = [1, 8];
        $this->assertStringNotContainsString(url_to('manager.pengguna.lihat', 9599), $this->pegawai()->get('manager/syarikat/4080')->getBody());

        $this->pegawai()->get('manager/syarikat/1234567')->assertRedirectTo(url_to('manager.syarikat'));
        $this->assertSame('Syarikat tidak ditemui.', session('warning'));
    }

    public function testLihatSyarikatMengikutBahagian(): void
    {
        self::$penuh = true;
        $html = $this->pegawai()->get('manager/syarikat/4080')->getBody();
        $this->assertStringContainsString('BUGHATS &lt;b&gt;ENTERPRISE&lt;/b&gt;', $html);
        foreach (['Sijil &amp; Akaun', 'Maklumat Latar Belakang', 'Maklumat Perniagaan', 'Maklumat Pendaftaran', 'Senarai Semak', 'Sijil masih sah', '2026-264-A', 'Akses dikunci'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertStringContainsString('Luput', $html);                  // SSM 2020
        $this->assertStringNotContainsString('Tidak diisi', $html);         // tiada penanda kosong pada Senarai Syarikat
        $this->assertStringNotContainsString('Tidak dimuat naik', $html);
        $this->assertStringContainsString(url_to('manager.syarikat.cetak.sijil', 4080), $html);
        $this->assertStringContainsString(url_to('manager.syarikat.cetak.permohonan', 4080), $html);
        $this->assertStringContainsString(url_to('manager.pengguna.lihat', 9599), $html);
        $this->assertStringNotContainsString('type="radio"', $html);       // baca sahaja
        $this->assertStringNotContainsString('data-kemajuan-semakan', $html);
        $this->assertStringNotContainsString('0000-00-00', $html);

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->pegawai()->get('manager/syarikat/4080/dokumen/entah');
    }

    public function testCetak(): void
    {
        $sijil = $this->pegawai()->get('manager/syarikat/4080/cetak-sijil')->getBody();
        foreach (['BUGHATS &lt;B&gt;ENTERPRISE&lt;/B&gt; (202001002345)', 'No. Sijil Pendaftaran', '2026-264-A', '25/11/2026 - 25/11/2029', 'KETUA PEGAWAI EKSEKUTIF', 'KUANTAN', 'window.print()'] as $teks) {
            $this->assertStringContainsString($teks, $sijil);
        }
        $this->assertStringContainsString("DATO' SAIFUL ZAINI", $sijil);   // nama ketua lalai

        // Tiada data permohonan: kembali ke senarai
        $this->pegawai()->get('manager/syarikat/4080/cetak-permohonan')->assertRedirectTo(url_to('manager.syarikat'));
        self::$penuh = true;
        $mohon = $this->pegawai()->get('manager/syarikat/4080/cetak-permohonan')->getBody();
        foreach (['MAKLUMAT PERMOHONAN PENDAFTARAN PEMBEKAL', 'A. MAKLUMAT LATAR BELAKANG', 'E. SENARAI SEMAK DOKUMEN SOKONGAN', 'G. KEPUTUSAN', 'Dicetak oleh ALI'] as $teks) {
            $this->assertStringContainsString($teks, $mohon);
        }

        $this->pegawai()->get('manager/syarikat/1234567/cetak-sijil')->assertRedirectTo(url_to('manager.syarikat'));
        self::$menu = [1];
        $this->pegawai()->get('manager/syarikat/4080/cetak-sijil')->assertRedirectTo(url_to('manager.dashboard'));
    }

    public function testAkses(): void
    {
        self::$menu = [1];
        $this->pegawai()->get('manager/syarikat')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->get('manager/syarikat/aktif')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->get('manager/syarikat/4080')->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame(0, self::$tandakan);
        $this->withSession([])->get('manager/syarikat')->assertRedirectTo(url_to('manager.login'));
    }

    public function testSijilSah(): void
    {
        $r = ['TarikhTamat' => '2026-12-19', 'StatusSyarikat' => 1];
        $this->assertTrue(SyarikatModel::sijilSah($r, '2026-12-19'));
        $this->assertFalse(SyarikatModel::sijilSah($r, '2026-12-20'));
        $this->assertFalse(SyarikatModel::sijilSah(['StatusSyarikat' => 0] + $r, '2026-12-01'));
    }
}
