<?php

use App\Models\MaklumatLatarBelakangModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * Senarai permohonan pemohon pada SQLite dalam memori (jadual minimum).
 *
 * @internal
 */
final class MaklumatLatarBelakangModelTest extends CIUnitTestCase
{
    public function testPermohonanDipulangkanMembawaUlasanPenyemakTerkini(): void
    {
        $db = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true] + config('Database')->tests, false);
        foreach ([
            'CREATE TABLE maklumat_latar_belakang (vid INTEGER PRIMARY KEY, loid INTEGER, NoRujukan TEXT, NamaSyarikat TEXT, NoROC TEXT, NoROCBaru TEXT, TarikhPendaftaran TEXT, status INTEGER, StatusSyarikat INTEGER, TarikhTamat TEXT, NoSijil TEXT, Kategori INTEGER)',
            'CREATE TABLE drop_kategori (dkid INTEGER, Kategori TEXT, Kod TEXT)',
            'CREATE TABLE drop_statuspengesahan (dspid INTEGER, status TEXT)',
            'CREATE TABLE rekod_kaunter (rkid INTEGER, NoRujukan TEXT, Status INTEGER, Ulasan TEXT, TarikhSemak TEXT)',
            'CREATE TABLE bilyuran (bid INTEGER PRIMARY KEY, vid INTEGER, loid INTEGER, status TEXT, NoResit TEXT)',
            'CREATE TABLE hantar_permohonan (id INTEGER PRIMARY KEY, vid TEXT, jenis TEXT, ulasan TEXT, tarikhmasa TEXT)',
        ] as $sql) {
            $db->query($sql);
        }
        foreach ([[1, 4], [2, 1], [3, 2], [4, 3], [5, 5], [6, 5]] as [$vid, $status]) {
            $db->table('maklumat_latar_belakang')->insert(['vid' => $vid, 'loid' => 5, 'NoRujukan' => 'B-' . $vid, 'NamaSyarikat' => 'S' . $vid, 'status' => $status, 'NoSijil' => $vid === 6 ? '2020-0001-A' : null, 'StatusSyarikat' => 0, 'TarikhPendaftaran' => '2026-12-01']);
            $db->table('hantar_permohonan')->insertBatch([
                ['vid' => (string) $vid, 'jenis' => 'TIDAK LENGKAP', 'ulasan' => 'Ulasan lama', 'tarikhmasa' => '2026-12-10 09:00:00'],
                ['vid' => (string) $vid, 'jenis' => 'TIDAK LENGKAP', 'ulasan' => 'Ulasan baharu', 'tarikhmasa' => '2026-12-19 09:00:00'],
                ['vid' => (string) $vid, 'jenis' => 'SAH TERIMA DOKUMEN', 'ulasan' => 'Dalaman', 'tarikhmasa' => '2026-12-19 10:00:00'],
            ]);
        }

        // Dipulangkan oleh pelulus selepas ulasan penyemak; syarikat pembaharuan & tamat tempoh
        foreach ([[7, 4, null], [8, 8, '2020-0002-A'], [9, 99, '2020-0003-A'], [10, 7, '2020-0004-A'], [11, 9, '2020-0005-A'], [12, 10, '2020-0006-A']] as [$vid, $status, $sijil]) {
            $db->table('maklumat_latar_belakang')->insert(['vid' => $vid, 'loid' => 5, 'NoRujukan' => 'B-' . $vid, 'NamaSyarikat' => 'S' . $vid, 'status' => $status, 'NoSijil' => $sijil, 'StatusSyarikat' => 0, 'TarikhPendaftaran' => '2026-12-01']);
        }
        $db->table('hantar_permohonan')->insertBatch([
            ['vid' => '7', 'jenis' => 'TIDAK LENGKAP', 'ulasan' => 'Daripada penyemak', 'tarikhmasa' => '2026-12-10 09:00:00'],
            ['vid' => '12', 'jenis' => 'TIDAK LENGKAP', 'ulasan' => 'Pembaharuan', 'tarikhmasa' => '2026-12-19 09:00:00'],
            ['vid' => '7', 'jenis' => 'TOLAK', 'ulasan' => 'Daripada pelulus', 'tarikhmasa' => '2026-12-19 09:00:00'],
        ]);

        $item = array_column((new MaklumatLatarBelakangModel($db))->senaraiUntukPengguna(5), null, 'vid');

        $this->assertSame(['kemaskini', 1, 'Ulasan baharu', '2026-12-19'], [$item[1]['keadaan'], $item[1]['langkah'], $item[1]['ulasan'], $item[1]['ulasan_tarikh']]);
        // 2 Semakan, 3 Kelulusan, 5 Bayaran; syarikat lama berstatus 5 dengan No. Sijil = tamat tempoh
        $this->assertSame([1, 2, 3], [$item[3]['langkah'], $item[4]['langkah'], $item[5]['langkah']]);
        $this->assertSame(['bayaran', 'tamat'], [$item[5]['keadaan'], $item[6]['keadaan']]);
        $this->assertSame(['penyemak', 'pelulus', 'Daripada pelulus', 'Perlu Kemaskini'], [$item[1]['ulasan_oleh'], $item[7]['ulasan_oleh'], $item[7]['ulasan'], $item[7]['status_label']]);
        $this->assertSame(['proses', 'tamat', 'Telah Tamat Tempoh'], [$item[8]['keadaan'], $item[9]['keadaan'], $item[9]['status_label']]);
        $this->assertSame([true, false, false], [$item[9]['perlu_baharui'], $item[5]['perlu_baharui'], $item[10]['perlu_baharui']]);
        $this->assertSame(['kemaskini', 1, null], [$item[10]['keadaan'], $item[10]['langkah'], $item[10]['ulasan']]);
        $this->assertSame([['proses', 2], ['proses', 3], ['kemaskini', 1]], array_map(static fn (int $v): array => [$item[$v]['keadaan'], $item[$v]['langkah']], [8, 11, 12]));
        $this->assertSame(['Pembaharuan', 'Perlu Kemaskini', 'Bayaran'], [$item[12]['ulasan'], $item[12]['status_label'], $item[12]['langkah_nama'][0]]);
        // Telah dihantar semula: ulasan lama tidak lagi dipaparkan
        $this->assertSame(['proses', null], [$item[2]['keadaan'], $item[2]['ulasan']]);
    }
}
