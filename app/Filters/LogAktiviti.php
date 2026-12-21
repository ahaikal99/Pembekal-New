<?php

namespace App\Filters;

use App\Libraries\LogSistem;
use App\Models\LogSistemModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Rekod automatik aktiviti ke Log Sistem (seperti hook Activity_logger sistem lama).
 *
 * Semua POST, dan GET yang disenaraikan dalam GET (cetak, buka dokumen, carian), direkod selepas
 * permintaan selesai. Jika pengawal sudah memanggil LogSistem::catat(), tiada rekod kedua dibuat.
 * Laluan POST baharu yang tiada dalam AKTIVITI tetap direkod menggunakan nama laluannya.
 */
class LogAktiviti implements FilterInterface
{
    /** nama laluan POST => [aktiviti, modul] */
    public const AKTIVITI = [
        'semak.status'          => ['Semak Status Permohonan', 'Awam'],
        'pemohon.login.proses'  => ['Log masuk sistem', 'Log Masuk'],
        'pemohon.daftar.proses' => ['Daftar Akaun Pemohon', 'Pendaftaran Akaun'],
        'pemohon.logout'        => ['Log keluar sistem', 'Log Keluar'],
        'pemohon.profil.simpan' => ['Kemas Kini Profil', 'Profil'],
        'pemohon.tetapan.katalaluan' => ['Tukar Kata Laluan', 'Profil'],
        'pemohon.aduan.simpan'  => ['Hantar Aduan', 'Bantuan & Aduan'],
        'pemohon.aduan.balas'   => ['Balas Aduan', 'Bantuan & Aduan'],
        'pemohon.aduan.tutup'   => ['Tutup Aduan', 'Bantuan & Aduan'],
        'pemohon.syarikat.semak'  => ['Semak No. Syarikat', 'Daftar Syarikat'],
        'pemohon.syarikat.tukar'  => ['Tukar No. Syarikat', 'Daftar Syarikat'],
        'pemohon.syarikat.simpan' => ['Daftar Syarikat', 'Daftar Syarikat'],
        'pemohon.permohonan.latar'          => ['Kemaskini Maklumat Latar Belakang', 'Permohonan'],
        'pemohon.permohonan.perniagaan'     => ['Kemaskini Maklumat Perniagaan', 'Permohonan'],
        'pemohon.permohonan.senarai'        => ['Simpan Senarai Maklumat Perniagaan', 'Permohonan'],
        'pemohon.permohonan.senarai.padam'  => ['Padam Senarai Maklumat Perniagaan', 'Permohonan'],
        'pemohon.permohonan.dokumen'        => ['Muat Naik Dokumen', 'Permohonan'],
        'pemohon.permohonan.dokumen.padam'  => ['Padam Dokumen', 'Permohonan'],
        'pemohon.permohonan.pendaftaran'    => ['Simpan Maklumat Pendaftaran', 'Permohonan'],
        'pemohon.permohonan.pendaftaran.padam' => ['Padam Maklumat Pendaftaran', 'Permohonan'],
        'pemohon.permohonan.semak'          => ['Simpan Senarai Semak', 'Permohonan'],
        'pemohon.permohonan.hantar'         => ['Hantar Permohonan', 'Permohonan'],
        'pemohon.bayaran.mula'              => ['Mula Bayaran', 'Bayaran'],
        'pemohon.bayaran.simulasi.hasil'    => ['Keputusan Bayaran (Simulasi)', 'Bayaran'],

        'manager.login.proses'       => ['Log masuk sistem', 'Log Masuk'],
        'manager.logout'             => ['Log keluar sistem', 'Log Keluar'],
        'manager.profil.simpan'      => ['Kemas Kini Profil', 'Profil'],
        'manager.tetapan.katalaluan' => ['Tukar Kata Laluan', 'Profil'],
        'manager.tetapanmenu.simpan' => ['Simpan Tetapan Menu', 'Tetapan Menu'],
        'manager.tetapanbayaran.simpan' => ['Kemas Kini Amaun Bayaran', 'Tetapan Bayaran'],
        'manager.pengguna.tambah'     => ['Tambah Akaun Pengguna', 'Pengguna'],
        'manager.pengguna.kemaskini'  => ['Kemas Kini Maklumat Pengguna', 'Pengguna'],
        'manager.pengguna.status'     => ['Tukar Status Akaun Pengguna', 'Pengguna'],
        'manager.pengguna.katalaluan' => ['Set Semula Kata Laluan Pengguna', 'Pengguna'],
        'manager.pegawai.tambah'      => ['Tambah Akaun Pegawai', 'Pegawai'],
        'manager.pegawai.kemaskini'   => ['Kemas Kini Maklumat Pegawai', 'Pegawai'],
        'manager.pegawai.status'      => ['Tukar Status Akaun Pegawai', 'Pegawai'],
        'manager.pegawai.katalaluan'  => ['Set Semula Kata Laluan Pegawai', 'Pegawai'],
        'manager.notis.simpan'        => ['Cipta Notis', 'Notis Pengumuman'],
        'manager.notis.kemaskini'     => ['Kemas Kini Notis', 'Notis Pengumuman'],
        'manager.notis.status'        => ['Tukar Status Notis', 'Notis Pengumuman'],
        'manager.notis.padam'         => ['Padam Notis', 'Notis Pengumuman'],
        'manager.semakandata.tetapkan' => ['Tetapkan Semula Pengguna', 'Semakan Data'],
        'manager.semakandata.status'   => ['Set Semula Status', 'Semakan Data'],
        'manager.semakandata.tamat'    => ['Tamat Tempoh', 'Semakan Data'],
        'manager.kodbidang.simpan'    => ['Simpan Kod Bidang', 'Kod Bidang'],
        'manager.kodbidang.padam'     => ['Padam Kod Bidang', 'Kod Bidang'],
        'manager.lokasi.simpan'       => ['Simpan Negeri / Bandar', 'Negeri & Bandar'],
        'manager.lokasi.padam'        => ['Padam Negeri / Bandar', 'Negeri & Bandar'],
        'manager.kaunter.terima'      => ['Sah Terima Dokumen Permohonan', 'Kaunter'],
        'manager.penyemak.semak'      => ['Simpan Senarai Semak Penyemak', 'Penyemak'],
        'manager.penyemak.pihakketiga' => ['Tambah Semakan Pihak Ketiga', 'Penyemak'],
        'manager.penyemak.pihakketiga.padam' => ['Padam Semakan Pihak Ketiga', 'Penyemak'],
        'manager.penyemak.keputusan'  => ['Keputusan Penyemak', 'Penyemak'],
        'manager.pelulus.keputusan'   => ['Keputusan Pelulus', 'Pelulus'],
        'manager.tiket.balas'         => ['Balas Tiket', 'Tiket Bantuan'],
        'manager.tiket.status'        => ['Tukar Status Tiket', 'Tiket Bantuan'],
        'manager.tiket.jabatan'       => ['Pindah Jabatan Tiket', 'Tiket Bantuan'],
        'manager.tiket.nota'          => ['Tambah Nota Tiket', 'Tiket Bantuan'],
        'manager.tetapansistem.simpan'     => ['Kemas Kini Tetapan Sistem', 'Tetapan Sistem'],
        'manager.tetapansistem.tamat'      => ['Kemas Kini Tamat Tempoh', 'Tetapan Sistem'],
        'manager.tetapansistem.sesi'       => ['Tamatkan Sesi Pengguna', 'Tetapan Sistem'],
        'manager.tetapansistem.katalaluan' => ['Wajibkan Tukar Kata Laluan', 'Tetapan Sistem'],
        'manager.tetapansmtp.simpan'  => ['Kemas Kini Tetapan SMTP', 'Tetapan SMTP'],
        'manager.tetapansmtp.uji'     => ['Hantar Emel Ujian SMTP', 'Tetapan SMTP'],
        'manager.templatemel.simpan'  => ['Kemas Kini Templat Emel', 'Templat Emel'],
        'manager.templatemel.asal'    => ['Pulih Templat Emel Asal', 'Templat Emel'],
        'manager.oneoff.simpan'       => ['Tambah Permohonan One-Off', 'One-Off'],
        'manager.oneoff.kemaskini'    => ['Kemas Kini Permohonan One-Off', 'One-Off'],
        'manager.oneoff.keputusan'    => ['Keputusan One-Off', 'One-Off'],
    ];

