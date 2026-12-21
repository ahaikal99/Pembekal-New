<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DashboardViewTest extends CIUnitTestCase
{
    private array $user = [
        'id'            => 1,
        'first_name'    => 'Nur Aisyah binti Abdullah',
        'email_address' => 'aisyah@contoh.com.my',
        'phone'         => '0123456789',
        'registered_at' => 1796904000,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockSession();
        session()->set('pemohon', ['id' => 1, 'nama' => $this->user['first_name'], 'email' => $this->user['email_address']]);
    }

    private function item(array $ganti): array
    {
        return $ganti + [
            'vid' => 1, 'no_rujukan' => 'PAIP-2026-00001', 'nama_syarikat' => 'Syarikat Contoh Sdn. Bhd.', 'no_ssm' => '202301045678',
            'kategori' => 'Kontraktor', 'kategori_kod' => 'A', 'tarikh_daftar' => '2026-11-18', 'tarikh_tamat' => null, 'no_sijil' => '',
            'status_kod' => 1, 'status_label' => 'Terima Permohonan (Proses Semak)', 'keadaan' => 'proses', 'langkah' => 1,
            'ulasan' => null, 'ulasan_tarikh' => null,
        ];
    }

    private function render(array $permohonan): string
    {
        $html = view('pemohon/dashboard', ['title' => 'Papan Pemuka', 'user' => $this->user, 'permohonan' => $permohonan], ['saveData' => false]);

        // Simpan HTML untuk pratonton jika diminta (cth. DASHBOARD_PREVIEW=/tmp/x)
        if ($fail = getenv('DASHBOARD_PREVIEW')) {
            file_put_contents($fail . ($permohonan === [] ? '-kosong' : '') . '.html', $html);
        }

        return $html;
    }

    public function testKeadaanKosong(): void
    {
        $html = $this->render([]);

        $this->assertStringContainsString('Belum ada permohonan', $html);
        $this->assertStringNotContainsString('Pendaftaran berulang', $html);
    }

    public function testSemuaKeadaanDipaparkan(): void
    {
        $html = $this->render([
            $this->item(['vid' => 1, 'nama_syarikat' => 'Syarikat Air Jernih Sdn. Bhd.', 'keadaan' => 'aktif', 'langkah' => 4, 'status_kod' => 6, 'status_label' => 'Sudah Bayar', 'tarikh_tamat' => '2027-11-17', 'no_sijil' => 'S-123']),
            $this->item(['vid' => 2, 'nama_syarikat' => 'Pahang Paip & Injap Enterprise', 'kategori' => 'Pembekal/Pengilang', 'kategori_kod' => 'C', 'keadaan' => 'kemaskini', 'langkah' => 1,
                'ulasan' => "Perkara / Dokumen yang tidak lengkap adalah seperti berikut:\nPerkara A.1 Profail Syarikat (Carta Organisasi)\nPerkara B.5 Borang Annual Return", 'ulasan_tarikh' => '2026-12-05']),
            $this->item(['vid' => 3, 'nama_syarikat' => 'Kuantan Kimia Rawatan Sdn. Bhd.', 'kategori' => 'Pembekal/Pengilang', 'kategori_kod' => 'C', 'keadaan' => 'proses', 'langkah' => 2, 'status_kod' => 2, 'status_label' => 'Semakan Selesai (Proses Kelulusan)']),
            $this->item(['vid' => 4, 'nama_syarikat' => 'Temerloh Jurutera Awam', 'keadaan' => 'kemaskini', 'langkah' => 1, 'ulasan_oleh' => 'penyemak', 'status_kod' => 4, 'status_label' => 'Ditolak',
                'ulasan' => 'Sijil SSM telah tamat tempoh', 'ulasan_tarikh' => '2026-12-19']),
            $this->item(['vid' => 5, 'nama_syarikat' => 'Bentong Bekalan Am', 'kategori' => 'Kontraktor & Pembekal', 'kategori_kod' => 'E', 'keadaan' => 'tamat', 'langkah' => 4, 'status_kod' => 5, 'status_label' => 'Terima Hardcopy (Permohonan) / Selesai', 'tarikh_tamat' => '2024-03-01', 'perlu_baharui' => true]),
            $this->item(['vid' => 7, 'keadaan' => 'bayaran', 'langkah' => 3, 'status_kod' => 5, 'status_label' => 'Telah Diluluskan']),
            $this->item(['vid' => 6, 'nama_syarikat' => 'Raub Teknik Enterprise', 'keadaan' => 'draf', 'langkah' => 0, 'status_kod' => 0, 'status_label' => 'Belum Hantar']),
        ]);

        $this->assertStringContainsString('href="' . url_to('pemohon.sijil.cetak', 1) . '"', $html);
        $this->assertSame(1, substr_count($html, 'Cetak Sijil<'), 'Butang cetak sijil hanya untuk syarikat aktif');
        $this->assertStringContainsString('Ulasan pegawai', $html);
        $this->assertStringContainsString('Perkara A.1 Profail Syarikat', $html);
        $this->assertStringContainsString('Perlu Kemaskini', $html);
        $this->assertSame(1, substr_count($html, 'href="' . url_to('pemohon.bayaran', 7) . '"'));
        $this->assertSame(1, substr_count($html, 'Buat Bayaran'));
        $this->assertSame(1, substr_count($html, 'href="' . url_to('pemohon.bayaran', 5) . '"'));
        $this->assertSame(1, substr_count($html, 'Bayar Pembaharuan'));
        $this->assertSame(1, substr_count($html, 'border-red-300'));
        $this->assertStringContainsString('Ulasan penyemak', $html);
        $this->assertStringContainsString('Sijil SSM telah tamat tempoh', $html);
        $this->assertStringNotContainsString('Ditolak', $html);
        $this->assertStringContainsString('Tamat Tempoh', $html);
        $this->assertStringContainsString('Pergerakan proses permohonan', $html);
    }

    public function testDataPermohonanDiEscape(): void
    {
        $html = view('pemohon/dashboard', ['title' => 'x', 'user' => $this->user, 'permohonan' => [
            $this->item(['no_rujukan' => '<script>x</script>', 'nama_syarikat' => 'Ujian <b>XSS</b>', 'keadaan' => 'kemaskini', 'ulasan' => '<img src=x onerror=alert(1)>']),
        ]], ['saveData' => false]);

        $this->assertStringNotContainsString('<script>x</script>', $html);
        $this->assertStringNotContainsString('<b>XSS</b>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
    }
}
