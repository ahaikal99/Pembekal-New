<?php

use App\Filters\LogAktiviti;
use App\Libraries\LogSistem;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * Setiap tindakan (POST) & cetakan/dokumen mesti mempunyai label Log Sistem.
 *
 * @internal
 */
final class LogAktivitiTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private function sediakanJadual(): void
    {
        $db = Database::connect();
        $t  = $db->prefixTable('log_sistem');
        $db->query("DROP TABLE IF EXISTS {$t}");
        $db->query("CREATE TABLE {$t} (lid INTEGER PRIMARY KEY, activity TEXT, module TEXT, activity_detail TEXT, fk_pegawai TEXT)");
        (new ReflectionProperty(LogSistem::class, 'lajur'))->setValue(null, null);
    }

    protected function tearDown(): void
    {
        $db = Database::connect();
        $db->query('DROP TABLE IF EXISTS ' . $db->prefixTable('log_sistem'));
        (new ReflectionProperty(LogSistem::class, 'lajur'))->setValue(null, null);
        parent::tearDown();
    }

    private function log(): array
    {
        return Database::connect()->table('log_sistem')->orderBy('lid')->get()->getResultArray();
    }

    public function testPermintaanHttpDirekodSekaliSahaja(): void
    {
        $this->sediakanJadual();
        $user = $this->createMock(UserModel::class);
        $user->method('cariPemohonIkutEmel')->willReturnCallback(static fn (string $e): ?array => $e === 'ali@x.my'
            ? ['id' => 5, 'first_name' => 'ALI', 'email_address' => $e, 'status' => UserModel::STATUS_AKTIF, 'role' => UserModel::ROLE_PEMOHON, 'password' => password_hash('Rahsia@1', PASSWORD_BCRYPT)] : null);
        Factories::injectMock('models', UserModel::class, $user);

        $penapis = config('Filters');
        $penapis->globals['before'] = array_values(array_diff($penapis->globals['before'], ['csrf'])); // CSRF diuji oleh rangka kerja

        $this->post('log-masuk', ['email' => '', 'password' => 'JanganSimpan1']);          // pengesahan gagal: penapis automatik
        $this->post('log-masuk', ['email' => 'tiada@x.my', 'password' => 'JanganSimpan2']); // log eksplisit
        $this->post('log-masuk', ['email' => 'ali@x.my', 'password' => 'Rahsia@1']);
        $this->withSession(['pegawai' => ['id' => 8]])->post('manager/log-keluar');
        $this->withSession([])->get('log-masuk');                                              // membuka halaman: tidak direkod

        $log = $this->log();
        $this->assertSame([
            ['Log masuk sistem (Gagal)', '0'], ['Log masuk sistem (Gagal)', '0'], ['Log masuk sistem', '5'], ['Log keluar sistem', '8'],
        ], array_map(static fn (array $r): array => [$r['activity'], $r['fk_pegawai']], $log));
        $semua = (string) json_encode($log);
        foreach (['JanganSimpan1', 'JanganSimpan2', 'Rahsia@1'] as $rahsia) {
            $this->assertStringNotContainsString($rahsia, $semua);
        }
    }

    public function testCarianLangsungSatuRekod(): void
    {
        $this->sediakanJadual();
        $this->mockSession();
        $catat = self::getPrivateMethodInvoker(new LogAktiviti(), 'catatCarian');
        foreach ([['q' => ''], ['q' => 'air'], ['q' => 'air jernih'], ['q' => 'air jernih', 'halaman' => '2']] as $d) {
            $catat($d, 8);
        }
        $log = $this->log();
        $this->assertCount(1, $log);
        $this->assertStringContainsString('air jernih', $log[0]['activity_detail']);
    }

    public function testSemuaLaluanPostMempunyaiLabel(): void
    {
        preg_match_all("/routes->(get|post)\\([^\\n]*'as' => '([^']+)'/", (string) file_get_contents(APPPATH . 'Config/Routes.php'), $m, PREG_SET_ORDER);
        $laluan = ['get' => [], 'post' => []];
        foreach ($m as [, $kaedah, $nama]) {
            $laluan[$kaedah][] = $nama;
        }
        $this->assertGreaterThan(50, count($laluan['post']));
        $this->assertSame([], array_values(array_diff($laluan['post'], array_keys(LogAktiviti::AKTIVITI))), 'Tambah label dalam LogAktiviti::AKTIVITI');
        $this->assertSame([], array_values(array_diff(array_keys(LogAktiviti::AKTIVITI), $laluan['post'])), 'Laluan tidak lagi wujud');
        $this->assertSame([], array_values(array_diff(array_keys(LogAktiviti::GET), $laluan['get'])), 'Laluan tidak lagi wujud');

        $perlu = array_filter($laluan['get'], static fn (string $n): bool => preg_match('/cetak|eksport|dokumen|lampiran/', $n) === 1 );
        $this->assertSame([], array_values(array_diff($perlu, array_keys(LogAktiviti::GET))), 'Tambah label dalam LogAktiviti::GET');
    }

    public function testKataLaluanDanTokenTidakDisimpan(): void
    {
        $b = LogAktiviti::bersih([csrf_token() => 'x', 'password' => 'a', 'kata_laluan_semasa' => 'b', 'dalam' => ['smtp_password' => 'c', 'ok' => '1'], 'nama' => str_repeat('A', 500)]);
        $this->assertSame(['dalam', 'nama'], array_keys($b));
        $this->assertSame(['ok' => '1'], $b['dalam']);
        $this->assertSame(200, mb_strlen($b['nama']));
    }

    public function testHasilGagalJelasTanpaLajurResult(): void
    {
        $r = LogSistem::baris(['activity', 'module', 'activity_detail', 'fk_pegawai'], 'Log masuk', 'Log Masuk', ['a' => 1], 7, 'failed', '10.0.0.1');
        $this->assertSame(['activity' => 'Log masuk (Gagal)', 'module' => 'Log Masuk', 'activity_detail' => '{"a":1,"ip":"10.0.0.1"}', 'fk_pegawai' => '7'], $r);

        $r = LogSistem::baris(['activity', 'module', 'activity_detail', 'user_id', 'result', 'ip_address'], 'Log masuk', 'Log Masuk', ['a' => 1], 7, 'failed', '10.0.0.1');
        $this->assertSame(['Log masuk', 'failed', '10.0.0.1', '{"a":1}'], [$r['activity'], $r['result'], $r['ip_address'], $r['activity_detail']]);
    }
}