    /** nama laluan GET yang dianggap aktiviti (bukan sekadar membuka halaman) => [aktiviti, modul] */
    public const GET = [
        'pemohon.aduan.lampiran'           => ['Buka Lampiran Aduan', 'Bantuan & Aduan'],
        'pemohon.aduan.lampiran.balasan'   => ['Buka Lampiran Aduan', 'Bantuan & Aduan'],
        'pemohon.permohonan.dokumen.lihat' => ['Buka Dokumen', 'Permohonan'],
        'pemohon.permohonan.cetak'         => ['Cetak Permohonan', 'Permohonan'],
        'pemohon.permohonan.cetak.borang'  => ['Cetak Borang', 'Permohonan'],
        'pemohon.bayaran.resit.cetak'      => ['Cetak Resit Rasmi', 'Bayaran'],
        'pemohon.sijil.cetak'              => ['Cetak Sijil', 'Portal Pemohon'],
        'manager.penyemak.dokumen'         => ['Buka Dokumen', 'Penyemak'],
        'manager.pelulus.dokumen'          => ['Buka Dokumen', 'Pelulus'],
        'manager.syarikat.dokumen'         => ['Buka Dokumen', 'Senarai Syarikat'],
        'manager.syarikat.cetak.sijil'     => ['Cetak Sijil', 'Senarai Syarikat'],
        'manager.syarikat.cetak.permohonan' => ['Cetak Permohonan', 'Senarai Syarikat'],
        'manager.tiket.lampiran'           => ['Buka Lampiran Tiket', 'Tiket Bantuan'],
        'manager.tiket.lampiran.balasan'   => ['Buka Lampiran Tiket', 'Tiket Bantuan'],
        'manager.carian.eksport'           => ['Eksport Carian', 'Carian'],
        'manager.carian'                   => ['Carian', 'Carian'],
        'manager.carian.tab'               => ['Carian', 'Carian'],
    ];

