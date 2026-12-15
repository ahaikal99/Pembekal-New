<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Pengurusan akaun pemohon (users.role = 3) untuk portal pegawai, menu "Pengguna" (ID 11).
 * Syarikat pemohon: maklumat_latar_belakang.loid = users.id.
 */
class PenggunaPemohonModel extends Model
{
    protected $table      = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public const STATUS = ['semua', 'aktif', 'tidak-aktif'];

    /** @return array{jumlah:int, aktif:int, tidak_aktif:int, baharu_bulan_ini:int, ada_syarikat:int} */
    public function statistik(): array
    {
        $r = $this->db->query(
            'SELECT COUNT(*) AS jumlah,
                    SUM(status = 1) AS aktif,
                    SUM(status <> 1) AS tidak_aktif,
                    SUM(registered_at >= ?) AS baharu_bulan_ini
             FROM users WHERE role = ?',
            [strtotime(date('Y-m-01')), UserModel::ROLE_PEMOHON]
        )->getRowArray() ?? [];

        $adaSyarikat = (int) ($this->db->query(
            'SELECT COUNT(DISTINCT m.loid) AS n FROM maklumat_latar_belakang m JOIN users u ON u.id = m.loid AND u.role = ?',
            [UserModel::ROLE_PEMOHON]
        )->getRowArray()['n'] ?? 0);

        return [
            'jumlah'           => (int) ($r['jumlah'] ?? 0),
            'aktif'            => (int) ($r['aktif'] ?? 0),
            'tidak_aktif'      => (int) ($r['tidak_aktif'] ?? 0),
            'baharu_bulan_ini' => (int) ($r['baharu_bulan_ini'] ?? 0),
            'ada_syarikat'     => $adaSyarikat,
        ];
    }

    /**
     * Senarai pemohon dengan carian & tapisan status, terbaharu dahulu.
     *
     * @return array{baris: list<array>, jumlah: int}
     */
    public function senarai(string $carian, string $status, int $perHalaman, int $halaman): array
    {
        $bina = function () use ($carian, $status) {
            $b = $this->db->table('users u')->where('u.role', UserModel::ROLE_PEMOHON);
            if ($carian !== '') {
                $telefon = preg_replace('/\D/', '', $carian);
                $b->groupStart()
                    ->like('u.first_name', $carian)
                    ->orLike('u.email_address', $carian);
                if (strlen($telefon) >= 4) {
                    $b->orLike('u.phone', $telefon);
                }
                $b->groupEnd();
            }
            if ($status === 'aktif') {
                $b->where('u.status', UserModel::STATUS_AKTIF);
            } elseif ($status === 'tidak-aktif') {
                $b->where('u.status <>', UserModel::STATUS_AKTIF);
            }

            return $b;
        };

        $jumlah = $bina()->countAllResults();
        $baris  = $bina()
            ->select('u.id, u.first_name, u.email_address, u.phone, u.status, u.registered_at, u.last_login,
                      (SELECT COUNT(*) FROM maklumat_latar_belakang m WHERE m.loid = u.id) AS bil_syarikat')
            ->orderBy('u.registered_at', 'DESC')
            ->orderBy('u.id', 'DESC')
            ->get($perHalaman, ($halaman - 1) * $perHalaman)
            ->getResultArray();

        return ['baris' => $baris, 'jumlah' => $jumlah];
    }

    public function cari(int $id): ?array
    {
        $r = $this->db->table('users')
            ->select('id, first_name, email_address, phone, status, registered_at, last_login, updated_at')
            ->where('id', $id)
            ->where('role', UserModel::ROLE_PEMOHON)
            ->get()->getRowArray();

        return $r ?: null;
    }

    /** Syarikat / permohonan milik pemohon. */
    public function syarikat(int $id): array
    {
        return $this->db->table('maklumat_latar_belakang m')
            ->select('m.vid, m.NamaSyarikat, m.NoRujukan, m.NoSijil, m.status, m.StatusSyarikat, m.TarikhPendaftaran, m.TarikhTamat, k.Kategori AS kategori')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->where('m.loid', $id)
            ->orderBy('m.vid', 'DESC')
            ->get()->getResultArray();
    }

    /** E-mel (juga username) sudah digunakan oleh akaun lain (semua peranan). */
    public function emelDigunakan(string $emel, int $kecuali): bool
    {
        return $this->db->table('users')
            ->groupStart()->where('email_address', $emel)->orWhere('username', $emel)->groupEnd()
            ->where('id <>', $kecuali)
            ->countAllResults() > 0;
    }

    public function kemaskini(int $id, string $nama, string $emel, string $telefon): bool
    {
        return $this->db->table('users')->where('id', $id)->where('role', UserModel::ROLE_PEMOHON)->update([
            'first_name'    => $nama,
            'email_address' => $emel,
            'username'      => $emel,
            'phone'         => $telefon,
            'updated_at'    => time(),
        ]);
    }

    /** Aktifkan (1) / nyahaktifkan (0) akaun. Pemohon yang sedang log masuk akan terkeluar pada permintaan seterusnya. */
    public function tukarStatus(int $id, bool $aktif): bool
    {
        $this->db->table('users')->where('id', $id)->where('role', UserModel::ROLE_PEMOHON)
            ->update(['status' => $aktif ? UserModel::STATUS_AKTIF : 0, 'updated_at' => time()]);

        return $this->db->affectedRows() > 0;
    }

    public const LOG_NYAHAKTIF = 'Nyahaktif Akaun Pengguna';
    public const LOG_AKTIF     = 'Aktifkan Semula Akaun Pengguna';

    /**
     * Tindakan status terkini (daripada log_sistem) bagi akaun ini.
     *
     * @return array{tindakan:string, masa:string, sebab:string, oleh:string}|null
     */
    public function statusTerkini(int $id): ?array
    {
        $r = $this->db->table('log_sistem')
            ->select('activity, activity_detail, created_at')
            ->where('module', 'Pengguna')
            ->whereIn('activity', [self::LOG_NYAHAKTIF, self::LOG_AKTIF])
            ->like('activity_detail', '"target_user_id":' . $id . ',', 'both', null, true)
            ->orderBy('created_at', 'DESC')
            ->get(1)->getRowArray();
        if ($r === null) {
            return null;
        }
        $d = json_decode((string) $r['activity_detail'], true) ?: [];

        return [
            'tindakan' => $r['activity'] === self::LOG_NYAHAKTIF ? 'nyahaktif' : 'aktif',
            'masa'     => (string) $r['created_at'],
            'sebab'    => (string) ($d['sebab'] ?? ''),
            'oleh'     => (string) ($d['oleh'] ?? ''),
        ];
    }
}
