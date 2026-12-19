<?php

namespace App\Controllers\Manager;

use App\Libraries\DokumenPermohonan;
use App\Libraries\LampiranAduan;
use App\Libraries\LogSistem;
use App\Libraries\PenghantarEmel;
use App\Models\KaunterModel;
use App\Models\MenuPegawaiModel;
use App\Models\PenyemakModel;
use App\Models\PermohonanModel;
use App\Models\RujukanModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Penyemak: menu "Tindakan Penyemak" (ID 4, termasuk tab Dibuka Kemas Kini & Semakan Kemas Kini)
 * dan "Telah Disemak" (ID 5). Penyemak melihat permohonan penuh, menanda senarai semak,
 * merekod semakan pihak ketiga dan membuat keputusan LENGKAP / TIDAK LENGKAP.
 */
class Penyemak extends ManagerController
{
    public const MENU_TINDAKAN = 4;
    public const MENU_DISEMAK  = 5;
    private const MODUL_LOG    = 'Penyemak';
    private const MAKS_ULASAN  = 255;

    protected $helpers = ['borang'];

    private function model(): PenyemakModel
    {
        return model(PenyemakModel::class);
    }

    /** @return list<int> */
    private function akses(array $pegawai): array
    {
        $m = model(MenuPegawaiModel::class);

        return array_values(array_filter(
            [self::MENU_TINDAKAN, self::MENU_DISEMAK],
            static fn (int $id) => $m->boleh($id, (int) $pegawai['role'], (int) $pegawai['id']),
        ));
    }

    private static function tolak(): never
    {
        throw new RedirectException(redirect()->route('manager.dashboard')->with('warning', 'Anda tidak mempunyai akses kepada halaman tersebut.'));
    }

    public static function laluanTab(string $tab): string
    {
        return match ($tab) {
            'disemak'   => url_to('manager.penyemak.disemak'),
            'kemaskini' => url_to('manager.penyemak.kemaskini'),
            'semakan'   => url_to('manager.penyemak.semakan'),
            default     => url_to('manager.penyemak'),
        };
    }

    // ------------------------------------------------------------------
    // Senarai
    // ------------------------------------------------------------------

    public function index(): string
    {
        return $this->senarai('tindakan');
    }

    public function disemak(): string
    {
        return $this->senarai('disemak');
    }

    public function kemaskini(): string
    {
        return $this->senarai('kemaskini');
    }

    public function semakan(): string
    {
        return $this->senarai('semakan');
    }

    private function senarai(string $tab): string
    {
        $pegawai = $this->wajibMenu(PenyemakModel::TAB[$tab][3]);
        $akses   = $this->akses($pegawai);

        $semuaKategori = array_column(model(RujukanModel::class)->kategori(), 'nama', 'id');
        $carian   = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $kategori = (int) $this->request->getGet('kategori');
        $kategori = isset($semuaKategori[$kategori]) ? $kategori : 0;
        $per      = (int) $this->request->getGet('per');
        $per      = in_array($per, PenyemakModel::PER_HALAMAN, true) ? $per : PenyemakModel::PER_HALAMAN[0];
        $halaman  = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senarai($tab, $carian, $kategori, $halaman, $per);
        $jumlahMuka = max(1, (int) ceil($jumlah / $per));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senarai($tab, $carian, $kategori, $halaman, $per);
        }

