<?php

namespace App\Libraries;

use Config\Database;
use Throwable;

/**
 * Rekod aktiviti ke jadual log_sistem (audit trail, dikongsi dengan sistem lama).
 * Struktur jadual berbeza antara versi (fk_pegawai lama, user_id/ip_address/result baharu),
 * jadi hanya lajur yang wujud diisi; hasil gagal & alamat IP dimasukkan ke dalam butiran
 * jika lajurnya tiada. Kegagalan log tidak menggagalkan tindakan utama.
 *
 * Tindakan yang tidak memanggil catat() direkod secara automatik oleh App\Filters\LogAktiviti.
 */
final class LogSistem
{
    /** @var list<string>|null */
    private static ?array $lajur = null;

    /** catat() telah dipanggil dalam permintaan ini? */
    private static bool $dicatat = false;

    public static function mulaPermintaan(): void
    {
        self::$dicatat = false;
    }

    public static function telahDicatat(): bool
    {
        return self::$dicatat;
    }

    /** @return int ID rekod, atau 0 jika gagal direkod */
    public static function catat(string $aktiviti, string $modul, array $butiran, int $userId, string $hasil = 'success'): int
    {
        self::$dicatat = true;

        try {
            $db = Database::connect();
            self::$lajur ??= $db->getFieldNames('log_sistem');

            $data = self::baris(self::$lajur, $aktiviti, $modul, $butiran, $userId, $hasil, service('request')->getIPAddress());
            $db->table('log_sistem')->insert($data);

            return (int) $db->insertID();
        } catch (Throwable $e) {
            log_message('error', 'LogSistem gagal: {msg}', ['msg' => $e->getMessage()]);

            return 0;
        }
    }

    /** Ganti butiran rekod sedia ada (carian langsung: satu rekod bagi satu carian, bukan setiap huruf). */
    public static function kemasButiran(int $lid, array $butiran): void
    {
        self::$dicatat = true;

        try {
            $db = Database::connect();
            self::$lajur ??= $db->getFieldNames('log_sistem');
            $data = self::baris(self::$lajur, '', '', $butiran, 0, 'success', service('request')->getIPAddress());
            $db->table('log_sistem')->where('lid', $lid)->update(['activity_detail' => $data['activity_detail']]);
        } catch (Throwable $e) {
            log_message('error', 'LogSistem gagal: {msg}', ['msg' => $e->getMessage()]);
        }
    }

    /**
     * @param list<string> $lajur lajur yang wujud dalam log_sistem
     *
     * @return array<string,mixed>
     */
    public static function baris(array $lajur, string $aktiviti, string $modul, array $butiran, int $userId, string $hasil, string $ip): array
    {
        if (! in_array('result', $lajur, true) && $hasil !== 'success') {
            $aktiviti .= ' (Gagal)';
        }
        if (! in_array('ip_address', $lajur, true)) {
            $butiran += ['ip' => $ip];
        }

        return array_intersect_key([
            'activity'        => mb_substr($aktiviti, 0, 255),
            'module'          => $modul,
            'activity_detail' => json_encode($butiran, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'user_id'         => $userId,
            'fk_pegawai'      => (string) $userId,
            'result'          => $hasil,
            'ip_address'      => $ip,
        ], array_flip($lajur));
    }
}
