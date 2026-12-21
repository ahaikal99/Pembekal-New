<?php

namespace App\Controllers\Pemohon;

use App\Libraries\AmaunPerkataan;
use App\Libraries\LogSistem;
use App\Models\BayaranModel;
use App\Models\PenyemakModel;
use App\Models\PermohonanModel;
use App\Models\TetapanSistemModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * Bayaran yuran pendaftaran selepas permohonan diluluskan (status 5) -> pendaftaran aktif (6), dan
 * bayaran pembaharuan pendaftaran yang tamat tempoh -> dibuka untuk kemas kini (7).
 *
 *   sejarah  senarai bayaran berjaya & gagal bagi semua syarikat pengguna
 *   index    halaman bayaran (butang Bayar Sekarang)
 *   mula     cipta bil dan bawa ke gerbang pembayaran
 *   simulasi gerbang FPX TIRUAN (bukan production) sehingga gerbang sebenar disambungkan
 *   resit    pengesahan bayaran; cetakResit = resit rasmi (A4)
 *
 * Bila gerbang sebenar disambungkan: ganti simulasi()/hasilSimulasi(), dan sahkan tandatangan
 * respons gerbang di pelayan sebelum memanggil BayaranModel::sahkanBayaran() / sahkanPembaharuan().
 */
class Bayaran extends PemohonController
{
    private const MODUL_LOG = 'Bayaran';

    public function sejarah(): string
    {
        return view('pemohon/bayaran/sejarah', [
            'title'   => 'Sejarah Pembayaran',
            'senarai' => $this->model()->sejarah($this->idPengguna()),
        ]);
    }

    public function index(int $vid): RedirectResponse|string
    {
        $lb    = $this->permohonanMenungguBayaran($vid);
        $jenis = BayaranModel::jenisPerluBayar($lb);

        return view('pemohon/bayaran/index', [
            'title'  => 'Bayaran · ' . $lb['NoRujukan'],
            'lb'     => $lb,
            'amaun'  => $this->amaun($jenis),
            'pembaharuan' => $jenis === BayaranModel::JENIS_PEMBAHARUAN,
            'tutup'  => $this->sebabTutup(),
            'tempoh' => BayaranModel::TEMPOH_TAHUN,
        ]);
    }

    public function mula(int $vid): RedirectResponse
    {
        $lb = $this->permohonanMenungguBayaran($vid);
        if (($sebab = $this->sebabTutup()) !== null) {
            return redirect()->route('pemohon.bayaran', [$vid])->with('warning', $sebab);
        }

        $jenis = BayaranModel::jenisPerluBayar($lb);
        $amaun = $this->amaun($jenis);
        $bid   = $this->model()->sediakanBil($lb, $amaun, $jenis);
        LogSistem::catat($jenis === BayaranModel::JENIS_PEMBAHARUAN ? 'Cipta Bil Yuran Pembaharuan' : 'Cipta Bil Yuran Pendaftaran', self::MODUL_LOG, ['bid' => $bid, 'vid' => $vid, 'amaun' => $amaun], (int) $lb['loid']);

        return redirect()->route('pemohon.bayaran.simulasi', [$bid]);
    }

    /** Gerbang FPX tiruan. */
    public function simulasi(int $bid): RedirectResponse|string
    {
        $bil = $this->bilSimulasi($bid);
        if ($bil['status'] === BayaranModel::STATUS_BERJAYA) {
            return redirect()->route('pemohon.bayaran.resit', [$bid]);
        }

        return view('pemohon/bayaran/simulasi', ['title' => 'Simulasi FPX', 'bil' => $bil]);
    }

