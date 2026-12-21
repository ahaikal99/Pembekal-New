<?php

use App\Models\KaunterModel;
use App\Models\PenyemakModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * PenyemakModel pada SQLite dalam memori (jadual minimum).
 *
 * @internal
 */
final class PenyemakModelTest extends CIUnitTestCase
{
    private BaseConnection $sqlite;
    private PenyemakModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sqlite = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true] + config('Database')->tests, false);

        $semak = implode(', ', array_map(static fn (string $m) => "$m TEXT, {$m}_Kaunter INTEGER, {$m}_Penyemak INTEGER", KaunterModel::medanSemak()));
        foreach ([
            'CREATE TABLE maklumat_latar_belakang (vid INTEGER PRIMARY KEY, NamaSyarikat TEXT, NoROC TEXT, NoROCBaru TEXT, NoSijil TEXT, NoRujukan TEXT, Kategori INTEGER,
                Hantar TEXT, TarikhKemaskini TEXT, status INTEGER, StatusSyarikat INTEGER, "Lock" TEXT, TarikhMula TEXT, TarikhTamat TEXT, TarikhLuputSahlaku TEXT)',
            'CREATE TABLE master_pembekal (id INTEGER PRIMARY KEY, vid TEXT, status INTEGER, StatusSyarikat INTEGER, "Lock" TEXT, NoSijil TEXT, TarikhMula TEXT, TarikhTamat TEXT, TarikhLuputSahlaku TEXT)',
            "CREATE TABLE maklumat_semak (vsid INTEGER PRIMARY KEY, vid TEXT, $semak)",
            'CREATE TABLE jawatan (JenisPegawaiID INTEGER, Label TEXT)',
            'CREATE TABLE bahagian (BahagianID INTEGER, Label TEXT)',
            'CREATE TABLE roles (id INTEGER, name TEXT)',
            'CREATE TABLE hantar_permohonan (id INTEGER PRIMARY KEY, vid TEXT, loid TEXT, nama_penuh TEXT, jawatan TEXT, bahagian TEXT, jenis TEXT, role INTEGER, ulasan TEXT, status INTEGER, tarikhmasa TEXT)',
            'CREATE TABLE semakan_pihakketiga (sid INTEGER PRIMARY KEY, vid TEXT, NoRujukan TEXT, DisemakOleh TEXT, TarikhSemak TEXT, Jenis INTEGER, JenisSemakan TEXT, Ulasan TEXT)',
            'CREATE TABLE bilyuran (bid INTEGER PRIMARY KEY, vid INTEGER, Jenis INTEGER, status TEXT, TarikhMasa TEXT, Mula TEXT, Tamat TEXT)',
            'CREATE TABLE drop_kategori (dkid INTEGER PRIMARY KEY, Kategori TEXT)',
            'CREATE TABLE users (id INTEGER PRIMARY KEY, first_name TEXT)',
        ] as $sql) {
            $this->sqlite->query($sql);
        }

        foreach ([
            // vid, status master, status mlb, sijil
            [20, 2, 2, ''],             // menunggu penyemak
            [21, 2, 2, '2024-0001-A'],  // pembaharuan menunggu penyemak
            [22, 3, 3, ''],             // telah disemak
            [23, 6, 2, '2020-0001-A'],  // status tidak sepadan: tidak disenaraikan
            [24, 12, 12, '2021-0001-A'],  // dibuka kemas kini
        ] as [$vid, $sm, $sl, $sijil]) {
            $this->sqlite->table('maklumat_latar_belakang')->insert(['vid' => $vid, 'NamaSyarikat' => 'SYARIKAT ' . $vid, 'NoSijil' => $sijil, 'NoRujukan' => 'B-' . $vid, 'Kategori' => 1, 'status' => $sl, 'StatusSyarikat' => 0, 'Lock' => '1']);
            $this->sqlite->table('master_pembekal')->insert(['vid' => (string) $vid, 'status' => $sm, 'StatusSyarikat' => 0, 'Lock' => '1', 'TarikhTamat' => '2026-06-30']);
            $this->sqlite->table('maklumat_semak')->insert(['vid' => (string) $vid]);
        }
        $this->sqlite->table('hantar_permohonan')->insertBatch([
            ['vid' => '20', 'jenis' => 'SAH TERIMA DOKUMEN', 'nama_penuh' => 'SITI', 'status' => null, 'tarikhmasa' => '2026-12-05 09:00:00'],
            ['vid' => '21', 'jenis' => 'SAH TERIMA DOKUMEN', 'nama_penuh' => 'SITI', 'status' => null, 'tarikhmasa' => '2026-12-01 09:00:00'],
            ['vid' => '22', 'jenis' => 'LENGKAP', 'nama_penuh' => 'ALI', 'status' => 3, 'tarikhmasa' => '2026-12-02 09:00:00'],
        ]);
        $this->sqlite->table('users')->insert(['id' => 7, 'first_name' => 'ALI BIN ABU']);

        $this->model = new PenyemakModel($this->sqlite);
    }

    private static function pegawai(): array
    {
        return ['loid' => 7, 'nama_penuh' => 'Ali bin Abu', 'jawatan' => 'PENYEMAK', 'bahagian' => 'B2', 'role' => 4];
    }

    private function statusRekod(int $vid): array
    {
        $m = $this->sqlite->table('maklumat_latar_belakang')->where('vid', $vid)->get()->getRowArray();
        $p = $this->sqlite->table('master_pembekal')->where('vid', (string) $vid)->get()->getRowArray();

        return [(int) $m['status'], (string) $m['Lock'], (int) $p['status'], (string) $p['Lock']];
    }

    public function testSenarai(): void
    {
        $this->assertSame(['tindakan' => 2, 'disemak' => 1, 'kemaskini' => 1, 'semakan' => 0], $this->model->statistik());
        $this->assertSame(2, $this->model->bilMenunggu());

        // Paling lama diterima kaunter dahulu
        [$b] = $this->model->senarai('tindakan', '', 0, 1, 10);
        $this->assertSame(['21', '20'], array_map('strval', array_column($b, 'vid')));
        [$b] = $this->model->senarai('disemak', '', 0, 1, 10);
        $this->assertSame('ALI', $b[0]['nama_pegawai_rekod']);
        [, $n] = $this->model->senarai('tindakan', 'B-20', 0, 1, 10);
        $this->assertSame(1, $n);
    }

    public function testPihakKetigaDanSemakan(): void
    {
        $this->model->tambahPihakKetiga(20, 'B-20', 7, 'SSM', 'AKTIF');
        $s = $this->model->pihakKetiga(20);
        $this->assertSame(['7', 1, 'SSM', 'AKTIF', 'ALI BIN ABU'], [$s[0]['DisemakOleh'], (int) $s[0]['Jenis'], $s[0]['JenisSemakan'], $s[0]['Ulasan'], $s[0]['nama_penyemak']]);
        $this->assertFalse($this->model->padamPihakKetiga((int) $s[0]['sid'], 21));
        $this->assertTrue($this->model->padamPihakKetiga((int) $s[0]['sid'], 20));
        $this->assertSame([], $this->model->pihakKetiga(20));

        $semakan = array_fill_keys(KaunterModel::medanSemak(), 1);
        $this->assertCount(count($semakan), PenyemakModel::semakanBelumLengkap([]));
        $this->model->simpanSemakan(20, ['IkrarRasuah' => 0] + $semakan);
        $row = $this->sqlite->table('maklumat_semak')->where('vid', '20')->get()->getRowArray();
        $this->assertSame([], PenyemakModel::semakanBelumLengkap($row));
        $this->assertSame(0, (int) $row['IkrarRasuah_Penyemak']);
    }

    public function testKeputusan(): void
    {
        $this->assertSame(PenyemakModel::STATUS_DISEMAK, $this->model->simpanKeputusan(20, 2, 'LENGKAP', 'Lengkap', self::pegawai()));
        $this->assertSame([3, '1', 3, '1'], $this->statusRekod(20));
        $k = $this->model->keputusanTerkini(20);
        $this->assertSame(['LENGKAP', 'ALI BIN ABU', 'Lengkap', 3, '7'], [$k['jenis'], $k['nama_penuh'], $k['ulasan'], (int) $k['status'], $k['loid']]);
        $this->assertFalse($this->model->simpanKeputusan(20, 2, 'TIDAK LENGKAP', 'x', self::pegawai()));   // telah diproses

        $this->assertSame(PenyemakModel::STATUS_KEMASKINI_SEMULA, $this->model->simpanKeputusan(21, 2, 'TIDAK LENGKAP', 'Sijil SSM tamat', self::pegawai()));
        $this->assertSame([4, '0', 4, '0'], $this->statusRekod(21));

        $this->assertFalse($this->model->simpanKeputusan(22, 2, 'LENGKAP', 'x', self::pegawai()));
        $this->assertSame(['SAH TERIMA DOKUMEN', 'LENGKAP'], array_column($this->model->rekodUrusan(20), 'jenis'));
    }

    public function testRekodUrusanMemaparkanLabelPegawai(): void
    {
        $this->sqlite->table('jawatan')->insert(['JenisPegawaiID' => 7, 'Label' => 'Jurutera']);
        $this->sqlite->table('bahagian')->insert(['BahagianID' => 1, 'Label' => 'Perolehan']);
        $this->sqlite->table('roles')->insert(['id' => 5, 'name' => 'Penyemak']);
        // Pemohon menaip "7" sebagai jawatan: bukan ID jawatan pegawai
        $this->sqlite->table('hantar_permohonan')->insert(['vid' => '77', 'jenis' => 'PEMBAHARUAN', 'jawatan' => '7', 'tarikhmasa' => '2026-12-01 08:00:00']);
        $this->sqlite->table('hantar_permohonan')->insert(['vid' => '77', 'jenis' => 'LENGKAP', 'jawatan' => '7', 'bahagian' => '1', 'role' => 5, 'tarikhmasa' => '2026-12-02 08:00:00']);

        [$pemohon, $pegawai] = $this->model->rekodUrusan(77);
        $this->assertSame([null, null, null], [$pemohon['nama_jawatan'], $pemohon['nama_bahagian'], $pemohon['nama_peranan']]);
        $this->assertSame(['Jurutera', 'Perolehan', 'Penyemak'], [$pegawai['nama_jawatan'], $pegawai['nama_bahagian'], $pegawai['nama_peranan']]);
    }

    public function testPembaharuanDiluluskanTanpaPelulus(): void
    {
        foreach (['maklumat_latar_belakang', 'master_pembekal'] as $j) {
            $this->sqlite->table($j)->where('vid', 21)->update(['status' => 9, 'NoSijil' => '2024-0001-A']);
        }
        $this->sqlite->table('bilyuran')->insert(['bid' => 1, 'vid' => 21, 'Jenis' => 2, 'status' => '00']);
        $this->sqlite->table('bilyuran')->insert(['bid' => 2, 'vid' => 21, 'Jenis' => 2, 'status' => '00']);
        $this->assertSame(2, $this->model->statistik()['tindakan']);
        $this->assertFalse($this->model->simpanKeputusan(21, 2, 'LENGKAP', 'x', self::pegawai()));   // status telah berubah

        $this->assertSame(10, $this->model->simpanKeputusan(21, 9, 'TIDAK LENGKAP', 'Sijil SSM tamat', self::pegawai()));
        $this->assertSame([10, '0', 10, '0'], $this->statusRekod(21));
        $this->assertFalse($this->model->simpanKeputusan(21, 9, 'LENGKAP', 'x', self::pegawai()));

        foreach (['maklumat_latar_belakang', 'master_pembekal'] as $j) {
            $this->sqlite->table($j)->where('vid', 21)->update(['status' => 9, 'Lock' => '1']);
        }
        $this->assertSame(6, $this->model->simpanKeputusan(21, 9, 'LENGKAP', 'OK', self::pegawai()));
        $tamat = date('Y-m-d', strtotime('+3 years'));
        foreach (['maklumat_latar_belakang', 'master_pembekal'] as $j) {
            $r = $this->sqlite->table($j)->where('vid', 21)->get()->getRowArray();
            $this->assertSame([6, 1, '1', date('Y-m-d'), $tamat, '2024-0001-A'], [(int) $r['status'], (int) $r['StatusSyarikat'], $r['Lock'], $r['TarikhMula'], $r['TarikhTamat'], $r['NoSijil']], $j);
        }
        $this->assertSame([null, $tamat], array_column($this->sqlite->table('bilyuran')->orderBy('bid')->get()->getResultArray(), 'Tamat'));
    }

    public function testPembaharuanDibayar(): void
    {
        $this->assertFalse($this->model->pembaharuanDibayar(21));

        // Bil pembaharuan dibayar selepas tarikh tamat, tetapi pembaharuan dihantar sebelum bil
        $this->sqlite->table('bilyuran')->insert(['vid' => 21, 'Jenis' => 2, 'status' => '00', 'TarikhMasa' => '2026-11-01 10:00:00']);
        $this->sqlite->table('hantar_permohonan')->insert(['vid' => '21', 'jenis' => 'PEMBAHARUAN', 'tarikhmasa' => '2026-10-01 10:00:00']);
        $this->assertFalse($this->model->pembaharuanDibayar(21));

        $this->sqlite->table('hantar_permohonan')->insert(['vid' => '21', 'jenis' => 'PEMBAHARUAN', 'tarikhmasa' => '2026-11-02 10:00:00']);
        $this->assertTrue($this->model->pembaharuanDibayar(21));
    }
}
