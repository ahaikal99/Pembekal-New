<?php

use App\Models\MenuPegawaiModel;
use App\Models\SyarikatModel;
use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Tetapan Sistem dan penguatkuasaannya (log masuk, sesi, kata laluan), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerTetapanSistemTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $nilai = [];
    public static array $tulis = [];
    public static array $menu  = [1, 21];
    public static int $masaTukar = 0;
    public static bool $adaLajur = true;
    public static int $role = 1;
    public static array $luput = [];

    public static function hash(): string
    {
        static $h = null;

        return $h ??= password_hash('Rahsia#123', PASSWORD_BCRYPT, ['cost' => 4]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::$nilai     = [];
        self::$tulis     = [];
        self::$menu      = [1, 21];
        self::$masaTukar = time();
        self::$adaLajur  = true;
        self::$role      = 1;
        self::$luput     = [];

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
                return ['id' => (int) $id, 'status' => 1, 'role' => (int) $id === 7 ? 3 : ManagerTetapanSistemTest::$role, 'password' => ManagerTetapanSistemTest::hash(), 'first_name' => 'ALI'];
            }

            public function adaLajurMasaTukar(): bool
            {
                return ManagerTetapanSistemTest::$adaLajur;
            }

            public function masaTukarKataLaluan(int $id): int
            {
                return ManagerTetapanSistemTest::$masaTukar;
            }

            public function cariPegawai(string $identiti): ?array
            {
                return ['id' => 1, 'status' => 1, 'role' => ManagerTetapanSistemTest::$role, 'password' => ManagerTetapanSistemTest::hash(),
                    'first_name' => 'ALI', 'username' => 'K1', 'email_address' => 'a@paip.com.my', 'nama_peranan' => 'X'];
            }

            public function cariPemohonIkutEmel(string $emel): ?array
            {
                return ['id' => 7, 'status' => 1, 'role' => 3, 'password' => ManagerTetapanSistemTest::hash(), 'first_name' => 'SITI', 'email_address' => $emel];
            }

            public function maklumatPegawai(int $id): ?array
            {
                return ['id' => $id, 'first_name' => 'ALI', 'username' => 'K1', 'email_address' => 'a@paip.com.my', 'phone' => null, 'role' => 1, 'status' => 1, 'GredJawatan' => null,
                    'last_login' => time(), 'registered_at' => time(), 'updated_at' => time(), 'nama_peranan' => 'Super Admin', 'nama_bahagian' => null, 'nama_jawatan' => null];
            }

            public function update($id = null, $row = null): bool
            {
                return true;
            }
        });
        Factories::injectMock('models', SyarikatModel::class, new class () extends SyarikatModel {
            public function __construct() {}

            public function belumDitandaTamat(int $had = 100): array
            {
                return [array_map(static fn (int $v): array => ['vid' => $v, 'NamaSyarikat' => 'S <b>' . $v . '</b>', 'NoSijil' => '2020-1-A', 'TarikhTamat' => '2026-01-31'], ManagerTetapanSistemTest::$luput), count(ManagerTetapanSistemTest::$luput)];
            }

            public function kemasKiniTamatTempoh(): array
            {
                $v = ManagerTetapanSistemTest::$luput;
                ManagerTetapanSistemTest::$luput = [];

                return $v;
            }
        });
        Factories::injectMock('models', MenuPegawaiModel::class, new class () extends MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return ManagerTetapanSistemTest::$menu;
            }
        });
        Factories::injectMock('models', TetapanSistemModel::class, new class () extends TetapanSistemModel {
            public function __construct() {}

            public function semua(): array
            {
                return ManagerTetapanSistemTest::$nilai + self::LALAI;
            }

            public function butiran(array $kunci): array
            {
                $s = $this->semua();

                return array_combine($kunci, array_map(static fn ($k) => ['nilai' => $s[$k] ?? '', 'dikemaskini' => null, 'oleh' => null], $kunci));
            }

            public function simpanBanyak(array $nilai, int $userId): bool
            {
                ManagerTetapanSistemTest::$tulis[] = $nilai;
                ManagerTetapanSistemTest::$nilai   = $nilai + ManagerTetapanSistemTest::$nilai;

                return true;
            }
        });
    }

    private function pegawai(array $ubah = []): static
    {
        return $this->withSession(['pegawai' => $ubah + ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin', 'versi' => 1]]);
    }

    private function pemohon(array $ubah = []): static
    {
        return $this->withSession(['pemohon' => $ubah + ['id' => 7, 'nama' => 'SITI', 'email' => 's@x.my', 'versi' => 1]]);
    }

    private static function borang(array $ubah = []): array
    {
        $b = ['luput_public' => '0', 'luput_manager' => '0'];
        foreach (['public', 'manager', 'payment'] as $s) {
            $b += [$s . '_buka' => '1', $s . '_mula' => '', $s . '_tamat' => '', $s . '_mesej' => TetapanSistemModel::LALAI[$s . '_close_message']];
        }

        return array_filter($ubah + $b, static fn ($v) => $v !== null);
    }

    public function testLogikPenutupanSesiDanKataLaluan(): void
    {
        $m    = model(TetapanSistemModel::class);
        $kini = strtotime('2026-12-19 12:00:00');
        $this->assertFalse($m->penutupan('public', $kini)['tutup']);

        self::$nilai = ['public_login_enabled' => '0', 'public_close_message' => 'Tutup!'];
        $this->assertSame(['tutup' => true, 'mesej' => 'Tutup!', 'dijadual' => false], $m->penutupan('public', $kini));

        self::$nilai = ['manager_close_start' => '2026-12-19 10:00:00', 'manager_close_end' => '2026-12-19 13:00:00'];
        $this->assertTrue($m->penutupan('manager', $kini)['tutup']);
        $this->assertFalse($m->penutupan('manager', strtotime('2026-12-19 13:00:01'))['tutup']);
        self::$nilai = ['payment_close_start' => '2026-12-20 00:00:00'];
        $this->assertSame(['tutup' => false, 'mesej' => '', 'dijadual' => true], $m->penutupan('payment', $kini));

        // Sesi tanpa versi diterima hanya jika pentadbir belum pernah menamatkan sesi
        self::$nilai = [];
        $this->assertTrue($m->sesiSah('manager', null));
        $this->assertTrue($m->sesiSah('manager', 1));
        self::$nilai = ['manager_session_version' => '3'];
        $this->assertFalse($m->sesiSah('manager', null));
        $this->assertFalse($m->sesiSah('manager', 2));
        $this->assertTrue($m->sesiSah('manager', 3));

        self::$nilai = [];
        $this->assertFalse($m->adaSyaratKataLaluan('public'));
        $this->assertFalse($m->perluTukarKataLaluan('public', 0));
        self::$nilai = ['force_public_password_at' => (string) $kini];
        $this->assertTrue($m->perluTukarKataLaluan('public', $kini - 1));
        $this->assertFalse($m->perluTukarKataLaluan('public', $kini));
        self::$nilai = ['password_expiry_months_manager' => '3'];
        $this->assertTrue($m->perluTukarKataLaluan('manager', 0, $kini));
        $this->assertTrue($m->perluTukarKataLaluan('manager', strtotime('-3 months', $kini), $kini));
        $this->assertFalse($m->perluTukarKataLaluan('manager', strtotime('-2 months', $kini), $kini));
    }

    public function testHalamanDanAkses(): void
    {
        self::$nilai = ['public_login_enabled' => '0', 'manager_close_start' => date('Y-m-d H:i:s', time() + 3600)];
        $html = $this->pegawai()->get('manager/tetapan-sistem')->getBody();
        $this->assertStringContainsString('Portal pemohon', $html);
        $this->assertStringContainsString('>Ditutup<', $html);
        $this->assertStringContainsString('Dijadual tutup', $html);
        $this->assertStringContainsString('Wajibkan sekarang', $html);

        self::$adaLajur = false;
        $html = $this->pegawai()->get('manager/tetapan-sistem')->getBody();
        $this->assertStringContainsString('db_change.txt [10]', $html);
        $this->assertStringNotContainsString('Wajibkan sekarang', $html);

        self::$menu = [1];
        $this->pegawai()->get('manager/tetapan-sistem')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->post('manager/tetapan-sistem', self::borang())->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->post('manager/tetapan-sistem/tamatkan-sesi', ['jenis' => 'public'])->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], self::$tulis);
    }

    public function testTamatTempoh(): void
    {
        $url = url_to('manager.tetapansistem.tamat');
        $this->assertStringNotContainsString($url, $this->pegawai()->get('manager/tetapan-sistem')->getBody());

        self::$luput = [5, 6];
        $html = $this->pegawai()->get('manager/tetapan-sistem')->getBody();
        foreach ([$url, '2 permohonan telah melepasi tarikh tamat', 'S &lt;b&gt;5&lt;/b&gt;', '31/01/2026'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }

        self::$menu = [1];
        $this->pegawai()->post('manager/tetapan-sistem/tamat-tempoh')->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertCount(2, self::$luput);
        self::$menu = [1, 21];
        $this->pegawai()->post('manager/tetapan-sistem/tamat-tempoh')->assertSessionHas('success', '2 permohonan telah ditukar kepada Telah Tamat Tempoh.');
        $this->pegawai()->post('manager/tetapan-sistem/tamat-tempoh')->assertSessionHas('info');
    }

    public function testSimpanTetapan(): void
    {
        $this->pegawai()->post('manager/tetapan-sistem', self::borang());
        $this->assertSame('Tiada perubahan pada tetapan sistem.', session('info'));
        $this->assertSame([], self::$tulis);

        $this->pegawai()->post('manager/tetapan-sistem', self::borang([
            'public_buka' => null, 'manager_mula' => '2026-12-25T08:00', 'manager_tamat' => '2026-12-25T17:30', 'payment_mesej' => '  ', 'luput_manager' => '6',
        ]))->assertRedirectTo(url_to('manager.tetapansistem'));
        $this->assertSame([
            'public_login_enabled'           => '0',
            'manager_close_start'            => '2026-12-25 08:00:00',
            'manager_close_end'              => '2026-12-25 17:30:00',
            'payment_close_message'          => 'Perkhidmatan sedang ditutup sementara oleh pentadbir.',
            'password_expiry_months_manager' => '6',
        ], self::$tulis[0]);
    }

    public function testRalatPengesahan(): void
    {
        foreach ([
            'public_mula'   => ['public_mula' => '2026-02-31T08:00'],
            'manager_tamat' => ['manager_mula' => '2026-12-25T08:00', 'manager_tamat' => '2026-12-25T08:00'],
            'payment_mula'  => ['payment_tamat' => '2026-12-25T08:00'],
            'public_mesej'  => ['public_mesej' => str_repeat('a', 501)],
            'luput_public'  => ['luput_public' => '121'],
            'luput_manager' => ['luput_manager' => '-1'],
        ] as $medan => $ubah) {
            $this->pegawai()->post('manager/tetapan-sistem', self::borang($ubah))->assertRedirectTo(url_to('manager.tetapansistem'));
            $this->assertArrayHasKey($medan, session('errors'), $medan);
        }
        $this->assertSame([], self::$tulis);
    }

    public function testTamatkanSesi(): void
    {
        $this->pegawai()->post('manager/tetapan-sistem/tamatkan-sesi', ['jenis' => 'manager'])->assertRedirectTo(url_to('manager.tetapansistem'));
        $this->assertSame([['manager_session_version' => '2']], self::$tulis);
        $this->assertSame(2, session('pegawai.versi'));   // sesi sendiri dikekalkan

        // Pegawai lain (versi lama) dikeluarkan; sesi sebelum ciri ini (tiada versi) juga
        $this->pegawai(['versi' => 1])->get('manager/dashboard')->assertRedirectTo(url_to('manager.login'));
        $this->assertFalse(session()->has('pegawai'));
        $this->withSession(['pegawai' => ['id' => 1, 'role' => 1, 'nama' => 'ALI']])->get('manager/dashboard')->assertRedirectTo(url_to('manager.login'));

        $this->pegawai(['versi' => 2])->post('manager/tetapan-sistem/tamatkan-sesi', ['jenis' => 'public']);
        $this->assertSame('2', self::$tulis[1]['public_session_version']);
        $this->pemohon(['versi' => 1])->get('public')->assertRedirectTo(url_to('pemohon.login'));
        $this->assertFalse(session()->has('pemohon'));
    }

    public function testWajibTukarKataLaluan(): void
    {
        self::$masaTukar = time() - 10;
        $this->pegawai()->post('manager/tetapan-sistem/tukar-kata-laluan', ['sasaran' => 'entah']);
        $this->assertSame([], self::$tulis);

        $this->pegawai()->post('manager/tetapan-sistem/tukar-kata-laluan', ['sasaran' => 'semua'])->assertRedirectTo(url_to('manager.tetapan'));
        $this->assertSame(['force_public_password_at', 'force_manager_password_at'], array_keys(self::$tulis[0]));

        // Hanya halaman Tetapan dibenarkan sehingga kata laluan ditukar
        $this->pegawai()->get('manager/dashboard')->assertRedirectTo(url_to('manager.tetapan'));
        $this->assertStringContainsString('Kata laluan perlu ditukar', $this->pegawai()->get('manager/tetapan')->getBody());
        $this->pemohon()->get('public')->assertRedirectTo(url_to('pemohon.tetapan'));

        // Selepas ditukar
        self::$masaTukar = time() + 1;
        $this->pegawai()->get('manager/tetapan-sistem')->assertOK();

        // Lajur belum wujud: tiada penguatkuasaan (elak pengguna terkunci)
        self::$masaTukar = 0;
        self::$adaLajur  = false;
        $this->pegawai()->get('manager/tetapan-sistem')->assertOK();
        $this->pegawai()->post('manager/tetapan-sistem/tukar-kata-laluan', ['sasaran' => 'public']);
        $this->assertStringContainsString('db_change.txt [10]', (string) session('error'));
    }

    public function testLogMasukSemasaDitutup(): void
    {
        self::$nilai = ['manager_login_enabled' => '0', 'manager_close_message' => 'Penyelenggaraan pegawai', 'public_login_enabled' => '0', 'public_close_message' => 'Penyelenggaraan awam'];

        $this->assertStringContainsString('Penyelenggaraan pegawai', $this->get('manager')->getBody());
        self::$role = 5;
        $this->post('manager/log-masuk', ['identiti' => 'K1', 'password' => 'Rahsia#123'])->assertRedirectTo(url_to('manager.login'));
        $this->assertSame('Penyelenggaraan pegawai', session('error'));
        $this->assertFalse(session()->has('pegawai'));

        // Super Admin dikecualikan; versi sesi disimpan
        self::$role  = 1;
        self::$nilai += ['manager_session_version' => '4'];
        $this->post('manager/log-masuk', ['identiti' => 'K1', 'password' => 'Rahsia#123'])->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame(4, session('pegawai.versi'));

        $this->assertStringContainsString('Penyelenggaraan awam', $this->get('log-masuk')->getBody());
        $this->post('log-masuk', ['email' => 's@x.my', 'password' => 'Rahsia#123'])->assertRedirectTo(url_to('pemohon.login'));
        $this->assertSame('Penyelenggaraan awam', session('error'));
        $this->post('daftar', ['nama' => 'SITI AMINAH', 'email' => 'baru@x.my'])->assertRedirectTo(url_to('pemohon.daftar'));
        $this->assertSame('Penyelenggaraan awam', session('error'));
    }
}
