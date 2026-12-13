<?php

namespace App\Libraries;

use Config\Database;
use Throwable;

/**
 * Rekod aktiviti ke jadual log_sistem (audit trail, dikongsi dengan sistem lama).
 * Struktur jadual berbeza antara versi (fk_pegawai lama, user_id/ip_address/result baharu),
 * jadi hanya lajur yang wujud diisi. Kegagalan log tidak menggagalkan tindakan utama.
 */
final class LogSistem
{
    /** @var list<string>|null */
    private static ?array $lajur = null;

    public static function catat(string $aktiviti, string $modul, array $butiran, int $userId, string $hasil = 'success'): void
    {
        try {
            $db = Database::connect();
            self::$lajur ??= $db->getFieldNames('log_sistem');

            $data = [
                'activity'        => $aktiviti,
                'module'          => $modul,
                'activity_detail' => json_encode($butiran, JSON_UNESCAPED_UNICODE),
                'user_id'         => $userId,
                'fk_pegawai'      => (string) $userId,
                'result'          => $hasil,
                'ip_address'      => service('request')->getIPAddress(),
            ];
            $db->table('log_sistem')->insert(array_intersect_key($data, array_flip(self::$lajur)));
        } catch (Throwable $e) {
            log_message('error', 'LogSistem gagal: {msg}', ['msg' => $e->getMessage()]);
        }
    }
}
