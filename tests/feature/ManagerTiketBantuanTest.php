<?php

use App\Libraries\PenghantarEmel;
use App\Models\MenuPegawaiModel;
use App\Models\TetapanSistemModel;
use App\Models\TiketModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Tiket Bantuan (19), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerTiketBantuanTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $tulis  = [];
    public static array $hantar = [];
    public static array $tapis  = [];
    public static array $menu   = [1, 19];
    public static int $status   = 1;
    public static bool $smtp    = true;
    public static bool $emelBerjaya = true;
    public static int $bil = 4;

    protected function setUp(): void
    {
        parent::setUp();
        self::$tulis       = [];
        self::$hantar      = [];
        self::$tapis       = [];
        self::$menu        = [1, 19];
        self::$status      = TiketModel::STATUS_TERBUKA;
        self::$smtp        = true;
        self::$emelBerjaya = true;
        self::$bil         = 4;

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
                return ManagerTiketBantuanTest::$menu;
            }
        });
        Factories::injectMock('models', TetapanSistemModel::class, new class () extends TetapanSistemModel {
            public function __construct() {}

            public function semua(): array
            {
                return self::LALAI;
            }

            public function smtp(): array
            {
                return ManagerTiketBantuanTest::$smtp
                    ? ['host' => 'smtp.x.my', 'pengguna' => 'u', 'kata_laluan' => 'p', 'emel' => 'noreply@x.my', 'port' => 587, 'enkripsi' => 'tls', 'nama' => 'PAIP']
                    : ['host' => '', 'pengguna' => '', 'kata_laluan' => '', 'emel' => '', 'port' => 587, 'enkripsi' => 'tls', 'nama' => ''];
            }
        });
        Factories::injectMock('libraries', PenghantarEmel::class, new class () extends PenghantarEmel {
            public function hantar(string $penerima, string $subjek, string $html): bool
            {
                ManagerTiketBantuanTest::$hantar[] = [$penerima, $subjek, $html];

                return ManagerTiketBantuanTest::$emelBerjaya;
            }

            public function ralat(): string
            {
                return 'Pelayan SMTP tidak dapat dihubungi.';
            }
        });
        Factories::injectMock('models', TiketModel::class, new class () extends TiketModel {
            public function __construct() {}

            public function bilMenungguPegawai(): int
            {
                return ManagerTiketBantuanTest::$bil;
            }

            public function jabatanSemua(): array
            {
                return [1 => 'General Inquiries', 3 => 'Dokumen'];
            }

            public function statistikPegawai(): array
            {
                return ['jumlah' => 9, 'menunggu_pegawai' => 4, 'menunggu_pemohon' => 2, 'ditutup' => 3, 'belum_dibaca' => 1];
            }

            public function senaraiPegawai(string $carian, string $keadaan, int $jabatan, int $halaman, int $perHalaman): array
            {
                ManagerTiketBantuanTest::$tapis[] = [$carian, $keadaan, $jabatan, $halaman];

                return [[[
                    'id' => 42, 'subject' => 'Tak boleh <b>muat naik</b>', 'status' => 1, 'is_read' => 0, 'priority' => 'medium', 'user_id' => 7,
                    'email_address' => '', 'created_at' => time() - 7200, 'updated_at' => time() - 7200, 'department_id' => 1,
                    'nama_pemohon' => 'SITI AMINAH', 'emel_pemohon' => 'siti@x.my', 'jabatan' => 'General Inquiries', 'bil_balasan' => 1, 'keadaan' => 'menunggu_pegawai',
                ]], 1];
            }

            public function cariPegawai(int $id): ?array
            {
                return $id !== 42 ? null : [
                    'id' => 42, 'subject' => 'Tak boleh <b>muat naik</b>', 'status' => ManagerTiketBantuanTest::$status, 'user_id' => 7, 'department_id' => 1,
                    'message' => "Fail <script>x</script> gagal\n\n---\nJenis aduan: Dokumen\nHalaman: /public/dokumen\nPelayar: Firefox",
                    'email_address' => '', 'created_at' => time() - 7200, 'closed_by' => null, 'jabatan' => 'General Inquiries',
                    'nama_pemohon' => 'SITI AMINAH', 'emel_pemohon' => 'siti@x.my', 'telefon_pemohon' => '0123456789', 'role_pemohon' => 3, 'nama_penutup' => null,
                    'keadaan' => ManagerTiketBantuanTest::$status === 1 ? 'menunggu_pegawai' : 'ditutup',
                ];
            }

            public function tandaDibaca(int $id): void
            {
                ManagerTiketBantuanTest::$tulis[] = ['dibaca', $id];
            }

            public function lampiran(int $tiketId): array
            {
                return [['id' => 3, 'attachment' => 'tiada.png', 'attachment_name' => 'skrin.png']];
            }

            public function balasan(int $tiketId): array
            {
                return [['id' => 11, 'user_id' => 20, 'message' => 'Sila cuba semula', 'replied_at' => time() - 3600, 'lampiran' => []]];
            }

            public function namaPengguna(array $ids): array
            {
                return [20 => ['id' => 20, 'first_name' => 'PEGAWAI AZMAN', 'role' => 5]];
            }

            public function nota(int $tiketId): array
            {
                return [['id' => 1, 'note' => 'Dirujuk ke IT', 'created_at' => time(), 'user_id' => 20, 'nama_pegawai' => 'AZMAN']];
            }

            public function balasPegawai(int $tiketId, int $pegawaiId, string $mesej, array $lampiran, bool $tutup): int
            {
                ManagerTiketBantuanTest::$tulis[] = ['balas', $tiketId, $pegawaiId, $mesej, $tutup];

                return 99;
            }

            public function tukarStatusPegawai(int $id, bool $buka, int $pegawaiId): bool
            {
                ManagerTiketBantuanTest::$tulis[] = ['status', $id, $buka];

                return true;
            }

            public function tukarJabatan(int $id, int $jabatanId): bool
            {
                ManagerTiketBantuanTest::$tulis[] = ['jabatan', $id, $jabatanId];

                return true;
            }

            public function tambahNota(int $tiketId, int $pegawaiId, string $nota): bool
            {
                ManagerTiketBantuanTest::$tulis[] = ['nota', $tiketId, $nota];

                return true;
            }

            public function lampiranTiket(int $tiketId, int $lampiranId): ?array
            {
                return null;
            }
        });
    }

    private function pegawai(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin']]);
    }

    private function tulisan(string $jenis): array
    {
        return array_values(array_filter(self::$tulis, static fn ($t) => $t[0] === $jenis));
    }

    public function testSenaraiDanTapisan(): void
    {
        $html = $this->pegawai()->get('manager/tiket')->getBody();
        $this->assertStringContainsString('Tak boleh &lt;b&gt;muat naik&lt;/b&gt;', $html);
        $this->assertStringContainsString('SITI AMINAH', $html);
        $this->assertStringContainsString('1 belum dibaca', $html);
        $this->assertStringContainsString('href="' . url_to('manager.tiket'), $html);
        $this->assertSame(['', 'menunggu_pegawai', 0, 1], self::$tapis[0]);   // lalai: menunggu pegawai

        $this->pegawai()->get('manager/tiket?keadaan=&q=%2342&jabatan=3');
        $this->assertSame(['#42', '', 3, 1], self::$tapis[1]);
        $this->pegawai()->get('manager/tiket?keadaan=entah&jabatan=99');
        $this->assertSame(['', '', 0, 1], self::$tapis[2]);
    }

    public function testBilPadaMenu(): void
    {
        $html = $this->pegawai()->get('manager/tiket')->getBody();
        $this->assertMatchesRegularExpression('#Tiket Bantuan</span><span class="[^"]*bg-rose-500[^"]*">4</span>#', $html);
        $this->assertStringContainsString('(4 menunggu tindakan)', $html);

        self::$bil = 150;
        $this->assertStringContainsString('>99+</span>', $this->pegawai()->get('manager/tiket')->getBody());

        self::$bil = 0;
        $this->assertStringNotContainsString('menunggu tindakan)', $this->pegawai()->get('manager/tiket')->getBody());
    }

    public function testAkses(): void
    {
        self::$menu = [1];
        $this->pegawai()->get('manager/tiket')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->get('manager/tiket/42')->assertRedirectTo(url_to('manager.dashboard'));
        $this->pegawai()->post('manager/tiket/42/balas', ['mesej' => 'Hai'])->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], self::$tulis);
        $this->withSession([])->get('manager/tiket')->assertRedirectTo(url_to('manager.login'));
    }

    public function testLihatTiket(): void
    {
        $html = $this->pegawai()->get('manager/tiket/42')->getBody();
        $this->assertSame([['dibaca', 42]], self::$tulis);
        $this->assertStringNotContainsString('<script>x</script>', $html);
        $this->assertStringContainsString('Fail x gagal', $html);
        $this->assertStringContainsString('/public/dokumen', $html);      // maklumat tambahan diasingkan
        $this->assertStringNotContainsString("---\nJenis aduan", $html);
        $this->assertStringContainsString('PEGAWAI AZMAN', $html);
        $this->assertStringContainsString('Dirujuk ke IT', $html);
        $this->assertStringContainsString('skrin.png', $html);
        $this->assertStringContainsString('Maklumkan pemohon melalui e-mel', $html);
        $this->assertStringContainsString('Tutup tiket selepas membalas', $html);

        self::$smtp   = false;
        self::$status = TiketModel::STATUS_DITUTUP;
        $html = $this->pegawai()->get('manager/tiket/42')->getBody();
        $this->assertStringContainsString('tetapan SMTP belum lengkap', $html);
        $this->assertStringContainsString('Buka semula tiket', $html);
        $this->assertStringNotContainsString('Tutup tiket selepas membalas', $html);

        $this->pegawai()->get('manager/tiket/5')->assertRedirectTo(url_to('manager.tiket'));
        $this->assertSame('Tiket tidak ditemui.', session('warning'));
    }

    public function testBalas(): void
    {
        $this->pegawai()->post('manager/tiket/42/balas', ['mesej' => ' '])->assertRedirect();
        $this->assertArrayHasKey('mesej', session('errors'));
        $this->pegawai()->post('manager/tiket/42/balas', ['mesej' => str_repeat('a', 5001)]);
        $this->assertArrayHasKey('mesej', session('errors'));
        $this->assertSame([], $this->tulisan('balas'));

        $this->pegawai()->post('manager/tiket/42/balas', ['mesej' => "Sudah dibaiki\r\nTerima kasih", 'tutup' => '1', 'emel' => '1']);
        $this->assertSame([['balas', 42, 1, "Sudah dibaiki\nTerima kasih", true]], $this->tulisan('balas'));
        $this->assertSame('siti@x.my', self::$hantar[0][0]);
        $this->assertStringContainsString('#42', self::$hantar[0][1]);
        $this->assertStringContainsString('Sudah dibaiki', self::$hantar[0][2]);
        $this->assertStringContainsString(esc(url_to('pemohon.aduan.lihat', 42), 'attr'), self::$hantar[0][2]);
        $this->assertStringContainsString('ditutup', (string) session('success'));

        // Tanpa e-mel
        $this->pegawai()->post('manager/tiket/42/balas', ['mesej' => 'Kedua']);
        $this->assertFalse($this->tulisan('balas')[1][4]);
        $this->assertCount(1, self::$hantar);

        // E-mel gagal: balasan tetap disimpan, amaran dipaparkan
        self::$emelBerjaya = false;
        $this->pegawai()->post('manager/tiket/42/balas', ['mesej' => 'Ketiga', 'emel' => '1']);
        $this->assertCount(3, $this->tulisan('balas'));
        $this->assertStringContainsString('Pelayan SMTP tidak dapat dihubungi.', (string) session('warning'));
    }

    public function testStatusJabatanDanNota(): void
    {
        $this->pegawai()->post('manager/tiket/42/status', ['tindakan' => 'buka']);
        $this->assertSame('Tiket ini masih terbuka.', session('info'));
        $this->pegawai()->post('manager/tiket/42/status', ['tindakan' => 'tutup'])->assertRedirectTo(url_to('manager.tiket.lihat', 42));
        $this->assertSame([['status', 42, false]], $this->tulisan('status'));

        $this->pegawai()->post('manager/tiket/42/jabatan', ['jabatan' => '99']);
        $this->assertArrayHasKey('jabatan', session('errors'));
        $this->pegawai()->post('manager/tiket/42/jabatan', ['jabatan' => '1']);
        $this->assertSame('Jabatan tidak berubah.', session('info'));
        $this->pegawai()->post('manager/tiket/42/jabatan', ['jabatan' => '3']);
        $this->assertSame([['jabatan', 42, 3]], $this->tulisan('jabatan'));

        $this->pegawai()->post('manager/tiket/42/nota', ['nota' => '']);
        $this->assertArrayHasKey('nota', session('errors'));
        $this->pegawai()->post('manager/tiket/42/nota', ['nota' => str_repeat('n', 501)]);
        $this->assertArrayHasKey('nota', session('errors'));
        $this->pegawai()->post('manager/tiket/42/nota', ['nota' => 'Semak dengan kewangan']);
        $this->assertSame([['nota', 42, 'Semak dengan kewangan']], $this->tulisan('nota'));
    }

    public function testLampiranTidakWujud(): void
    {
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->pegawai()->get('manager/tiket/42/lampiran/3');
    }
}
