<?php

use App\Models\MenuPegawaiModel;
use App\Models\SemakanDataModel;
use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use Config\Database;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Menu Semakan Data (26), tanpa pangkalan data.
 *
 * @internal
 */
final class ManagerSemakanDataTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testLatarBelakangIkutVidAtauRoc(): void
    {
        $db = Database::connect();
        $t  = $db->prefixTable('maklumat_latar_belakang');
        $db->query("DROP TABLE IF EXISTS {$t}");
        $db->query("CREATE TABLE {$t} (" . implode(', ', array_map(static fn (string $l): string => '"' . $l . '" TEXT', SemakanDataModel::LAJUR_SEMAK)) . ')');
        foreach ([['1', 'R1'], ['2', 'R1'], ['3', 'R3'], ['4', ''], ['5', '']] as [$vid, $roc]) {
            $db->table('maklumat_latar_belakang')->insert(['vid' => $vid, 'NoROC' => $roc]);
        }
        $vid = static fn (string $v, ?string $roc): array => array_column((new SemakanDataModel())->latarBelakang(['vid' => $v, 'NoROC' => $roc]), 'vid');
        $this->assertSame(['2', '1'], $vid('1', 'R1 '));
        $this->assertSame(['3', '2', '1'], $vid('3', 'R1'));   // ROC master berbeza: vid sendiri tetap dipaparkan
        $this->assertSame(['4'], $vid('4', null));                // ROC kosong tidak dipadankan sesama sendiri
        $db->query("DROP TABLE {$t}");
    }

    public function testTetapkanPenggunaBarisDitandaSahaja(): void
    {
        $filters                    = config(\Config\Filters::class);
        $filters->globals['before'] = array_filter($filters->globals['before'], static fn ($f) => $f !== 'csrf');
        Factories::injectMock('config', \Config\Filters::class, $filters);
        Factories::injectMock('models', UserModel::class, new class () extends UserModel {
            public function __construct() {}

            public function find($id = null)
            {
                return ['id' => 1, 'status' => 1, 'role' => 1];
            }

            public function adaLajurMasaTukar(): bool
            {
                return false;
            }
        });
        Factories::injectMock('models', TetapanSistemModel::class, new class () extends TetapanSistemModel {
            public function __construct() {}

            public function sesiSah(string $jenis, ?int $versi): bool
            {
                return true;
            }

            public function adaSyaratKataLaluan(string $jenis): bool
            {
                return false;
            }
        });
        $this->injectMenu();

        $db    = Database::connect();
        $lajur = implode(', ', array_map(static fn (string $l): string => '"' . $l . '" TEXT', [...SemakanDataModel::LAJUR_SEMAK, 'isUpdate_loid']));
        $buang = static function () use ($db): void {
            foreach (['master_pembekal', 'maklumat_latar_belakang', 'users', 'bilyuran', 'status_permohonan'] as $t) {
                $db->query('DROP TABLE IF EXISTS ' . $db->prefixTable($t));
            }
        };
        $buang();
        $db->query('CREATE TABLE ' . $db->prefixTable('master_pembekal') . " (id INTEGER, {$lajur})");
        $db->query('CREATE TABLE ' . $db->prefixTable('maklumat_latar_belakang') . " ({$lajur})");
        $db->query('CREATE TABLE ' . $db->prefixTable('users') . ' (id INTEGER, first_name TEXT, email_address TEXT, role INTEGER, status INTEGER)');
        $db->query('CREATE TABLE ' . $db->prefixTable('bilyuran') . ' (bid INTEGER, vid INTEGER, loid INTEGER)');
        foreach ([[1, 1, 10], [2, 2, 10], [3, 2, 10], [4, 9, 10]] as [$bid, $vid, $l]) {
            $db->table('bilyuran')->insert(['bid' => $bid, 'vid' => $vid, 'loid' => $l]);
        }
        $bil = static fn (): array => array_map('intval', array_column($db->table('bilyuran')->orderBy('bid')->get()->getResultArray(), 'loid'));
        $db->table('master_pembekal')->insert(['id' => 3, 'vid' => '1', 'loid' => '10', 'NoROC' => 'R1']);
        foreach ([['1', 'R1'], ['2', 'R1'], ['9', 'LAIN']] as [$vid, $roc]) {
            $db->table('maklumat_latar_belakang')->insert(['vid' => $vid, 'loid' => '10', 'NoROC' => $roc]);
        }
        foreach ([[20, 3, 1], [21, 3, 0], [22, 5, 1]] as [$id, $role, $status]) {
            $db->table('users')->insert(['id' => $id, 'first_name' => 'U' . $id, 'email_address' => 'u@x.my', 'role' => $role, 'status' => $status]);
        }
        $loid  = static fn (): array => [array_column($db->table('master_pembekal')->get()->getResultArray(), 'loid'), array_column($db->table('maklumat_latar_belakang')->orderBy('vid')->get()->getResultArray(), 'loid')];
        $hantar = fn (array $d) => $this->withSession(['pegawai' => ['id' => 1, 'role' => 1]])->post('manager/semakan-data/3/pengguna', $d);

        try {
            foreach ([['loid' => '20'], ['master' => '1'], ['master' => '1', 'loid' => '21'], ['master' => '1', 'loid' => '22'], ['latar' => ['9'], 'loid' => '20']] as $d) {
                $hantar($d)->assertSessionHas('error');   // tiada baris / tidak aktif / pegawai / baris syarikat lain
            }
            $this->assertSame([['10'], ['10', '10', '10']], $loid());

            $this->assertSame([10, 10, 10, 10], $bil());

            $hantar(['latar' => ['2', '9'], 'loid' => '20'])->assertSessionHas('success', '1 rekod dan 2 bil yuran ditetapkan kepada U20 (ID 20).');
            $this->assertSame([10, 20, 20, 10], $bil());
            $this->assertSame([['10'], ['10', '20', '10']], $loid());
            $this->assertSame('1', (string) $db->table('maklumat_latar_belakang')->where('vid', '2')->get()->getRow()->isUpdate_loid);

            $hantar(['master' => '1', 'loid' => '20'])->assertSessionHas('success');
            $this->assertSame([10, 20, 20, 10], $bil());   // master sahaja: bil tidak ditukar
            $hantar(['master' => '1', 'latar' => ['1', '2'], 'loid' => '20'])->assertSessionHas('success');
            $this->assertSame([['20'], ['20', '20', '10']], $loid());
            $this->assertSame([20, 20, 20, 10], $bil());
            $hantar(['master' => '1', 'latar' => ['1'], 'loid' => '20'])->assertSessionHas('warning');

            // Baris sudah betul tetapi bil masih pada pemilik lama
            $db->table('bilyuran')->where('bid', 1)->update(['loid' => 10]);
            $hantar(['latar' => ['1'], 'loid' => '20'])->assertSessionHas('success');
            $this->assertSame([20, 20, 20, 10], $bil());

            // Set semula status: StatusSyarikat & Lock ikut jadual status_permohonan
            $db->query('CREATE TABLE ' . $db->prefixTable('status_permohonan') . ' (status TEXT, description TEXT, condition_status INTEGER, condition_syarikat INTEGER, condition_lock INTEGER)');
            foreach ([['Aktif', 'Semua', 6, 1, 1], ['Dibuka', 'Baru', 4, 0, 0], ['Dihantar', 'Aktif', 13, 1, 1]] as [$n, $ket, $k, $ss, $l]) {
                $db->table('status_permohonan')->insert(['status' => $n, 'description' => $ket, 'condition_status' => $k, 'condition_syarikat' => $ss, 'condition_lock' => $l]);
            }
            $status = fn (array $d) => $this->withSession(['pegawai' => ['id' => 1, 'role' => 1]])->post('manager/semakan-data/3/status', $d);
            $baca   = static fn (string $t, string $v): array => $db->table($t)->select('status, StatusSyarikat, Lock')->where('vid', $v)->get()->getRowArray();
            foreach ([['status' => '6'], ['master' => '1'], ['master' => '1', 'status' => '-1'], ['master' => '1', 'status' => '50'], ['latar' => ['9'], 'status' => '6']] as $d) {
                $status($d)->assertSessionHas('error');
            }
            $this->assertNull($baca('master_pembekal', '1')['status']);
            $status(['master' => '1', 'latar' => ['2'], 'status' => '6'])->assertSessionHas('success', '2 rekod ditukar kepada status 6 (Aktif).');
            $this->assertEquals(['status' => 6, 'StatusSyarikat' => 1, 'Lock' => '1'], $baca('master_pembekal', '1'));
            $this->assertEquals(['status' => 6, 'StatusSyarikat' => 1, 'Lock' => '1'], $baca('maklumat_latar_belakang', '2'));
            $this->assertNull($baca('maklumat_latar_belakang', '1')['status']);                 // tidak ditanda
            $status(['master' => '1', 'status' => '6'])->assertSessionHas('warning');
            $status(['master' => '1', 'status' => '4'])->assertSessionHas('success');
            $this->assertEquals(['status' => 4, 'StatusSyarikat' => 0, 'Lock' => '0'], $baca('master_pembekal', '1'));

            $status(['master' => '1', 'status' => '13'])->assertSessionHas('success', '1 rekod ditukar kepada status 13 (Dihantar · Aktif).');
            $this->assertEquals(['status' => 13, 'StatusSyarikat' => 1, 'Lock' => '1'], $baca('master_pembekal', '1'));

            // Tamat tempoh: 99 / 0 / Lock 1 / semalam, bagi baris yang ditanda sahaja
            $semalam = date('Y-m-d', strtotime('-1 day'));
            $tamat   = fn (array $d) => $this->withSession(['pegawai' => ['id' => 1, 'role' => 1]])->post('manager/semakan-data/3/tamat-tempoh', $d);
            $tarikh  = static fn (string $t, string $v): ?string => $db->table($t)->where('vid', $v)->get()->getRow()->TarikhTamat;
            $tamat([])->assertSessionHas('error');
            $tamat(['latar' => ['9']])->assertSessionHas('error');
            $tamat(['master' => '1', 'latar' => ['2']])->assertSessionHas('success', '2 rekod ditamatkan tempoh (tarikh tamat ' . date('d/m/Y', strtotime($semalam)) . ').');
            foreach ([['master_pembekal', '1'], ['maklumat_latar_belakang', '2']] as [$t, $v]) {
                $this->assertEquals(['status' => 99, 'StatusSyarikat' => 0, 'Lock' => '1'], $baca($t, $v));
                $this->assertSame($semalam, $tarikh($t, $v));
            }
            $this->assertNull($baca('maklumat_latar_belakang', '1')['status']);
            $this->assertNull($tarikh('maklumat_latar_belakang', '1'));
            $db->table('master_pembekal')->where('vid', '1')->update(['TarikhTamat' => '2020-01-31']);
            $tamat(['master' => '1'])->assertSessionHas('warning');
            $this->assertSame('2020-01-31', $tarikh('master_pembekal', '1'));   // tarikh asal kekal

            $cari = $this->withSession(['pegawai' => ['id' => 1, 'role' => 1]])->get('manager/semakan-data/pengguna?q=U2');
            $this->assertSame([['id' => 20, 'nama' => 'U20', 'emel' => 'u@x.my']], json_decode((string) $cari->getJSON(), true));
        } finally {
            $buang();
        }
    }

    private function injectMenu(): void
    {
        Factories::injectMock('models', MenuPegawaiModel::class, new class () extends MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return [1, 26];
            }
        });
    }

    public function testSenaraiMaster(): void
    {
        helper('borang');
        $this->mockSession();
        session()->set('pegawai', ['id' => 9, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@x.my', 'role' => 1, 'peranan' => 'Super Admin']);
        $this->injectMenu();
        $html = view('manager/semakan_data', [
            'title' => 'Semakan Data', 'menu' => 'semakan-data', 'pegawai' => session('pegawai'), 'carian' => 'x', 'jumlah' => 60, 'halaman' => 2, 'jumlahMuka' => 3, 'perHalaman' => 25, 'pilihanStatus' => [13 => ['label' => 'Telah Dihantar · Aktif']],
            'senarai' => [['id' => 1, 'vid' => '1', 'NamaSyarikat' => '<b>X</b>', 'NoROC' => 'R1', 'NoROCBaru' => null, 'NoRujukan' => 'B-1', 'NoSijil' => null,
                'TarikhMula' => '0000-00-00', 'TarikhTamat' => '2028-01-31', 'status' => 13, 'StatusSyarikat' => 0]],
        ]);
        $this->assertStringContainsString('&lt;b&gt;X&lt;/b&gt;', $html);
        $this->assertStringContainsString('31/01/2028', $html);
        $this->assertStringContainsString('Telah Dihantar · Aktif', $html);
        $this->assertStringNotContainsString('0000-00-00', $html);
        $this->assertStringContainsString('halaman=3', html_entity_decode($html));
        $this->assertStringContainsString('href="' . url_to('manager.semakandata.semak', 1) . '"', $html);
        $rekod = ['id' => '3', 'vid' => '7', 'NamaSyarikat' => '<b>X</b>', 'NoSijil' => null] + array_fill_keys(SemakanDataModel::LAJUR_SEMAK, '');
        $semak = view('manager/semakan_data_semak', ['title' => 'Semakan', 'menu' => 'semakan-data', 'pegawai' => session('pegawai'), 'rekod' => $rekod,
            'pilihanStatus' => [99 => ['label' => 'Tamat', 'StatusSyarikat' => 0, 'Lock' => '1']],
            'latar' => [['vid' => '9', 'NamaSyarikat' => 'LAMA'] + $rekod, $rekod]]);
        $baris = ['0-0' => $rekod, '1-0' => ['vid' => '9', 'NamaSyarikat' => 'LAMA'] + $rekod, '1-1' => $rekod];
        foreach ($baris as $k => $data) {   // setiap baris membuka JSON baris itu sahaja
            $this->assertStringContainsString('data-buka-dialog="dialog-json-' . $k . '"', $semak);
            $this->assertSame(1, preg_match('#<pre id="json-' . $k . '".*?</pre>#s', $semak, $m));
            $this->assertStringNotContainsString('<b>', $m[0]);
            $this->assertSame($data, json_decode(html_entity_decode(strip_tags($m[0]), ENT_QUOTES | ENT_HTML5), true));
        }
        $this->assertSame(3, substr_count($semak, 'type="checkbox" form="borang-user"'));
        foreach (['Tamat Tempoh<span', 'semakan-data/3/tamat-tempoh', 'Set Semula Status', '99 – Tamat (StatusSyarikat 0, Lock 1)', 'Tetapkan Semula User', 'A. Master Pembekal', 'B. Maklumat Latar Belakang', '2 rekod', 'LAMA', 'NULL', ...SemakanDataModel::LAJUR_SEMAK] as $teks) {
            $this->assertStringContainsString($teks, $semak);
        }
        $this->assertStringContainsString('&lt;b&gt;X&lt;/b&gt;</h1>', $semak);
        $this->assertStringContainsString('>Data</p>', $html);   // seksyen sidebar
    }
}
