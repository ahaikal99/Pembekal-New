<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Tetapan sistem (jadual system_settings, dikongsi dengan sistem lama System_setting_model).
 * Kunci yang tiada dalam jadual menggunakan nilai lalai yang sama seperti sistem lama.
 */
class TetapanSistemModel extends Model
{
    protected $table      = 'system_settings';
    protected $primaryKey = 'setting_key';
    protected $returnType = 'array';

    public const BAYARAN_BAHARU      = 'payment_new_amount';
    public const BAYARAN_PEMBAHARUAN = 'payment_renewal_amount';

    /**
     * Tetapan SMTP (kunci sama dengan sistem lama). Kata laluan disimpan seperti sistem lama
     * (teks biasa) kerana sistem lama membaca nilai yang sama untuk menghantar emel.
     */
    public const SMTP = [
        'host'        => 'smtp_host',
        'port'        => 'smtp_port',
        'kripto'      => 'smtp_crypto',
        'pengguna'    => 'smtp_username',
        'kata_laluan' => 'smtp_password',
        'emel'        => 'smtp_from_email',
        'nama'        => 'smtp_from_name',
        'masa'        => 'smtp_timeout',
    ];

    public const KRIPTO = ['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL', '' => 'Tiada'];

    public const LALAI = [
        self::BAYARAN_BAHARU      => '50.00',
        self::BAYARAN_PEMBAHARUAN => '50.00',
        'smtp_protocol'           => 'smtp',
        'smtp_host'               => '',
        'smtp_port'               => '587',
        'smtp_crypto'             => 'tls',
        'smtp_username'           => '',
        'smtp_password'           => '',
        'smtp_from_email'         => '',
        'smtp_from_name'          => 'Sistem Pembekal PAIP',
        'smtp_timeout'            => '10',
        // Tetapan Sistem (menu 21)
        'public_login_enabled'           => '1',
        'manager_login_enabled'          => '1',
        'payment_enabled'                => '1',
        'public_session_version'         => '1',
        'manager_session_version'        => '1',
        'force_public_password_at'       => '0',
        'force_manager_password_at'      => '0',
        'password_expiry_months_public'  => '0',
        'password_expiry_months_manager' => '0',
        'public_close_start'             => '',
        'public_close_end'               => '',
        'public_close_message'           => 'Portal pengguna sedang ditutup sementara untuk penyelenggaraan.',
        'manager_close_start'            => '',
        'manager_close_end'              => '',
        'manager_close_message'          => 'Portal manager sedang ditutup sementara untuk penyelenggaraan.',
        'payment_close_start'            => '',
        'payment_close_end'              => '',
        'payment_close_message'          => 'Perkhidmatan pembayaran sedang ditutup sementara.',
    ];

    /** Sasaran penutupan (kunci sistem lama) => label. */
    public const SASARAN = ['public' => 'Portal pemohon', 'manager' => 'Portal pegawai', 'payment' => 'Pembayaran'];

    /** Jenis pengguna bagi sesi & kata laluan: 'public' (pemohon) atau 'manager' (pegawai). */
    public const JENIS = ['public' => 'Pemohon', 'manager' => 'Pegawai'];

    public const BULAN_LUPUT_MAKS = 120;

    /** @var array<string,string>|null cache semua tetapan bagi satu permintaan */
    private static ?array $semua = null;

    /** Semua tetapan (nilai lalai + jadual), dibaca sekali bagi setiap permintaan. */
    public function semua(): array
    {
        if (self::$semua === null) {
            $nilai = self::LALAI;
            try {
                foreach ($this->db->table($this->table)->select('setting_key, setting_value')->get()->getResultArray() as $r) {
                    $nilai[(string) $r['setting_key']] = (string) $r['setting_value'];
                }
            } catch (\Throwable $e) {
                // Jadual tiada / pangkalan data tidak dapat dibaca: guna nilai lalai (portal kekal dibuka)
                log_message('error', 'Tetapan sistem tidak dapat dibaca: {msg}', ['msg' => $e->getMessage()]);
            }
            self::$semua = $nilai;
        }

        return self::$semua;
    }

    public static function lupakanCache(): void
    {
        self::$semua = null;
    }

    private function nilai(string $kunci): string
    {
        return $this->semua()[$kunci] ?? '';
    }

    /**
     * Keadaan penutupan sesuatu sasaran (sama seperti System_setting_model::closure).
     * Ditutup jika suis dimatikan, atau masa kini dalam tempoh jadual penutupan.
     *
     * @return array{tutup:bool, mesej:string, dijadual:bool}
     */
    public function penutupan(string $sasaran, ?int $kini = null): array
    {
        if (! isset(self::SASARAN[$sasaran])) {
            return ['tutup' => false, 'mesej' => '', 'dijadual' => false];
        }
        $kini ??= time();
        $suis  = $sasaran === 'payment' ? 'payment_enabled' : $sasaran . '_login_enabled';
        $mesej = $this->nilai($sasaran . '_close_message') ?: 'Perkhidmatan sedang ditutup sementara.';
        if ($this->nilai($suis) !== '1') {
            return ['tutup' => true, 'mesej' => $mesej, 'dijadual' => false];
        }
        $mula  = $this->nilai($sasaran . '_close_start') !== '' ? strtotime($this->nilai($sasaran . '_close_start')) : false;
        $tamat = $this->nilai($sasaran . '_close_end') !== '' ? strtotime($this->nilai($sasaran . '_close_end')) : false;
        $tutup = $mula !== false && $kini >= $mula && ($tamat === false || $kini <= $tamat);

        return ['tutup' => $tutup, 'mesej' => $tutup ? $mesej : '', 'dijadual' => $mula !== false && $kini < $mula];
    }

