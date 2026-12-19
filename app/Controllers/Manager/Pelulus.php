<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Libraries\PenghantarEmel;
use App\Libraries\StatusPermohonan;
use App\Models\KaunterModel;
use App\Models\MenuPegawaiModel;
use App\Models\PelulusModel;
use App\Models\PenyemakModel;
use App\Models\RujukanModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pelulus: menu "Tindakan Pelulus" (ID 6, termasuk tab Dibuka Kemas Kini & Semakan Kemas Kini)
 * dan "Telah Diluluskan" (ID 7). Pelulus meneliti permohonan yang disemak lengkap dan
 * kemas kini syarikat berdaftar, lalu meluluskan atau menolaknya.
 */
class Pelulus extends ManagerController
{
    use PaparanPermohonan;

    public const MENU_TINDAKAN  = 6;
    public const MENU_DILULUSKAN = 7;
    private const MODUL_LOG     = 'Pelulus';
    private const MAKS_ULASAN   = 255;

    protected $helpers = ['borang'];

    private function model(): PelulusModel
    {
        return model(PelulusModel::class);
    }

    /** @return list<int> */
    private function akses(array $pegawai): array
    {
        $m = model(MenuPegawaiModel::class);

        return array_values(array_filter(
            [self::MENU_TINDAKAN, self::MENU_DILULUSKAN],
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
            'diluluskan' => url_to('manager.pelulus.diluluskan'),
            'kemaskini'  => url_to('manager.pelulus.kemaskini'),
            'semakan'    => url_to('manager.pelulus.semakan'),
            default      => url_to('manager.pelulus'),
        };
    }

    // ------------------------------------------------------------------
    // Senarai
    // ------------------------------------------------------------------

    public function index(): string
    {
        return $this->senarai('tindakan');
    }

    public function diluluskan(): string
    {
        return $this->senarai('diluluskan');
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
        $pegawai = $this->wajibMenu(PelulusModel::TAB[$tab][3]);
        $akses   = $this->akses($pegawai);

        $semuaKategori = array_column(model(RujukanModel::class)->kategori(), 'nama', 'id');
        $carian   = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $kategori = (int) $this->request->getGet('kategori');
        $kategori = isset($semuaKategori[$kategori]) ? $kategori : 0;
        $per      = (int) $this->request->getGet('per');
        $per      = in_array($per, PelulusModel::PER_HALAMAN, true) ? $per : PelulusModel::PER_HALAMAN[0];
        $halaman  = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senarai($tab, $carian, $kategori, $halaman, $per);
        $jumlahMuka = max(1, (int) ceil($jumlah / $per));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senarai($tab, $carian, $kategori, $halaman, $per);
        }

        return view('manager/pelulus/index', [
            'title'      => PelulusModel::TAB[$tab][0],
            'menu'       => $tab === 'diluluskan' ? 'pelulus-diluluskan' : 'pelulus',
            'pegawai'    => $pegawai,
            'tab'        => $tab,
            'tabBoleh'   => array_keys(array_filter(PelulusModel::TAB, static fn (array $t) => in_array($t[3], $akses, true))),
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
    // Paparan & keputusan
    // ------------------------------------------------------------------

    /** Status menunggu keputusan pelulus (kedua-dua jadual sepadan). */
    private static function menunggu(array $p): bool
    {
        $s = (int) $p['status'];

        return in_array($s, PelulusModel::STATUS_MENUNGGU, true) && (int) ($p['status_master'] ?? -1) === $s;
    }

    /**
     * Permohonan & akses: menunggu keputusan perlukan menu Tindakan Pelulus; status lain boleh
     * dibuka oleh pegawai menu 6 atau 7.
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

        $p = ctype_digit($vid) ? model(PenyemakModel::class)->cari((int) $vid) : null;
        if ($p === null) {
            throw new RedirectException(redirect()->to(self::laluanTab(in_array(self::MENU_TINDAKAN, $akses, true) ? 'tindakan' : 'diluluskan'))->with('warning', 'Permohonan tidak ditemui.'));
        }
        if (in_array((int) $p['status'], PelulusModel::STATUS_MENUNGGU, true) && ! in_array(self::MENU_TINDAKAN, $akses, true)) {
            self::tolak();
        }

        return [$pegawai, $p, $akses];
    }

    public function lihat(string $vid): string
    {
        [$pegawai, $p, $akses] = $this->permohonan($vid);
        $tab = match ((int) $p['status']) {
            PelulusModel::STATUS_DISEMAK           => 'tindakan',
            PelulusModel::STATUS_DIBUKA_KEMASKINI  => 'kemaskini',
            StatusPermohonan::AKTIF_DIHANTAR,
            StatusPermohonan::AKTIF_DISEMAK        => 'semakan',
            default                                => 'diluluskan',
        };
        if (! in_array(PelulusModel::TAB[$tab][3], $akses, true)) {
            $tab = in_array(self::MENU_TINDAKAN, $akses, true) ? 'tindakan' : 'diluluskan';
        }

        return view('manager/penyemak/lihat', $this->dataPaparan($p) + [
            'title'         => 'Kelulusan Permohonan',
            'menu'          => $tab === 'diluluskan' ? 'pelulus-diluluskan' : 'pelulus',
            'pegawai'       => $pegawai,
            'peranan'       => 'pelulus',
            'boleh'         => false,
            'bolehLulus'    => self::menunggu($p) && in_array(self::MENU_TINDAKAN, $akses, true),
            'laluanDokumen' => static fn (string $j): string => url_to('manager.pelulus.dokumen', (int) $p['vid'], $j),
            'kembali'       => self::laluanTab($tab),
        ]);
    }

    public function dokumen(string $vid, string $jenis): ResponseInterface
    {
        [, $p] = $this->permohonan($vid);

        return $this->hidangDokumen($p, $jenis);
    }

    public function keputusan(string $vid): RedirectResponse
    {
        [$pegawai, $p] = $this->permohonan($vid, true);
        $vidInt = (int) $p['vid'];
        $lihat  = url_to('manager.pelulus.lihat', $vidInt);
        if (! self::menunggu($p)) {
            return redirect()->to($lihat)->with('warning', 'Permohonan ini tidak lagi menunggu keputusan pelulus.');
        }

        $semasa    = (int) $p['status'];
        $keputusan = strtoupper(trim((string) $this->request->getPost('keputusan_lulus')));
        $ulasan    = trim((string) preg_replace('/\s+/', ' ', (string) $this->request->getPost('ulasan_lulus')));
        $ralat     = [];
        if (! in_array($keputusan, PelulusModel::KEPUTUSAN, true)) {
            $ralat['keputusan_lulus'] = 'Sila pilih keputusan.';
        }
        if ($ulasan === '') {
            $ralat['ulasan_lulus'] = 'Sila masukkan ulasan pelulus.';
        } elseif (mb_strlen($ulasan) > self::MAKS_ULASAN) {
            $ralat['ulasan_lulus'] = 'Maksimum ' . self::MAKS_ULASAN . ' aksara.';
        }
        if ($this->request->getPost('akuan_lulus') !== '1') {
            $ralat['akuan_lulus'] = 'Sila tandakan akuan pelulus.';
        }
        if ($ralat !== []) {
            return redirect()->to($lihat . '#pelulus')->withInput()->with('errors', $ralat);
        }

        $butiran = model(KaunterModel::class)->butiranPegawai((int) $pegawai['id']);
        $status  = $this->model()->simpanKeputusan($vidInt, $semasa, $keputusan, $ulasan, [
            'loid'       => (int) $pegawai['id'],
            'nama_penuh' => (string) $pegawai['nama'],
            'jawatan'    => $butiran['jawatan'] !== '' ? $butiran['jawatan'] : (string) ($pegawai['peranan'] ?? ''),
            'bahagian'   => $butiran['bahagian'],
            'role'       => (int) $pegawai['role'],
        ]);
        $dibayar = $status === PelulusModel::STATUS_DILULUSKAN && model(PenyemakModel::class)->pembaharuanDibayar($vidInt);

        LogSistem::catat('Keputusan Pelulus: ' . $keputusan, self::MODUL_LOG, ['vid' => $vidInt, 'syarikat' => $p['NamaSyarikat'], 'ulasan' => $ulasan, 'status_asal' => $semasa, 'status_baharu' => $status, 'pembaharuan_dibayar' => $dibayar], (int) $pegawai['id'], $status === false ? 'failed' : 'success');

        if ($status === false) {
            return redirect()->to($lihat)->with('warning', 'Keputusan tidak disimpan kerana permohonan ini telah diproses.');
        }

        $nama  = (string) $p['NamaSyarikat'];
        $mesej = match ($status) {
            PelulusModel::STATUS_DILULUSKAN => $dibayar
                ? 'Pembaharuan ' . $nama . ' diluluskan dan telah dibayar. Pengaktifan sijil perlu diselesaikan melalui modul Sijil.'
                : 'Permohonan ' . $nama . ' telah diluluskan. Pemohon perlu membuat bayaran yuran untuk diaktifkan.',
            PelulusModel::STATUS_DIPULANGKAN      => 'Permohonan ' . $nama . ' telah dipulangkan kepada pemohon untuk dikemas kini.',
            PelulusModel::STATUS_AKTIF            => 'Kemas kini ' . $nama . ' telah diluluskan. Syarikat kekal aktif.',
            PelulusModel::STATUS_DIBUKA_KEMASKINI => 'Kemas kini ' . $nama . ' telah dipulangkan kepada syarikat untuk dibetulkan.',
            default                               => 'Keputusan telah disimpan.',
        };
        $hasil = redirect()->to(self::laluanTab($semasa !== PelulusModel::STATUS_DISEMAK ? 'semakan' : 'tindakan'))->with('success', $mesej);

        // Emel makluman: lulus (templat Permohonan Diluluskan) / dipulangkan (Perlu Dikemas Kini)
        $templat = match ($status) {
            PelulusModel::STATUS_DILULUSKAN, PelulusModel::STATUS_AKTIF              => 'application_approved',
            PelulusModel::STATUS_DIPULANGKAN, PelulusModel::STATUS_DIBUKA_KEMASKINI => 'application_update_required',
            default                                                                 => null,
        };

        return $templat === null ? $hasil : $this->maklumPemohon($p, $templat, $ulasan, $hasil);
    }

    private function maklumPemohon(array $p, string $templat, string $ulasan, RedirectResponse $hasil): RedirectResponse
    {
        $emel = trim((string) ($p['emel_pemohon'] ?: $p['Email']));
        if ($emel === '' || ! filter_var($emel, FILTER_VALIDATE_EMAIL)) {
            return $hasil->with('info', 'Emel makluman tidak dihantar kerana pemohon tiada alamat emel yang sah.');
        }

        $penghantar = Factories::libraries(PenghantarEmel::class);
        $berjaya    = $penghantar->hantarTemplat($templat, $emel, [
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
