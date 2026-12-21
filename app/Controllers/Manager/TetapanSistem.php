<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Models\SyarikatModel;
use App\Models\TetapanSistemModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;

/**
 * Menu "Tetapan Sistem" (ID 21), setara Tetapan::sistem sistem lama (kunci system_settings sama):
 *  - Buka / tutup portal pemohon, portal pegawai & pembayaran (serta-merta atau mengikut jadual)
 *  - Tempoh luput kata laluan pemohon & pegawai
 *  - Semak & tukar syarikat aktif yang melepasi TarikhTamat kepada Telah Tamat Tempoh
 *  - Tamatkan semua sesi; wajibkan semua pengguna menukar kata laluan
 */
class TetapanSistem extends ManagerController
{
    public const MENU       = 21;
    private const MODUL_LOG = 'Tetapan Sistem';
    private const MESEJ_MAKS = 500;

    protected $helpers = ['borang'];

    private function model(): TetapanSistemModel
    {
        return model(TetapanSistemModel::class);
    }

    public function index(): string
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $semua   = $this->model()->semua();
        $kunci   = array_keys(TetapanSistemModel::LALAI);
        $butiran = $this->model()->butiran(['public_login_enabled', 'public_session_version', 'manager_session_version', 'force_public_password_at', 'force_manager_password_at']);

        $keadaan = [];
        foreach (array_keys(TetapanSistemModel::SASARAN) as $s) {
            $keadaan[$s] = $this->model()->penutupan($s);
        }

        [$luput, $bilLuput] = model(SyarikatModel::class)->belumDitandaTamat();

