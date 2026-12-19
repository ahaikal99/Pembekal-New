<?php

namespace App\Libraries;

use App\Models\TemplatEmelModel;
use App\Models\TetapanSistemModel;
use CodeIgniter\Email\Email;
use Throwable;

/**
 * Hantar emel melalui tetapan SMTP (menu "Tetapan SMTP", ID 23), setara Template_mailer sistem lama.
 * Dapatkan melalui Factories::libraries(PenghantarEmel::class) supaya boleh diganti dalam ujian.
 */
class PenghantarEmel
{
    private string $ralat = '';

    public function ralat(): string
    {
        return $this->ralat;
    }

    /** Hantar emel berdasarkan templat (TemplatEmelModel). */
    public function hantarTemplat(string $kunci, string $penerima, array $nilai = []): bool
    {
        $emel = model(TemplatEmelModel::class)->jana($kunci, $nilai);
        if ($emel === null) {
            $this->ralat = 'Templat emel tidak aktif atau tidak ditemui.';

            return false;
        }

        return $this->hantar($penerima, $emel['subjek'], $emel['html']);
    }

    /** Hantar emel HTML (sudah dibungkus). Pulangkan false dan tetapkan ralat() jika gagal. */
    public function hantar(string $penerima, string $subjek, string $html): bool
    {
        $this->ralat = '';
        $s = model(TetapanSistemModel::class)->smtp();
        if (! TetapanSistemModel::smtpLengkap($s)) {
            $this->ralat = 'Tetapan SMTP belum lengkap. Isi host, username, kata laluan dan alamat pengirim.';

            return false;
        }
        $host = (string) preg_replace('#^(ssl|tls)://#i', '', $s['host']);
        if (strtolower($host) === 'smtp.gmail.com' && strlen((string) preg_replace('/\s+/', '', $s['kata_laluan'])) !== 16) {
            $this->ralat = 'Google App Password yang disimpan tidak mempunyai 16 aksara. Masukkan App Password baharu dan simpan semula tetapan.';

            return false;
        }
        if (! self::hostDijumpai($host)) {
            $this->ralat = 'Alamat pelayan ' . $host . ' tidak dapat ditemui (DNS). Semak nama host dan sambungan internet pelayan.';

            return false;
        }

        try {
            $emel = new Email(config('Email'));
            $emel->initialize([
                'protocol'    => 'smtp',
                'SMTPHost'    => $host,
                'SMTPUser'    => $s['pengguna'],
                'SMTPPass'    => $s['kata_laluan'],
                'SMTPPort'    => $s['port'] ?: 587,
                'SMTPCrypto'  => $s['kripto'],
                'SMTPTimeout' => $s['masa'] ?: 10,
                'mailType'    => 'html',
                'charset'     => 'UTF-8',
                'wordWrap'    => false,
            ]);
            $emel->setFrom($s['emel'], $s['nama'] ?: 'Sistem Pembekal PAIP');
            $emel->setTo($penerima);
            $emel->setSubject($subjek);

            // Logo sebagai lampiran inline (Content-ID) supaya dipaparkan walaupun portal dalam rangkaian dalaman
            $logo = FCPATH . 'assets/img/logo-paip-mark.png';
            if (is_file($logo)) {
                $emel->attach($logo, 'inline');
                $cid = $emel->setAttachmentCID($logo);
                if ($cid !== false) {
                    $html = str_replace(base_url('assets/img/logo-paip-mark.png'), 'cid:' . $cid, $html);
                }
            }
            $emel->setMessage($html);

            if (@$emel->send(false)) {
                return true;
            }
            $debug = strip_tags($emel->printDebugger([]));
        } catch (Throwable $e) {
            $debug = $e->getMessage();
        }
        log_message('error', 'Emel gagal dihantar: {msg}', ['msg' => $debug]);
        $this->ralat = self::mesejMesra($debug);

        return false;
    }

    /** Tukar mesej teknikal SMTP kepada mesej yang difahami pegawai. */
    public static function mesejMesra(string $debug): string
    {
        return match (true) {
            stripos($debug, '535') !== false || stripos($debug, 'not accepted') !== false || stripos($debug, 'authenticat') !== false
                => 'Pengesahan SMTP gagal. Semak username dan kata laluan. Untuk Gmail, gunakan alamat Gmail penuh dan Google App Password 16 aksara.',
            stripos($debug, 'timed out') !== false || stripos($debug, 'connect') !== false
                => 'Sambungan ke pelayan SMTP gagal atau tamat masa. Semak host, port, enkripsi dan firewall pelayan.',
            stripos($debug, 'RCPT TO') !== false || stripos($debug, 'recipient') !== false
                => 'Pelayan SMTP menolak alamat penerima. Semak alamat emel.',
            default => 'Pelayan SMTP gagal menghantar emel. Semak tetapan SMTP dan log pelayan.',
        };
    }

    private static function hostDijumpai(string $host): bool
    {
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP)) {
            return $host !== '';
        }
        $ip = @gethostbyname($host);

        return $ip !== $host && filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }
}
