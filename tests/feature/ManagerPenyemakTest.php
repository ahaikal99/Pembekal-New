<?php

use App\Libraries\PenghantarEmel;
use App\Models\KaunterModel;
use App\Models\MenuPegawaiModel;
use App\Models\PenyemakModel;
use App\Models\PermohonanModel;
use App\Models\RujukanModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Penyemak (menu 4 & 5), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerPenyemakTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $menu    = [1, 4, 5];
    public static array $panggil = [];
    public static int $status    = 2;
    public static array $semak   = [];
    public static int|false $hasil = 3;
    public static array $emel    = [];

    protected function setUp(): void
    {
        parent::setUp();
        self::$menu    = [1, 4, 5];
        self::$panggil = [];
        self::$status  = 2;
        self::$semak   = array_fill_keys(array_map(static fn ($m) => $m . '_Penyemak', KaunterModel::medanSemak()), 1);
        self::$hasil   = 3;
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
                return ManagerPenyemakTest::$menu;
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
                return ['1' => 'MAYBANK'];
            }

            public function jenisKerja(): array
            {
                return ['42' => 'Kerja Paip'];
            }
        });
        Factories::injectMock('models', KaunterModel::class, new class () extends KaunterModel {
            public function __construct() {}

            public function butiranPegawai(int $id): array
            {
                return ['jawatan' => '', 'bahagian' => 'B2'];
            }
        });
        Factories::injectMock('models', PermohonanModel::class, new class () extends PermohonanModel {
            public function __construct() {}

            public function perniagaan(int $vid): array
            {
                return ['vbid' => 9, 'BankUtama' => '1', 'DaganganTahunanSyarikat' => '2300000'];
            }

            public function senarai(string $jenis, int $vbid): array
            {
                return $jenis === 'projek' ? [['JenisProjek' => 'PAIP UTAMA', 'JenisKerja' => '42', 'Pemaju' => 'PAIP', 'NilaiRM' => '1800000', 'Mula' => '2024-01-01', 'Siap' => '2024-12-31']] : [];
            }

            public function pendaftaran(int $vid): array
            {
                return ['vrid' => 5, 'ssmdokumen' => '4085_ssm.pdf', 'SahTempohHinggaSSM' => '2020-01-09', 'ST' => '0'];
            }

            public function kodKkm(int $vrid): array
            {
                return [['Kod' => '020103', 'Bidang' => 'Permaidani']];
            }

            public function span(int $vrid): array
            {
                return [];
            }

            public function semak(int $vid): array
            {
                return ManagerPenyemakTest::$semak + ['ProfailSyarikat' => '1', 'ProfailSyarikat_Kaunter' => 1];
            }
        });
        Factories::injectMock('models', PenyemakModel::class, new class () extends PenyemakModel {
            public function __construct() {}

            public function statistik(): array
            {
                return ['tindakan' => 15, 'disemak' => 19, 'kemaskini' => 0, 'semakan' => 0];
            }

            public function bilMenunggu(): int
            {
                return 15;
            }

            public function senarai(string $tab, string $carian, int $kategori, int $halaman, int $perHalaman): array
            {
                ManagerPenyemakTest::$panggil[] = ['senarai', $tab, $carian, $kategori, $perHalaman];

                return [[['vid' => 4085, 'NamaSyarikat' => 'ALFA <b>SDN</b>', 'NoROC' => '1-K', 'NoROCBaru' => '', 'NoSijil' => '', 'NoRujukan' => 'B-1', 'Kategori' => 1, 'Hantar' => null, 'TarikhKemaskini' => null, 'status' => 2, 'nama_kategori' => 'Kontraktor', 'tarikh_rekod' => '2026-12-01 10:00:00', 'nama_pegawai_rekod' => 'ALI']], 1];
            }

            public function cari(int $vid): ?array
            {
                return $vid !== 4085 ? null : [
                    'vid' => 4085, 'NamaSyarikat' => 'ALFA <b>SDN</b>', 'NoROC' => '1-K', 'NoROCBaru' => '', 'NoSijil' => '', 'NoRujukan' => 'B-1', 'NoTIN' => 'T1', 'TarikhPenubuhan' => '2010-01-01',
                    'Keterangan' => 'Bekalan', 'AlamatSyarikat' => 'JALAN 1', 'Poskod' => '25000', 'AlamatPerniagaan' => '', 'Poskod1' => '', 'Email' => 'alfa@contoh.my', 'NoTel' => '09', 'NoFax' => '',
                    'NamaPegawai' => 'ABU', 'Jawatan' => 'PENGURUS', 'NoTelBimbit' => '012', 'status' => ManagerPenyemakTest::$status, 'status_master' => ManagerPenyemakTest::$status,
                    'nama_kategori' => 'Kontraktor', 'nama_organisasi' => 'Sdn Berhad', 'nama_jenis_pendaftaran' => 'SSM', 'nama_negeri' => 'Pahang', 'nama_negeri1' => '', 'nama_bandar' => 'Kuantan', 'nama_bandar1' => '',
                    'nama_pemohon' => 'ABU BAKAR', 'emel_pemohon' => 'abu@contoh.my',
                ];
            }

            public function cidb(int $vrid): array
            {
                return [['gred_label' => 'G7', 'kategori_label' => 'CE', 'pengkhususan_label' => 'CE01-Jalan']];
            }

            public function pihakKetiga(int $vid): array
            {
                return [['sid' => 77, 'JenisSemakan' => 'SPRM', 'Ulasan' => 'TIADA REKOD', 'DisemakOleh' => '7', 'nama_penyemak' => 'ALI', 'TarikhSemak' => '2026-12-03 03:57:11']];
            }

            public function keputusanTerkini(int $vid): ?array
            {
                return ['jenis' => 'LENGKAP', 'nama_penuh' => 'ALI BIN ABU', 'ulasan' => 'Semua lengkap', 'tarikhmasa' => '2026-12-04 10:00:00'];
            }

            public function keputusanPelulus(int $vid): ?array
            {
                return null;
            }

            public function rekodUrusan(int $vid): array
            {
                return [
                    ['jenis' => 'PERMOHONAN BARU', 'nama_penuh' => 'ABU', 'jawatan' => 'Pengarah <i>', 'role' => null, 'ulasan' => null, 'tarikhmasa' => '2026-11-30 10:00:00'],
                    ['jenis' => 'SAH TERIMA DOKUMEN', 'nama_penuh' => 'SITI', 'jawatan' => '7', 'role' => 3, 'nama_jawatan' => 'Kerani Kaunter', 'nama_bahagian' => 'Perolehan', 'nama_peranan' => 'Kaunter', 'ulasan' => '', 'tarikhmasa' => '2026-12-01 10:00:00'],
                ];
            }

            public function simpanSemakan(int $vid, array $semakan): void
            {
                ManagerPenyemakTest::$panggil[] = ['simpanSemakan', $vid, $semakan];
            }

            public function tambahPihakKetiga(int $vid, string $noRujukan, int $pegawaiId, string $jenis, string $ulasan): void
            {
                ManagerPenyemakTest::$panggil[] = ['tambahPihakKetiga', $vid, $noRujukan, $pegawaiId, $jenis, $ulasan];
            }

            public function padamPihakKetiga(int $sid, int $vid): bool
            {
                ManagerPenyemakTest::$panggil[] = ['padamPihakKetiga', $sid, $vid];

                return $sid === 77;
            }

            public function simpanKeputusan(int $vid, int $semasa, string $keputusan, string $ulasan, array $pegawai): int|false
            {
                ManagerPenyemakTest::$panggil[] = ['simpanKeputusan', $vid, $keputusan, $ulasan, $pegawai, $semasa];

                return ManagerPenyemakTest::$hasil;
            }
        });
        Factories::injectMock('libraries', PenghantarEmel::class, new class () extends PenghantarEmel {
            public function hantarTemplat(string $kunci, string $penerima, array $nilai = []): bool
            {
                ManagerPenyemakTest::$emel[] = [$kunci, $penerima, $nilai];

                return true;
            }
        });
    }

    private function pegawai(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'Ali bin Abu', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Penyemak']]);
    }

    private function panggilan(string $nama): array
    {
        return array_values(array_filter(self::$panggil, static fn ($p) => $p[0] === $nama));
    }

    public function testSenarai(): void
    {
        $html = $this->pegawai()->get('manager/penyemak?q=alfa&kategori=1&per=25')->getBody();
        $this->assertStringContainsString('ALFA &lt;b&gt;SDN&lt;/b&gt;', $html);
        $this->assertStringContainsString(url_to('manager.penyemak.lihat', 4085), $html);
        $this->assertSame(['senarai', 'tindakan', 'alfa', 1, 25], self::$panggil[0]);
        $this->assertMatchesRegularExpression('#Tindakan Penyemak</span><span class="ml-auto[^>]*>15</span>#', $html);

        $this->assertStringContainsString('oleh ALI', $this->pegawai()->get('manager/penyemak/disemak')->getBody());
        $this->pegawai()->get('manager/penyemak/kemas-kini')->assertOK();
        $this->pegawai()->get('manager/penyemak/semakan-kemas-kini')->assertOK();
        $this->assertSame(['kemaskini', 'semakan'], [self::$panggil[2][1], self::$panggil[3][1]]);
    }

    public function testLihat(): void
    {
        $html = $this->pegawai()->get('manager/penyemak/4085')->getBody();
        foreach (['ALFA &lt;b&gt;SDN&lt;/b&gt;', 'MAYBANK', 'RM 2,300,000.00', 'Kerja Paip', 'CE01-Jalan', '020103', 'TIADA REKOD', 'Terima permohonan (kaunter)', url_to('manager.penyemak.dokumen', 4085, 'ssm'), 'Tamat 9 Jan 2020'] as $teks) {
            $this->assertStringContainsString($teks, $html, $teks);
        }
        $this->assertSame(count(KaunterModel::medanSemak()) * 2 + 2, substr_count($html, 'type="radio"'));
        $this->assertStringContainsString(url_to('manager.penyemak.keputusan', 4085), $html);

        // Telah disemak: baca sahaja dengan keputusan terdahulu
        self::$status = 3;
        $html = $this->pegawai()->get('manager/penyemak/4085')->getBody();
        $this->assertStringNotContainsString('type="radio"', $html);
        $this->assertStringContainsString('Semua lengkap', $html);
        $this->assertStringNotContainsString(url_to('manager.penyemak.pihakketiga.padam', 4085, 77), $html);

        $this->pegawai()->get('manager/penyemak/1')->assertRedirectTo(url_to('manager.penyemak'));
    }

    public function testAkses(): void
    {
        self::$menu = [1, 5];
        $this->pegawai()->get('manager/penyemak')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->get('manager/penyemak/4085')->assertRedirectTo(url_to('manager.dashboard'));   // status 2 perlukan menu 4
        $this->pegawai()->post('manager/penyemak/4085/keputusan', ['keputusan' => 'LENGKAP', 'ulasan' => 'x', 'akuan' => '1'])->assertRedirectTo(url_to('manager.dashboard'));
        self::$status = 3;
        $html = $this->pegawai()->get('manager/penyemak/4085')->getBody();
        $this->assertStringContainsString(url_to('manager.penyemak.disemak'), $html);
        $this->assertStringNotContainsString(url_to('manager.penyemak.kemaskini'), $html);

        self::$menu = [1];
        $this->pegawai()->get('manager/penyemak/disemak')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->get('manager/penyemak/4085/dokumen/ssm')->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], $this->panggilan('simpanKeputusan'));
    }

    public function testSenaraiSemakDanPihakKetiga(): void
    {
        $separa = array_fill_keys(KaunterModel::medanSemak(), '1');
        unset($separa['BorangB']);
        $r = $this->pegawai()->post('manager/penyemak/4085/senarai-semak', ['semakan' => $separa]);
        $r->assertSessionHas('semak_kosong', ['BorangB']);
        $this->assertSame([], $this->panggilan('simpanSemakan'));

        $r = $this->pegawai()->post('manager/penyemak/4085/senarai-semak', ['semakan' => ['BorangB' => '0'] + $separa]);
        $r->assertRedirectTo(url_to('manager.penyemak.lihat', 4085) . '#senarai-semak');
        $this->assertSame(0, $this->panggilan('simpanSemakan')[0][2]['BorangB']);

        $r = $this->pegawai()->post('manager/penyemak/4085/pihak-ketiga', ['jenis_semakan' => 'XYZ', 'ulasan_pihak' => '']);
        $this->assertSame(['jenis_semakan', 'ulasan_pihak'], array_keys(session('errors')));
        $r->assertSessionHas('buka_dialog', 'dialog-pihak-ketiga');

        $this->pegawai()->post('manager/penyemak/4085/pihak-ketiga', ['jenis_semakan' => 'ssm', 'ulasan_pihak' => ' aktif ']);
        $this->assertSame(['tambahPihakKetiga', 4085, 'B-1', 1, 'SSM', 'AKTIF'], $this->panggilan('tambahPihakKetiga')[0]);

        $this->pegawai()->post('manager/penyemak/4085/pihak-ketiga/77/padam')->assertSessionHas('success');
        $this->pegawai()->post('manager/penyemak/4085/pihak-ketiga/78/padam')->assertSessionHas('warning');

        // Selepas disemak: tiada tindakan dibenarkan
        self::$status = 3;
        $this->pegawai()->post('manager/penyemak/4085/pihak-ketiga', ['jenis_semakan' => 'SSM', 'ulasan_pihak' => 'AKTIF'])->assertRedirectTo(url_to('manager.penyemak.lihat', 4085));
        $this->assertCount(1, $this->panggilan('tambahPihakKetiga'));
    }

    public function testKeputusan(): void
    {
        // Tidak lengkap / senarai semak belum disimpan
        self::$semak = [];
        $this->pegawai()->post('manager/penyemak/4085/keputusan', ['keputusan' => 'X', 'ulasan' => '']);
        $this->assertSame(['keputusan', 'ulasan', 'akuan', 'semakan'], array_keys(session('errors')));
        $this->assertSame([], $this->panggilan('simpanKeputusan'));
        self::$semak = array_fill_keys(array_map(static fn ($m) => $m . '_Penyemak', KaunterModel::medanSemak()), 0);

        // LENGKAP -> pelulus, tiada emel
        $r = $this->pegawai()->post('manager/penyemak/4085/keputusan', ['keputusan' => 'LENGKAP', 'ulasan' => "Semua\n  lengkap", 'akuan' => '1']);
        $r->assertRedirectTo(url_to('manager.penyemak'));
        $this->assertStringContainsString('dihantar kepada pelulus', session('success'));
        [, $vid, $keputusan, $ulasan, $pegawai, $semasa] = $this->panggilan('simpanKeputusan')[0];
        $this->assertSame([4085, 'LENGKAP', 'Semua lengkap', 2], [$vid, $keputusan, $ulasan, $semasa]);
        $this->assertSame(['loid' => 1, 'nama_penuh' => 'Ali bin Abu', 'jawatan' => 'Penyemak', 'bahagian' => 'B2', 'role' => 1], $pegawai);
        $this->assertSame([], self::$emel);

        // TIDAK LENGKAP -> emel kepada pemohon
        self::$hasil = 4;
        $this->pegawai()->post('manager/penyemak/4085/keputusan', ['keputusan' => 'TIDAK LENGKAP', 'ulasan' => 'Sijil SSM tamat', 'akuan' => '1']);
        $this->assertSame(['application_update_required', 'abu@contoh.my', ['nama' => 'ABU BAKAR', 'email' => 'abu@contoh.my', 'no_permohonan' => 'B-1', 'catatan' => 'Sijil SSM tamat']], self::$emel[0]);
        $this->assertStringContainsString('dipulangkan', session('success'));

        // Pembaharuan: diluluskan terus oleh penyemak
        self::$status = 9;
        $html = $this->pegawai()->get('manager/penyemak/4085')->getBody();
        foreach (['data-buka-dialog="dialog-urusan-1"', '<dialog id="dialog-urusan-1"', 'Kerani Kaunter', 'Pengarah &lt;i&gt;', 'Tiada ulasan.'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertStringContainsString('Lengkap: luluskan pembaharuan', $html);
        $this->assertStringNotContainsString('pelulus.', $html);
        self::$hasil = 10;
        $this->pegawai()->post('manager/penyemak/4085/keputusan', ['keputusan' => 'TIDAK LENGKAP', 'ulasan' => 'x', 'akuan' => '1']);
        $this->assertCount(2, self::$emel);
        self::$hasil = 6;
        $this->pegawai()->post('manager/penyemak/4085/keputusan', ['keputusan' => 'LENGKAP', 'ulasan' => 'OK', 'akuan' => '1']);
        $this->assertSame(9, $this->panggilan('simpanKeputusan')[3][5]);
        $this->assertStringContainsString('aktif semula', session('success'));

        // Telah diproses oleh pegawai lain
        self::$hasil = false;
        $this->pegawai()->post('manager/penyemak/4085/keputusan', ['keputusan' => 'LENGKAP', 'ulasan' => 'OK', 'akuan' => '1'])->assertSessionHas('warning');
    }
}
