<?php

use App\Models\MenuPegawaiModel;
use App\Models\NotisModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Notis Pengumuman (tanpa pangkalan data).
 *
 * @internal
 */
final class ManagerNotisTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public static array $tulis = [];
    public static array $menu  = [1, 15];

    private const NOTIS = [
        'id' => 7, 'title' => 'Tutup <b>pejabat</b>', 'summary' => 'Ringkas', 'content' => "Baris 1\nBaris 2", 'content_type' => 'MESSAGE', 'severity' => 'WARNING',
        'poster_path' => null, 'poster_alt' => null, 'action_label' => 'Baca', 'action_url' => 'https://paip.com.my/a', 'open_new_tab' => 1, 'display_type' => 'CARD',
        'status' => 'PUBLISHED', 'is_dismissible' => 1, 'priority' => 5, 'starts_at' => null, 'ends_at' => null, 'updated_at' => '2026-12-17 08:00:00',
        'nama_pegawai' => 'ALI', 'ada_poster' => false, 'lokasi' => ['WELCOME', 'PAYMENT'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        self::$tulis = [];
        self::$menu  = [1, 15];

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
                return ManagerNotisTest::$menu;
            }
        });
        $notis = self::NOTIS;
        Factories::injectMock('models', NotisModel::class, new class ($notis) extends NotisModel {
            public function __construct(private array $n) {}

            public function cari(int $id): ?array
            {
                return $id === 7 ? $this->n : null;
            }

            public function senarai(string $carian, string $lokasi, string $keadaan, int $halaman, int $perHalaman): array
            {
                return [[$this->n], 1];
            }

            public function statistik(): array
            {
                return ['jumlah' => 1, 'aktif' => 1, 'dijadual' => 0, 'tamat' => 0, 'draf' => 0, 'arkib' => 0];
            }

            public function simpan(array $data, array $lokasi, int $pegawaiId, ?int $id = null): ?int
            {
                ManagerNotisTest::$tulis[] = ['simpan', $data, $lokasi, $id];

                return $id ?? 8;
            }

            public function tukarStatus(int $id, string $status, int $pegawaiId): bool
            {
                ManagerNotisTest::$tulis[] = ['status', $id, $status];

                return true;
            }

            public function padam(int $id, int $pegawaiId): bool
            {
                ManagerNotisTest::$tulis[] = ['padam', $id];

                return true;
            }
        });
    }

    private function masuk(): static
    {
        return $this->withSession(['pegawai' => ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin']]);
    }

    private static function borang(array $ubah = []): array
    {
        return $ubah + ['tajuk' => 'Cuti umum', 'ringkasan' => '', 'kandungan' => 'Kaunter tutup', 'jenis' => 'MESSAGE', 'tahap' => 'INFO', 'bentuk' => 'BANNER', 'status' => 'PUBLISHED',
            'lokasi' => ['WELCOME'], 'keutamaan' => '0', 'mula' => '', 'tamat' => '', 'label_butang' => '', 'pautan' => '', 'boleh_tutup' => '1'];
    }

    public function testKeadaan(): void
    {
        $kini = '2026-12-17 12:00:00';
        $n    = static fn (string $s, ?string $m = null, ?string $t = null): string => NotisModel::keadaan(['status' => $s, 'starts_at' => $m, 'ends_at' => $t], $kini);
        $this->assertSame('draf', $n('DRAFT'));
        $this->assertSame('arkib', $n('ARCHIVED'));
        $this->assertSame('aktif', $n('PUBLISHED'));
        $this->assertSame('aktif', $n('PUBLISHED', $kini, $kini));
        $this->assertSame('dijadual', $n('PUBLISHED', '2026-12-17 12:00:01'));
        $this->assertSame('tamat', $n('PUBLISHED', null, '2026-12-17 11:59:59'));
    }

    public function testPautanSah(): void
    {
        foreach (['https://paip.com.my', 'http://a.my/b?c=1', '/log-masuk', '/'] as $u) {
            $this->assertTrue(NotisModel::pautanSah($u), $u);
        }
        foreach (['', 'javascript:alert(1)', '//jahat.com', '/\\jahat.com', 'data:text/html,x', 'paip.com.my', 'https://'] as $u) {
            $this->assertFalse(NotisModel::pautanSah($u), $u);
        }
    }

    public function testSenaraiDanBorangDipaparkanDenganSelamat(): void
    {
        $html = $this->masuk()->get('manager/notis')->getBody();
        $this->assertStringContainsString('Tutup &lt;b&gt;pejabat&lt;/b&gt;', $html);
        $this->assertStringContainsString('Arkibkan notis ini?', $html);

        $html = $this->masuk()->get('manager/notis/7')->getBody();
        $this->assertStringContainsString('name="lokasi[]" value="WELCOME" checked', $html);
        $this->assertStringContainsString('enctype="multipart/form-data"', $html);
    }

    public function testTanpaAksesMenuDisekat(): void
    {
        self::$menu = [1];
        $this->masuk()->post('manager/notis', self::borang())->assertRedirectTo(url_to('manager.dashboard'));
        $this->masuk()->post('manager/notis/7/padam')->assertRedirectTo(url_to('manager.dashboard'));
        $this->assertSame([], self::$tulis);
    }

    public function testCiptaNotis(): void
    {
        $this->masuk()->post('manager/notis', self::borang(['mula' => '2026-12-20T08:00', 'tamat' => '2026-12-21T17:30']))->assertRedirectTo(url_to('manager.notis'));
        [, $data, $lokasi, $id] = self::$tulis[0];
        $this->assertNull($id);
        $this->assertSame(['WELCOME'], $lokasi);
        $this->assertSame('2026-12-20 08:00:00', $data['starts_at']);
        $this->assertSame('2026-12-21 17:30:00', $data['ends_at']);
        $this->assertSame(0, $data['open_new_tab']);
        $this->assertSame(1, $data['is_dismissible']);
    }

    public function testRalatPengesahan(): void
    {
        foreach ([
            'tajuk'        => ['tajuk' => ' '],
            'lokasi'       => ['lokasi' => ['ENTAH']],
            'tahap'        => ['tahap' => 'X'],
            'pautan'       => ['label_butang' => 'Baca', 'pautan' => 'javascript:alert(1)'],
            'label_butang' => ['pautan' => 'https://paip.com.my'],
            'keutamaan'    => ['keutamaan' => '1000'],
            'mula'         => ['mula' => '2026-02-31T08:00'],
            'tamat'        => ['mula' => '2026-12-20T08:00', 'tamat' => '2026-12-20T08:00'],
            'poster'       => ['jenis' => 'POSTER'],
        ] as $medan => $ubah) {
            $this->masuk()->post('manager/notis', self::borang($ubah))->assertRedirectTo(url_to('manager.notis.baru'));
            $this->assertArrayHasKey($medan, session('errors'), $medan);
        }
        $this->assertSame([], self::$tulis);
    }

    public function testKemasKiniMengekalkanNilaiSistemLama(): void
    {
        $this->masuk()->post('manager/notis/7', self::borang(['lokasi' => ['PUBLIC_DASHBOARD']]));
        [, $data, $lokasi, $id] = self::$tulis[0];
        $this->assertSame(7, $id);
        $this->assertSame('CARD', $data['display_type']);
        $this->assertSame(['PUBLIC_DASHBOARD', 'PAYMENT'], $lokasi);
    }

    public function testStatusDanPadam(): void
    {
        $this->masuk()->post('manager/notis/7/status', ['status' => 'X']);
        $this->assertSame([], self::$tulis);
        $this->masuk()->post('manager/notis/7/status', ['status' => 'ARCHIVED']);
        $this->masuk()->post('manager/notis/7/padam');
        $this->assertSame([['status', 7, 'ARCHIVED'], ['padam', 7]], self::$tulis);
    }

    public function testPaparanNotis(): void
    {
        $this->assertStringNotContainsString('<section', view('partials/notis', ['notis' => [], 'kelas' => ''], ['saveData' => false]));

        $html = view('partials/notis', ['notis' => [self::NOTIS, ['id' => 9, 'display_type' => 'MODAL', 'is_dismissible' => 0, 'action_url' => 'javascript:alert(1)'] + self::NOTIS], 'kelas' => 'mt-6'], ['saveData' => false]);
        $this->assertStringContainsString('data-notis="7-', $html);
        $this->assertStringContainsString('data-notis-popup="9-', $html);
        $this->assertStringContainsString('data-notis-sentiasa', $html);
        $this->assertStringContainsString('&lt;b&gt;pejabat', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }
}
