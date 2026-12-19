<?php

use App\Libraries\PenghantarEmel;
use App\Models\MenuPegawaiModel;
use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Tetapan SMTP (tanpa pangkalan data / pelayan emel).
 *
 * @internal
 */
final class ManagerTetapanSmtpTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $tulis  = [];
    public static array $hantar = [];
    public static array $menu   = [1, 23];
    public static array $smtp   = [];
    public static bool $berjaya = true;

    private const SMTP = ['host' => 'mail.paip.com.my', 'port' => 587, 'kripto' => 'tls', 'pengguna' => 'pembekal@paip.com.my', 'kata_laluan' => 'rahsia-lama',
        'emel' => 'pembekal@paip.com.my', 'nama' => 'Sistem Pembekal PAIP', 'masa' => 10];

    protected function setUp(): void
    {
        parent::setUp();
        self::$tulis   = [];
        self::$hantar  = [];
        self::$menu    = [1, 23];
        self::$smtp    = self::SMTP;
        self::$berjaya = true;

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
                return ManagerTetapanSmtpTest::$menu;
            }
        });
        Factories::injectMock('models', TetapanSistemModel::class, new class () extends TetapanSistemModel {
            public function __construct() {}

            public function smtp(): array
            {
                return ManagerTetapanSmtpTest::$smtp;
            }

            public function butiran(array $kunci): array
            {
                return array_fill_keys($kunci, ['nilai' => '', 'dikemaskini' => '2026-12-18 09:00:00', 'oleh' => 'ALI']);
            }

            public function simpanBanyak(array $nilai, int $userId): bool
            {
                ManagerTetapanSmtpTest::$tulis[] = $nilai;

                return true;
            }
        });
        Factories::injectMock('libraries', PenghantarEmel::class, new class () extends PenghantarEmel {
            public function hantar(string $penerima, string $subjek, string $html): bool
            {
                ManagerTetapanSmtpTest::$hantar[] = [$penerima, $subjek];

                return ManagerTetapanSmtpTest::$berjaya;
            }

            public function ralat(): string
            {
                return 'Pengesahan SMTP gagal.';
            }
        });
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        Factories::reset('libraries');
    }

    private function masuk(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'ali@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin']]);
    }

    private static function borang(array $ubah = []): array
    {
        return $ubah + ['host' => 'mail.paip.com.my', 'port' => '587', 'kripto' => 'tls', 'pengguna' => 'pembekal@paip.com.my', 'kata_laluan' => '',
            'emel' => 'pembekal@paip.com.my', 'nama' => 'Sistem Pembekal PAIP', 'masa' => '10'];
    }

    public function testHalamanTidakMendedahkanKataLaluan(): void
    {
        $html = $this->masuk()->get('manager/tetapan-smtp')->getBody();
        $this->assertStringContainsString('mail.paip.com.my', $html);
        $this->assertStringContainsString('(tersimpan)', $html);
        $this->assertStringNotContainsString('rahsia-lama', $html);
        $this->assertStringContainsString('value="ali@paip.com.my"', $html);   // penerima ujian lalai

        self::$smtp = ['kata_laluan' => '', 'host' => ''] + self::SMTP;
        $html       = $this->masuk()->get('manager/tetapan-smtp')->getBody();
        $this->assertStringContainsString('Tetapan belum lengkap', $html);
    }

    public function testTanpaAkses(): void
    {
        self::$menu = [1];
        $this->masuk()->get('manager/tetapan-smtp')->assertRedirectTo(url_to('manager.dashboard'));
        $this->masuk()->post('manager/tetapan-smtp', self::borang(['host' => 'x.my']))->assertRedirectTo(url_to('manager.dashboard'));
        $this->masuk()->post('manager/tetapan-smtp/uji', ['penerima' => 'a@b.my'])->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], self::$tulis);
        $this->assertSame([], self::$hantar);
    }

    public function testSimpanHanyaYangBerubah(): void
    {
        $this->masuk()->post('manager/tetapan-smtp', self::borang())->assertRedirectTo(url_to('manager.tetapansmtp'));
        $this->assertSame('Tiada perubahan pada tetapan SMTP.', session('info'));
        $this->assertSame([], self::$tulis);

        // Kata laluan kosong dikekalkan; host dinormalkan
        $this->masuk()->post('manager/tetapan-smtp', self::borang(['host' => ' TLS://Smtp.PAIP.com.my ', 'port' => '465', 'kripto' => 'ssl']));
        $this->assertSame([['smtp_protocol' => 'smtp', 'smtp_host' => 'smtp.paip.com.my', 'smtp_port' => '465', 'smtp_crypto' => 'ssl']], self::$tulis);

        self::$tulis = [];
        $this->masuk()->post('manager/tetapan-smtp', self::borang(['kata_laluan' => 'baharu123', 'kripto' => '']));
        $this->assertSame(['smtp_protocol' => 'smtp', 'smtp_crypto' => '', 'smtp_password' => 'baharu123'], self::$tulis[0]);
    }

    public function testRalatPengesahan(): void
    {
        foreach ([
            'host'     => ['host' => 'bukan host!'],
            'port'     => ['port' => '70000'],
            'kripto'   => ['kripto' => 'starttls'],
            'pengguna' => ['pengguna' => ''],
            'emel'     => ['emel' => 'salah'],
            'nama'     => ['nama' => ' '],
            'masa'     => ['masa' => '2'],
        ] as $medan => $ubah) {
            $this->masuk()->post('manager/tetapan-smtp', self::borang($ubah))->assertRedirectTo(url_to('manager.tetapansmtp'));
            $this->assertArrayHasKey($medan, session('errors'), $medan);
        }

        // Gmail: App Password 16 aksara (ruang dibuang)
        $this->masuk()->post('manager/tetapan-smtp', self::borang(['host' => 'smtp.gmail.com', 'kata_laluan' => 'kataLaluanBiasa']));
        $this->assertArrayHasKey('kata_laluan', session('errors'));
        $this->assertNull(old('kata_laluan'));   // kata laluan tidak disimpan dalam input lama

        // Tiada kata laluan tersimpan dan tiada yang baharu
        self::$smtp = ['kata_laluan' => ''] + self::SMTP;
        $this->masuk()->post('manager/tetapan-smtp', self::borang());
        $this->assertArrayHasKey('kata_laluan', session('errors'));
        $this->assertSame([], self::$tulis);

        $this->masuk()->post('manager/tetapan-smtp', self::borang(['host' => 'smtp.gmail.com', 'kata_laluan' => 'abcd efgh ijkl mnop']));
        $this->assertSame('abcdefghijklmnop', self::$tulis[0]['smtp_password']);
    }

    public function testEmelUjian(): void
    {
        $this->masuk()->post('manager/tetapan-smtp/uji', ['penerima' => 'bukan-emel'])->assertRedirectTo(url_to('manager.tetapansmtp'));
        $this->assertArrayHasKey('penerima', session('errors'));
        $this->assertSame([], self::$hantar);

        $this->masuk()->post('manager/tetapan-smtp/uji', ['penerima' => ' Ali@PAIP.com.my ']);
        $this->assertSame([['ali@paip.com.my', 'Ujian SMTP Sistem Pembekal PAIP']], self::$hantar);
        $this->assertStringContainsString('telah dihantar', (string) session('success'));

        self::$berjaya = false;
        $this->masuk()->post('manager/tetapan-smtp/uji', ['penerima' => 'ali@paip.com.my']);
        $this->assertStringContainsString('Pengesahan SMTP gagal.', (string) session('error'));
    }

    public function testMesejMesra(): void
    {
        $this->assertStringContainsString('Pengesahan SMTP gagal', PenghantarEmel::mesejMesra('535 5.7.8 Username and Password not accepted'));
        $this->assertStringContainsString('tamat masa', PenghantarEmel::mesejMesra('Connection timed out'));
        $this->assertStringContainsString('penerima', PenghantarEmel::mesejMesra('RCPT TO failed'));
    }
}