        return view('manager/penyemak/index', [
            'title'      => PenyemakModel::TAB[$tab][0],
            'menu'       => $tab === 'disemak' ? 'penyemak-disemak' : 'penyemak',
            'pegawai'    => $pegawai,
            'tab'        => $tab,
            'tabBoleh'   => array_keys(array_filter(PenyemakModel::TAB, static fn (array $t) => in_array($t[3], $akses, true))),
            'laluanTab'  => self::laluanTab(...),
            'statistik'  => $this->model()->statistik(),
            'senarai'    => $senarai,
            'jumlah'     => $jumlah,
            'halaman'    => $halaman,
            'jumlahMuka' => $jumlahMuka,
            'perHalaman' => $per,
            'carian'     => $carian,
            'kategori'   => $kategori,
            'pilihanKategori' => $semuaKategori,
        ]);
    }

    // ------------------------------------------------------------------
    // Paparan permohonan
    // ------------------------------------------------------------------

    /**
     * Permohonan & akses: status 2 perlukan menu Tindakan Penyemak; status lain (rekod untuk
     * rujukan) boleh dibuka oleh pegawai menu 4 atau 5.
     *
     * @return array{0: array, 1: array, 2: list<int>}
     */
    private function permohonan(string $vid, bool $wajibTindakan = false): array
    {
        $pegawai = $this->pegawai();
        $akses   = $this->akses($pegawai);
        if ($akses === [] || ($wajibTindakan && ! in_array(self::MENU_TINDAKAN, $akses, true))) {
            self::tolak();
        }

        $p = ctype_digit($vid) ? $this->model()->cari((int) $vid) : null;
        if ($p === null) {
            throw new RedirectException(redirect()->to(self::laluanTab(in_array(self::MENU_TINDAKAN, $akses, true) ? 'tindakan' : 'disemak'))->with('warning', 'Permohonan tidak ditemui.'));
        }
        if ((int) $p['status'] === PenyemakModel::STATUS_DITERIMA && ! in_array(self::MENU_TINDAKAN, $akses, true)) {
            self::tolak();
        }

        return [$pegawai, $p, $akses];
    }

    /** Permohonan boleh disemak: kedua-dua jadual berstatus 2 (Telah Diterima). */
    private static function bolehSemak(array $p): bool
    {
        return (int) $p['status'] === PenyemakModel::STATUS_DITERIMA && (int) ($p['status_master'] ?? -1) === PenyemakModel::STATUS_DITERIMA;
    }

    public function lihat(string $vid): string
    {
        [$pegawai, $p, $akses] = $this->permohonan($vid);
        $vidInt = (int) $p['vid'];
        $pm     = model(PermohonanModel::class);
        $rujukan = model(RujukanModel::class);

        $perniagaan = $pm->perniagaan($vidInt);
        $vbid       = (int) ($perniagaan['vbid'] ?? 0);
        $daftar     = $pm->pendaftaran($vidInt);
        $vrid       = (int) ($daftar['vrid'] ?? 0);
        $boleh      = self::bolehSemak($p) && in_array(self::MENU_TINDAKAN, $akses, true);
        $tab        = match ((int) $p['status']) {
            PenyemakModel::STATUS_DITERIMA          => 'tindakan',
            PenyemakModel::STATUS_DIBUKA_KEMASKINI  => 'kemaskini',
            PenyemakModel::STATUS_SEMAKAN_KEMASKINI => 'semakan',
            default                                 => 'disemak',
        };
        if (! in_array(PenyemakModel::TAB[$tab][3], $akses, true)) {
            $tab = in_array(self::MENU_TINDAKAN, $akses, true) ? 'tindakan' : 'disemak';
        }

        return view('manager/penyemak/lihat', [
            'title'       => 'Semakan Permohonan',
            'menu'        => $tab === 'disemak' ? 'penyemak-disemak' : 'penyemak',
            'pegawai'     => $pegawai,
            'p'           => $p,
            'perniagaan'  => $perniagaan,
            'senarai'     => $vbid > 0 ? array_map(static fn (string $j) => $pm->senarai($j, $vbid), array_combine(array_keys(PermohonanModel::SENARAI), array_keys(PermohonanModel::SENARAI))) : array_fill_keys(array_keys(PermohonanModel::SENARAI), []),
            'daftar'      => $daftar,
            'kkm'         => $vrid > 0 ? $pm->kodKkm($vrid) : [],
            'cidb'        => $vrid > 0 ? $this->model()->cidb($vrid) : [],
            'span'        => $vrid > 0 ? $pm->span($vrid) : [],
            'semak'       => $pm->semak($vidInt),
            'pihakKetiga' => $this->model()->pihakKetiga($vidInt),
            'keputusan'   => $this->model()->keputusanTerkini($vidInt),
            'rekod'       => $this->model()->rekodUrusan($vidInt),
            'boleh'       => $boleh,
            'bank'        => $rujukan->bank(),
            'jenisKerja'  => $rujukan->jenisKerja(),
            'kembali'     => self::laluanTab($tab),
        ]);
    }

    /** Papar fail sijil yang dimuat naik pemohon. */
    public function dokumen(string $vid, string $jenis): ResponseInterface
    {
        [, $p] = $this->permohonan($vid);
        if (! isset(PermohonanModel::DOKUMEN[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $namaFail = (string) (model(PermohonanModel::class)->pendaftaran((int) $p['vid'])[PermohonanModel::DOKUMEN[$jenis][2]] ?? '');
        $laluan   = $namaFail !== '' ? (new DokumenPermohonan())->laluan($namaFail) : null;
        $mime     = $laluan !== null ? (new LampiranAduan())->jenisSebenar($laluan) : '';
        if ($laluan === null || ! isset(LampiranAduan::JENIS_SAH[$mime])) {
            throw PageNotFoundException::forPageNotFound('Fail tidak dijumpai.');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . rawurlencode(basename($laluan)) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox")
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) file_get_contents($laluan));
    }

    // ------------------------------------------------------------------
    // Tindakan (permohonan status 2 sahaja)
    // ------------------------------------------------------------------

    /** @return array{0: array, 1: array, 2: RedirectResponse} */
    private function untukTindakan(string $vid): array
    {
        [$pegawai, $p] = $this->permohonan($vid, true);
        $kembali = redirect()->to(url_to('manager.penyemak.lihat', (int) $p['vid']));
        if (! self::bolehSemak($p)) {
            throw new RedirectException($kembali->with('warning', 'Permohonan ini tidak lagi menunggu semakan penyemak.'));
        }

        return [$pegawai, $p, $kembali];
    }

    public function simpanSemakan(string $vid): RedirectResponse
    {
        [$pegawai, $p, $kembali] = $this->untukTindakan($vid);
        $kembali = redirect()->to(url_to('manager.penyemak.lihat', (int) $p['vid']) . '#senarai-semak');

        $input   = (array) $this->request->getPost('semakan');
        $semakan = [];
        $kosong  = [];
        foreach (KaunterModel::medanSemak() as $medan) {
            $v = (string) ($input[$medan] ?? '');
            if ($v === '1' || $v === '0') {
                $semakan[$medan] = (int) $v;
            } else {
                $kosong[] = $medan;
            }
        }
        if ($kosong !== []) {
            return $kembali->withInput()->with('semak_kosong', $kosong)
                ->with('warning', 'Sila tandakan Ya atau Tidak bagi semua ' . count(KaunterModel::medanSemak()) . ' dokumen (' . count($kosong) . ' belum ditanda).');
        }

        $this->model()->simpanSemakan((int) $p['vid'], $semakan);
        LogSistem::catat('Simpan Senarai Semak Penyemak', self::MODUL_LOG, ['vid' => (int) $p['vid'], 'semakan_penyemak' => $semakan], (int) $pegawai['id']);

        return $kembali->with('success', 'Senarai semak penyemak telah disimpan.');
    }

    public function tambahPihakKetiga(string $vid): RedirectResponse
    {
        [$pegawai, $p] = $this->untukTindakan($vid);
        $kembali = redirect()->to(url_to('manager.penyemak.lihat', (int) $p['vid']) . '#pihak-ketiga');

        $jenis  = strtoupper(trim((string) $this->request->getPost('jenis_semakan')));
        $ulasan = mb_strtoupper(trim((string) $this->request->getPost('ulasan_pihak')));
        $ralat  = [];
        if (! isset(PenyemakModel::PIHAK_KETIGA[$jenis])) {
            $ralat['jenis_semakan'] = 'Sila pilih agensi.';
        }
        if ($ulasan === '') {
            $ralat['ulasan_pihak'] = 'Sila masukkan hasil semakan.';
        } elseif (mb_strlen($ulasan) > 1000) {
            $ralat['ulasan_pihak'] = 'Maksimum 1000 aksara.';
        }
        if ($ralat !== []) {
            return $kembali->withInput()->with('errors', $ralat)->with('buka_dialog', 'dialog-pihak-ketiga');
        }

        $this->model()->tambahPihakKetiga((int) $p['vid'], (string) $p['NoRujukan'], (int) $pegawai['id'], $jenis, $ulasan);
        LogSistem::catat('Tambah Semakan Pihak Ketiga', self::MODUL_LOG, ['vid' => (int) $p['vid'], 'jenis' => $jenis, 'ulasan' => $ulasan], (int) $pegawai['id']);

        return $kembali->with('success', 'Semakan ' . $jenis . ' telah direkodkan.');
    }

    public function padamPihakKetiga(string $vid, string $sid): RedirectResponse
    {
        [$pegawai, $p] = $this->untukTindakan($vid);
        $kembali = redirect()->to(url_to('manager.penyemak.lihat', (int) $p['vid']) . '#pihak-ketiga');

        if (! ctype_digit($sid) || ! $this->model()->padamPihakKetiga((int) $sid, (int) $p['vid'])) {
            return $kembali->with('warning', 'Rekod semakan tidak ditemui.');
        }
        LogSistem::catat('Padam Semakan Pihak Ketiga', self::MODUL_LOG, ['vid' => (int) $p['vid'], 'sid' => (int) $sid], (int) $pegawai['id']);

        return $kembali->with('success', 'Rekod semakan telah dipadam.');
    }

    public function keputusan(string $vid): RedirectResponse
    {
        [$pegawai, $p, $kembali] = $this->untukTindakan($vid);
        $vidInt = (int) $p['vid'];
        $balik  = redirect()->to(url_to('manager.penyemak.lihat', $vidInt) . '#keputusan');

        $keputusan = strtoupper(trim((string) $this->request->getPost('keputusan')));
        $ulasan    = trim((string) preg_replace('/\s+/', ' ', (string) $this->request->getPost('ulasan')));
        $ralat     = [];
        if (! in_array($keputusan, PenyemakModel::KEPUTUSAN, true)) {
            $ralat['keputusan'] = 'Sila pilih keputusan semakan.';
        }
        if ($ulasan === '') {
            $ralat['ulasan'] = $keputusan === 'TIDAK LENGKAP' ? 'Sila nyatakan perkara yang perlu dikemas kini oleh pemohon.' : 'Sila masukkan ulasan.';
        } elseif (mb_strlen($ulasan) > self::MAKS_ULASAN) {
            $ralat['ulasan'] = 'Maksimum ' . self::MAKS_ULASAN . ' aksara.';
        }
        if ($this->request->getPost('akuan') !== '1') {
            $ralat['akuan'] = 'Sila tandakan akuan semakan.';
        }
        $belum = PenyemakModel::semakanBelumLengkap(model(PermohonanModel::class)->semak($vidInt));
        if ($belum !== []) {
            $ralat['semakan'] = 'Simpan senarai semak penyemak dahulu (' . count($belum) . ' dokumen belum ditanda).';
        }
        if ($ralat !== []) {
            return $balik->withInput()->with('errors', $ralat);
        }

        $butiran = model(KaunterModel::class)->butiranPegawai((int) $pegawai['id']);
        $dibayar = $keputusan === 'LENGKAP' && $this->model()->pembaharuanDibayar($vidInt);
        $status  = $this->model()->simpanKeputusan($vidInt, $keputusan, $ulasan, [
            'loid'       => (int) $pegawai['id'],
            'nama_penuh' => (string) $pegawai['nama'],
            'jawatan'    => $butiran['jawatan'] !== '' ? $butiran['jawatan'] : (string) ($pegawai['peranan'] ?? ''),
            'bahagian'   => $butiran['bahagian'],
            'role'       => (int) $pegawai['role'],
        ], $dibayar);

        LogSistem::catat('Keputusan Penyemak: ' . $keputusan, self::MODUL_LOG, ['vid' => $vidInt, 'syarikat' => $p['NamaSyarikat'], 'ulasan' => $ulasan, 'status_baharu' => $status, 'pembaharuan_dibayar' => $dibayar], (int) $pegawai['id'], $status === false ? 'failed' : 'success');

        if ($status === false) {
            return $kembali->with('warning', 'Keputusan tidak disimpan kerana permohonan ini telah diproses.');
        }

        $mesej = match ($status) {
            PenyemakModel::STATUS_KEMASKINI_SEMULA => 'Permohonan ' . $p['NamaSyarikat'] . ' telah dipulangkan kepada pemohon untuk dikemas kini.',
            PenyemakModel::STATUS_DILULUSKAN       => 'Pembaharuan ' . $p['NamaSyarikat'] . ' disahkan lengkap dan telah dibayar (status Telah Diluluskan). Pengaktifan sijil perlu diselesaikan melalui modul Sijil.',
            default                                => 'Permohonan ' . $p['NamaSyarikat'] . ' disahkan lengkap dan dihantar kepada pelulus.',
        };
        $hasil = redirect()->route('manager.penyemak')->with('success', $mesej);

        if ($status === PenyemakModel::STATUS_KEMASKINI_SEMULA) {
            $hasil = $this->maklumPemohon($p, $ulasan, $hasil);
        }

        return $hasil;
    }

    /** Emel "Permohonan perlu dikemas kini" kepada pemohon (jika templat aktif & SMTP lengkap). */
    private function maklumPemohon(array $p, string $ulasan, RedirectResponse $hasil): RedirectResponse
    {
        $emel = trim((string) ($p['emel_pemohon'] ?: $p['Email']));
        if ($emel === '' || ! filter_var($emel, FILTER_VALIDATE_EMAIL)) {
            return $hasil->with('info', 'Emel makluman tidak dihantar kerana pemohon tiada alamat emel yang sah.');
        }

        $penghantar = Factories::libraries(PenghantarEmel::class);
        $berjaya    = $penghantar->hantarTemplat('application_update_required', $emel, [
            'nama'          => (string) ($p['nama_pemohon'] ?: $p['NamaPegawai'] ?: $p['NamaSyarikat']),
            'email'         => $emel,
            'no_permohonan' => (string) ($p['NoRujukan'] ?: $p['vid']),
            'catatan'       => $ulasan,
        ]);

        return $berjaya
            ? $hasil->with('info', 'Emel makluman telah dihantar kepada ' . $emel . '.')
            : $hasil->with('warning', 'Keputusan disimpan, tetapi emel makluman tidak dihantar: ' . $penghantar->ralat());
    }
}
