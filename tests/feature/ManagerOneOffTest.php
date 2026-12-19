<?php

use App\Models\MenuPegawaiModel;
use App\Models\OneOffModel;
use App\Models\PengurusanPegawaiModel;
use App\Models\RujukanModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Permohonan One-Off (10) & Kelulusan One-Off (24), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerOneOffTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $tulis = [];
    public static array $menu  = [1, 10, 24];
    public static array $tapis = [];
    public static string $status = 'Menunggu';
    public static bool $adaMenunggu = false;
    public static bool $putusBerjaya = true;

    protected function setUp(): void
    {
        parent::setUp();
        self::$tulis        = [];
        self::$tapis        = [];
        self::$menu         = [1, 10, 24];
        self::$status       = 'Menunggu';
        self::$adaMenunggu  = false;
        self::$putusBerjaya = true;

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
                return ManagerOneOffTest::$menu;
            }
        });
        Factories::injectMock('models', PengurusanPegawaiModel::class, new class () extends PengurusanPegawaiModel {
            public function __construct() {}

            public function bahagian(): array
            {
                return [6 => 'KEWANGAN', 14 => 'PEROLEHAN'];
            }
        });
        Factories::injectMock('models', RujukanModel::class, new class () extends RujukanModel {
            public function __construct() {}

            public function bank(): array
            {
                return ['3' => 'BANK ISLAM', '4' => 'MAYBANK'];
            }
        });
        Factories::injectMock('models', OneOffModel::class, new class () extends OneOffModel {
            public function __construct() {}

            public function cari(int $id): ?array
            {
                return $id !== 5 ? null : [
                    'pooid' => 5, 'Tarikh' => '2026-12-04', 'SyarikatIndividu' => 'KEDAI <b>ALI</b>', 'NoPendaftaran' => 'CA001-P', 'JenisBank' => 3, 'NoAkaunBank' => '06037010021125',
                    'SebabPendaftaran' => 'SEWAAN BAS', 'Status' => ManagerOneOffTest::$status, 'Alamat' => 'KUANTAN', 'NoTel' => '0199311122', 'Email' => 'ali@contoh.my',
                    'DimasukkanOleh' => 'K01640', 'Bahagian' => 6, 'DiluluskanOleh' => ManagerOneOffTest::$status === 'Menunggu' ? '' : 'K00003', 'Created' => '2026-12-04 08:55:05',
                    'CatatanKelulusan' => ManagerOneOffTest::$status === 'Tolak' ? 'DOKUMEN TIDAK LENGKAP' : null, 'TarikhKelulusan' => null,
                    'nama_bahagian' => 'KEWANGAN', 'nama_bank' => 'BANK ISLAM', 'nama_pemasuk' => 'SITI', 'nama_pelulus' => 'AHMAD',
                ];
            }

            public function senarai(string $carian, string $status, int $bahagian, int $halaman, int $perHalaman): array
            {
                ManagerOneOffTest::$tapis = [$carian, $status, $bahagian];

                return [[['pooid' => 5, 'Tarikh' => '2026-12-04', 'Created' => null, 'SyarikatIndividu' => 'KEDAI <b>ALI</b>', 'NoPendaftaran' => 'CA001-P',
                    'Status' => 'Menunggu', 'DimasukkanOleh' => 'K01640', 'nama_bahagian' => 'KEWANGAN', 'nama_pemasuk' => 'SITI']], 1];
            }

            public function statistik(): array
            {
                return ['jumlah' => 10, 'Menunggu' => 1, 'Lulus' => 8, 'Tolak' => 1];
            }

            public function adaMenunggu(string $noPendaftaran, int $kecuali = 0): bool
            {
                return ManagerOneOffTest::$adaMenunggu;
            }

            public function tambah(array $d, string $idPekerja): int
            {
                ManagerOneOffTest::$tulis[] = ['tambah', $d, $idPekerja];

                return 9;
            }

            public function kemaskini(int $id, array $d): bool
            {
                ManagerOneOffTest::$tulis[] = ['kemaskini', $id, $d];

                return true;
            }

            public function putuskan(int $id, string $status, string $catatan, string $idPekerja): bool
            {
                ManagerOneOffTest::$tulis[] = ['putuskan', $id, $status, $catatan, $idPekerja];

                return ManagerOneOffTest::$putusBerjaya;
            }
        });
    }

    private function masuk(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'ALI', 'username' => 'K01640', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin']]);
    }

    private static function borang(array $ubah = []): array
    {
        return $ubah + ['bahagian' => '6', 'nama' => '  kedai   ali ', 'no_pendaftaran' => 'ca 001-p', 'tujuan' => "sewaan\r\nbas", 'telefon' => '+60 19-931 1122',
            'emel' => ' Ali@Contoh.MY ', 'alamat' => 'kuantan', 'bank' => '3', 'no_akaun' => '0603-7010 021125'];
    }

    public function testSenaraiPermohonanDanKelulusan(): void
    {
        $html = $this->masuk()->get('manager/one-off')->getBody();
        $this->assertStringContainsString('KEDAI &lt;b&gt;ALI&lt;/b&gt;', $html);
        $this->assertStringContainsString('Tambah Permohonan', $html);
        $this->assertSame(['', '', 0], self::$tapis);

        // Kelulusan: lalai Menunggu; status kosong = semua
        $html = $this->masuk()->get('manager/one-off/kelulusan')->getBody();
        $this->assertStringContainsString('>Semak<', $html);
        $this->assertStringContainsString('?dari=kelulusan', $html);
        $this->assertSame('Menunggu', self::$tapis[1]);
        $this->masuk()->get('manager/one-off/kelulusan?status=&bahagian=99&q=ali');
        $this->assertSame(['ali', '', 0], self::$tapis);
    }

    public function testAksesMengikutMenu(): void
    {
        self::$menu = [1, 24];
        $this->masuk()->get('manager/one-off')->assertRedirectTo(url_to('manager.dashboard'));
        $this->masuk()->post('manager/one-off', self::borang())->assertRedirectTo(url_to('manager.dashboard'));
        $this->masuk()->get('manager/one-off/5')->assertOK();

        self::$menu = [1, 10];
        $this->masuk()->get('manager/one-off/kelulusan')->assertRedirectTo(url_to('manager.dashboard'));
        $this->masuk()->post('manager/one-off/5/keputusan', ['keputusan' => 'Lulus'])->assertRedirectTo(url_to('manager.dashboard'));
        $html = $this->masuk()->get('manager/one-off/5')->getBody();
        $this->assertStringNotContainsString('Simpan keputusan', $html);
        $this->assertStringContainsString('Kemas kini', $html);

        self::$menu = [1];
        $this->masuk()->get('manager/one-off/5')->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], self::$tulis);
    }

    public function testTambahPermohonanDinormalkan(): void
    {
        $this->masuk()->post('manager/one-off', self::borang())->assertRedirectTo(url_to('manager.oneoff.lihat', 9));
        [$jenis, $d, $oleh] = self::$tulis[0];
        $this->assertSame('tambah', $jenis);
        $this->assertSame('K01640', $oleh);
        $this->assertSame(['bahagian' => 6, 'nama' => 'KEDAI ALI', 'no_pendaftaran' => 'CA001-P', 'tujuan' => "SEWAAN\nBAS", 'telefon' => '0199311122',
            'emel' => 'ali@contoh.my', 'alamat' => 'KUANTAN', 'bank' => 3, 'no_akaun' => '06037010021125'], $d);
    }

    public function testRalatPengesahan(): void
    {
        foreach ([
            'bahagian'       => ['bahagian' => '99'],
            'nama'           => ['nama' => ' '],
            'no_pendaftaran' => ['no_pendaftaran' => 'CA#1'],
            'tujuan'         => ['tujuan' => ''],
            'telefon'        => ['telefon' => '123'],
            'emel'           => ['emel' => 'bukan-emel'],
            'alamat'         => ['alamat' => ''],
            'bank'           => ['bank' => '77'],
            'no_akaun'       => ['no_akaun' => '12AB'],
        ] as $medan => $ubah) {
            $this->masuk()->post('manager/one-off', self::borang($ubah))->assertRedirectTo(url_to('manager.oneoff.baru'));
            $this->assertArrayHasKey($medan, session('errors'), $medan);
        }

        self::$adaMenunggu = true;
        $this->masuk()->post('manager/one-off', self::borang());
        $this->assertArrayHasKey('no_pendaftaran', session('errors'));
        $this->assertSame([], self::$tulis);
    }

    public function testKemasKiniHanyaSemasaMenunggu(): void
    {
        $this->masuk()->get('manager/one-off/5/ubah')->assertOK();
        $this->masuk()->post('manager/one-off/5', self::borang())->assertRedirectTo(url_to('manager.oneoff.lihat', 5));
        $this->assertSame('kemaskini', self::$tulis[0][0]);

        self::$status = 'Lulus';
        self::$tulis  = [];
        $this->masuk()->get('manager/one-off/5/ubah')->assertRedirectTo(url_to('manager.oneoff.lihat', 5));
        $this->masuk()->post('manager/one-off/5', self::borang())->assertRedirectTo(url_to('manager.oneoff.lihat', 5));
        $this->assertSame([], self::$tulis);
        $this->assertStringNotContainsString('one-off/5/ubah', $this->masuk()->get('manager/one-off/5')->getBody());
    }

    public function testKeputusan(): void
    {
        $html = $this->masuk()->get('manager/one-off/5?dari=kelulusan')->getBody();
        $this->assertStringContainsString('Simpan keputusan', $html);
        $this->assertStringContainsString('data-wajib-jika="keputusan=Tolak"', $html);

        $kembali = url_to('manager.oneoff.lihat', 5) . '?dari=kelulusan';
        $this->masuk()->post('manager/one-off/5/keputusan', ['keputusan' => 'Entah'])->assertRedirectTo($kembali);
        $this->assertArrayHasKey('keputusan', session('errors'));
        $this->masuk()->post('manager/one-off/5/keputusan', ['keputusan' => 'Tolak', 'catatan' => '  '])->assertRedirectTo($kembali);
        $this->assertArrayHasKey('catatan', session('errors'));
        $this->assertSame([], self::$tulis);

        $this->masuk()->post('manager/one-off/5/keputusan', ['keputusan' => 'Tolak', 'catatan' => 'Dokumen tidak lengkap'])->assertRedirectTo(url_to('manager.oneoff.kelulusan'));
        $this->assertSame(['putuskan', 5, 'Tolak', 'Dokumen tidak lengkap', 'K01640'], self::$tulis[0]);

        // Telah diputuskan oleh pegawai lain
        self::$putusBerjaya = false;
        $this->masuk()->post('manager/one-off/5/keputusan', ['keputusan' => 'Lulus'])->assertRedirectTo($kembali);
        $this->assertStringContainsString('pegawai lain', (string) session('error'));
    }

    public function testRekodDiputuskanDipaparkan(): void
    {
        self::$status = 'Tolak';
        $html = $this->masuk()->get('manager/one-off/5?dari=kelulusan')->getBody();
        $this->assertStringNotContainsString('Simpan keputusan', $html);
        $this->assertStringContainsString('Ditolak', $html);
        $this->assertStringContainsString('DOKUMEN TIDAK LENGKAP', $html);
        $this->assertStringContainsString('AHMAD', $html);

        $this->masuk()->get('manager/one-off/404')->assertRedirectTo(url_to('manager.oneoff'));
    }
}
