<?php

use App\Models\CarianModel;
use App\Models\MenuPegawaiModel;
use App\Models\RujukanModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Carian (9), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerCarianTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $tapis = [];
    public static array $menu  = [1, 8, 9];

    protected function setUp(): void
    {
        parent::setUp();
        self::$tapis = [];
        self::$menu  = [1, 8, 9];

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
                return ManagerCarianTest::$menu;
            }
        });
        Factories::injectMock('models', RujukanModel::class, new class () extends RujukanModel {
            public function __construct() {}

            public function kategori(): array
            {
                return [['id' => 1, 'nama' => 'Kontraktor', 'kod' => 'A']];
            }

            public function negeri(): array
            {
                return ['06' => 'Pahang'];
            }

            public function kategoriKkm(): array
            {
                return ['02' => 'Pakaian & Tekstil'];
            }

            public function cidbKategori(): array
            {
                return ['1' => ['kod' => 'B', 'nama' => 'Bangunan'], '2' => ['kod' => 'CE', 'nama' => 'Kejuruteraan Awam']];
            }

            public function cidbPengkhususan(): array
            {
                return ['35' => ['kod' => 'CE07', 'nama' => 'Trek keretapi', 'kategori' => '2']];
            }
        });
        Factories::injectMock('models', CarianModel::class, new class () extends CarianModel {
            public function __construct() {}

            public function senarai(string $tab, array $f, int $halaman, int $perHalaman): array
            {
                ManagerCarianTest::$tapis[] = [$tab, array_filter($f), $halaman, $perHalaman];

                return [[self::baris()], 1];
            }

            public function semua(string $tab, array $f, int $saiz = 500): \Generator
            {
                ManagerCarianTest::$tapis[] = ['semua', $tab, array_filter($f)];
                yield self::baris();
                yield ['NamaSyarikat' => '=HYPERLINK("x")', 'vid' => '9'] + self::baris();
            }

            public function butiran(string $tab, array $vid, array $f): array
            {
                return $tab === 'ssm' ? [] : ['4080' => ['senarai' => ['020103 – Permaidani/Ambar'], 'jumlah' => 7]];
            }

            public function statistik(): array
            {
                return ['ssm' => 2998, 'kkm' => 1998, 'cidb' => 1931, 'span' => 834];
            }

            public function pilihanGred(): array
            {
                return ['7' => 'G7'];
            }

            public function pilihanKelasSpan(): array
            {
                return ['C3', 'D'];
            }

            private static function baris(): array
            {
                return [
                    'id' => 1, 'vid' => '4080', 'NamaSyarikat' => 'BUGHATS <b>ENTERPRISE</b>', 'NoROC' => '002345-K', 'NoROCBaru' => '', 'NoSijil' => '2026-264-A', 'NoRujukan' => 'B-1',
                    'Kategori' => 1, 'Negeri' => '06', 'Bandar' => '28000', 'Daerah' => 4, 'TarikhMula' => '2026-11-25', 'TarikhTamat' => '2099-11-25', 'StatusSyarikat' => 1, 'status' => 6,
                    'ssmValidDate' => '2020-01-01', 'nama_kategori' => 'Kontraktor', 'nama_negeri' => 'Pahang', 'nama_bandar' => 'Temerloh',
                ];
            }
        });
    }

    private function pegawai(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin']]);
    }

    public function testCarianSsm(): void
    {
        $html = $this->pegawai()->get('manager/carian')->getBody();
        $this->assertStringContainsString('BUGHATS &lt;b&gt;ENTERPRISE&lt;/b&gt;', $html);
        $this->assertStringContainsString('Temerloh', $html);
        $this->assertStringContainsString('01/01/2020', $html);             // tarikh sah SSM
        $this->assertStringContainsString(url_to('manager.syarikat.lihat', 4080), $html);
        $this->assertSame(['ssm', [], 1, 25], self::$tapis[0]);

        // Penapis umum; nilai tidak sah diabaikan
        $this->pegawai()->get('manager/carian/ssm?q=bug&status=aktif&kategori=1&negeri=06&per=50');
        $this->assertSame(['ssm', ['q' => 'bug', 'status' => 'aktif', 'kategori' => '1', 'negeri' => '06'], 1, 50], self::$tapis[1]);
        $this->pegawai()->get('manager/carian/ssm?status=x&kategori=9&negeri=99&per=3');
        $this->assertSame(['ssm', [], 1, 25], self::$tapis[2]);

        $this->pegawai()->get('manager/carian/mof')->assertRedirectTo(url_to('manager.carian'));
    }

    public function testCarianAgensi(): void
    {
        $html = $this->pegawai()->get('manager/carian/kkm?bidang=02&kod=permaidani')->getBody();
        $this->assertStringContainsString('020103 &ndash; Permaidani/Ambar', $html);
        $this->assertStringContainsString('dan 6 lagi', $html);
        $this->assertSame(['kkm', ['bidang' => '02', 'kod' => 'permaidani'], 1, 25], self::$tapis[0]);

        $this->pegawai()->get('manager/carian/cidb?gred=7&kat=2&khusus=35');
        $this->assertSame(['cidb', ['gred' => '7', 'kat' => '2', 'khusus' => '35'], 1, 25], self::$tapis[1]);
        // Pengkhususan bukan dalam kategori dipilih diabaikan
        $this->pegawai()->get('manager/carian/cidb?kat=1&khusus=35&gred=99');
        $this->assertSame(['cidb', ['kat' => '1'], 1, 25], self::$tapis[2]);

        $this->pegawai()->get('manager/carian/span?kelas=C3');
        $this->pegawai()->get('manager/carian/span?kelas=Z9&bidang=02');
        $this->assertSame([['kelas' => 'C3'], []], [self::$tapis[3][1], self::$tapis[4][1]]);
    }

    public function testEksport(): void
    {
        $r = $this->pegawai()->get('manager/carian/kkm/eksport?bidang=02&q=bug');
        $r->assertOK();
        $res = $r->response();
        $this->assertStringStartsWith('text/csv', $res->getHeaderLine('Content-Type'));
        $this->assertMatchesRegularExpression('/attachment; filename="Carian_KKM_\d{8}_\d{6}\.csv"/', $res->getHeaderLine('Content-Disposition'));
        $this->assertSame(['semua', 'kkm', ['q' => 'bug', 'bidang' => '02']], self::$tapis[0]);

        $baris = array_map(static fn (string $l) => str_getcsv($l, ',', '"', ''), explode("\n", trim(substr($res->getBody(), 3))));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $res->getBody());
        $this->assertSame('Pendaftaran KKM', end($baris[0]));
        $this->assertSame(['1', 'BUGHATS <b>ENTERPRISE</b>', '002345-K', '2026-264-A'], array_slice($baris[1], 0, 4));
        $this->assertSame('Temerloh', $baris[1][6]);
        $this->assertSame('Sah', $baris[1][10]);
        $this->assertSame('020103 – Permaidani/Ambar; dan 6 lagi', $baris[1][11]);
        $this->assertSame("'=HYPERLINK(\"x\")", $baris[2][1]);   // elak suntikan formula Excel
    }

    public function testAkses(): void
    {
        self::$menu = [1, 9];
        $this->assertStringNotContainsString(url_to('manager.syarikat.lihat', 4080), $this->pegawai()->get('manager/carian')->getBody());

        self::$menu  = [1];
        self::$tapis = [];
        $this->pegawai()->get('manager/carian/kkm')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->get('manager/carian/kkm/eksport')->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], self::$tapis);
    }
}
