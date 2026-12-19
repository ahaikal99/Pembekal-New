<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Pengurusan akaun pegawai (users.role dalam UserModel::ROLE_PEGAWAI) untuk menu "Pegawai" (ID 12).
 * ID Pekerja disimpan dalam users.username (digunakan untuk log masuk bersama e-mel).
 */
class PengurusanPegawaiModel extends Model
{
    protected $table      = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public const STATUS = ['semua', 'aktif', 'tidak-aktif'];

    public const ROLE_SUPER_ADMIN = 1;

    /** @return array{jumlah:int, aktif:int, tidak_aktif:int, aktif_30_hari:int} */
    public function statistik(): array
    {
        $r = $this->db->table('users')
            ->select('COUNT(*) AS jumlah, SUM(status = 1) AS aktif, SUM(status <> 1) AS tidak_aktif', false)
            ->select('SUM(status = 1 AND last_login >= ' . (int) strtotime('-30 days') . ') AS aktif_30_hari', false)
            ->whereIn('role', UserModel::ROLE_PEGAWAI)
            ->get()->getRowArray() ?? [];

        return [
            'jumlah'        => (int) ($r['jumlah'] ?? 0),
            'aktif'         => (int) ($r['aktif'] ?? 0),
            'tidak_aktif'   => (int) ($r['tidak_aktif'] ?? 0),
            'aktif_30_hari' => (int) ($r['aktif_30_hari'] ?? 0),
        ];
    }

    /**
     * Peranan pegawai berserta bilangan akaun (untuk tapisan & borang).
     *
     * @return array<int, array{nama:string, bil:int}>
     */
    public function peranan(): array
    {
        $bil = array_column(
            $this->db->table('users')->select('role, COUNT(*) AS bil')->whereIn('role', UserModel::ROLE_PEGAWAI)->groupBy('role')->get()->getResultArray(),
            'bil',
            'role'
        );
        $hasil = [];
        foreach ($this->db->table('roles')->select('id, name')->whereIn('id', UserModel::ROLE_PEGAWAI)->orderBy('id')->get()->getResultArray() as $r) {
            $hasil[(int) $r['id']] = ['nama' => (string) $r['name'], 'bil' => (int) ($bil[$r['id']] ?? 0)];
        }

        return $hasil;
    }

    /** @return array<int, string> BahagianID => Label */
    public function bahagian(): array
    {
        return array_column(
            $this->db->table('bahagian')->select('BahagianID, Label')->where('BahagianID >', 0)->orderBy('Label')->get()->getResultArray(),
            'Label',
            'BahagianID'
        );
    }

    /** @return array<int, string> JenisPegawaiID => Label */
    public function jawatan(): array
    {
        return array_column(
            $this->db->table('jawatan')->select('JenisPegawaiID, Label')->orderBy('JenisPegawaiID')->get()->getResultArray(),
            'Label',
            'JenisPegawaiID'
        );
    }

