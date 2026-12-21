<?php

use App\Models\KaunterModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * KaunterModel pada SQLite dalam memori (jadual minimum), supaya logik tulis
 * Sah Terima diuji tanpa menyentuh pangkalan data sebenar (MyISAM, tiada rollback).
 *
 * @internal
 */
final class KaunterModelTest extends CIUnitTestCase
{
    private BaseConnection $sqlite;
    private KaunterModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sqlite = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true] + config('Database')->tests, false);

        $semak = implode(', ', array_map(static fn (string $m) => "$m TEXT, {$m}_Kaunter INTEGER", KaunterModel::medanSemak()));
        foreach ([
            'CREATE TABLE maklumat_latar_belakang (vid INTEGER PRIMARY KEY, NamaSyarikat TEXT, NoROC TEXT, NoROCBaru TEXT, NoSijil TEXT, NoRujukan TEXT, Kategori INTEGER, JenisOrganisasi INTEGER, Negeri TEXT,
                TarikhPendaftaran TEXT, Hantar TEXT, status INTEGER, StatusSyarikat INTEGER, "Lock" TEXT, NamaPegawai TEXT, Jawatan TEXT, NoTelBimbit TEXT, Email TEXT)',
            'CREATE TABLE master_pembekal (id INTEGER PRIMARY KEY, vid TEXT, status INTEGER, StatusSyarikat INTEGER, "Lock" TEXT)',
            "CREATE TABLE maklumat_semak (vsid INTEGER PRIMARY KEY, vid TEXT, $semak)",
            'CREATE TABLE hantar_permohonan (id INTEGER PRIMARY KEY, vid TEXT, loid TEXT, nama_penuh TEXT, jawatan TEXT, bahagian TEXT, jenis TEXT, role INTEGER, ulasan TEXT, status INTEGER, tarikhmasa TEXT)',
            'CREATE TABLE drop_kategori (dkid INTEGER PRIMARY KEY, Kategori TEXT)',
            'CREATE TABLE drop_jenisorganisasi (djoid INTEGER PRIMARY KEY, JenisOrganisasi TEXT)',
            'CREATE TABLE drop_negeri (Kod_Negeri TEXT, Negeri TEXT)',
            'CREATE TABLE users (id INTEGER PRIMARY KEY, JawatanID INTEGER, BahagianID TEXT)',
        ] as $sql) {
            $this->sqlite->query($sql);
        }

        $baris = [
            // vid, nama, sijil, hantar, status, StatusSyarikat
            [10, 'ALFA SDN BHD', '', '2026-12-01 09:00:00', 1, 0],
            [11, 'BETA ENTERPRISE', '2024-0001-A', '2026-11-20 10:00:00', 1, 0],
            [12, 'GAMMA TRADING', '', null, 0, 0],
            [13, 'DELTA SDN BHD', '', '2026-11-01 08:00:00', 2, 0],
            [14, 'AKTIF SDN BHD', '2020-0001-A', '2020-01-01 08:00:00', 1, 1],   // bukan permohonan (StatusSyarikat 1)
        ];
        foreach ($baris as [$vid, $nama, $sijil, $hantar, $status, $ss]) {
            $this->sqlite->table('maklumat_latar_belakang')->insert(['vid' => $vid, 'NamaSyarikat' => $nama, 'NoSijil' => $sijil, 'NoROC' => 'R' . $vid, 'Kategori' => 1, 'Hantar' => $hantar, 'status' => $status, 'StatusSyarikat' => $ss, 'TarikhPendaftaran' => '2026-10-' . $vid]);
            $this->sqlite->table('master_pembekal')->insert(['vid' => (string) $vid, 'status' => $status]);
            $this->sqlite->table('maklumat_semak')->insert(['vid' => (string) $vid]);
        }
        $this->sqlite->table('drop_kategori')->insert(['dkid' => 1, 'Kategori' => 'Kontraktor']);
        $this->sqlite->table('users')->insert(['id' => 7, 'JawatanID' => 12, 'BahagianID' => 'B2']);
        $this->sqlite->table('hantar_permohonan')->insert(['vid' => '13', 'nama_penuh' => 'SITI', 'jawatan' => 'KERANI', 'jenis' => KaunterModel::JENIS_TERIMA, 'tarikhmasa' => '2026-11-02 09:00:00']);

        $this->model = new KaunterModel($this->sqlite);
    }

    public function testSenaraiDanStatistik(): void
    {
        $this->assertSame(['tindakan' => 2, 'diterima' => 1, 'belum' => 1], $this->model->statistik());
        $this->assertSame(2, $this->model->bilMenunggu());

        // Tindakan: paling lama menunggu dahulu
        [$b, $n] = $this->model->senarai('tindakan', '', 0, 1, 10);
        $this->assertSame([2, ['11', '10']], [$n, array_map('strval', array_column($b, 'vid'))]);
        $this->assertSame('Kontraktor', $b[0]['nama_kategori']);

        [$b] = $this->model->senarai('diterima', '', 0, 1, 10);
        $this->assertSame(['SITI', '2026-11-02 09:00:00'], [$b[0]['nama_penerima'], $b[0]['tarikh_terima']]);

        [, $n] = $this->model->senarai('tindakan', 'alfa', 0, 1, 10);
        $this->assertSame(1, $n);
        [, $n] = $this->model->senarai('tindakan', '', 2, 1, 10);
        $this->assertSame(0, $n);

        $this->assertNull($this->model->cari(14));
        $this->assertSame('ALFA SDN BHD', $this->model->cari(10)['NamaSyarikat']);
        $this->assertSame(['jawatan' => '12', 'bahagian' => 'B2'], $this->model->butiranPegawai(7));
    }

    public function testPembaharuan(): void
    {
        $this->sqlite->table('maklumat_latar_belakang')->insert(['vid' => 15, 'NoSijil' => '2020-0002-A', 'Hantar' => '2026-10-01 08:00:00', 'status' => 8, 'StatusSyarikat' => 0, 'Lock' => '1']);
        $this->sqlite->table('master_pembekal')->insert(['vid' => '15', 'status' => 8, 'StatusSyarikat' => 0, 'Lock' => '1']);
        $this->assertSame(3, $this->model->bilMenunggu());

        $pegawai = ['loid' => 7, 'nama_penuh' => 'Ali', 'jawatan' => '12', 'bahagian' => 'B2', 'role' => 3];
        $semakan = array_fill_keys(KaunterModel::medanSemak(), 1);
        $this->assertSame('success', $this->model->sahTerima(15, $semakan, $pegawai));
        foreach (['maklumat_latar_belakang', 'master_pembekal'] as $j) {
            $r = $this->sqlite->table($j)->where('vid', 15)->get()->getRowArray();
            $this->assertSame([9, 0, '1'], [(int) $r['status'], (int) $r['StatusSyarikat'], $r['Lock']], $j);
        }
        $this->assertSame('received', $this->model->sahTerima(15, $semakan, $pegawai));
        $this->assertSame(['tindakan' => 2, 'diterima' => 2, 'belum' => 1], $this->model->statistik());
    }

    public function testSahTerima(): void
    {
        $semakan = array_fill_keys(KaunterModel::medanSemak(), 1);
        $semakan['IkrarRasuah'] = 0;
        $pegawai = ['loid' => 7, 'nama_penuh' => 'Ali bin Abu', 'jawatan' => '12', 'bahagian' => 'B2', 'role' => 3];

        $this->assertSame('success', $this->model->sahTerima(10, $semakan, $pegawai));

        $this->assertSame(2, (int) $this->sqlite->table('maklumat_latar_belakang')->where('vid', 10)->get()->getRow()->status);
        $this->assertSame(2, (int) $this->sqlite->table('master_pembekal')->where('vid', '10')->get()->getRow()->status);
        $s = $this->model->semak(10);
        $this->assertSame([1, 0], [(int) $s['ProfailSyarikat_Kaunter'], (int) $s['IkrarRasuah_Kaunter']]);
        $h = $this->model->penerimaan(10);
        $this->assertSame(['7', 'ALI BIN ABU', '12', 'B2', KaunterModel::JENIS_TERIMA, 3], [$h['loid'], $h['nama_penuh'], $h['jawatan'], $h['bahagian'], $h['jenis'], (int) $h['role']]);

        // Permohonan lain tidak terjejas
        $this->assertSame(1, (int) $this->sqlite->table('master_pembekal')->where('vid', '11')->get()->getRow()->status);
        $this->assertNull($this->model->semak(11)['ProfailSyarikat_Kaunter']);

        // Tidak boleh diterima dua kali / draf / bukan permohonan / tiada
        $this->assertSame('received', $this->model->sahTerima(10, $semakan, $pegawai));
        $this->assertSame('invalid_status', $this->model->sahTerima(12, $semakan, $pegawai));
        $this->assertSame('invalid_status', $this->model->sahTerima(14, $semakan, $pegawai));
        $this->assertSame('not_found', $this->model->sahTerima(99, $semakan, $pegawai));
        $this->assertSame(2, $this->sqlite->table('hantar_permohonan')->countAllResults());
        $this->assertSame(1, (int) $this->sqlite->table('master_pembekal')->where('vid', '14')->get()->getRow()->status);
    }
}
