<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Paparan audit trail (jadual log_sistem, dikongsi dengan sistem lama) untuk menu "Log Sistem" (ID 17).
 * log_sistem.fk_pegawai = users.id (pemohon atau pegawai). Jadual ini hanya dibaca di sini.
 */
class LogSistemModel extends Model
{
    protected $table      = 'log_sistem';
    protected $primaryKey = 'lid';
    protected $returnType = 'array';

    public const JENIS = ['semua', 'pegawai', 'pemohon'];

    /** Nilai bagi kunci yang sepadan disembunyikan (log lama menyimpan kata laluan dalam teks biasa). */
    private const KUNCI_SENSITIF = '/pass|kata_?laluan|katalaluan|token|csrf|secret|otp/i';

    public const DISEMBUNYIKAN = '••••••••';

    private function asas(): BaseBuilder
    {
        return $this->db->table('log_sistem l')
            ->join('users u', 'u.id = CAST(l.fk_pegawai AS UNSIGNED)', 'left', false)
            ->join('roles r', 'r.id = u.role', 'left');
    }

    /**
     * @param array{q?:string, modul?:string, jenis?:string, dari?:string, hingga?:string} $tapis
     *
     * @return array{baris: list<array>, jumlah: int}
     */
    public function senarai(array $tapis, int $perHalaman, int $halaman): array
    {
        $bina = function () use ($tapis): BaseBuilder {
            $b = $this->asas();
            $q = (string) ($tapis['q'] ?? '');
            if ($q !== '') {
                $b->groupStart()
                    ->like('l.activity', $q)
                    ->orLike('u.first_name', $q)
                    ->orLike('u.email_address', $q)
                    ->orLike('u.username', $q);
                if (ctype_digit($q)) {
                    $b->orWhere('l.fk_pegawai', $q);
                }
                $b->groupEnd();
            }
            if (($tapis['modul'] ?? '') !== '') {
                $b->where('l.module', $tapis['modul']);
            }
            if (($tapis['jenis'] ?? 'semua') === 'pemohon') {
                $b->where('u.role', UserModel::ROLE_PEMOHON);
            } elseif (($tapis['jenis'] ?? 'semua') === 'pegawai') {
                $b->whereIn('u.role', UserModel::ROLE_PEGAWAI);
            }
            if (($tapis['dari'] ?? '') !== '') {
                $b->where('l.created_at >=', $tapis['dari'] . ' 00:00:00');
            }
            if (($tapis['hingga'] ?? '') !== '') {
                $b->where('l.created_at <', date('Y-m-d', strtotime($tapis['hingga'] . ' +1 day')) . ' 00:00:00');
            }

            return $b;
        };

        $jumlah = $bina()->countAllResults();
        $baris  = $bina()
            ->select('l.lid, l.activity, l.module, l.activity_detail, l.created_at, l.fk_pegawai,
                      u.id AS user_id, u.first_name, u.email_address, u.role, r.name AS nama_peranan')
            ->orderBy('l.lid', 'DESC')
            ->get($perHalaman, ($halaman - 1) * $perHalaman)
            ->getResultArray();

        return ['baris' => $baris, 'jumlah' => $jumlah];
    }

    public function cari(int $lid): ?array
    {
        $r = $this->asas()
            ->select('l.lid, l.activity, l.module, l.activity_detail, l.created_at, l.fk_pegawai,
                      u.id AS user_id, u.first_name, u.email_address, u.username, u.role, u.status, r.name AS nama_peranan')
            ->where('l.lid', $lid)
            ->get()->getRowArray();

        return $r ?: null;
    }

    /** @return list<string> */
    public function senaraiModul(): array
    {
        return array_column(
            $this->db->table('log_sistem')->select('module')->distinct()->where('module <>', '')->orderBy('module')->get()->getResultArray(),
            'module'
        );
    }

    /** @return array{jumlah:int, hari_ini:int, tujuh_hari:int, pengguna_hari_ini:int} */
    public function statistik(): array
    {
        $hariIni = date('Y-m-d 00:00:00');
        $r       = $this->db->query(
            'SELECT COUNT(*) AS jumlah,
                    SUM(created_at >= ?) AS hari_ini,
                    SUM(created_at >= ?) AS tujuh_hari,
                    COUNT(DISTINCT CASE WHEN created_at >= ? THEN fk_pegawai END) AS pengguna_hari_ini
             FROM log_sistem',
            [$hariIni, date('Y-m-d 00:00:00', strtotime('-6 days')), $hariIni]
        )->getRowArray() ?? [];

        return [
            'jumlah'            => (int) ($r['jumlah'] ?? 0),
            'hari_ini'          => (int) ($r['hari_ini'] ?? 0),
            'tujuh_hari'        => (int) ($r['tujuh_hari'] ?? 0),
            'pengguna_hari_ini' => (int) ($r['pengguna_hari_ini'] ?? 0),
        ];
    }

    /** Tarikh Y-m-d yang sah, atau '' jika tidak sah. */
    public static function normalkanTarikh(mixed $nilai): string
    {
        $t = trim((string) $nilai);
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $t);

        return $d !== false && $d->format('Y-m-d') === $t ? $t : '';
    }

    /**
     * Butiran aktiviti untuk paparan, dengan nilai sensitif disembunyikan.
     *
     * @return array{jenis:'kosong'|'senarai'|'teks', data: array<string,string>|string}
     */
    public static function butiran(?string $teks): array
    {
        $teks = trim((string) $teks);
        if ($teks === '' || $teks === 'null') {
            return ['jenis' => 'kosong', 'data' => ''];
        }
        $json = json_decode($teks, true);
        if (! is_array($json)) {
            return ['jenis' => 'teks', 'data' => $teks];
        }

        $data = [];
        foreach (self::sembunyi($json) as $k => $v) {
            $data[(string) $k] = is_array($v) ? (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
                : (is_bool($v) ? ($v ? 'true' : 'false') : (string) $v);
        }

        return ['jenis' => 'senarai', 'data' => $data];
    }

    /**
     * Butiran sebagai JSON tersusun (pretty-print) dengan nilai sensitif disembunyikan.
     * null jika butiran kosong atau bukan JSON.
     */
    public static function butiranJson(?string $teks): ?string
    {
        $json = json_decode(trim((string) $teks), true);
        if (! is_array($json)) {
            return null;
        }

        return (string) json_encode(self::sembunyi($json), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** HTML JSON berwarna (kunci, rentetan, nombor, literal). Setiap token di-escape. */
    public static function serlahJson(string $json): string
    {
        return (string) preg_replace_callback(
            '/("(?:\\\\.|[^"\\\\])*")(\s*:)?|(-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)|\b(true|false|null)\b|([^"\d\-tfn]+|.)/su',
            static function (array $m): string {
                if (($m[1] ?? '') !== '') {
                    $kelas = ($m[2] ?? '') !== '' ? 'text-sky-300' : 'text-emerald-300';

                    return '<span class="' . $kelas . '">' . esc($m[1]) . '</span>' . esc($m[2] ?? '');
                }
                if (($m[3] ?? '') !== '') {
                    return '<span class="text-amber-300">' . esc($m[3]) . '</span>';
                }
                if (($m[4] ?? '') !== '') {
                    return '<span class="text-violet-300">' . esc($m[4]) . '</span>';
                }

                return esc($m[5] ?? $m[0]);
            },
            $json
        );
    }

    /** Ringkasan satu baris untuk senarai (nilai sensitif disembunyikan). */
    public static function ringkasan(?string $teks, int $had = 90): string
    {
        $b = self::butiran($teks);
        if ($b['jenis'] === 'kosong') {
            return '';
        }
        $s = $b['jenis'] === 'teks' ? $b['data']
            : implode(' · ', array_map(static fn ($k, $v) => $k . ': ' . preg_replace('/\s+/u', ' ', $v), array_keys($b['data']), $b['data']));

        return mb_strlen($s) > $had ? mb_substr($s, 0, $had - 1) . '…' : $s;
    }

    private static function sembunyi(array $data): array
    {
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match(self::KUNCI_SENSITIF, $k)) {
                $data[$k] = ($v === '' || $v === null) ? '' : self::DISEMBUNYIKAN;
            } elseif (is_array($v)) {
                $data[$k] = self::sembunyi($v);
            }
        }

        return $data;
    }
}
