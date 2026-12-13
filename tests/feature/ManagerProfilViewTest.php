<?php

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Halaman profil & tetapan pegawai (tanpa pangkalan data).
 *
 * @internal
 */
final class ManagerProfilViewTest extends CIUnitTestCase
{
    private array $akaun = [
        'id' => 1, 'first_name' => 'KHAMSIAH <i>BT</i> ISA', 'username' => 'K00033', 'email_address' => 'k@paip.com.my', 'phone' => '0123456789',
        'role' => 7, 'status' => 1, 'GredJawatan' => 'EX1', 'last_login' => 1797904000, 'registered_at' => 0, 'updated_at' => 1,
        'nama_peranan' => 'Ketua Bahagian', 'nama_bahagian' => 'Teknologi Maklumat', 'nama_jawatan' => 'Pengurus',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        helper('borang');
        $this->mockSession();
        \CodeIgniter\Config\Factories::injectMock('models', \App\Models\MenuPegawaiModel::class, new class () extends \App\Models\MenuPegawaiModel {
            public function __construct() {}

            public function berkesan(int $role, int $userId): array
            {
                return [1, 8, 10, 24, 16];
            }
        });
        session()->set('pegawai', ['id' => 1, 'nama' => 'KHAMSIAH', 'username' => 'K00033', 'email' => 'k@paip.com.my', 'role' => 7, 'peranan' => 'Ketua Bahagian']);
    }

    public function testProfil(): void
    {
        $html = view('manager/profil', ['title' => 'Profil', 'menu' => 'profil', 'pegawai' => session('pegawai'), 'akaun' => $this->akaun]);

        $this->assertStringContainsString('Teknologi Maklumat', $html);
        $this->assertStringContainsString('name="telefon"', $html);           // hanya telefon boleh diubah
        $this->assertStringNotContainsString('name="email', $html);           // e-mel dikunci
        $this->assertStringNotContainsString('1970', $html);                   // cap masa tidak sah diabaikan
        $this->assertStringNotContainsString('<i>BT</i>', $html);              // nama di-escape
    }

    public function testTetapanSyaratKataLaluan(): void
    {
        $html = view('manager/tetapan', ['title' => 'Tetapan', 'menu' => 'tetapan', 'pegawai' => session('pegawai'), 'akaun' => $this->akaun]);

        $this->assertStringContainsString('data-rule="simbol"', $html);
        $this->assertStringContainsString('name="kata_laluan_semasa"', $html);
        $this->assertStringContainsString('manager/tetapan/kata-laluan', $html);
    }

    public function testPeraturanKataLaluanPegawaiWajibSimbol(): void
    {
        $v = service('validation');
        $v->setRules(['password' => UserModel::peraturanKataLaluanPegawai()]);
        $this->assertFalse($v->run(['password' => 'Paip2026x']));
        $v->reset();
        $v->setRules(['password' => UserModel::peraturanKataLaluanPegawai()]);
        $this->assertTrue($v->run(['password' => 'Paip2026x!']));
    }
}
