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

    public const LALAI = [
        self::BAYARAN_BAHARU      => '50.00',
        self::BAYARAN_PEMBAHARUAN => '50.00',
    ];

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