    /**
     * @return array{baris: list<array>, jumlah: int}
     */
    public function senarai(string $carian, int $peranan, string $status, int $perHalaman, int $halaman): array
    {
        $bina = function () use ($carian, $peranan, $status) {
            $b = $this->db->table('users u')
                ->join('roles r', 'r.id = u.role', 'left')
                ->join('bahagian b', 'b.BahagianID = u.BahagianID', 'left')
                ->whereIn('u.role', UserModel::ROLE_PEGAWAI);
            if ($carian !== '') {
                $b->groupStart()
                    ->like('u.first_name', $carian)
                    ->orLike('u.username', $carian)
                    ->orLike('u.email_address', $carian)
                    ->groupEnd();
            }
            if ($peranan > 0) {
                $b->where('u.role', $peranan);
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
            ->select('u.id, u.first_name, u.username, u.email_address, u.role, u.status, u.last_login, r.name AS nama_peranan, b.Label AS nama_bahagian')
            ->orderBy('u.status', 'DESC')
            ->orderBy('u.first_name')
            ->get($perHalaman, ($halaman - 1) * $perHalaman)
            ->getResultArray();

        return ['baris' => $baris, 'jumlah' => $jumlah];
    }

    public function cari(int $id): ?array
    {
        $r = $this->db->table('users u')
            ->select('u.id, u.first_name, u.username, u.email_address, u.phone, u.role, u.status, u.BahagianID, u.JawatanID, u.GredJawatan,
                      u.registered_at, u.last_login, u.updated_at, r.name AS nama_peranan, b.Label AS nama_bahagian, j.Label AS nama_jawatan')
            ->join('roles r', 'r.id = u.role', 'left')
            ->join('bahagian b', 'b.BahagianID = u.BahagianID', 'left')
            ->join('jawatan j', 'j.JenisPegawaiID = u.JawatanID', 'left')
            ->where('u.id', $id)
            ->whereIn('u.role', UserModel::ROLE_PEGAWAI)
            ->get()->getRowArray();

        return $r ?: null;
    }

    /** ID Pekerja / e-mel sudah digunakan oleh akaun lain (semua peranan; username & e-mel unik dalam jadual users). */
    public function identitiDigunakan(string $nilai, int $kecuali): bool
    {
        return $this->db->table('users')
            ->groupStart()->where('username', $nilai)->orWhere('email_address', $nilai)->groupEnd()
            ->where('id <>', $kecuali)
            ->countAllResults() > 0;
    }

    /** Bilangan Super Admin aktif selain $kecuali. */
    public function bilSuperAdminAktifLain(int $kecuali): int
    {
        return $this->db->table('users')
            ->where('role', self::ROLE_SUPER_ADMIN)
            ->where('status', UserModel::STATUS_AKTIF)
            ->where('id <>', $kecuali)
            ->countAllResults();
    }

    /**
     * @param array{nama:string, id_pekerja:string, emel:string, telefon:string, peranan:int, bahagian:?int, jawatan:?int, gred:string} $d
     */
    public function tambah(array $d, string $kataLaluan): int
    {
        $sekarang = time();
        $this->db->table('users')->insert(model(UserModel::class)->denganMasaTukar([
            'first_name'            => $d['nama'],
            'last_name'             => null,
            'username'              => $d['id_pekerja'],
            'email_address'         => $d['emel'],
            'pending_email_address' => '',
            'phone'                 => $d['telefon'] !== '' ? $d['telefon'] : null,
            'password'              => password_hash($kataLaluan, PASSWORD_BCRYPT),
            'timezone'              => 'Asia/Kuala_Lumpur',
            'language'              => 'malay',
            'role'                  => $d['peranan'],
            'online_date'           => date('Y-m-d', $sekarang),
            'status'                => UserModel::STATUS_AKTIF,
            'is_verified'           => 1,
            'oauth_identifier'      => '',
            'registered_month_year' => date('m-Y', $sekarang),
            'registered_at'         => $sekarang,
            'registration_source'   => 1,
            'BahagianID'            => $d['bahagian'] !== null ? (string) $d['bahagian'] : null,
            'JawatanID'             => $d['jawatan'],
            'GredJawatan'           => $d['gred'] !== '' ? $d['gred'] : null,
        ], $sekarang));

        return (int) $this->db->insertID();
    }

    /** @param array{nama:string, id_pekerja:string, emel:string, telefon:string, peranan:int, bahagian:?int, jawatan:?int, gred:string} $d */
    public function kemaskini(int $id, array $d): bool
    {
        return $this->db->table('users')->where('id', $id)->whereIn('role', UserModel::ROLE_PEGAWAI)->update([
            'first_name'    => $d['nama'],
            'username'      => $d['id_pekerja'],
            'email_address' => $d['emel'],
            'phone'         => $d['telefon'] !== '' ? $d['telefon'] : null,
            'role'          => $d['peranan'],
            'BahagianID'    => $d['bahagian'] !== null ? (string) $d['bahagian'] : null,
            'JawatanID'     => $d['jawatan'],
            'GredJawatan'   => $d['gred'] !== '' ? $d['gred'] : null,
            'updated_at'    => time(),
        ]);
    }

    /** Pegawai yang dinyahaktifkan akan terkeluar pada permintaan seterusnya (ManagerController::pegawai). */
    public function tukarStatus(int $id, bool $aktif): bool
    {
        $this->db->table('users')->where('id', $id)->whereIn('role', UserModel::ROLE_PEGAWAI)
            ->update(['status' => $aktif ? UserModel::STATUS_AKTIF : 0, 'updated_at' => time()]);

        return $this->db->affectedRows() > 0;
    }

    /** Aktiviti terkini pegawai (log_sistem.fk_pegawai = users.id). */
    public function aktivitiTerkini(int $id, int $had = 8): array
    {
        return $this->db->table('log_sistem')
            ->select('lid, activity, module, created_at')
            ->where('fk_pegawai', (string) $id)
            ->orderBy('lid', 'DESC')
            ->get($had)->getResultArray();
    }
}