    private const LALUAN_CARIAN = ['manager.carian', 'manager.carian.tab'];

    /** Carian yang diubah dalam tempoh ini (saat) mengemas kini rekod yang sama. */
    private const TEMPOH_CARIAN = 60;

    private const HAD_NILAI = 200;

    public function before(RequestInterface $request, $arguments = null)
    {
        LogSistem::mulaPermintaan();

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (! $request instanceof IncomingRequest || LogSistem::telahDicatat()) {
            return null;
        }
        $laluan = (string) (service('router')->getMatchedRouteOptions()['as'] ?? '');
        $post   = $request->is('post');
        if (! $post && ! isset(self::GET[$laluan])) {
            return null;
        }

        $data = self::bersih((array) ($post ? $request->getPost() : $request->getGet()));
        $user = (int) session((str_starts_with($laluan, 'manager.') ? 'pegawai' : 'pemohon') . '.id');

        if (in_array($laluan, self::LALUAN_CARIAN, true)) {
            $this->catatCarian($data, $user);

            return null;
        }

        [$aktiviti, $modul] = self::AKTIVITI[$laluan] ?? self::GET[$laluan] ?? [$laluan !== '' ? $laluan : 'Tindakan', 'Lain-lain'];
        [$hasil, $mesej]    = self::hasil($response);
        LogSistem::catat($aktiviti, $modul, array_filter([
            'uri'       => $request->getUri()->getPath(),
            'parameter' => service('router')->params(),
            'data'      => $data,
            'fail'      => self::namaFail($request->getFiles()),
            'mesej'     => $mesej,
        ], static fn ($v): bool => $v !== [] && $v !== ''), $user, $hasil);

        return null;
    }

    /** Carian langsung menghantar permintaan semasa menaip: satu rekod bagi setiap carian. */
    private function catatCarian(array $data, int $user): void
    {
        unset($data['per'], $data['halaman']);
        $data = array_filter($data, static fn ($v): bool => $v !== '' && $v !== []);
        if ($data === []) {
            return;
        }
        $butiran = ['tab' => service('router')->params()[0] ?? 'ssm', 'penapis' => $data];
        $lama    = session('log_carian');
        if (is_array($lama) && $lama['butiran'] === $butiran) {
            return; // tukar muka surat / muat semula
        }
        if (is_array($lama) && $lama['lid'] > 0 && $lama['user'] === $user && time() - $lama['masa'] <= self::TEMPOH_CARIAN && $lama['butiran']['tab'] === $butiran['tab']) {
            $lid = $lama['lid'];
            LogSistem::kemasButiran($lid, $butiran);
        } else {
            $lid = LogSistem::catat('Carian ' . strtoupper((string) $butiran['tab']), 'Carian', $butiran, $user);
        }
        session()->set('log_carian', ['lid' => $lid, 'user' => $user, 'masa' => time(), 'butiran' => $butiran]);
    }

    /**
     * Buang token & nilai sensitif, dan pendekkan nilai panjang.
     *
     * @return array<string,mixed>
     */
    public static function bersih(array $data): array
    {
        $hasil = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && ($k === csrf_token() || preg_match(LogSistemModel::KUNCI_SENSITIF, $k))) {
                continue;
            }
            $hasil[$k] = is_array($v) ? self::bersih(array_slice($v, 0, 100, true)) : mb_strimwidth((string) $v, 0, self::HAD_NILAI, '…');
        }

        return $hasil;
    }

    /** @return array{0:string, 1:string} [success|failed, mesej] daripada flash yang ditetapkan dalam permintaan ini */
    private static function hasil(ResponseInterface $response): array
    {
        $flash = array_filter((array) ($_SESSION['__ci_vars'] ?? []), static fn ($v): bool => $v === 'new');
        foreach (['errors', 'semak_ralat', 'error', 'warning'] as $k) {
            if (isset($flash[$k])) {
                $v = $_SESSION[$k] ?? '';

                return ['failed', mb_strimwidth(is_array($v) ? implode(' ', array_map('strval', array_filter($v, 'is_scalar'))) : (string) $v, 0, 500, '…')];
            }
        }

        return [$response->getStatusCode() >= 400 ? 'failed' : 'success', isset($flash['success']) ? (string) $_SESSION['success'] : ''];
    }

    /** @return list<string> */
    private static function namaFail(array $fail): array
    {
        $nama = [];
        array_walk_recursive($fail, static function ($f) use (&$nama): void {
            if ($f instanceof \CodeIgniter\HTTP\Files\UploadedFile && $f->getClientName() !== '') {
                $nama[] = $f->getClientName();
            }
        });

        return $nama;
    }
}
