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

    public function testHanyaPermohonanDiluluskanTanpaSijilPerluBayar(): void
    {
        $asas = ['status' => '5', 'StatusSyarikat' => '0', 'NoSijil' => null];
        $this->assertTrue(BayaranModel::perluBayar($asas));
        $this->assertFalse(BayaranModel::perluBayar(['status' => '3'] + $asas));
        $this->assertFalse(BayaranModel::perluBayar(['NoSijil' => '2020-0001-A'] + $asas), 'Syarikat tamat tempoh perlu pembaharuan');
    }
}
