<?php

use App\Models\BayaranModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * Bayaran & pengaktifan pada SQLite dalam memori (jadual minimum).
 *
 * @internal
 */
final class BayaranModelTest extends CIUnitTestCase
{
    private const JADUAL = ['maklumat_latar_belakang', 'master_pembekal'];

    private BaseConnection $sqlite;
    private BayaranModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sqlite = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true] + config('Database')->tests, false);
        foreach (self::JADUAL as $j) {
            $this->sqlite->query("CREATE TABLE {$j} (id INTEGER PRIMARY KEY, vid TEXT, Kategori INTEGER, NoSijil TEXT, Jawatan TEXT, status INTEGER, StatusSyarikat INTEGER, \"Lock\" TEXT, TarikhDidaftarkan TEXT, TarikhMula TEXT, TarikhTamat TEXT, TarikhLuputSahlaku TEXT)");
        }
        $this->sqlite->query('CREATE TABLE bilyuran (bid INTEGER PRIMARY KEY, loid INTEGER, vid INTEGER, NoRujukan TEXT, NamaSyarikat TEXT, NoROC TEXT, Email TEXT, Nama TEXT, Jenis INTEGER, Tahun TEXT, Tempoh TEXT, Caj REAL, status TEXT, Tarikh TEXT, TarikhMasa TEXT, fpxTime TEXT, NoResit TEXT, TransaksiID TEXT, Mula TEXT, Tamat TEXT)');
        $this->sqlite->query('CREATE TABLE hantar_permohonan (id INTEGER PRIMARY KEY, vid TEXT, loid TEXT, nama_penuh TEXT, jawatan TEXT, jenis TEXT, ulasan TEXT, status INTEGER, tarikhmasa TEXT)');
        $this->sqlite->query('CREATE TABLE maklumat_semak (vsid INTEGER PRIMARY KEY, vid TEXT, SijilSSM TEXT, SijilSSM_Kaunter TEXT, SijilSSM_Penyemak INTEGER, KaunterCheck INTEGER)');
        $this->sqlite->query('CREATE TABLE sijil_running (srid INTEGER PRIMARY KEY, year TEXT, no TEXT)');
        $this->sqlite->query('CREATE TABLE drop_kategori (dkid INTEGER, Kod TEXT)');
        $this->sqlite->table('drop_kategori')->insert(['dkid' => 1, 'Kod' => 'A']);
        $this->sqlite->table('sijil_running')->insert(['year' => date('Y'), 'no' => '284']);
        $this->sqlite->table('master_pembekal')->insert(['vid' => '1', 'NoSijil' => date('Y') . '-0265-C', 'status' => 6, 'StatusSyarikat' => 1]);
        $this->permohonan(10, 5);
        $this->model = new BayaranModel($this->sqlite);
    }

    private function permohonan(int $vid, int $status, ?string $sijil = null): void
    {
        foreach (self::JADUAL as $j) {
            $this->sqlite->table($j)->insert(['vid' => (string) $vid, 'Kategori' => 1, 'NoSijil' => $sijil, 'status' => $status, 'StatusSyarikat' => 0, 'Lock' => '1']);
        }
    }

    private function bil(int $vid): int
    {
        return $this->model->sediakanBil(['loid' => 5, 'vid' => $vid, 'NoRujukan' => 'B-1', 'NamaSyarikat' => 'S', 'NoROC' => '1', 'Email' => 'a@b.my', 'NamaPegawai' => 'ALI'], 50.0);
    }

    public function testBayaranBerjayaMengaktifkanPendaftaranSekaliSahaja(): void
    {
        $bid = $this->bil(10);
        $this->model->tandaGagal($bid);
        $this->assertSame($bid, $this->bil(10), 'Bil gagal digunakan semula');

        $sijil = date('Y') . '-0285-A';
        $this->assertSame($sijil, $this->model->sahkanBayaran($bid, 10, 'SIM0000001'));
        $this->assertSame($sijil, $this->model->sahkanBayaran($bid, 10, 'LAIN'), 'Ulangan tidak menjana sijil baharu');
        $this->model->tandaGagal($bid);

        foreach (self::JADUAL as $j) {
            $r = $this->sqlite->table($j)->where('vid', '10')->get()->getRowArray();
            $this->assertSame([6, 1, '1', $sijil, date('Y-m-d', strtotime('+3 years'))], [(int) $r['status'], (int) $r['StatusSyarikat'], $r['Lock'], $r['NoSijil'], $r['TarikhTamat']], $j);
        }
        $b = $this->model->bil($bid, 5);
        $this->assertSame(['00', 'SIM0000001'], [$b['status'], $b['NoResit']]);
        // Tempoh sah disimpan dalam kedua-dua jadual syarikat dan dalam bil
        $mula  = date('Y-m-d');
        $tamat = date('Y-m-d', strtotime('+3 years'));
        foreach (self::JADUAL as $j) {
            $r = $this->sqlite->table($j)->where('vid', '10')->get()->getRowArray();
            $this->assertSame([$mula, $mula, $tamat, $tamat], [$r['TarikhDidaftarkan'], $r['TarikhMula'], $r['TarikhTamat'], $r['TarikhLuputSahlaku']], $j);
        }
        $this->assertSame([$mula, $tamat, 10, 5, 'B-1', 1, '3', date('Y'), 50.0, 'SIM0000001'], [$b['Mula'], $b['Tamat'], (int) $b['vid'], (int) $b['loid'], $b['NoRujukan'], (int) $b['Jenis'], $b['Tempoh'], $b['Tahun'], (float) $b['Caj'], $b['TransaksiID']]);
        $this->assertStringStartsWith($mula, $b['TarikhMasa']);
        $this->assertSame(1, $this->sqlite->table('bilyuran')->countAllResults());
        // Rekod urusan: sekali sahaja walaupun pengesahan berulang
        $rekod = $this->sqlite->table('hantar_permohonan')->get()->getResultArray();
        $this->assertCount(1, $rekod);
        $this->assertSame(['10', 'BAYARAN', 'ALI', 6, $b['TarikhMasa']], [$rekod[0]['vid'], $rekod[0]['jenis'], $rekod[0]['nama_penuh'], (int) $rekod[0]['status'], $rekod[0]['tarikhmasa']]);
        $this->assertSame("No. resit SIM0000001 (bil {$bid}), RM 50.00", $rekod[0]['ulasan']);
        $this->assertSame([10 => $bid], $this->model->resitTerkini([10, 11], 5));
        $this->assertSame([], $this->model->resitTerkini([10], 6));
        $this->assertNull($this->model->bil($bid, 6), 'Bil pengguna lain tidak boleh dibaca');
    }

    public function testNoSijilIkutSijilRunning(): void
    {
        $tahun = date('Y');
        $larian = fn (): string => (string) $this->sqlite->table('sijil_running')->where('year', $tahun)->get()->getRow()->no;

        $this->assertSame($tahun . '-0285-A', $this->model->sahkanBayaran($this->bil(10), 10, 'R1'));
        $this->assertSame('285', $larian());

        // 286 telah digunakan (format lama tanpa sifar): dilangkau
        $this->sqlite->table('master_pembekal')->insert(['vid' => '2', 'NoSijil' => $tahun . '-286-C', 'status' => 6, 'StatusSyarikat' => 1]);
        $this->permohonan(11, 5);
        $this->assertSame($tahun . '-0287-A', $this->model->sahkanBayaran($this->bil(11), 11, 'R2'));

        // Tahun baharu: tiada baris sijil_running
        $this->sqlite->table('sijil_running')->truncate();
        $this->permohonan(12, 5);
        $this->assertSame($tahun . '-0001-A', $this->model->sahkanBayaran($this->bil(12), 12, 'R3'));
        $this->assertSame('1', $larian());
    }

    public function testTidakAktifTanpaBayaran(): void
    {
        $this->bil(10);
        $this->expectException(RuntimeException::class);
        $this->model->aktifkanSemula(10);
    }

    public function testBayaranPembaharuanMembukaPermohonan(): void
    {
        $semalam = date('Y-m-d', strtotime('-1 day'));
        $this->permohonan(20, 99, '2020-0001-A');
        foreach (self::JADUAL as $j) {
            $this->sqlite->table($j)->where('vid', '20')->update(['TarikhTamat' => $semalam]);
        }
        foreach (['20', '21'] as $v) {
            $this->sqlite->table('maklumat_semak')->insert(['vid' => $v, 'SijilSSM' => '1', 'SijilSSM_Kaunter' => '1', 'SijilSSM_Penyemak' => 1, 'KaunterCheck' => 1]);
        }
        $lb = ['loid' => 5, 'vid' => 20, 'NoRujukan' => 'B-1', 'NamaSyarikat' => 'S', 'NoROC' => '1', 'Email' => 'a@b.my', 'NamaPegawai' => 'ALI', 'TarikhTamat' => $semalam];

        // Bil pembaharuan kitaran lalu tidak dikira
        $this->sqlite->table('bilyuran')->insert(['vid' => 20, 'loid' => 5, 'Jenis' => 2, 'status' => '00', 'TarikhMasa' => '2020-01-01 10:00:00']);
        $this->assertNull($this->model->bilPembaharuanDibayar($lb));

        $bid = $this->model->sediakanBil($lb, 50.0, BayaranModel::JENIS_PEMBAHARUAN);
        try {
            $this->model->bukaPembaharuanSemula($bid, 20);
            $this->fail('Belum dibayar');
        } catch (RuntimeException) {
        }
        $this->assertSame(99, (int) $this->sqlite->table('master_pembekal')->where('vid', '20')->get()->getRow()->status);

        $this->model->sahkanPembaharuan($bid, 20, 'SIM0000002');
        foreach (self::JADUAL as $j) {
            $r = $this->sqlite->table($j)->where('vid', '20')->get()->getRowArray();
            $this->assertSame([7, 0, '0', '2020-0001-A', $semalam], [(int) $r['status'], (int) $r['StatusSyarikat'], $r['Lock'], $r['NoSijil'], $r['TarikhTamat']], $j);
        }
        $semak = fn (string $v): array => array_values(array_diff_key($this->sqlite->table('maklumat_semak')->where('vid', $v)->get()->getRowArray(), ['vsid' => 0, 'vid' => 0]));
        $this->assertSame([null, null, null, null], $semak('20'));
        $this->assertNotContains(null, $semak('21'), 'Syarikat lain tidak terjejas');
        $this->assertSame($bid, (int) $this->model->bilPembaharuanDibayar($lb)['bid']);

        // Ulangan: jawapan baharu tidak dikosongkan, rekod urusan sekali sahaja
        $this->sqlite->table('maklumat_semak')->where('vid', '20')->update(['SijilSSM' => '0']);
        $this->model->sahkanPembaharuan($bid, 20, 'LAIN');
        $this->assertSame('0', $semak('20')[0]);
        $rekod = $this->sqlite->table('hantar_permohonan')->get()->getResultArray();
        $this->assertSame([['20', 'BAYARAN', 7]], array_map(static fn (array $r): array => [$r['vid'], $r['jenis'], (int) $r['status']], $rekod));
    }

    public function testSejarahMilikPenggunaTanpaBilBelumDibayar(): void
    {
        foreach ([[1, 5, '00', '2026-01-01 10:00:00', null], [2, 5, '99', null, '2026-03-01 10:00:00'], [3, 5, null, null, null], [4, 6, '00', '2026-02-01 10:00:00', null], [5, 5, '00', '2026-04-01 10:00:00', null]] as [$bid, $loid, $status, $masa, $tarikh]) {
            $this->sqlite->table('bilyuran')->insert(['bid' => $bid, 'loid' => $loid, 'vid' => 10, 'Jenis' => 1, 'status' => $status, 'TarikhMasa' => $masa, 'Tarikh' => $tarikh]);
        }
        $this->assertSame([5, 2, 1], array_map('intval', array_column($this->model->sejarah(5), 'bid')));
    }

    public function testSiapaPerluBaharui(): void
    {
        $asas = ['status' => '6', 'StatusSyarikat' => '1', 'NoSijil' => '2020-0001-A', 'TarikhTamat' => date('Y-m-d', strtotime('-1 day'))];
        $this->assertTrue(BayaranModel::perluBaharui($asas));
        $this->assertTrue(BayaranModel::perluBaharui(['status' => '5', 'StatusSyarikat' => '0'] + $asas));
        $this->assertTrue(BayaranModel::perluBaharui(['status' => '99', 'StatusSyarikat' => '0']));
        foreach ([['TarikhTamat' => date('Y-m-d')], ['TarikhTamat' => '0000-00-00'], ['NoSijil' => ''], ['StatusSyarikat' => '-2'], ['status' => '7'], ['status' => '8']] as $g) {
            $this->assertFalse(BayaranModel::perluBaharui($g + $asas), json_encode($g));
        }
        $this->assertSame([2, 1, null], [BayaranModel::jenisPerluBayar($asas), BayaranModel::jenisPerluBayar(['status' => 5]), BayaranModel::jenisPerluBayar(['status' => 7])]);
    }

    public function testHanyaPermohonanDiluluskanTanpaSijilPerluBayar(): void
    {
        $asas = ['status' => '5', 'StatusSyarikat' => '0', 'NoSijil' => null];
        $this->assertTrue(BayaranModel::perluBayar($asas));
        $this->assertFalse(BayaranModel::perluBayar(['status' => '3'] + $asas));
        $this->assertFalse(BayaranModel::perluBayar(['NoSijil' => '2020-0001-A'] + $asas), 'Syarikat tamat tempoh perlu pembaharuan');
    }
}
