<?php

use App\Models\KaunterModel;
use App\Models\MenuPegawaiModel;
use App\Models\RujukanModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Kaunter (menu 2 & 3), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerKaunterTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $menu   = [1, 2, 3];
    public static array $panggil = [];
    public static int $status   = 1;
    public static string $hasil = 'success';

    protected function setUp(): void
    {
        parent::setUp();
        self::$menu    = [1, 2, 3];
        self::$panggil = [];
        self::$status  = 1;
        self::$hasil   = 'success';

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
                return ManagerKaunterTest::$menu;
            }
        });
        Factories::injectMock('models', RujukanModel::class, new class () extends RujukanModel {
            public function __construct() {}

            public function kategori(): array
            {
                return [['id' => 1, 'nama' => 'Kontraktor', 'kod' => 'A']];
            }
        });
        Factories::injectMock('models', KaunterModel::class, new class () extends KaunterModel {
            public function __construct() {}

            public function statistik(): array
            {
                return ['tindakan' => 116, 'diterima' => 9, 'belum' => 348];
            }

            public function bilMenunggu(): int
            {
                return 116;
            }

            public function senarai(string $tab, string $carian, int $kategori, int $halaman, int $perHalaman): array
            {
                ManagerKaunterTest::$panggil[] = ['senarai', $tab, $carian, $kategori, $perHalaman];

                return [[self::baris() + ['tarikh_terima' => '2026-12-02 10:00:00', 'nama_penerima' => 'SITI']], 1];
            }

            public function cari(int $vid): ?array
            {
                return $vid === 4085 ? self::baris() + ['nama_organisasi' => 'Sdn Berhad', 'nama_negeri' => 'Pahang', 'Jawatan' => 'Pengurus'] : null;
            }

            public function semak(int $vid): array
            {
                return ['ProfailSyarikat' => '1', 'CartaOrganisasi' => '0', 'ProfailSyarikat_Kaunter' => 1, 'CartaOrganisasi_Kaunter' => 0];
            }

            public function penerimaan(int $vid): ?array
            {
                return ['nama_penuh' => 'SITI AMINAH', 'jawatan' => 'Kerani', 'tarikhmasa' => '2026-12-02 10:00:00'];
            }

            public function butiranPegawai(int $id): array
            {
                return ['jawatan' => '', 'bahagian' => 'B2'];
            }

            public function sahTerima(int $vid, array $semakan, array $pegawai): string
            {
                ManagerKaunterTest::$panggil[] = ['sahTerima', $vid, $semakan, $pegawai];

                return ManagerKaunterTest::$hasil;
            }

            private static function baris(): array
            {
                return [
                    'vid' => 4085, 'NamaSyarikat' => 'ALFA <b>SDN BHD</b>', 'NoROC' => '1234-K', 'NoROCBaru' => '', 'NoSijil' => '', 'NoRujukan' => 'B-1',
                    'Kategori' => 1, 'TarikhPendaftaran' => '2026-11-20', 'Hantar' => '2026-11-27 16:04:31', 'status' => ManagerKaunterTest::$status,
                    'NamaPegawai' => 'ABU', 'NoTelBimbit' => '012-3456789', 'Email' => 'abu@alfa.my', 'nama_kategori' => 'Kontraktor',
                ];
            }
        });
    }

    private function pegawai(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'Ali bin Abu', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Kaunter']]);
    }

    private static function semuaYa(): array
    {
        return array_fill_keys(KaunterModel::medanSemak(), '1');
    }

    public function testSenarai(): void
    {
        $html = $this->pegawai()->get('manager/kaunter?q=alfa&kategori=1&per=25')->getBody();
        $this->assertStringContainsString('ALFA &lt;b&gt;SDN BHD&lt;/b&gt;', $html);
        $this->assertStringContainsString(url_to('manager.kaunter.semak', 4085), $html);
        $this->assertStringContainsString('Permohonan Baru', $html);
        $this->assertStringContainsString(url_to('manager.kaunter.belum'), $html);
        $this->assertSame(['senarai', 'tindakan', 'alfa', 1, 25], self::$panggil[0]);

        $html = $this->pegawai()->get('manager/kaunter/diterima?kategori=9&per=7')->getBody();
        $this->assertStringContainsString('oleh SITI', $html);
        $this->assertSame(['senarai', 'diterima', '', 0, 10], self::$panggil[1]);

        $html = $this->pegawai()->get('manager/kaunter/belum-dihantar')->getBody();
        $this->assertStringContainsString('mailto:abu@alfa.my', $html);
        $this->assertStringNotContainsString(url_to('manager.kaunter.semak', 4085), $html);

        // Lencana menu Tindakan Kaunter
        $this->assertMatchesRegularExpression('#Tindakan Kaunter</span><span class="ml-auto[^>]*>99\+</span><span class="sr-only">\(116 menunggu tindakan\)#', $html);
    }

    public function testAksesMenu(): void
    {
        // Hanya Telah Diterima: tiada tab Tindakan / Belum Dihantar, tidak boleh semak permohonan dihantar
        self::$menu = [1, 3];
        $html       = $this->pegawai()->get('manager/kaunter/diterima')->getBody();
        $this->assertStringNotContainsString(url_to('manager.kaunter.belum'), $html);
        $this->pegawai()->get('manager/kaunter')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->get('manager/kaunter/4085')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->post('manager/kaunter/4085/terima', ['semakan' => self::semuaYa()])->assertRedirectTo(url_to('manager.dashboard'));

        self::$status = 2;
        $this->pegawai()->get('manager/kaunter/4085')->assertOK();

        self::$menu = [1];
        $this->pegawai()->get('manager/kaunter/diterima')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->get('manager/kaunter/4085')->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], array_filter(self::$panggil, static fn ($p) => $p[0] === 'sahTerima'));
    }

    public function testHalamanSemak(): void
    {
        $html = $this->pegawai()->get('manager/kaunter/4085')->getBody();
        $this->assertSame(count(KaunterModel::medanSemak()) * 2, substr_count($html, 'type="radio"'));
        $this->assertStringContainsString(url_to('manager.kaunter.terima', 4085), $html);
        $this->assertStringContainsString('ALI BIN ABU', mb_strtoupper($html));

        self::$status = 2;
        $html = $this->pegawai()->get('manager/kaunter/4085')->getBody();
        $this->assertStringNotContainsString('type="radio"', $html);
        $this->assertStringContainsString('SITI AMINAH', $html);
        $this->assertStringNotContainsString('Sah Terima (', $html);

        self::$status = 0;
        $this->pegawai()->get('manager/kaunter/4085')->assertRedirectTo(url_to('manager.kaunter'));
        $this->pegawai()->get('manager/kaunter/1')->assertRedirectTo(url_to('manager.kaunter'));
    }

    public function testSahTerima(): void
    {
        // Tidak lengkap: kembali dengan amaran & tiada simpanan
        $separa = self::semuaYa();
        unset($separa['IkrarRasuah'], $separa['BorangB']);
        $separa['Borang9'] = 'x';
        $r = $this->pegawai()->post('manager/kaunter/4085/terima', ['semakan' => $separa]);
        $r->assertRedirectTo(url_to('manager.kaunter.semak', 4085));
        $r->assertSessionHas('semak_kosong', array_values(array_intersect(KaunterModel::medanSemak(), ['IkrarRasuah', 'Borang9', 'BorangB'])));
        $this->assertSame([], self::$panggil);

        $semua = self::semuaYa();
        $semua['PenyataEPF'] = '0';
        $r = $this->pegawai()->post('manager/kaunter/4085/terima', ['semakan' => $semua + ['Lain' => '1']]);
        $r->assertRedirectTo(url_to('manager.kaunter'));
        $r->assertSessionHas('success');
        [$nama, $vid, $semakan, $pegawai] = self::$panggil[0];
        $this->assertSame(['sahTerima', 4085], [$nama, $vid]);
        $this->assertSame(KaunterModel::medanSemak(), array_keys($semakan));
        $this->assertSame([1, 0], [$semakan['ProfailSyarikat'], $semakan['PenyataEPF']]);
        $this->assertSame(['loid' => 1, 'nama_penuh' => 'Ali bin Abu', 'jawatan' => 'Kaunter', 'bahagian' => 'B2', 'role' => 1], $pegawai);

        self::$hasil = 'received';
        $this->pegawai()->post('manager/kaunter/4085/terima', ['semakan' => $semua])->assertSessionHas('info');
        self::$hasil = 'invalid_status';
        $this->pegawai()->post('manager/kaunter/4085/terima', ['semakan' => $semua])->assertSessionHas('error');
        $this->pegawai()->post('manager/kaunter/1/terima', ['semakan' => $semua])->assertRedirectTo(url_to('manager.kaunter'));
    }
}
