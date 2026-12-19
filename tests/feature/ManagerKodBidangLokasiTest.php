<?php

use App\Models\KodBidangModel;
use App\Models\LokasiModel;
use App\Models\MenuPegawaiModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Tetapan Kod Bidang (14) & Tetapan Negeri & Bandar (25), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerKodBidangLokasiTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $tulis = [];
    public static array $tapis = [];
    public static array $menu  = [1, 14, 25];

    protected function setUp(): void
    {
        parent::setUp();
        self::$tulis = [];
        self::$tapis = [];
        self::$menu  = [1, 14, 25];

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
                return ManagerKodBidangLokasiTest::$menu;
            }
        });
        Factories::injectMock('models', KodBidangModel::class, new class () extends KodBidangModel {
            public function __construct() {}

            public function senarai(string $jenis, string $carian, string $tapis, int $halaman, int $perHalaman): array
            {
                ManagerKodBidangLokasiTest::$tapis[] = [$jenis, $carian, $tapis, $halaman, $perHalaman];

                return [match ($jenis) {
                    'kkm'  => [['id' => 2, 'bidang' => '01', 'subBidang' => '01', 'pecahanSubBidang' => '01', 'kod' => '010101', 'keterangan' => 'Bahan <b>Bacaan</b>', 'kumpulan' => 'Penerbitan']],
                    'cidb' => [['id' => 9, 'kod' => 'CE21', 'keterangan' => 'Kerja paip', 'kategori' => '2', 'kumpulan' => 'CE – Kejuruteraan Awam']],
                    default => [['id' => 3, 'kod' => 'A']],
                }, 1];
            }

            public function statistik(): array
            {
                return ['kkm' => 468, 'cidb' => 132, 'span' => 8];
            }

            public function kumpulan(string $jenis): array
            {
                return match ($jenis) {
                    'kkm'  => ['01' => 'Penerbitan', '22' => 'Pakaian'],
                    'cidb' => ['1' => 'B – Bangunan', '2' => 'CE – Kejuruteraan Awam'],
                    default => [],
                };
            }

            public function cari(string $jenis, int $id): ?array
            {
                return in_array($id, [2, 9, 3], true) ? ['id' => $id] : null;
            }

            public function pendua(string $jenis, array $data, ?int $kecuali = null): bool
            {
                return ($data['pengkhususan'] ?? '') === 'CE21' && $kecuali !== 9;
            }

            public function simpan(string $jenis, array $data, ?int $id = null): int
            {
                ManagerKodBidangLokasiTest::$tulis[] = ['simpan', $jenis, $data, $id];

                return $id ?? 50;
            }

            public function padam(string $jenis, int $id): bool
            {
                ManagerKodBidangLokasiTest::$tulis[] = ['padam', $jenis, $id];

                return true;
            }
        });
        Factories::injectMock('models', LokasiModel::class, new class () extends LokasiModel {
            public function __construct() {}

            public function statistik(): array
            {
                return ['negeri' => 17, 'bandar' => 149];
            }

            public function pilihanNegeri(): array
            {
                return ['06' => 'Pahang', '11' => 'Terengganu'];
            }

            public function senaraiNegeri(string $carian = ''): array
            {
                ManagerKodBidangLokasiTest::$tapis[] = ['negeri', $carian];

                return [['Kod_Negeri' => '06', 'Negeri' => 'Pahang', 'Sortid' => 1, 'bil_bandar' => 14]];
            }

            public function senaraiBandar(string $carian, string $negeri, int $halaman, int $perHalaman): array
            {
                ManagerKodBidangLokasiTest::$tapis[] = ['bandar', $carian, $negeri, $halaman, $perHalaman];

                return [[['did' => 4, 'Daerah' => 'Temerloh', 'nid' => '06', 'Negeri' => 'Pahang']], 1];
            }

            public function cariNegeri(string $kod): ?array
            {
                return isset($this->pilihanNegeri()[$kod]) ? ['Kod_Negeri' => $kod, 'Negeri' => $this->pilihanNegeri()[$kod], 'Sortid' => 0] : null;
            }

            public function namaNegeriWujud(string $nama, ?string $kecuali = null): bool
            {
                return mb_strtolower($nama) === 'pahang' && $kecuali !== '06';
            }

            public function tambahNegeri(array $data): bool
            {
                ManagerKodBidangLokasiTest::$tulis[] = ['tambahNegeri', $data];

                return true;
            }

            public function kemaskiniNegeri(string $kod, array $data): bool
            {
                ManagerKodBidangLokasiTest::$tulis[] = ['kemaskiniNegeri', $kod, $data];

                return true;
            }

            public function padamNegeri(string $kod): bool
            {
                ManagerKodBidangLokasiTest::$tulis[] = ['padamNegeri', $kod];

                return true;
            }

            public function halanganPadamNegeri(string $kod): ?string
            {
                return $kod === '06' ? 'Negeri ini masih mempunyai 14 bandar.' : null;
            }

            public function cariBandar(int $id): ?array
            {
                return in_array($id, [4, 7], true) ? ['did' => $id, 'Daerah' => 'X', 'nid' => '06'] : null;
            }

            public function namaBandarWujud(string $nama, string $nid, ?int $kecuali = null): bool
            {
                return mb_strtolower($nama) === 'temerloh' && $nid === '06' && $kecuali !== 4;
            }

            public function simpanBandar(array $data, ?int $id = null): int
            {
                ManagerKodBidangLokasiTest::$tulis[] = ['simpanBandar', $data, $id];

                return $id ?? 150;
            }

            public function padamBandar(int $id): bool
            {
                ManagerKodBidangLokasiTest::$tulis[] = ['padamBandar', $id];

                return true;
            }

            public function halanganPadamBandar(int $id): ?string
            {
                return $id === 4 ? 'Bandar ini sedang digunakan oleh 698 rekod syarikat / permohonan.' : null;
            }
        });
    }

    private function pegawai(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin']]);
    }

    /* ---------------------------- Kod bidang ---------------------------- */

    public function testKodBidangSenarai(): void
    {
        $html = $this->pegawai()->get('manager/kod-bidang')->getBody();   // lalai KKM
        $this->assertStringContainsString('010101', $html);
        $this->assertStringContainsString('Bahan &lt;b&gt;Bacaan&lt;/b&gt;', $html);
        $this->assertStringContainsString('01 &ndash; Penerbitan', $html);
        $this->assertStringContainsString('Tambah Kod KKM', $html);
        $this->assertSame(['kkm', '', '', 1, 25], self::$tapis[0]);

        $this->pegawai()->get('manager/kod-bidang/cidb?q=ce&kumpulan=2&per=50');
        $this->assertSame(['cidb', 'ce', '2', 1, 50], self::$tapis[1]);
        $this->pegawai()->get('manager/kod-bidang/span?kumpulan=2&per=7');
        $this->assertSame(['span', '', '', 1, 25], self::$tapis[2]);

        $this->pegawai()->get('manager/kod-bidang/entah')->assertRedirectTo(url_to('manager.kodbidang'));
    }

    public function testKodBidangSimpan(): void
    {
        $this->pegawai()->post('manager/kod-bidang/kkm', ['bidang' => '01', 'subBidang' => '04', 'pecahanSubBidang' => '02', 'keterangan' => ' Pen Digital '])
            ->assertRedirectTo(url_to('manager.kodbidang.jenis', 'kkm'));
        $this->assertSame(['simpan', 'kkm', ['bidang' => '01', 'subBidang' => '04', 'pecahanSubBidang' => '02', 'keterangan' => 'Pen Digital'], null], self::$tulis[0]);
        $this->assertStringContainsString('010402', (string) session('success'));

        $this->pegawai()->post('manager/kod-bidang/kkm', ['bidang' => '99', 'subBidang' => '4', 'pecahanSubBidang' => 'ab', 'keterangan' => '']);
        $this->assertSame(['bidang', 'subBidang', 'pecahanSubBidang', 'keterangan'], array_keys(session('errors')));
        $this->assertSame('dialog-kod', session('buka_dialog'));

        // CIDB: huruf besar, pendua, kemas kini rekod sendiri dibenarkan
        $this->pegawai()->post('manager/kod-bidang/cidb', ['pengkhususan' => 'ce21', 'deskripsi' => 'Paip', 'kategori' => '2']);
        $this->assertSame('Kod CE21 telah wujud.', session('errors')['pengkhususan']);
        $this->pegawai()->post('manager/kod-bidang/cidb', ['id' => '9', 'pengkhususan' => 'ce21', 'deskripsi' => 'Paip baharu', 'kategori' => '2']);
        $this->assertSame(['simpan', 'cidb', ['pengkhususan' => 'CE21', 'deskripsi' => 'Paip baharu', 'kategori' => '2'], 9], self::$tulis[1]);

        $this->pegawai()->post('manager/kod-bidang/span', ['id' => '77', 'Kelas' => 'B']);
        $this->assertSame('Rekod kod bidang tidak ditemui.', session('warning'));
        $this->pegawai()->post('manager/kod-bidang/span', ['Kelas' => str_repeat('x', 51)]);
        $this->assertArrayHasKey('Kelas', session('errors'));
        $this->assertCount(2, self::$tulis);
    }

    public function testKodBidangPadamDanAkses(): void
    {
        $this->pegawai()->post('manager/kod-bidang/span/3/padam')->assertRedirectTo(url_to('manager.kodbidang.jenis', 'span'));
        $this->assertSame([['padam', 'span', 3]], self::$tulis);
        $this->pegawai()->post('manager/kod-bidang/span/99/padam');
        $this->assertSame('Rekod kod bidang tidak ditemui.', session('warning'));

        self::$menu = [1, 25];
        $this->pegawai()->get('manager/kod-bidang/kkm')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->post('manager/kod-bidang/span/3/padam')->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertCount(1, self::$tulis);
    }

    /* ------------------------------ Lokasi ------------------------------ */

    public function testLokasiSenarai(): void
    {
        $this->pegawai()->get('manager/negeri-bandar')->assertOK();
        $html = $this->pegawai()->get('manager/negeri-bandar/negeri?q=pah')->getBody();
        $this->assertStringContainsString('Pahang', $html);
        $this->assertStringContainsString('?negeri=06', $html);   // pautan ke bandar negeri ini
        $this->assertSame(['negeri', 'pah'], self::$tapis[1]);

        $html = $this->pegawai()->get('manager/negeri-bandar/bandar?negeri=06&per=10&halaman=1')->getBody();
        $this->assertStringContainsString('Temerloh', $html);
        $this->assertSame(['bandar', '', '06', 1, 10], self::$tapis[2]);
        $this->pegawai()->get('manager/negeri-bandar/bandar?negeri=99');
        $this->assertSame(['bandar', '', '', 1, 25], self::$tapis[3]);

        $this->pegawai()->get('manager/negeri-bandar/daerah')->assertRedirectTo(url_to('manager.lokasi'));
    }

    public function testNegeriSimpan(): void
    {
        $this->pegawai()->post('manager/negeri-bandar/negeri', ['Kod_Negeri' => '17', 'Negeri' => 'Labuan', 'Sortid' => '17']);
        $this->assertSame(['tambahNegeri', ['Kod_Negeri' => '17', 'Negeri' => 'Labuan', 'Sortid' => 17]], self::$tulis[0]);

        $this->pegawai()->post('manager/negeri-bandar/negeri', ['Kod_Negeri' => '06', 'Negeri' => 'pahang', 'Sortid' => '1000']);
        $this->assertSame(['Kod_Negeri', 'Negeri', 'Sortid'], array_keys(session('errors')));
        $this->assertSame('dialog-negeri', session('buka_dialog'));
        $this->pegawai()->post('manager/negeri-bandar/negeri', ['Kod_Negeri' => '7', 'Negeri' => 'X']);
        $this->assertArrayHasKey('Kod_Negeri', session('errors'));

        // Kemas kini: kod yang dihantar diabaikan (kod negeri tidak boleh diubah)
        $this->pegawai()->post('manager/negeri-bandar/negeri', ['id' => '06', 'Kod_Negeri' => '99', 'Negeri' => 'Pahang Darul Makmur', 'Sortid' => '']);
        $this->assertSame(['kemaskiniNegeri', '06', ['Negeri' => 'Pahang Darul Makmur', 'Sortid' => 0]], self::$tulis[1]);
        $this->pegawai()->post('manager/negeri-bandar/negeri', ['id' => '55', 'Negeri' => 'X']);
        $this->assertSame('Rekod negeri tidak ditemui.', session('warning'));
        $this->assertCount(2, self::$tulis);
    }

    public function testBandarSimpanDanPadam(): void
    {
        $this->pegawai()->post('manager/negeri-bandar/bandar', ['nid' => '06', 'Daerah' => 'Bentong']);
        $this->assertSame(['simpanBandar', ['Daerah' => 'Bentong', 'nid' => '06'], null], self::$tulis[0]);
        $this->pegawai()->post('manager/negeri-bandar/bandar', ['nid' => '06', 'Daerah' => 'TEMERLOH']);
        $this->assertStringContainsString('telah wujud', session('errors')['Daerah']);
        $this->pegawai()->post('manager/negeri-bandar/bandar', ['id' => '4', 'nid' => '06', 'Daerah' => 'Temerloh']);
        $this->assertSame(['simpanBandar', ['Daerah' => 'Temerloh', 'nid' => '06'], 4], self::$tulis[1]);
        $this->pegawai()->post('manager/negeri-bandar/bandar', ['nid' => '99', 'Daerah' => '']);
        $this->assertSame(['nid', 'Daerah'], array_keys(session('errors')));

        // Padam disekat jika masih digunakan
        $this->pegawai()->post('manager/negeri-bandar/bandar/4/padam');
        $this->assertStringContainsString('698 rekod', (string) session('error'));
        $this->pegawai()->post('manager/negeri-bandar/negeri/06/padam');
        $this->assertStringContainsString('14 bandar', (string) session('error'));
        $this->pegawai()->post('manager/negeri-bandar/bandar/7/padam');
        $this->pegawai()->post('manager/negeri-bandar/negeri/11/padam');
        $this->assertSame([['padamBandar', 7], ['padamNegeri', '11']], array_slice(self::$tulis, 2));
        $this->pegawai()->post('manager/negeri-bandar/bandar/abc/padam');
        $this->assertSame('Rekod bandar tidak ditemui.', session('warning'));

        self::$menu = [1, 14];
        $this->pegawai()->get('manager/negeri-bandar/bandar')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->post('manager/negeri-bandar/bandar', ['nid' => '06', 'Daerah' => 'Raub'])->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertCount(4, self::$tulis);
    }
}
