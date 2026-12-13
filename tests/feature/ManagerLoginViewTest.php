<?php

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Halaman log masuk portal pegawai (/manager).
 *
 * @internal
 */
final class ManagerLoginViewTest extends CIUnitTestCase
{
    public function testHalamanLogMasukPegawai(): void
    {
        $this->mockSession();
        $html = view('manager/auth/login', ['title' => 'Log Masuk Pegawai']);

        $this->assertStringContainsString('Log masuk pegawai', $html);
        $this->assertStringContainsString('name="identiti"', $html);
        $this->assertStringContainsString('name="password"', $html);
        $this->assertStringContainsString('manager/log-masuk', $html);
        $this->assertStringContainsString('latar-grid-pegawai', $html);
        // Tiada pautan daftar akaun / laman utama pemohon
        $this->assertStringNotContainsString('Daftar sekarang', $html);
    }

    public function testPeranPemohonTidakTermasukPegawai(): void
    {
        $this->assertNotContains(UserModel::ROLE_PEMOHON, UserModel::ROLE_PEGAWAI);
    }
}