    public function hasilSimulasi(int $bid): RedirectResponse
    {
        $bil = $this->bilSimulasi($bid);
        $vid = (int) $bil['vid'];
        if ($bil['status'] === BayaranModel::STATUS_BERJAYA) {
            return redirect()->route('pemohon.bayaran.resit', [$bid]);
        }
        $lb    = $this->permohonanMenungguBayaran($vid);
        $jenis = (int) $bil['Jenis'];
        if ($jenis !== BayaranModel::jenisPerluBayar($lb)) {
            return redirect()->route('pemohon.bayaran', [$vid])->with('warning', 'Bil ini tidak lagi sah. Sila buat bayaran semula.');
        }

        if ($this->request->getPost('hasil') !== 'berjaya') {
            $this->model()->tandaGagal($bid);
            LogSistem::catat('Bayaran Gagal (Simulasi)', self::MODUL_LOG, ['bid' => $bid, 'vid' => $vid], (int) $bil['loid'], 'failed');

            return redirect()->route('pemohon.bayaran', [$vid])->with('error', 'Pembayaran tidak berjaya atau dibatalkan. Sila cuba semula.');
        }

        // Awalan SIM membezakan resit simulasi daripada resit sebenar (NoResit maksimum 12 aksara)
        $noResit = 'SIM' . str_pad((string) $bid, 7, '0', STR_PAD_LEFT);
        if ($jenis === BayaranModel::JENIS_PEMBAHARUAN) {
            try {
                $this->model()->sahkanPembaharuan($bid, $vid, $noResit);
            } catch (Throwable $e) {
                return $this->gagalAktif($vid, $e);
            }
            LogSistem::catat('Bayaran Pembaharuan Berjaya (Simulasi)', self::MODUL_LOG, ['bid' => $bid, 'vid' => $vid, 'no_resit' => $noResit, 'status_asal' => (int) $lb['status']], (int) $bil['loid']);

            return redirect()->route('pemohon.bayaran.resit', [$bid])->with('success', 'Bayaran pembaharuan diterima. Sila kemas kini maklumat permohonan anda.');
        }
        try {
            $noSijil = $this->model()->sahkanBayaran($bid, $vid, $noResit);
        } catch (Throwable $e) {
            return $this->gagalAktif($vid, $e);
        }
        LogSistem::catat('Bayaran Berjaya & Aktifkan Pendaftaran (Simulasi)', self::MODUL_LOG, ['bid' => $bid, 'vid' => $vid, 'no_resit' => $noResit, 'no_sijil' => $noSijil], (int) $bil['loid']);

        return redirect()->route('pemohon.bayaran.resit', [$bid])->with('success', 'Bayaran diterima. Pendaftaran syarikat anda kini aktif.');
    }

    public function resit(int $bid): string
    {
        $bil = $this->bilDibayar($bid);

        return view('pemohon/bayaran/resit', [
            'title' => 'Resit ' . $bil['NoResit'],
            'bil'   => $bil,
            'lb'    => model(PermohonanModel::class)->milik((int) $bil['vid'], (int) $bil['loid']),
        ]);
    }

    /** Resit rasmi untuk dicetak. */
    public function cetakResit(int $bid): string
    {
        $bil = $this->bilDibayar($bid);

        return view('pemohon/bayaran/cetak_resit', [
            'bil'       => $bil,
            'p'         => model(PenyemakModel::class)->cari((int) $bil['vid']),
            'perkataan' => AmaunPerkataan::ringgit((float) $bil['Caj']),
        ]);
    }

    // ------------------------------------------------------------------

    private function model(): BayaranModel
    {
        return model(BayaranModel::class);
    }

    private function idPengguna(): int
    {
        $user = $this->pengguna();
        if ($user === null) {
            throw new RedirectException($this->tamatSesi());
        }

        return (int) $user['id'];
    }

