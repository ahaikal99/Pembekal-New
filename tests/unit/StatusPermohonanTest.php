<?php

use App\Libraries\StatusPermohonan;
use App\Models\PapanPemukaPegawaiModel;
use App\Models\SyarikatModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/** @internal */
final class StatusPermohonanTest extends CIUnitTestCase
{
    public function testKodSepadanDenganJadualStatusPermohonan(): void
    {
        $kod = [...range(0, 14), 99];
        $this->assertSame($kod, array_keys(StatusPermohonan::SENARAI));
        $this->assertEqualsCanonicalizing($kod, array_keys(StatusPermohonan::WARNA));
        $this->assertCount(16, array_unique(StatusPermohonan::WARNA));
        $this->assertEqualsCanonicalizing($kod, [0, ...PapanPemukaPegawaiModel::SUSUNAN]); // tiada status tercicir daripada carta
    }

    public function testSenaraiSyarikatDanTamatTempoh(): void
    {
        $db = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true] + config('Database')->tests, false);
        foreach (['maklumat_latar_belakang', 'master_pembekal'] as $jadual) {
            $db->query("CREATE TABLE {$jadual} (vid INTEGER, NamaSyarikat TEXT, NoSijil TEXT, status INTEGER, StatusSyarikat INTEGER, \"Lock\" TEXT, TarikhTamat TEXT)");
            foreach ([[1, 6, '2999-01-01'], [2, 6, '2020-01-01'], [3, 12, '2999-01-01'], [4, 13, '2999-01-01'], [5, 14, '2999-01-01'], [6, 7, '2020-01-01']] as [$vid, $status, $tamat]) {
                $db->table($jadual)->insert(['vid' => $vid, 'NoSijil' => 'S' . $vid, 'status' => $status, 'StatusSyarikat' => 1, 'Lock' => '0', 'TarikhTamat' => $tamat]);
            }
        }
        $db->query('CREATE TABLE system_settings (setting_key TEXT, setting_value TEXT, updated_at TEXT)');
        $db->table('system_settings')->insert(['setting_key' => 'status_jadual_baharu', 'setting_value' => '1']);

        $m = new SyarikatModel($db);
        // Kod khas (-1) dan yang tamat hari ini tidak terlibat
        foreach (['maklumat_latar_belakang', 'master_pembekal'] as $jadual) {
            $db->table($jadual)->insert(['vid' => 7, 'status' => 6, 'StatusSyarikat' => -1, 'TarikhTamat' => '2020-01-01']);
            $db->table($jadual)->insert(['vid' => 8, 'status' => 6, 'StatusSyarikat' => 1, 'TarikhTamat' => date('Y-m-d')]);
        }
        [$senarai, $jumlah] = $m->belumDitandaTamat();
        $this->assertSame([[2], 1], [array_map('intval', array_column($senarai, 'vid')), $jumlah]);
        $this->assertSame(1, $m->tandakanTamatTempoh());
        $this->assertSame(['semua' => 6, 'aktif' => 1, 'tamat' => 1, 'kemaskini' => 1, 'semakan' => 2], $m->statistik());
        foreach (['maklumat_latar_belakang', 'master_pembekal'] as $jadual) {
            $r = $db->table($jadual)->where('vid', 2)->get()->getRowArray();
            $this->assertSame([99, 0, '1'], [(int) $r['status'], (int) $r['StatusSyarikat'], (string) $r['Lock']]);
            $this->assertSame(2, $db->table($jadual)->whereIn('vid', [7, 8])->where('status', 6)->countAllResults());
        }
        $this->assertSame([[], 0], $m->belumDitandaTamat());
        $this->assertSame([], $m->kemasKiniTamatTempoh());
    }
}
