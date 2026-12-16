<?php

use App\Models\MenuPegawaiModel;
use App\Models\PengurusanPegawaiModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Pegawai portal pegawai: paparan & kawalan keselamatan (tanpa pangkalan data).
 *
 * @internal
 */
final class ManagerPegawaiTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    /** Rekod akaun palsu: 1 = Super Admin (log masuk), 2 = Super Admin lain, 3 = Penyemak, 4 = Kaunter (log masuk, bukan SA) */
    private array $akaun = [];

    /** Panggilan tulis yang direkod oleh model palsu */
    public static array $tulis = [];

    private object $model;

    protected function setUp(): void
    {
        parent::setUp();
        self::$tulis = [];

        // CSRF diuji oleh rangka kerja; di sini hanya logik pengawal
        $filters                     = config(\Config\Filters::class);
        $filters->globals['before']  = array_values(array_filter($filters->globals['before'], static fn ($f, $k) => $f !== 'csrf' && $k !== 'csrf', ARRAY_FILTER_USE_BOTH));
        Factories::injectMock('config', \Config\Filters::class, $filters);
        $asas        = ['phone' => null, 'BahagianID' => null, 'JawatanID' => null, 'GredJawatan' => null, 'registered_at' => 0, 'last_login' => 0, 'updated_at' => 0,
            'nama_bahagian' => null, 'nama_jawatan' => null, 'status' => 1];
        $this->akaun = [
            1 => $asas + ['id' => 1, 'first_name' => 'ALI', 'username' => 'K1', 'email_address' => 'ali@paip.com.my', 'role' => 1, 'nama_peranan' => 'Super Admin'],
            2 => $asas + ['id' => 2, 'first_name' => 'BAKAR', 'username' => 'K2', 'email_address' => 'bakar@paip.com.my', 'role' => 1, 'nama_peranan' => 'Super Admin'],
            3 => $asas + ['id' => 3, 'first_name' => 'CHONG', 'username' => 'K3', 'email_address' => 'chong@paip.com.my', 'role' => 5, 'nama_peranan' => 'Penyemak'],
            4 => $asas + ['id' => 4, 'first_name' => 'DEVI', 'username' => 'K4', 'email_address' => 'devi@paip.com.my', 'role' => 4, 'nama_peranan' => 'Kaunter'],
        ];

        $akaun = $this->akaun;
        Factories::injectMock('models', UserModel::class, new class ($akaun) extends UserModel {
            public function __construct(private array $a) {}

            public function find($id = null)
            {
                return $this->a[(int) $id] ?? null;
            }

            public function tukarKataLaluanPegawai(int $id, string $kataLaluanBaru): bool
            {
                ManagerPegawaiTest::$tulis[] = ['katalaluan', $id];

                return true;
            }
        });
        Factories::injectMock('models', MenuPegawaiModel::class, new class () extends MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return [1, 12, 16, 17];
            }

            public function adaTetapanKhas(int $userId): bool
            {
                return false;
            }
        });
        $this->model = new class ($akaun) extends PengurusanPegawaiModel {
            public int $saLain = 1;

            public function __construct(private array $a) {}

            public function cari(int $id): ?array
            {
                return $this->a[$id] ?? null;
            }

            public function peranan(): array
            {
                return [1 => ['nama' => 'Super Admin', 'bil' => 2], 4 => ['nama' => 'Kaunter', 'bil' => 1], 5 => ['nama' => 'Penyemak', 'bil' => 1], 6 => ['nama' => 'Pelulus', 'bil' => 0]];
            }

            public function bahagian(): array
            {
                return [1 => 'Teknologi Maklumat'];
            }

            public function jawatan(): array
            {
                return [4 => 'Pengurus'];
            }

            public function identitiDigunakan(string $nilai, int $kecuali): bool
            {
                return $nilai === 'K2' && $kecuali !== 2;
            }

            public function bilSuperAdminAktifLain(int $kecuali): int
            {
                return $this->saLain;
            }

            public function kemaskini(int $id, array $d): bool
            {
                ManagerPegawaiTest::$tulis[] = ['kemaskini', $id, $d];

                return true;
            }

            public function tukarStatus(int $id, bool $aktif): bool
            {
                ManagerPegawaiTest::$tulis[] = ['status', $id, $aktif];

                return true;
            }

            public function tambah(array $d, string $kataLaluan): int
            {
                ManagerPegawaiTest::$tulis[] = ['tambah', $d];

                return 99;
            }

            public function aktivitiTerkini(int $id, int $had = 8): array
            {
                return [['lid' => 5, 'activity' => 'Log masuk sistem', 'module' => 'Log Masuk', 'created_at' => '2026-12-16 08:00:00']];
            }
        };
        Factories::injectMock('models', PengurusanPegawaiModel::class, $this->model);
    }

    private function sebagai(int $id): static
    {
        $a = $this->akaun[$id];

        return $this->withSession(['pegawai' => ['id' => $id, 'nama' => $a['first_name'], 'username' => $a['username'], 'email' => $a['email_address'], 'role' => $a['role'], 'peranan' => $a['nama_peranan']]]);
    }

    private function borang(array $ubah = []): array
    {
        return $ubah + ['nama' => 'CHONG WEI', 'id_pekerja' => 'K3', 'emel' => 'chong@paip.com.my', 'telefon' => '', 'peranan' => '5', 'bahagian' => '1', 'jawatan' => '', 'gred' => 'm1'];
    }

    // ---------- Status ----------

    public function testTidakBolehNyahaktifDiriSendiri(): void
    {
        $hasil = $this->sebagai(1)->post('manager/pegawai/1/status', ['tindakan' => 'nyahaktif']);
        $hasil->assertRedirectTo(url_to('manager.pegawai.lihat', 1));
        $hasil->assertSessionHas('error', 'Anda tidak boleh menukar status akaun anda sendiri.');
        $this->assertSame([], self::$tulis);
    }

    public function testNyahaktifPegawaiLain(): void
    {
        $this->sebagai(1)->post('manager/pegawai/3/status', ['tindakan' => 'nyahaktif'])->assertSessionHas('success');
        $this->assertSame([['status', 3, false]], self::$tulis);
    }

    public function testBukanSuperAdminTidakBolehUbahSuperAdmin(): void
    {
        $this->sebagai(4)->post('manager/pegawai/2/status', ['tindakan' => 'nyahaktif'])->assertSessionHas('error', 'Hanya Super Admin boleh mengubah akaun Super Admin.');
        $this->sebagai(4)->post('manager/pegawai/2', $this->borang(['id_pekerja' => 'K2', 'emel' => 'bakar@paip.com.my', 'peranan' => '1']))->assertSessionHas('error');
        $this->sebagai(4)->post('manager/pegawai/2/kata-laluan', ['password' => 'Baharu@123', 'password_pengesahan' => 'Baharu@123'])->assertSessionHas('error');
        $this->assertSame([], self::$tulis);
    }

    public function testSuperAdminTerakhirTidakBolehDinyahaktif(): void
    {
        $this->model->saLain = 0;
        $this->sebagai(1)->post('manager/pegawai/2/status', ['tindakan' => 'nyahaktif'])->assertSessionHas('error', 'Ini satu-satunya Super Admin aktif dan tidak boleh dinyahaktifkan.');
        $this->assertSame([], self::$tulis);
    }

    // ---------- Kemas kini ----------

    public function testKemaskiniBerjayaDanDinormalkan(): void
    {
        $this->sebagai(1)->post('manager/pegawai/3', $this->borang(['nama' => '  CHONG   WEI ', 'peranan' => '6', 'emel' => 'Chong@PAIP.com.my']))->assertSessionHas('success');
        $this->assertSame('kemaskini', self::$tulis[0][0]);
        $d = self::$tulis[0][2];
        $this->assertSame('CHONG WEI', $d['nama']);
        $this->assertSame('chong@paip.com.my', $d['emel']);
        $this->assertSame(6, $d['peranan']);
        $this->assertSame(1, $d['bahagian']);
        $this->assertNull($d['jawatan']);
        $this->assertSame('M1', $d['gred']);
    }

    public function testBukanSuperAdminTidakBolehBeriPerananSuperAdmin(): void
    {
        $this->sebagai(4)->post('manager/pegawai/3', $this->borang(['peranan' => '1']))->assertSessionHas('errors');
        $this->assertSame('Hanya Super Admin boleh memberi peranan Super Admin.', session('errors')['peranan']);
        $this->assertSame([], self::$tulis);
    }

    public function testPerananSendiriTidakBerubah(): void
    {
        $this->sebagai(1)->post('manager/pegawai/1', $this->borang(['id_pekerja' => 'K1', 'emel' => 'ali@paip.com.my', 'nama' => 'ALI BIN ABU', 'peranan' => '5']))->assertSessionHas('success');
        $this->assertSame(1, self::$tulis[0][2]['peranan']);
        $this->assertSame('ALI BIN ABU', session('pegawai.nama'));
    }

    public function testTurunPerananSuperAdminTerakhirDihalang(): void
    {
        $this->model->saLain = 0;
        $this->sebagai(1)->post('manager/pegawai/2', $this->borang(['id_pekerja' => 'K2', 'emel' => 'bakar@paip.com.my', 'peranan' => '5']))->assertSessionHas('errors');
        $this->assertStringContainsString('satu-satunya Super Admin', session('errors')['peranan']);
        $this->assertSame([], self::$tulis);
    }

    public function testIdPekerjaPendua(): void
    {
        $this->sebagai(1)->post('manager/pegawai/3', $this->borang(['id_pekerja' => 'K2']))->assertSessionHas('errors');
        $this->assertSame('ID Pekerja ini telah digunakan oleh akaun lain.', session('errors')['id_pekerja']);
    }

    // ---------- Kata laluan & tambah ----------

    public function testSetSemulaKataLaluan(): void
    {
        $this->sebagai(1)->post('manager/pegawai/3/kata-laluan', ['password' => 'lemah123', 'password_pengesahan' => 'lemah123'])->assertSessionHas('errors');
        $this->assertSame([], self::$tulis);

        $this->sebagai(1)->post('manager/pegawai/3/kata-laluan', ['password' => 'Baharu@123', 'password_pengesahan' => 'Baharu@123'])->assertSessionHas('success');
        $this->assertSame([['katalaluan', 3]], self::$tulis);

        self::$tulis = [];
        $this->sebagai(1)->post('manager/pegawai/1/kata-laluan', ['password' => 'Baharu@123', 'password_pengesahan' => 'Baharu@123'])->assertSessionHas('info', 'Tukar kata laluan anda sendiri di halaman Tetapan.');
        $this->assertSame([], self::$tulis);
    }

    public function testTambahPegawai(): void
    {
        $this->sebagai(1)->post('manager/pegawai', $this->borang(['id_pekerja' => 'K9', 'emel' => 'baru@paip.com.my', 'password' => 'Rahsia@123', 'password_pengesahan' => 'Rahsia@123']))
            ->assertSessionHas('success');
        $this->assertSame('K9', self::$tulis[0][1]['id_pekerja']);

        self::$tulis = [];
        $this->sebagai(1)->post('manager/pegawai', $this->borang(['id_pekerja' => 'K9', 'emel' => 'baru@paip.com.my', 'password' => 'Rahsia123', 'password_pengesahan' => 'Rahsia123']))
            ->assertSessionHas('buka_dialog', 'dialog-tambah');
        $this->assertArrayHasKey('password', session('errors'));   // tiada simbol
        $this->assertSame([], self::$tulis);
    }

    // ---------- Paparan ----------

    public function testHalamanMaklumat(): void
    {
        $html = (string) $this->sebagai(1)->get('manager/pegawai/3')->getBody();
        $this->assertStringContainsString('CHONG', $html);
        $this->assertStringContainsString('id="dialog-nyahaktif"', $html);
        $this->assertStringContainsString('id="dialog-kata-laluan"', $html);
        $this->assertStringContainsString('name="peranan"', $html);
        $this->assertStringContainsString('Log masuk sistem', $html);
        $this->assertStringContainsString(url_to('manager.tetapanmenu.pegawai.pilih', 3), $html);

        // Akaun sendiri: tiada nyahaktif / set semula, peranan dikunci
        $html = (string) $this->sebagai(1)->get('manager/pegawai/1')->getBody();
        $this->assertStringNotContainsString('id="dialog-nyahaktif"', $html);
        $this->assertStringNotContainsString('id="dialog-kata-laluan"', $html);
        $this->assertStringNotContainsString('name="peranan"', $html);
        $this->assertStringContainsString('Anda tidak boleh menukar peranan sendiri.', $html);

        // Bukan Super Admin melihat Super Admin: baca sahaja
        $html = (string) $this->sebagai(4)->get('manager/pegawai/2')->getBody();
        $this->assertStringContainsString('Baca sahaja.', $html);
        $this->assertStringNotContainsString('id="dialog-kemaskini"', $html);

        // Bukan Super Admin: pilihan Super Admin tiada
        $html = (string) $this->sebagai(4)->get('manager/pegawai/3')->getBody();
        $this->assertSame(1, preg_match('/<select[^>]*name="peranan".*?<\/select>/s', $html, $m));
        $this->assertStringNotContainsString('Super Admin', $m[0]);
        $this->assertStringContainsString('<option value="5" selected', $m[0]);
    }

    public function testHalamanSenarai(): void
    {
        helper('borang');
        $this->mockSession();
        $saya = ['id' => 4, 'nama' => 'DEVI', 'username' => 'K4', 'email' => 'devi@paip.com.my', 'role' => 4, 'peranan' => 'Kaunter'];
        session()->set('pegawai', $saya);
        $baris = static fn (array $a): array => array_intersect_key($a, array_flip(['id', 'first_name', 'username', 'email_address', 'role', 'status', 'last_login', 'nama_peranan', 'nama_bahagian']));

        $html = html_entity_decode(view('manager/pegawai/index', [
            'title' => 'Pegawai', 'menu' => 'pegawai', 'pegawai' => $saya,
            'statistik' => ['jumlah' => 111, 'aktif' => 63, 'tidak_aktif' => 48, 'aktif_30_hari' => 10],
            'peranan' => $this->model->peranan(),
            'senarai' => [$baris($this->akaun[2]), $baris($this->akaun[3]), $baris($this->akaun[4])],
            'jumlah' => 3, 'carian' => '', 'tapisPeranan' => 5, 'status' => 'semua', 'halaman' => 1, 'jumlahMuka' => 1, 'perHalaman' => 15,
            'pilihanPeranan' => [4 => 'Kaunter', 5 => 'Penyemak'], 'bahagian' => [1 => 'Teknologi Maklumat'], 'jawatan' => [4 => 'Pengurus'],
        ]));

        $this->assertStringContainsString('111', $html);
        $this->assertStringContainsString('Penyemak (1)', $html);
        $this->assertStringContainsString('<option value="5" selected>', $html);
        $this->assertStringContainsString('>Anda<', $html);
        $this->assertStringContainsString(url_to('manager.pegawai.lihat', 3) . '?buka=nyahaktif', $html);
        $this->assertStringNotContainsString(url_to('manager.pegawai.lihat', 2) . '?buka=kemaskini', $html);   // Super Admin: bukan SA tiada tindakan
        $this->assertStringNotContainsString(url_to('manager.pegawai.lihat', 4) . '?buka=nyahaktif', $html);   // diri sendiri
        $this->assertStringContainsString('id="dialog-tambah"', $html);
        $this->assertStringContainsString('data-rule="simbol"', $html);
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>(?:(?!<\/a>).)*Pegawai/s', $html);
    }
}
