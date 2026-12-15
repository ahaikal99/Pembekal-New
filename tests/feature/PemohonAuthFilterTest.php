<?php

use App\Filters\PemohonAuth;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Filter pemohon menamatkan sesi akaun yang telah dinyahaktifkan (tanpa pangkalan data).
 *
 * @internal
 */
final class PemohonAuthFilterTest extends CIUnitTestCase
{
    private function akaun(?array $user): void
    {
        Factories::injectMock('models', UserModel::class, new class ($user) extends UserModel {
            public function __construct(private ?array $u) {}

            public function select($select = '*', ?bool $escape = null)
            {
                return $this;
            }

            public function find($id = null)
            {
                return $this->u;
            }
        });
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockSession();
        session()->set('pemohon', ['id' => 7, 'nama' => 'SITI', 'email' => 's@x.my']);
    }

    public function testAkaunAktifTeruskan(): void
    {
        $this->akaun(['status' => 1, 'role' => 3]);
        $this->assertNull((new PemohonAuth())->before(service('request')));
        $this->assertTrue(session()->has('pemohon'));
    }

    public function testAkaunDinyahaktifTamatkanSesi(): void
    {
        $this->akaun(['status' => 0, 'role' => 3]);
        $hasil = (new PemohonAuth())->before(service('request'));

        $this->assertInstanceOf(RedirectResponse::class, $hasil);
        $this->assertFalse(session()->has('pemohon'));
    }

    public function testHalamanLogMasukBenarkanSelepasSesiDitamatkan(): void
    {
        $this->akaun(['status' => 0, 'role' => 3]);
        $this->assertNull((new PemohonAuth())->before(service('request'), ['tetamu']));   // tidak dihantar ke papan pemuka
        $this->assertFalse(session()->has('pemohon'));
    }
}
