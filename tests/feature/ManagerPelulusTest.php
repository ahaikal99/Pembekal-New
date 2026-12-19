<?php

use App\Libraries\PenghantarEmel;
use App\Models\KaunterModel;
use App\Models\MenuPegawaiModel;
use App\Models\PelulusModel;
use App\Models\PenyemakModel;
use App\Models\PermohonanModel;
use App\Models\RujukanModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Pelulus (menu 6 & 7), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerPelulusTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $menu    = [1, 6, 7];
    public static array $panggil = [];
    public static int $status    = 3;
    public static int|false $hasil = 5;
    public static bool $dibayar  = false;
    public static array $emel    = [];

    protected function setUp(): void
    {
        parent::setUp();
        self::$menu    = [1, 6, 7];
        self::$panggil = [];
        self::$status  = 3;
        self::$hasil   = 5;
        self::$dibayar = false;
        self::$emel    = [];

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
                return ManagerPelulusTest::$menu;
            }
        });
        Factories::injectMock('models', RujukanModel::class, new class () extends RujukanModel {
            public function __construct() {}

            public function kategori(): array
            {
                return [['id' => 1, 'nama' => 'Kontraktor', 'kod' => 'A']];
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
        Factories::injectMock('models', KaunterModel::class, new class () extends KaunterModel {
            public function __construct() {}

            public function butiranPegawai(int $id): array
            {
                return ['jawatan' => '15', 'bahagian' => 'B1'];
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
                return [];
            }

            public function semak(int $vid): array
            {
                return ['ProfailSyarikat' => '1', 'ProfailSyarikat_Kaunter' => 1, 'ProfailSyarikat_Penyemak' => 1];
            }
        });
        Factories::injectMock('models', PenyemakModel::class, new class () extends PenyemakModel {
            public function __construct() {}

            public function cari(int $vid): ?array
            {
                return $vid !== 4085 ? null : [
                    'vid' => 4085, 'NamaSyarikat' => 'ALFA SDN BHD', 'NoROC' => '1-K', 'NoROCBaru' => '', 'NoSijil' => ManagerPelulusTest::$status === 13 ? '2020-0001-A' : '', 'NoRujukan' => 'B-1', 'NoTIN' => '', 'TarikhPenubuhan' => '',
                    'Keterangan' => '', 'AlamatSyarikat' => '', 'Poskod' => '', 'AlamatPerniagaan' => '', 'Poskod1' => '', 'Email' => 'info@alfa.my', 'NoTel' => '', 'NoFax' => '',
                    'NamaPegawai' => 'ABU', 'Jawatan' => '', 'NoTelBimbit' => '', 'status' => ManagerPelulusTest::$status, 'status_master' => ManagerPelulusTest::$status,
                    'nama_bandar' => '', 'nama_bandar1' => '', 'nama_pemohon' => 'ABU BAKAR', 'emel_pemohon' => 'abu@contoh.my',
                ];
            }

            public function pihakKetiga(int $vid): array
            {
                return [];
            }

            public function keputusanTerkini(int $vid): ?array
            {
                return ['jenis' => 'LENGKAP', 'nama_penuh' => 'ALI PENYEMAK', 'ulasan' => 'Semua lengkap', 'tarikhmasa' => '2026-12-04 10:00:00'];
            }

            public function keputusanPelulus(int $vid): ?array
            {
                return ['jenis' => 'LULUS', 'nama_penuh' => 'KHALID PELULUS', 'ulasan' => 'Diluluskan mesyuarat', 'tarikhmasa' => '2026-12-06 10:00:00'];
            }

            public function rekodUrusan(int $vid): array
            {
                return [];
            }

            public function pembaharuanDibayar(int $vid): bool
            {
                return ManagerPelulusTest::$dibayar;
            }
        });
        Factories::injectMock('models', PelulusModel::class, new class () extends PelulusModel {
            public function __construct() {}

            public function statistik(): array
            {
                return ['tindakan' => 19, 'diluluskan' => 2048, 'kemaskini' => 0, 'semakan' => 2];
            }

            public function bilMenunggu(): int
            {
                return 21;
            }

            public function senarai(string $tab, string $carian, int $kategori, int $halaman, int $perHalaman): array
            {
                ManagerPelulusTest::$panggil[] = ['senarai', $tab, $carian, $kategori, $perHalaman];

                return [[['vid' => 4085, 'NamaSyarikat' => 'ALFA SDN BHD', 'NoROC' => '1-K', 'NoROCBaru' => '', 'NoSijil' => '', 'NoRujukan' => 'B-1', 'Kategori' => 1, 'TarikhKemaskini' => null, 'status' => 3, 'nama_kategori' => 'Kontraktor', 'tarikh_rekod' => '2026-12-04 10:00:00', 'nama_pegawai_rekod' => 'KHALID']], 1];
            }

            public function simpanKeputusan(int $vid, int $statusSemasa, string $keputusan, string $ulasan, array $pegawai): int|false
            {
                ManagerPelulusTest::$panggil[] = ['simpanKeputusan', $vid, $statusSemasa, $keputusan, $ulasan, $pegawai];

                return ManagerPelulusTest::$hasil;
            }
        });
        Factories::injectMock('libraries', PenghantarEmel::class, new class () extends PenghantarEmel {
            public function hantarTemplat(string $kunci, string $penerima, array $nilai = []): bool
            {
                ManagerPelulusTest::$emel[] = [$kunci, $penerima, $nilai];

                return true;
            }
        });
    }

    private function pegawai(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'Khalid bin Omar', 'username' => 'K9', 'email' => 'k@paip.com.my', 'role' => 1, 'peranan' => 'Pelulus']]);
    }

    private function keputusan(): array
    {
        return array_values(array_filter(self::$panggil, static fn ($p) => $p[0] === 'simpanKeputusan'));
    }

    public function testSenarai(): void
    {
        $html = $this->pegawai()->get('manager/pelulus?q=alfa&per=50')->getBody();
        $this->assertStringContainsString(url_to('manager.pelulus.lihat', 4085), $html);
        $this->assertSame(['senarai', 'tindakan', 'alfa', 0, 50], self::$panggil[0]);
        $this->assertMatchesRegularExpression('#Tindakan Pelulus</span><span class="ml-auto[^>]*>21</span>#', $html);
        $this->assertStringContainsString('2,048', $html);

        $this->assertStringContainsString('oleh KHALID', $this->pegawai()->get('manager/pelulus/diluluskan')->getBody());
        $this->pegawai()->get('manager/pelulus/kemas-kini')->assertOK();
        $this->pegawai()->get('manager/pelulus/semakan-kemas-kini')->assertOK();
    }

    public function testLihat(): void
    {
        $html = $this->pegawai()->get('manager/pelulus/4085')->getBody();
        $this->assertStringContainsString(url_to('manager.pelulus.keputusan', 4085), $html);
        $this->assertStringContainsString('Semua lengkap', $html);                       // keputusan penyemak
        $this->assertStringContainsString('Lulus: pemohon membuat bayaran', $html);
        $this->assertStringNotContainsString('Diluluskan mesyuarat', $html);             // keputusan pelulus lama tidak dipaparkan semasa menunggu
        $this->assertStringNotContainsString(url_to('manager.penyemak.semak', 4085), $html);
        $this->assertSame(2, substr_count($html, 'type="radio"'));

        self::$status = 13;
        $this->assertStringContainsString('Lulus: terima kemas kini', $this->pegawai()->get('manager/pelulus/4085')->getBody());

        foreach (\App\Libraries\StatusPermohonan::SENARAI as $kod => [$label]) {
            self::$status = $kod;
            $this->assertStringContainsString(esc($label), $this->pegawai()->get('manager/pelulus/4085')->getBody());
        }

        self::$status = 5;
        $html = $this->pegawai()->get('manager/pelulus/4085')->getBody();
        $this->assertStringNotContainsString(url_to('manager.pelulus.keputusan', 4085), $html);
        $this->assertStringContainsString('Diluluskan mesyuarat', $html);

        $this->pegawai()->get('manager/pelulus/1')->assertRedirectTo(url_to('manager.pelulus'));
    }

    public function testAkses(): void
    {
        self::$menu = [1, 7];
        $this->pegawai()->get('manager/pelulus')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->get('manager/pelulus/4085')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->post('manager/pelulus/4085/keputusan', ['keputusan_lulus' => 'LULUS', 'ulasan_lulus' => 'x', 'akuan_lulus' => '1'])->assertRedirectTo(url_to('manager.dashboard'));
        self::$status = 5;
        $this->pegawai()->get('manager/pelulus/4085')->assertOK();

        // Penyemak tidak boleh membuka permohonan status 3 melalui menu Pelulus
        self::$menu   = [1, 4];
        self::$status = 3;
        $this->pegawai()->get('manager/pelulus/4085')->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], $this->keputusan());
    }

    public function testKeputusan(): void
    {
        $this->pegawai()->post('manager/pelulus/4085/keputusan', ['keputusan_lulus' => 'X']);
        $this->assertSame(['keputusan_lulus', 'ulasan_lulus', 'akuan_lulus'], array_keys(session('errors')));
        $this->assertSame([], $this->keputusan());

        // Lulus permohonan -> bayaran, emel diluluskan
        $r = $this->pegawai()->post('manager/pelulus/4085/keputusan', ['keputusan_lulus' => 'LULUS', 'ulasan_lulus' => "Lulus\n mesyuarat", 'akuan_lulus' => '1']);
        $r->assertRedirectTo(url_to('manager.pelulus'));
        $this->assertStringContainsString('membuat bayaran', session('success'));
        $this->assertSame([4085, 3, 'LULUS', 'Lulus mesyuarat', ['loid' => 1, 'nama_penuh' => 'Khalid bin Omar', 'jawatan' => '15', 'bahagian' => 'B1', 'role' => 1]], array_slice($this->keputusan()[0], 1));
        $this->assertSame(['application_approved', 'abu@contoh.my'], array_slice(self::$emel[0], 0, 2));

        // Tolak -> dipulangkan kepada pemohon (4), emel perlu dikemas kini
        self::$hasil = 4;
        $this->pegawai()->post('manager/pelulus/4085/keputusan', ['keputusan_lulus' => 'TOLAK', 'ulasan_lulus' => 'Tidak layak', 'akuan_lulus' => '1']);
        $this->assertStringContainsString('dipulangkan kepada pemohon', session('success'));
        $this->assertSame('application_update_required', self::$emel[1][0]);

        // Pembaharuan dibayar
        self::$hasil   = 5;
        self::$dibayar = true;
        $this->pegawai()->post('manager/pelulus/4085/keputusan', ['keputusan_lulus' => 'LULUS', 'ulasan_lulus' => 'OK', 'akuan_lulus' => '1']);
        $this->assertStringContainsString('modul Sijil', session('success'));

        // Semakan kemas kini ditolak -> dipulangkan, emel perlu dikemas kini
        self::$status = 13;
        self::$hasil  = 12;
        $r = $this->pegawai()->post('manager/pelulus/4085/keputusan', ['keputusan_lulus' => 'TOLAK', 'ulasan_lulus' => 'Betulkan alamat', 'akuan_lulus' => '1']);
        $r->assertRedirectTo(url_to('manager.pelulus.semakan'));
        $this->assertSame(13, $this->keputusan()[3][2]);
        $this->assertSame(['application_update_required', 'abu@contoh.my', ['nama' => 'ABU BAKAR', 'email' => 'abu@contoh.my', 'no_permohonan' => 'B-1', 'catatan' => 'Betulkan alamat']], self::$emel[3]);

        // Telah diproses
        self::$hasil = false;
        $this->pegawai()->post('manager/pelulus/4085/keputusan', ['keputusan_lulus' => 'LULUS', 'ulasan_lulus' => 'OK', 'akuan_lulus' => '1'])->assertSessionHas('warning');

        // Bukan lagi menunggu keputusan
        self::$status = 5;
        $this->pegawai()->post('manager/pelulus/4085/keputusan', ['keputusan_lulus' => 'LULUS', 'ulasan_lulus' => 'OK', 'akuan_lulus' => '1'])->assertRedirectTo(url_to('manager.pelulus.lihat', 4085));
        $this->assertCount(5, $this->keputusan());
    }
}
