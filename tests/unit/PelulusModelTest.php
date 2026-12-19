<?php

use App\Models\PelulusModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * PelulusModel pada SQLite dalam memori (jadual minimum).
 *
 * @internal
 */
final class PelulusModelTest extends CIUnitTestCase
{
    private BaseConnection $sqlite;
    private PelulusModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sqlite = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true] + config('Database')->tests, false);

        foreach ([
            'CREATE TABLE maklumat_latar_belakang (vid INTEGER PRIMARY KEY, NamaSyarikat TEXT, NoROC TEXT, NoROCBaru TEXT, NoSijil TEXT, NoRujukan TEXT, Kategori INTEGER,
                TarikhKemaskini TEXT, status INTEGER, StatusSyarikat INTEGER, "Lock" TEXT)',
            'CREATE TABLE master_pembekal (id INTEGER PRIMARY KEY, vid TEXT, status INTEGER, StatusSyarikat INTEGER, "Lock" TEXT)',
            'CREATE TABLE hantar_permohonan (id INTEGER PRIMARY KEY, vid TEXT, loid TEXT, nama_penuh TEXT, jawatan TEXT, bahagian TEXT, jenis TEXT, role INTEGER, ulasan TEXT, status INTEGER, tarikhmasa TEXT)',
            'CREATE TABLE drop_kategori (dkid INTEGER PRIMARY KEY, Kategori TEXT)',
        ] as $sql) {
            $this->sqlite->query($sql);
        }

        foreach ([
            // vid, status mlb, status master, sijil, StatusSyarikat
            [30, 3, 3, '', 0],
            [31, 3, 3, '', 0],
            [32, 13, 13, '2020-0001-A', 1],
            [33, 5, 5, '', 0],
            [34, 3, 2, '', 0],              // tidak sepadan: tidak disenaraikan
            [35, 12, 12, '2021-0001-A', 1],
        ] as [$vid, $sl, $sm, $sijil, $ss]) {
            $this->sqlite->table('maklumat_latar_belakang')->insert(['vid' => $vid, 'NamaSyarikat' => 'SYARIKAT ' . $vid, 'NoSijil' => $sijil, 'NoRujukan' => 'B-' . $vid, 'Kategori' => 1, 'status' => $sl, 'StatusSyarikat' => $ss, 'Lock' => '1', 'TarikhKemaskini' => '2026-12-0' . ($vid - 29)]);
            $this->sqlite->table('master_pembekal')->insert(['vid' => (string) $vid, 'status' => $sm, 'StatusSyarikat' => $ss, 'Lock' => '1']);
        }
        $this->sqlite->table('hantar_permohonan')->insertBatch([
            ['vid' => '30', 'jenis' => 'LENGKAP', 'nama_penuh' => 'ALI', 'tarikhmasa' => '2026-12-05 09:00:00'],
            ['vid' => '31', 'jenis' => 'LENGKAP', 'nama_penuh' => 'ALI', 'tarikhmasa' => '2026-12-01 09:00:00'],
            ['vid' => '33', 'jenis' => 'LULUS', 'nama_penuh' => 'KHALID', 'tarikhmasa' => '2026-12-02 09:00:00'],
        ]);

        $this->model = new PelulusModel($this->sqlite);
    }

    private static function pegawai(): array
    {
        return ['loid' => 8, 'nama_penuh' => 'Khalid bin Omar', 'jawatan' => 'PELULUS', 'bahagian' => 'B1', 'role' => 6];
    }

    private function statusRekod(int $vid): array
    {
        $m = $this->sqlite->table('maklumat_latar_belakang')->where('vid', $vid)->get()->getRowArray();
        $p = $this->sqlite->table('master_pembekal')->where('vid', (string) $vid)->get()->getRowArray();

        return [(int) $m['status'], (string) $m['Lock'], (int) $m['StatusSyarikat'], (int) $p['status'], (string) $p['Lock'], (int) $p['StatusSyarikat']];
    }

    public function testSenarai(): void
    {
        $this->assertSame(['tindakan' => 2, 'diluluskan' => 1, 'kemaskini' => 1, 'semakan' => 1], $this->model->statistik());
        $this->assertSame(3, $this->model->bilMenunggu());

        [$b] = $this->model->senarai('tindakan', '', 0, 1, 10);
        $this->assertSame(['31', '30'], array_map('strval', array_column($b, 'vid')));   // paling lama disemak dahulu
        [$b] = $this->model->senarai('diluluskan', '', 0, 1, 10);
        $this->assertSame('KHALID', $b[0]['nama_pegawai_rekod']);
    }

    public function testKeputusanPermohonan(): void
    {
        $this->assertSame(PelulusModel::STATUS_DILULUSKAN, $this->model->simpanKeputusan(30, 3, 'LULUS', 'Lulus', self::pegawai()));
        $this->assertSame([5, '1', 0, 5, '1', 0], $this->statusRekod(30));
        $h = $this->sqlite->table('hantar_permohonan')->where('vid', '30')->where('jenis', 'LULUS')->get()->getRowArray();
        $this->assertSame(['KHALID BIN OMAR', 5, '8', 'Lulus'], [$h['nama_penuh'], (int) $h['status'], $h['loid'], $h['ulasan']]);

        $this->assertSame(PelulusModel::STATUS_DIPULANGKAN, $this->model->simpanKeputusan(31, 3, 'TOLAK', 'Tidak layak', self::pegawai()));
        $this->assertSame([4, '0', 0, 4, '0', 0], $this->statusRekod(31));

        // Telah diproses / status semasa tidak sepadan / keputusan tidak sah
        $this->assertFalse($this->model->simpanKeputusan(30, 3, 'TOLAK', 'x', self::pegawai()));
        $this->assertFalse($this->model->simpanKeputusan(33, 5, 'LULUS', 'x', self::pegawai()));
        $this->assertFalse($this->model->simpanKeputusan(32, 3, 'LULUS', 'x', self::pegawai()));
        $this->assertFalse($this->model->simpanKeputusan(32, 13, 'LAIN', 'x', self::pegawai()));
        $this->assertSame([13, '1', 1, 13, '1', 1], $this->statusRekod(32));
    }

    public function testKeputusanKemasKini(): void
    {
        $this->assertSame(PelulusModel::STATUS_AKTIF, $this->model->simpanKeputusan(32, 13, 'LULUS', 'OK', self::pegawai()));
        $this->assertSame([6, '1', 1, 6, '1', 1], $this->statusRekod(32));

        $this->sqlite->table('maklumat_latar_belakang')->where('vid', 32)->update(['status' => 14]);
        $this->sqlite->table('master_pembekal')->where('vid', '32')->update(['status' => 14]);
        $this->assertSame(1, $this->model->statistik()['semakan']); // 14 turut menunggu pelulus
        $this->assertSame(PelulusModel::STATUS_DIBUKA_KEMASKINI, $this->model->simpanKeputusan(32, 14, 'TOLAK', 'Betulkan alamat', self::pegawai()));
        $this->assertSame([12, '0', 1, 12, '0', 1], $this->statusRekod(32));
    }
}
