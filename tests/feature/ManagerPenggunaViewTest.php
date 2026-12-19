<?php

use App\Models\MenuPegawaiModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Menu Pengguna (akaun pemohon) portal pegawai (tanpa pangkalan data).
 *
 * @internal
 */
final class ManagerPenggunaViewTest extends CIUnitTestCase
{
    private array $pg = ['id' => 1, 'nama' => 'ALI', 'username' => 'K1', 'email' => 'a@paip.com.my', 'role' => 1, 'peranan' => 'Super Admin'];

    protected function setUp(): void
    {
        parent::setUp();
        helper('borang');
        $this->mockSession();
        session()->set('pegawai', $this->pg);
        Factories::injectMock('models', MenuPegawaiModel::class, new class () extends MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return [1, 11];
            }
        });
    }

    public function testSenaraiDenganHalamanDanCarian(): void
    {
        $html = view('manager/pengguna/index', [
            'title' => 'Pengguna', 'menu' => 'pengguna', 'pegawai' => $this->pg,
            'statistik' => ['jumlah' => 6273, 'aktif' => 6270, 'tidak_aktif' => 3, 'baharu_bulan_ini' => 5, 'ada_syarikat' => 1810],
            'pengguna' => [['id' => 7, 'first_name' => 'SITI <b>X</b>', 'email_address' => 's@x.my', 'phone' => '0123456789', 'status' => 0, 'registered_at' => 1797904000, 'last_login' => 0, 'bil_syarikat' => 2]],
            'jumlah' => 450, 'carian' => 'sdn', 'status' => 'aktif', 'halaman' => 2, 'jumlahMuka' => 30, 'perHalaman' => 15,
        ]);

        $this->assertStringContainsString('6,273', $html);
        $this->assertStringContainsString('manager/pengguna/7', $html);
        $this->assertStringContainsString('Tidak aktif', $html);
        $this->assertStringContainsString('16–30', $html);                                  // julat halaman 2
        $nyahkod = html_entity_decode($html);
        $this->assertStringContainsString('?q=sdn&status=aktif&halaman=3"', $nyahkod);       // halaman seterusnya kekalkan tapisan
        $this->assertStringContainsString('?q=sdn&status=aktif"', $nyahkod);                 // halaman 1 tanpa parameter halaman
        $this->assertStringNotContainsString('<b>X</b>', $html);
        $this->assertMatchesRegularExpression('/tabular-nums">16<\/td>/', $html);       // No. bermula dari 16 di halaman 2
        $this->assertStringContainsString('id="dialog-tambah"', $html);
        $this->assertStringContainsString('manager/pengguna/7?buka=kemaskini', $nyahkod);  // ikon kemas kini
        $this->assertStringContainsString('aria-label="Lihat SITI', $nyahkod);
        $this->assertStringContainsString('name="tindakan" value="aktif"', $html);           // akaun tidak aktif: ikon aktifkan
        $this->assertStringNotContainsString('?buka=nyahaktif', $nyahkod);
        $this->assertStringContainsString('Tambah Pengguna', $html);
        $this->assertStringContainsString('name="password_pengesahan"', $html);
        $this->assertMatchesRegularExpression('/href="[^"]*manager\/pengguna"[^>]*aria-current="page"/', $nyahkod); // menu aktif di sidebar
    }

    public function testAkaunTidakAktifPaparRiwayatDanButangAktifkan(): void
    {
        $html = view('manager/pengguna/lihat', [
            'title' => 'Maklumat Pengguna', 'menu' => 'pengguna', 'pegawai' => $this->pg,
            'pengguna' => ['id' => 7, 'first_name' => 'SITI', 'email_address' => 's@x.my', 'phone' => '', 'status' => 0, 'registered_at' => 0, 'last_login' => 0, 'updated_at' => 0],
            'syarikat' => [],
            'riwayat' => ['tindakan' => 'nyahaktif', 'masa' => '2026-12-16 10:24:00', 'oleh' => 'ALI'],
            'kembali' => url_to('manager.pengguna'),
        ]);

        $this->assertStringContainsString('Akaun ini tidak aktif', $html);
        $this->assertStringContainsString('16 Disember 2026, 10:24 am oleh ALI', $html);
        $this->assertStringNotContainsString('Sebab:', $html);
        $this->assertStringContainsString('name="tindakan" value="aktif"', $html);
        $this->assertStringNotContainsString('id="dialog-nyahaktif"', $html);
    }

    public function testPintasanBukaDialogDariSenarai(): void
    {
        $data = [
            'title' => 'x', 'menu' => 'pengguna', 'pegawai' => $this->pg, 'syarikat' => [], 'riwayat' => null, 'kembali' => url_to('manager.pengguna'),
            'pengguna' => ['id' => 7, 'first_name' => 'SITI', 'email_address' => 's@x.my', 'phone' => '', 'status' => 1, 'registered_at' => 0, 'last_login' => 0, 'updated_at' => 0],
        ];
        $this->assertStringContainsString('data-buka-dialog-auto="dialog-nyahaktif"', view('manager/pengguna/lihat', $data + ['buka' => 'dialog-nyahaktif']));

        $data['pengguna']['status'] = 0;   // sudah tidak aktif: dialog nyahaktif tidak dibuka
        $this->assertStringNotContainsString('data-buka-dialog-auto', view('manager/pengguna/lihat', $data + ['buka' => 'dialog-nyahaktif']));
    }

    public function testMaklumatPenggunaDanDialog(): void
    {
        $html = view('manager/pengguna/lihat', [
            'title' => 'Maklumat Pengguna', 'menu' => 'pengguna', 'pegawai' => $this->pg,
            'pengguna' => ['id' => 7, 'first_name' => 'SITI', 'email_address' => 's@x.my', 'phone' => '', 'status' => 1, 'registered_at' => 0, 'last_login' => 0, 'updated_at' => 0],
            'syarikat' => [['vid' => 3, 'NamaSyarikat' => 'CIPTA MEGAH', 'NoRujukan' => 'B-1', 'NoSijil' => '2025-0154-A', 'status' => 6, 'StatusSyarikat' => 1, 'TarikhPendaftaran' => '2025-01-01', 'TarikhTamat' => date('Y-m-d', strtotime('+1 year')), 'kategori' => 'Kontraktor']],
            'riwayat' => null,
            'kembali' => url_to('manager.pengguna'),
        ]);

        $this->assertStringContainsString('id="dialog-nyahaktif"', $html);
        $this->assertStringContainsString('name="tindakan" value="nyahaktif"', $html);
        $this->assertStringNotContainsString('name="sebab"', $html);
        $this->assertStringNotContainsString('name="status"', $html);                 // status tidak lagi dalam dialog kemas kini
        $this->assertStringNotContainsString('Akaun ini tidak aktif', $html);
        $this->assertStringContainsString('CIPTA MEGAH', $html);
        $this->assertStringContainsString('#ee7fac', $html);
        $this->assertStringNotContainsString('Sudah bayar', $html);
        $this->assertStringContainsString('Sah hingga', $html);
        $this->assertStringContainsString('id="dialog-kemaskini"', $html);
        $this->assertStringContainsString('manager/pengguna/7/kata-laluan', $html);
        $this->assertStringContainsString('Belum direkod', $html);
    }
}
