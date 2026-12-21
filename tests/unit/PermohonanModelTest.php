<?php

use App\Models\PermohonanModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * PermohonanModel::hantar() pada SQLite dalam memori (jadual minimum).
 *
 * @internal
 */
final class PermohonanModelTest extends CIUnitTestCase
{
    private const JADUAL = ['maklumat_latar_belakang', 'master_pembekal'];

    private BaseConnection $sqlite;
    private PermohonanModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sqlite = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true] + config('Database')->tests, false);

        foreach (self::JADUAL as $jadual) {
            $this->sqlite->query("CREATE TABLE {$jadual} (id INTEGER PRIMARY KEY, vid TEXT, loid INTEGER, status INTEGER, StatusSyarikat INTEGER, \"Lock\" TEXT, Hantar TEXT)");
        }
        $this->sqlite->query('CREATE TABLE hantar_permohonan (id INTEGER PRIMARY KEY, vid TEXT, loid TEXT, nama_penuh TEXT, jawatan TEXT, jenis TEXT, ulasan TEXT, tarikhmasa TEXT)');

        $this->model = new PermohonanModel($this->sqlite);
    }

    private function cipta(int $status, ?string $lock, int $statusSyarikat = 0): void
    {
        foreach (self::JADUAL as $jadual) {
            $this->sqlite->table($jadual)->insert(['vid' => '10', 'loid' => 5, 'status' => $status, 'StatusSyarikat' => $statusSyarikat, 'Lock' => $lock]);
        }
    }

    private function semakRekod(int $status, string $lock, int $statusSyarikat): void
    {
        foreach (self::JADUAL as $jadual) {
            $r = $this->sqlite->table($jadual)->where('vid', '10')->get()->getRowArray();
            $this->assertSame([$status, $lock, $statusSyarikat], [(int) $r['status'], (string) $r['Lock'], (int) $r['StatusSyarikat']], $jadual);
        }
    }

    public static function bolehDihantar(): iterable
    {
        yield 'draf baharu' => [0, null, 1];
        yield 'draf Lock 0' => [0, '0', 1];
        yield 'dipulangkan Penyemak' => [4, '0', 2];
        yield 'pembaharuan telah dibayar' => [7, '0', 8];
        yield 'pembaharuan dipulangkan' => [10, '0', 8];
        yield 'rekod lama dibuka semula' => [1, '0', 1];
    }

    #[DataProvider('bolehDihantar')]
    public function testHantarMenetapkanStatusKeduaDuaJadual(int $status, ?string $lock, int $baharu): void
    {
        $this->cipta($status, $lock);

        $this->assertTrue($this->model->hantar(10, 5, 'ALI', 'PENGARAH', $status));
        $this->semakRekod($baharu, '1', 0);
        $this->assertSame($baharu === 8 ? 'PEMBAHARUAN' : 'PERMOHONAN BARU', $this->model->akuan(10)['jenis']);

        // Penghantaran berganda ditolak
        $this->assertFalse($this->model->hantar(10, 5, 'ALI', 'PENGARAH', $status));
        $this->assertSame(1, $this->sqlite->table('hantar_permohonan')->countAllResults());
    }

    public static function tidakBolehDihantar(): iterable
    {
        yield 'sudah dikunci' => [0, '1', 0];
        yield 'syarikat berdaftar' => [9, '0', 1];
    }

    #[DataProvider('tidakBolehDihantar')]
    public function testHantarDitolakTanpaPerubahan(int $status, string $lock, int $statusSyarikat): void
    {
        $this->cipta($status, $lock, $statusSyarikat);

        $this->assertFalse($this->model->hantar(10, 5, 'ALI', 'PENGARAH'));
        $this->semakRekod($status, $lock, $statusSyarikat);
        $this->assertSame(0, $this->sqlite->table('hantar_permohonan')->countAllResults());
    }
}