    /** Permohonan milik pengguna yang menunggu bayaran; jika tidak, kembali ke dashboard. */
    private function permohonanMenungguBayaran(int $vid): array
    {
        $lb = model(PermohonanModel::class)->milik($vid, $this->idPengguna());
        if ($lb === null) {
            throw PageNotFoundException::forPageNotFound('Permohonan tidak dijumpai.');
        }
        $jenis = BayaranModel::jenisPerluBayar($lb);
        if ($jenis === null) {
            throw new RedirectException(redirect()->route('pemohon.dashboard')->with('warning', 'Bayaran hanya boleh dibuat bagi permohonan yang telah diluluskan atau pendaftaran yang tamat tempoh.'));
        }

        // Pembaharuan telah dibayar bagi tempoh ini: buka terus tanpa mengenakan bayaran sekali lagi
        if ($jenis === BayaranModel::JENIS_PEMBAHARUAN) {
            if (($bil = $this->model()->bilPembaharuanDibayar($lb)) === null) {
                return $lb;
            }
            try {
                $this->model()->bukaPembaharuanSemula((int) $bil['bid'], $vid);
                LogSistem::catat('Buka Pembaharuan (Bayaran Sedia Ada)', self::MODUL_LOG, ['bid' => (int) $bil['bid'], 'vid' => $vid], (int) $lb['loid']);
            } catch (Throwable $e) {
                throw new RedirectException($this->gagalAktif($vid, $e));
            }

            throw new RedirectException(redirect()->route('pemohon.permohonan', [$vid])->with('success', 'Bayaran pembaharuan telah diterima (resit ' . ($bil['NoResit'] ?: $bil['bid']) . '). Sila kemas kini maklumat permohonan anda.'));
        }

        // Telah dibayar tetapi pengaktifan terputus: selesaikan tanpa mengenakan bayaran sekali lagi
        if (($bil = $this->model()->bilDibayar($vid)) !== null) {
            try {
                $noSijil = $this->model()->aktifkanSemula($vid);
                LogSistem::catat('Aktifkan Pendaftaran (Bayaran Sedia Ada)', self::MODUL_LOG, ['bid' => (int) $bil['bid'], 'vid' => $vid, 'no_sijil' => $noSijil], (int) $lb['loid']);
            } catch (Throwable $e) {
                throw new RedirectException($this->gagalAktif($vid, $e));
            }

            throw new RedirectException(redirect()->route('pemohon.dashboard')->with('success', 'Bayaran telah diterima (resit ' . ($bil['NoResit'] ?: $bil['bid']) . '). Pendaftaran syarikat anda kini aktif.'));
        }

        return $lb;
    }

    private function gagalAktif(int $vid, Throwable $e): RedirectResponse
    {
        LogSistem::catat('Proses Pendaftaran Selepas Bayaran', self::MODUL_LOG, ['vid' => $vid, 'ralat' => $e->getMessage()], (int) session('pemohon.id'), 'failed');
        log_message('error', 'Proses selepas bayaran gagal (vid {vid}): {msg}', ['vid' => $vid, 'msg' => $e->getMessage()]);

        return redirect()->route('pemohon.dashboard')->with('error', 'Bayaran anda belum selesai diproses. Jangan buat bayaran sekali lagi; sila cuba semula sebentar lagi atau hubungi PAIP.');
    }

    private function bil(int $bid): array
    {
        return $this->model()->bil($bid, $this->idPengguna())
            ?? throw PageNotFoundException::forPageNotFound('Bil tidak dijumpai.');
    }

    private function bilDibayar(int $bid): array
    {
        $bil = $this->bil($bid);
        if ($bil['status'] !== BayaranModel::STATUS_BERJAYA || trim((string) $bil['NoResit']) === '') {
            throw PageNotFoundException::forPageNotFound('Resit tidak dijumpai.');
        }

        return $bil;
    }

    private function bilSimulasi(int $bid): array
    {
        if (! self::simulasiDibenarkan()) {
            throw PageNotFoundException::forPageNotFound();
        }
        $bil = $this->bil($bid);
        if (! in_array((int) $bil['Jenis'], [BayaranModel::JENIS_BAHARU, BayaranModel::JENIS_PEMBAHARUAN], true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $bil;
    }

    private static function simulasiDibenarkan(): bool
    {
        return ENVIRONMENT !== 'production';
    }

    private function sebabTutup(): ?string
    {
        $p = model(TetapanSistemModel::class)->penutupan('payment');
        if ($p['tutup']) {
            return $p['mesej'];
        }

        return self::simulasiDibenarkan() ? null : 'Pembayaran dalam talian belum dibuka. Sila hubungi PAIP.';
    }

    private function amaun(int $jenis): float
    {
        return (float) model(TetapanSistemModel::class)->dapat($jenis === BayaranModel::JENIS_PEMBAHARUAN ? TetapanSistemModel::BAYARAN_PEMBAHARUAN : TetapanSistemModel::BAYARAN_BAHARU);
    }
}
