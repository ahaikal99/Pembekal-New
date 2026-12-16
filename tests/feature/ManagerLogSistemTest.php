<?php

use App\Models\LogSistemModel;
use App\Models\MenuPegawaiModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Menu Log Sistem portal pegawai (tanpa pangkalan data).
 *
 * @internal
 */
final class ManagerLogSistemTest extends CIUnitTestCase
{
    private array $pg = ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockSession();
        session()->set('pegawai', $this->pg);
        Factories::injectMock('models', MenuPegawaiModel::class, new class () extends MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return [1, 16, 17];
            }
        });
    }

    public function testButiranSembunyikanMedanSensitif(): void
    {
        $b = LogSistemModel::butiran('{"ci_csrf_token":"abc","area":"user","current_password":"lama123","password":"Baharu@1","retype_password":"","data":{"api_token":"x","nama":"SITI"}}');

        $this->assertSame('senarai', $b['jenis']);
        $this->assertSame('user', $b['data']['area']);
        $this->assertSame(LogSistemModel::DISEMBUNYIKAN, $b['data']['ci_csrf_token']);
        $this->assertSame(LogSistemModel::DISEMBUNYIKAN, $b['data']['current_password']);
        $this->assertSame(LogSistemModel::DISEMBUNYIKAN, $b['data']['password']);
        $this->assertSame('', $b['data']['retype_password']);
        $this->assertStringNotContainsString('"x"', $b['data']['data']);
        $this->assertStringContainsString('SITI', $b['data']['data']);

        $ringkas = LogSistemModel::ringkasan('{"password":"Baharu@1","email":"s@x.my"}');
        $this->assertStringNotContainsString('Baharu@1', $ringkas);
        $this->assertStringContainsString('email: s@x.my', $ringkas);
    }

    public function testButiranJson(): void
    {
        $json = LogSistemModel::butiranJson('{"txtnama":"WONG <b>","password":"Rahsia@99","bil":10,"aktif":true,"x":null}');
        $this->assertNotNull($json);
        $data = json_decode($json, true);
        $this->assertSame('WONG <b>', $data['txtnama']);
        $this->assertSame(LogSistemModel::DISEMBUNYIKAN, $data['password']);
        $this->assertSame(10, $data['bil']);
        $this->assertStringContainsString("\n    \"txtnama\"", $json);   // pretty-print
        $this->assertNull(LogSistemModel::butiranJson('bukan json'));
        $this->assertNull(LogSistemModel::butiranJson(null));

        $html = LogSistemModel::serlahJson($json);
        $this->assertStringContainsString('WONG &lt;b&gt;', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('<span class="text-sky-300">&quot;txtnama&quot;</span>:', $html);
        $this->assertStringContainsString('<span class="text-amber-300">10</span>', $html);
        $this->assertStringContainsString('<span class="text-violet-300">true</span>', $html);
        $this->assertSame($json, html_entity_decode(strip_tags($html), ENT_QUOTES));   // kandungan tidak berubah
    }

    public function testButiranKosongDanTeks(): void
    {
        $this->assertSame('kosong', LogSistemModel::butiran(null)['jenis']);
        $this->assertSame('kosong', LogSistemModel::butiran('null')['jenis']);
        $this->assertSame(['jenis' => 'teks', 'data' => 'bukan json'], LogSistemModel::butiran('bukan json'));
        $this->assertSame('', LogSistemModel::ringkasan(''));
    }

    public function testNormalkanTarikh(): void
    {
        $this->assertSame('2026-02-28', LogSistemModel::normalkanTarikh('2026-02-28'));
        foreach (['2026-02-30', '28/02/2026', '', 'abc', '2026-2-8'] as $tidakSah) {
            $this->assertSame('', LogSistemModel::normalkanTarikh($tidakSah), $tidakSah);
        }
    }

    public function testHalamanSenarai(): void
    {
        $html = view('manager/log_sistem/index', [
            'title' => 'Log Sistem', 'menu' => 'log-sistem', 'pegawai' => $this->pg,
            'statistik' => ['jumlah' => 13570, 'hari_ini' => 2, 'tujuh_hari' => 9, 'pengguna_hari_ini' => 1],
            'senaraiModul' => ['Log Masuk', 'Pegawai'],
            'log' => [
                ['lid' => 9, 'activity' => 'Reset Katalaluan', 'module' => 'Pegawai', 'activity_detail' => '{"password":"Rahsia@99"}', 'created_at' => '2026-12-16 10:24:05', 'fk_pegawai' => '7', 'user_id' => 7, 'first_name' => 'SITI <b>', 'email_address' => 's@x.my', 'role' => 3, 'nama_peranan' => 'Pengguna'],
                ['lid' => 8, 'activity' => 'Log masuk sistem', 'module' => 'Log Masuk', 'activity_detail' => null, 'created_at' => '2026-12-16 09:00:00', 'fk_pegawai' => '404', 'user_id' => null, 'first_name' => null, 'email_address' => null, 'role' => null, 'nama_peranan' => null],
            ],
            'jumlah' => 60, 'halaman' => 2, 'jumlahMuka' => 3, 'perHalaman' => 25,
            'tapis' => ['q' => '', 'modul' => 'Pegawai', 'jenis' => 'pemohon', 'dari' => '2026-12-01', 'hingga' => ''],
        ]);

        $this->assertStringContainsString('13,570', $html);
        $this->assertStringContainsString('SITI &lt;b&gt;', $html);
        $this->assertStringContainsString('Pemohon', $html);
        $this->assertStringContainsString('Akaun tidak ditemui', $html);
        $this->assertStringContainsString('16 Dis 2026', $html);
        $this->assertStringNotContainsString('Rahsia@99', $html);
        $this->assertStringContainsString('<option value="Pegawai" selected>', $html);
        $this->assertStringContainsString('value="2026-12-01"', $html);
        $this->assertStringContainsString('Memaparkan <strong class="font-semibold text-slate-700">26–50', $html);
        $this->assertStringContainsString('halaman=3', html_entity_decode($html));
        $this->assertStringContainsString('modul=Pegawai', html_entity_decode($html));   // tapisan dikekalkan dalam pautan halaman
        $this->assertStringContainsString('Kosongkan', $html);
        $this->assertStringContainsString(url_to('manager.logsistem.lihat', 9), $html);
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>(?:(?!<\/a>).)*Log Sistem/s', $html);   // menu aktif di sidebar
    }

    public function testHalamanButiran(): void
    {
        $log = ['lid' => 9, 'activity' => 'Reset Katalaluan', 'module' => 'Pegawai', 'activity_detail' => '{"area":"user","password":"Rahsia@99"}', 'created_at' => '2026-12-16 10:24:05',
            'fk_pegawai' => '7', 'user_id' => 7, 'first_name' => 'SITI', 'email_address' => 's@x.my', 'username' => 's@x.my', 'role' => 3, 'status' => 0, 'nama_peranan' => 'Pengguna'];
        $data = [
            'title' => 'Butiran Log', 'menu' => 'log-sistem', 'pegawai' => $this->pg, 'log' => $log, 'kembali' => url_to('manager.logsistem'),
            'butiran' => LogSistemModel::butiran($log['activity_detail']), 'json' => LogSistemModel::butiranJson($log['activity_detail']),
        ];
        $html = view('manager/log_sistem/lihat', $data + ['papar' => 'jadual']);

        $this->assertStringContainsString('#9', $html);
        $this->assertStringContainsString('16 Disember 2026, 10:24:05 am', $html);
        $this->assertStringContainsString('Disembunyikan', $html);
        $this->assertStringNotContainsString('Rahsia@99', $html);
        $this->assertStringContainsString('Tidak aktif', $html);
        $this->assertStringContainsString(url_to('manager.pengguna.lihat', 7), $html);
        $this->assertStringContainsString('q=7', html_entity_decode($html));
        $this->assertStringNotContainsString('id="json-butiran"', $html);

        // Paparan JSON (lalai)
        $html = view('manager/log_sistem/lihat', $data + ['papar' => 'json']);
        $this->assertStringContainsString('id="json-butiran"', $html);
        $this->assertStringContainsString('data-salin="#json-butiran"', $html);
        $this->assertStringContainsString('&quot;area&quot;', $html);
        $this->assertStringNotContainsString('Rahsia@99', $html);
        $this->assertStringContainsString('?papar=jadual', $html);

        // Butiran bukan JSON: tiada tab JSON
        $teks = $data;
        $teks['json'] = null;
        $teks['butiran'] = LogSistemModel::butiran('teks biasa');
        $html = view('manager/log_sistem/lihat', $teks + ['papar' => 'json']);
        $this->assertStringNotContainsString('id="json-butiran"', $html);
        $this->assertStringContainsString('teks biasa', $html);
    }
}