        return view('manager/tetapan_sistem', [
            'luput'       => $luput,
            'bilLuput'    => $bilLuput,
            'title'       => 'Tetapan Sistem',
            'menu'        => 'tetapan-sistem',
            'pegawai'     => $pegawai,
            'tetapan'     => array_intersect_key($semua, array_flip($kunci)),
            'keadaan'     => $keadaan,
            'butiran'     => $butiran,
            'adaLajurKataLaluan' => model(UserModel::class)->adaLajurMasaTukar(),
        ]);
    }

    public function simpan(): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $semasa  = $this->model()->semua();
        $teks    = fn (string $k): string => trim(str_replace("\r\n", "\n", (string) $this->request->getPost($k)));

        $nilai = $ralat = [];
        foreach (TetapanSistemModel::SASARAN as $s => $label) {
            $suis         = $s === 'payment' ? 'payment_enabled' : $s . '_login_enabled';
            $nilai[$suis] = $this->request->getPost($s . '_buka') ? '1' : '0';

            foreach (['mula' => 'start', 'tamat' => 'end'] as $medan => $akhiran) {
                $mentah = $teks($s . '_' . $medan);
                $tarikh = self::tarikhMasa($mentah);
                if ($mentah !== '' && $tarikh === null) {
                    $ralat[$s . '_' . $medan] = $label . ': tarikh ' . $medan . ' tidak sah.';
                }
                $nilai[$s . '_close_' . $akhiran] = $tarikh ?? '';
            }
            if ($nilai[$s . '_close_start'] === '' && $nilai[$s . '_close_end'] !== '') {
                $ralat[$s . '_mula'] = $label . ': sila isi tarikh mula penutupan bagi jadual ini.';
            } elseif ($nilai[$s . '_close_end'] !== '' && $nilai[$s . '_close_end'] <= $nilai[$s . '_close_start']) {
                $ralat[$s . '_tamat'] = $label . ': tarikh tamat penutupan mesti selepas tarikh mula.';
            }

            $mesej = (string) preg_replace('/[ \t]+/u', ' ', $teks($s . '_mesej'));
            if (mb_strlen($mesej) > self::MESEJ_MAKS) {
                $ralat[$s . '_mesej'] = $label . ': mesej tidak boleh melebihi ' . self::MESEJ_MAKS . ' aksara.';
            }
            $nilai[$s . '_close_message'] = $mesej !== '' ? $mesej : 'Perkhidmatan sedang ditutup sementara oleh pentadbir.';
        }

        foreach (TetapanSistemModel::JENIS as $j => $label) {
            $mentah = $teks('luput_' . $j);
            if ($mentah === '') {
                $mentah = '0';
            }
            if (! ctype_digit($mentah) || (int) $mentah > TetapanSistemModel::BULAN_LUPUT_MAKS) {
                $ralat['luput_' . $j] = 'Tempoh luput kata laluan ' . mb_strtolower($label) . ' mesti antara 0 hingga ' . TetapanSistemModel::BULAN_LUPUT_MAKS . ' bulan.';
            }
            $nilai['password_expiry_months_' . $j] = (string) (int) $mentah;
        }
        if (! model(UserModel::class)->adaLajurMasaTukar()) {
            // Tanpa lajur users.password_changed_at, tempoh luput tidak boleh dikuatkuasakan
            foreach (array_keys(TetapanSistemModel::JENIS) as $j) {
                $nilai['password_expiry_months_' . $j] = $semasa['password_expiry_months_' . $j];
            }
        }

        if ($ralat !== []) {
            return redirect()->route('manager.tetapansistem')->withInput()->with('errors', $ralat);
        }

        $berubah = array_filter($nilai, static fn (string $v, string $k): bool => $v !== (string) ($semasa[$k] ?? ''), ARRAY_FILTER_USE_BOTH);
        if ($berubah === []) {
            return redirect()->route('manager.tetapansistem')->with('info', 'Tiada perubahan pada tetapan sistem.');
        }
        if (! $this->model()->simpanBanyak($berubah, (int) $pegawai['id'])) {
            return redirect()->route('manager.tetapansistem')->withInput()->with('error', 'Tetapan sistem gagal disimpan. Sila cuba lagi.');
        }
        LogSistem::catat('Kemas Kini Tetapan Sistem', self::MODUL_LOG, [
            'sebelum' => array_intersect_key($semasa, $berubah), 'selepas' => $berubah,
        ], (int) $pegawai['id']);

        $mesej = 'Tetapan sistem telah disimpan dan berkuat kuasa serta-merta.';
        if (($berubah['manager_login_enabled'] ?? null) === '0') {
            $mesej .= ' Portal pegawai kini ditutup: hanya Super Admin boleh log masuk.';
        }

        return redirect()->route('manager.tetapansistem')->with('success', $mesej);
    }

    /** Tukar semua syarikat aktif yang telah melepasi TarikhTamat kepada Telah Tamat Tempoh (99). */
    public function tamatTempoh(): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $vid     = model(SyarikatModel::class)->kemasKiniTamatTempoh();
        if ($vid === []) {
            return redirect()->route('manager.tetapansistem')->with('info', 'Tiada permohonan yang perlu dikemas kini.');
        }
        LogSistem::catat('Kemas Kini Tamat Tempoh', self::MODUL_LOG, ['jumlah' => count($vid), 'vid' => $vid], (int) $pegawai['id']);

        return redirect()->route('manager.tetapansistem')->with('success', count($vid) . ' permohonan telah ditukar kepada Telah Tamat Tempoh.');
    }

    public function tamatkanSesi(): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $jenis   = (string) $this->request->getPost('jenis');
        if (! isset(TetapanSistemModel::JENIS[$jenis])) {
            return redirect()->route('manager.tetapansistem')->with('error', 'Sila pilih kumpulan pengguna yang sah.');
        }
        if (! $this->model()->tamatkanSesi($jenis, (int) $pegawai['id'])) {
            return redirect()->route('manager.tetapansistem')->with('error', 'Sesi gagal ditamatkan. Sila cuba lagi.');
        }
        // Sesi pegawai yang membuat tindakan ini dikekalkan
        if ($jenis === 'manager') {
            session()->set('pegawai.versi', $this->model()->versiSesi('manager'));
        }
        LogSistem::catat($jenis === 'manager' ? 'Tamatkan Semua Sesi Pegawai' : 'Tamatkan Semua Sesi Pemohon', self::MODUL_LOG, [
            'versi' => $this->model()->versiSesi($jenis),
        ], (int) $pegawai['id']);

        return redirect()->route('manager.tetapansistem')->with('success', $jenis === 'manager'
            ? 'Semua sesi pegawai lain telah ditamatkan. Mereka perlu log masuk semula.'
            : 'Semua sesi pemohon telah ditamatkan. Mereka perlu log masuk semula.');
    }

    public function paksaKataLaluan(): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        if (! model(UserModel::class)->adaLajurMasaTukar()) {
            return redirect()->route('manager.tetapansistem')->with('error', 'Fungsi ini memerlukan lajur users.password_changed_at (db_change.txt [10]).');
        }
        $sasaran = (string) $this->request->getPost('sasaran');
        $jenis   = match ($sasaran) {
            'public', 'manager' => [$sasaran],
            'semua'             => ['public', 'manager'],
            default             => [],
        };
        if ($jenis === []) {
            return redirect()->route('manager.tetapansistem')->with('error', 'Sila pilih kumpulan pengguna yang sah.');
        }

        $masa = (string) time();
        if (! $this->model()->simpanBanyak(array_fill_keys(array_map(static fn (string $j): string => 'force_' . $j . '_password_at', $jenis), $masa), (int) $pegawai['id'])) {
            return redirect()->route('manager.tetapansistem')->with('error', 'Arahan gagal disimpan. Sila cuba lagi.');
        }
        LogSistem::catat('Wajibkan Tukar Kata Laluan', self::MODUL_LOG, ['kumpulan' => $jenis], (int) $pegawai['id']);

        if (in_array('manager', $jenis, true)) {
            return redirect()->route('manager.tetapan')->with('warning', 'Arahan telah diaktifkan. Semua pegawai, termasuk anda, perlu menukar kata laluan sebelum meneruskan.');
        }

        return redirect()->route('manager.tetapansistem')->with('success', 'Semua pemohon perlu menukar kata laluan pada permintaan seterusnya.');
    }

    /** Nilai input datetime-local kepada format pangkalan data; null jika kosong / tidak sah. */
    private static function tarikhMasa(string $nilai): ?string
    {
        $nilai = substr($nilai, 0, 16);
        $t     = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $nilai);

        return $t !== false && $t->format('Y-m-d\TH:i') === $nilai ? $t->format('Y-m-d H:i:s') : null;
    }
}
