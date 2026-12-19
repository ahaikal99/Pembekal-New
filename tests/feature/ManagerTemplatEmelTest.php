<?php

use App\Models\MenuPegawaiModel;
use App\Models\TemplatEmelModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Templat Emel (tanpa pangkalan data).
 *
 * @internal
 */
final class ManagerTemplatEmelTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $tulis = [];
    public static array $menu  = [1, 22];
    public static array $ubah  = [];

    protected function setUp(): void
    {
        parent::setUp();
        self::$tulis = [];
        self::$ubah  = [];
        self::$menu  = [1, 22];

        $filters                    = config(\Config\Filters::class);
        $filters->globals['before'] = array_filter($filters->globals['before'], static fn ($f, $k) => $f !== 'csrf' && $k !== 'csrf', ARRAY_FILTER_USE_BOTH);
        Factories::injectMock('config', \Config\Filters::class, $filters);

        Factories::injectMock('models', UserModel::class, new class () extends UserModel {
            public function __construct() {}

            public function find($id = null)
            {
                return ['id' => 1, 'status' => 1, 'role' => 1];
            }
        });
        Factories::injectMock('models', MenuPegawaiModel::class, new class () extends MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return ManagerTemplatEmelTest::$menu;
            }
        });
        Factories::injectMock('models', TemplatEmelModel::class, new class () extends TemplatEmelModel {
            public function __construct() {}

            public function semua(): array
            {
                $hasil = [];
                foreach (self::katalog() as $kunci => $k) {
                    $hasil[$kunci] = array_merge([
                        'kunci' => $kunci, 'label' => $k['label'], 'keterangan' => $k['keterangan'], 'placeholder' => $k['placeholder'],
                        'subjek' => $k['subjek'], 'kandungan' => $k['kandungan'], 'aktif' => true, 'dikemaskini' => null, 'oleh' => null, 'asal' => true,
                    ], ManagerTemplatEmelTest::$ubah[$kunci] ?? []);
                }

                return $hasil;
            }

            public function simpan(string $kunci, string $subjek, string $kandungan, bool $aktif, int $pegawaiId): bool
            {
                ManagerTemplatEmelTest::$tulis[] = [$kunci, $subjek, $kandungan, $aktif];

                return true;
            }
        });
    }

    private function masuk(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin']]);
    }

    public function testHalamanDanPratonton(): void
    {
        self::$ubah['registered'] = ['kandungan' => '<p>Hai {{nama}}</p>', 'subjek' => 'Selamat datang {{nama}}', 'asal' => false];
        $html = $this->masuk()->get('manager/templat-emel')->getBody();
        $this->assertStringContainsString('Pendaftaran Berjaya', $html);
        $this->assertStringContainsString('Lupa Kata Laluan', $html);
        $this->assertStringContainsString('data-sisip="{{nama}}"', $html);
        $this->assertStringNotContainsString('data-sisip="{{amaun}}"', $html);
        $this->assertStringContainsString('sandbox=""', $html);
        $this->assertStringContainsString('Hai AHMAD BIN ALI', $html);           // srcdoc pratonton
        $this->assertStringContainsString('Selamat datang AHMAD BIN ALI', $html);
        $this->assertStringContainsString('Pulih asal', $html);

        $html = $this->masuk()->get('manager/templat-emel/payment_required')->getBody();
        $this->assertStringContainsString('data-sisip="{{pautan_bayaran}}"', $html);
        $this->assertStringNotContainsString('Pulih asal', $html);

        $this->masuk()->get('manager/templat-emel/entah')->assertRedirectTo(url_to('manager.templatemel'));
    }

    public function testTanpaAkses(): void
    {
        self::$menu = [1];
        $this->masuk()->get('manager/templat-emel')->assertRedirectTo(url_to('manager.dashboard'));
        $this->masuk()->post('manager/templat-emel/registered', ['subjek' => 'A', 'kandungan' => 'B'])->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], self::$tulis);
    }

    public function testSimpan(): void
    {
        $this->masuk()->post('manager/templat-emel/payment_required', ['subjek' => "  Bayar   RM {{amaun}} ", 'kandungan' => "<p>Bayar {{ amaun }}</p>\r\n<a href=\"{{pautan_bayaran}}\">Bayar</a>", 'aktif' => '1'])
            ->assertRedirectTo(url_to('manager.templatemel.pilih', 'payment_required'));
        $this->assertSame([['payment_required', 'Bayar RM {{amaun}}', "<p>Bayar {{ amaun }}</p>\n<a href=\"{{pautan_bayaran}}\">Bayar</a>", true]], self::$tulis);

        // Nyahaktif
        self::$tulis = [];
        $k = TemplatEmelModel::katalog()['registered'];
        $this->masuk()->post('manager/templat-emel/registered', ['subjek' => $k['subjek'], 'kandungan' => $k['kandungan']]);
        $this->assertFalse(self::$tulis[0][3]);
    }

    public function testRalat(): void
    {
        foreach ([
            'subjek'    => ['subjek' => ' '],
            'subjek '   => ['subjek' => 'Hai {{amaun}}'],
            'kandungan' => ['kandungan' => ''],
            'kandungan ' => ['kandungan' => '<p>{{pautan_bayaran}}</p>'],
            'kandungan  ' => ['kandungan' => '<script>alert(1)</script>'],
            'kandungan   ' => ['kandungan' => '<img src=x onerror=alert(1)>'],
            'kandungan    ' => ['kandungan' => '<a href="javascript:alert(1)">x</a>'],
        ] as $medan => $ubah) {
            $this->masuk()->post('manager/templat-emel/registered', $ubah + ['subjek' => 'Hai {{nama}}', 'kandungan' => '<p>Hai</p>', 'aktif' => '1'])
                ->assertRedirectTo(url_to('manager.templatemel.pilih', 'registered'));
            $this->assertArrayHasKey(trim($medan), session('errors'), $medan);
        }
        $this->assertSame([], self::$tulis);
    }

    public function testPulihAsal(): void
    {
        self::$ubah['registered'] = ['subjek' => 'Lain', 'aktif' => false, 'asal' => false];
        $this->masuk()->post('manager/templat-emel/registered/asal')->assertRedirectTo(url_to('manager.templatemel.pilih', 'registered'));
        $k = TemplatEmelModel::katalog()['registered'];
        $this->assertSame([['registered', $k['subjek'], $k['kandungan'], false]], self::$tulis);
    }

    public function testIsiDanJana(): void
    {
        $this->assertSame('<p>Hai &lt;b&gt;ALI&lt;/b&gt; {{entah}}</p>', TemplatEmelModel::isi('<p>Hai {{ nama }} {{entah}}</p>', ['nama' => '<b>ALI</b>']));
        $this->assertSame('Hai <b>', TemplatEmelModel::isi('Hai {{nama}}', ['nama' => '<b>'], false));
        $this->assertSame(['entah', 'amaun'], TemplatEmelModel::placeholderTidakSah('registered', '{{nama}} {{entah}} {{ amaun }} {{nama}}'));
        $this->assertNull(TemplatEmelModel::htmlTidakSelamat('<h2 style="color:red">Hai</h2><a href="https://paip.com.my">x</a><table><tr><td>1</td></tr></table>'));
        $this->assertStringContainsString('<p>X</p>', TemplatEmelModel::bungkus('<p>X</p>'));
    }
}