    public function versiSesi(string $jenis): int
    {
        return max(1, (int) $this->nilai($jenis . '_session_version'));
    }

    /**
     * Sesi masih sah? Sesi tanpa versi (dicipta sebelum ciri ini) diterima hanya selagi
     * pentadbir belum pernah menamatkan sesi kumpulan tersebut (peraturan sistem lama).
     */
    public function sesiSah(string $jenis, ?int $versiSesi): bool
    {
        $semasa = $this->versiSesi($jenis);

        return $versiSesi === null ? $semasa === 1 : $versiSesi === $semasa;
    }

    /** Kata laluan perlu ditukar (paksaan pentadbir atau tamat tempoh)? $diubah = users.password_changed_at. */
    public function perluTukarKataLaluan(string $jenis, int $diubah, ?int $kini = null): bool
    {
        if ($diubah < (int) $this->nilai('force_' . $jenis . '_password_at')) {
            return true;
        }
        $bulan = (int) $this->nilai('password_expiry_months_' . $jenis);
        if ($bulan < 1) {
            return false;
        }

        return $diubah < 1 || strtotime('+' . $bulan . ' months', $diubah) <= ($kini ?? time());
    }

    /** Adakah semakan kata laluan diperlukan langsung (elak pertanyaan pengguna jika tidak)? */
    public function adaSyaratKataLaluan(string $jenis): bool
    {
        return (int) $this->nilai('force_' . $jenis . '_password_at') > 0 || (int) $this->nilai('password_expiry_months_' . $jenis) > 0;
    }

    /**
     * Tetapan SMTP semasa (medan => nilai).
     *
     * @return array{host:string, port:int, kripto:string, pengguna:string, kata_laluan:string, emel:string, nama:string, masa:int}
     */
    public function smtp(): array
    {
        $b = $this->butiran(array_values(self::SMTP));
        $h = [];
        foreach (self::SMTP as $medan => $kunci) {
            $h[$medan] = $b[$kunci]['nilai'];
        }
        $h['port'] = (int) $h['port'];
        $h['masa'] = (int) $h['masa'];

        return $h;
    }

    /** Medan wajib untuk menghantar emel sudah diisi. */
    public static function smtpLengkap(array $smtp): bool
    {
        return $smtp['host'] !== '' && $smtp['pengguna'] !== '' && $smtp['kata_laluan'] !== '' && $smtp['emel'] !== '';
    }

    public const AMAUN_MIN = 0.01;
    public const AMAUN_MAX = 999999.99;

    public function dapat(string $kunci): string
    {
        $r = $this->db->table($this->table)->select('setting_value')->where('setting_key', $kunci)->get()->getRowArray();

        return $r !== null ? (string) $r['setting_value'] : (self::LALAI[$kunci] ?? '');
    }

    /**
     * Nilai beberapa kunci bersama maklumat kemas kini terakhir.
     *
     * @param list<string> $kunci
     *
     * @return array<string, array{nilai:string, dikemaskini:?string, oleh:?string}>
     */
    public function butiran(array $kunci): array
    {
        $ada = [];
        foreach ($this->db->table('system_settings s')
            ->select('s.setting_key, s.setting_value, s.updated_at, u.first_name')
            ->join('users u', 'u.id = s.updated_by', 'left')
            ->whereIn('s.setting_key', $kunci)
            ->get()->getResultArray() as $r) {
            $ada[$r['setting_key']] = $r;
        }

        $hasil = [];
        foreach ($kunci as $k) {
            $hasil[$k] = [
                'nilai'       => isset($ada[$k]) ? (string) $ada[$k]['setting_value'] : (self::LALAI[$k] ?? ''),
                'dikemaskini' => $ada[$k]['updated_at'] ?? null,
                'oleh'        => $ada[$k]['first_name'] ?? null,
            ];
        }

        return $hasil;
    }

    /** Naikkan versi sesi: semua sesi kumpulan ini ditamatkan pada permintaan seterusnya. */
    public function tamatkanSesi(string $jenis, int $userId): bool
    {
        return isset(self::JENIS[$jenis]) && $this->simpanBanyak([$jenis . '_session_version' => (string) ($this->versiSesi($jenis) + 1)], $userId);
    }

    /** @param array<string, string> $nilai */
    public function simpanBanyak(array $nilai, int $userId): bool
    {
        $this->db->transStart();
        foreach ($nilai as $kunci => $v) {
            $this->db->table($this->table)->replace([
                'setting_key'   => $kunci,
                'setting_value' => (string) $v,
                'updated_by'    => $userId,
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        }
        $this->db->transComplete();
        self::$semua = null;

        return $this->db->transStatus();
    }

    /** Normalkan amaun RM (terima "1,234.50" / "RM 50") kepada "1234.50"; null jika tidak sah. */
    public static function normalkanAmaun(string $amaun): ?string
    {
        $amaun = str_replace([',', ' '], '', preg_replace('/^RM/i', '', trim($amaun)));
        if (! preg_match('/^\d{1,6}(\.\d{1,2})?$/', $amaun)) {
            return null;
        }
        $n = (float) $amaun;

        return $n >= self::AMAUN_MIN && $n <= self::AMAUN_MAX ? number_format($n, 2, '.', '') : null;
    }
}
