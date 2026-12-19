<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Aduan pemohon disimpan dalam sistem helpdesk sedia ada (jadual `tickets`,
 * `tickets_attachments`, `tickets_replies`, `tickets_departments`) supaya pegawai
 * boleh menjawab melalui helpdesk yang sama.
 *
 * Konvensyen helpdesk: status 1 = terbuka, 0 = ditutup; tiket pengguna berdaftar
 * mempunyai user_id dengan email_address & security_key kosong.
 */
class TiketModel extends Model
{
    public const STATUS_TERBUKA = 1;
    public const STATUS_DITUTUP = 0;

    protected $table         = 'tickets';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'subject', 'message', 'attachment', 'attachment_name', 'feedback', 'priority', 'user_id', 'department_id',
        'security_key', 'email_address', 'email_attempts', 'is_read', 'is_read_assigned', 'reopened_awaiting',
        'sub_status', 'status', 'source', 'updated_at', 'created_month_year', 'created_at', 'closed_by', 'last_reply_area',
    ];

    /** Jabatan helpdesk yang dibuka kepada pengguna (visibility = 1). */
    public function jabatanAwam(): array
    {
        return $this->db->table('tickets_departments')->select('id, name')
            ->where('visibility', 1)->orderBy('id')->get()->getResultArray();
    }

    /** Senarai aduan milik pemohon, terbaru dahulu. */
    public function senaraiUntukPengguna(int $userId): array
    {
        return $this->db->table('tickets t')
            ->select('t.id, t.subject, t.status, t.created_at, t.updated_at, t.last_agent_replied_at, d.name AS jabatan,
                      (SELECT COUNT(*) FROM tickets_attachments a WHERE a.ticket_id = t.id) AS bil_lampiran,
                      (SELECT COUNT(*) FROM tickets_replies r WHERE r.ticket_id = t.id) AS bil_balasan,
                      (SELECT r2.user_id FROM tickets_replies r2 WHERE r2.ticket_id = t.id ORDER BY r2.id DESC LIMIT 1) AS pembalas_terakhir')
            ->join('tickets_departments d', 'd.id = t.department_id', 'left')
            ->where('t.user_id', $userId)
            ->orderBy('t.id', 'DESC')
            ->get()->getResultArray();
    }

    /** Satu aduan, hanya jika milik pemohon ini. */
    public function cariMilik(int $id, int $userId): ?array
    {
        $tiket = $this->db->table('tickets t')
            ->select('t.*, d.name AS jabatan')
            ->join('tickets_departments d', 'd.id = t.department_id', 'left')
            ->where('t.id', $id)->where('t.user_id', $userId)
            ->get()->getRowArray();

        return $tiket ?: null;
    }

    public function lampiran(int $tiketId): array
    {
        return $this->db->table('tickets_attachments')->select('id, attachment, attachment_name')
            ->where('ticket_id', $tiketId)->orderBy('id')->get()->getResultArray();
    }

    /** Balasan berserta lampiran setiap balasan. */
    public function balasan(int $tiketId): array
    {
        $balasan = $this->db->table('tickets_replies')->select('id, user_id, message, replied_at')
            ->where('ticket_id', $tiketId)->orderBy('id')->get()->getResultArray();

        if ($balasan === []) {
            return [];
        }

        $lampiran = [];
        $rows = $this->db->table('tickets_replies_attachments')->select('id, ticket_reply_id, attachment, attachment_name')
            ->whereIn('ticket_reply_id', array_column($balasan, 'id'))->orderBy('id')->get()->getResultArray();
        foreach ($rows as $r) {
            $lampiran[(int) $r['ticket_reply_id']][] = $r;
        }

        foreach ($balasan as &$b) {
            $b['lampiran'] = $lampiran[(int) $b['id']] ?? [];
        }

        return $balasan;
    }

    /** Lampiran balasan, hanya jika tiketnya milik pemohon ini. */
    public function lampiranBalasanMilik(int $tiketId, int $balasanId, int $lampiranId, int $userId): ?array
    {
        $row = $this->db->table('tickets_replies_attachments a')
            ->select('a.id, a.attachment, a.attachment_name')
            ->join('tickets_replies r', 'r.id = a.ticket_reply_id')
            ->join('tickets t', 't.id = r.ticket_id')
            ->where('a.id', $lampiranId)->where('r.id', $balasanId)->where('t.id', $tiketId)->where('t.user_id', $userId)
            ->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Balasan daripada pemohon. Jika tiket telah ditutup, ia dibuka semula
     * (konvensyen helpdesk: reopened_awaiting = 1).
     *
     * @param list<array{fail:string, nama:string}> $lampiran
     */
    public function balas(array $tiket, int $userId, string $mesej, array $lampiran): int
    {
        $sekarang = time();
        $this->db->transException(true)->transStart();

        $this->db->table('tickets_replies')->insert([
            'ticket_id'       => (int) $tiket['id'],
            'user_id'         => $userId,
            'message'         => $mesej,
            'attachment'      => '',
            'attachment_name' => '',
            'replied_at'      => $sekarang,
        ]);
        $balasanId = (int) $this->db->insertID();

        foreach ($lampiran as $l) {
            $this->db->table('tickets_replies_attachments')->insert([
                'ticket_reply_id' => $balasanId,
                'attachment'      => $l['fail'],
                'attachment_name' => $l['nama'],
            ]);
        }

        $kemaskini = ['updated_at' => $sekarang, 'last_reply_area' => 2, 'is_read' => 0];
        if ((int) $tiket['status'] === self::STATUS_DITUTUP) {
            $kemaskini += ['status' => self::STATUS_TERBUKA, 'reopened_awaiting' => 1, 'closed_by' => null];
        }
        $this->db->table('tickets')->where('id', (int) $tiket['id'])->update($kemaskini);

        $this->db->transComplete();

        return $balasanId;
    }

    /** Pemohon menandakan aduan selesai (tutup tiket). */
    public function tutup(int $tiketId, int $userId): void
    {
        $this->db->table('tickets')->where('id', $tiketId)->where('user_id', $userId)->update([
            'status'     => self::STATUS_DITUTUP,
            'closed_by'  => $userId,
            'updated_at' => time(),
        ]);
    }

    /** Lampiran tertentu, hanya jika tiketnya milik pemohon ini. */
    public function lampiranMilik(int $tiketId, int $lampiranId, int $userId): ?array
    {
        $row = $this->db->table('tickets_attachments a')
            ->select('a.id, a.attachment, a.attachment_name')
            ->join('tickets t', 't.id = a.ticket_id')
            ->where('a.id', $lampiranId)->where('a.ticket_id', $tiketId)->where('t.user_id', $userId)
            ->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Cipta tiket baharu bersama lampiran (dalam satu transaksi).
     *
     * @param list<array{fail:string, nama:string}> $lampiran
     */
    public function cipta(int $userId, int $jabatanId, string $tajuk, string $mesej, array $lampiran): int
    {
        $sekarang = time();
        $this->db->transException(true)->transStart();

        $this->insert([
            'subject'            => $tajuk,
            'message'            => $mesej,
            'attachment'         => '',
            'attachment_name'    => '',
            'feedback'           => '',
            'priority'           => 'medium',
            'user_id'            => $userId,
            'department_id'      => $jabatanId,
            'security_key'       => '',
            'email_address'      => '',
            'email_attempts'     => 0,
            'is_read'            => 0,
            'is_read_assigned'   => 1,
            'reopened_awaiting'  => 0,
            'sub_status'         => 1,
            'status'             => self::STATUS_TERBUKA,
            'source'             => 1,
            'updated_at'         => $sekarang,
            'created_month_year' => date('n-Y', $sekarang),
            'created_at'         => $sekarang,
        ]);
        $id = (int) $this->getInsertID();

        foreach ($lampiran as $l) {
            $this->db->table('tickets_attachments')->insert([
                'ticket_id'       => $id,
                'attachment'      => $l['fail'],
                'attachment_name' => $l['nama'],
            ]);
        }

        $this->db->transComplete();

        return $id;
    }

    // ------------------------------------------------------------------
    // Portal pegawai: menu "Tiket Bantuan" (ID 19)
    // ------------------------------------------------------------------

    /** Keadaan tiket dari sudut pegawai. */
    public const KEADAAN = [
        'menunggu_pegawai' => 'Menunggu pegawai',
        'menunggu_pemohon' => 'Menunggu pemohon',
        'ditutup'          => 'Ditutup',
    ];

    /** last_reply_area helpdesk: 1 = balasan ejen / pegawai, 2 = balasan pengguna. */
    public const BALASAN_PEGAWAI = 1;

    /** Pembalas terakhir (null jika tiada balasan). */
    private const SQL_PEMBALAS = '(SELECT r.user_id FROM tickets_replies r WHERE r.ticket_id = t.id ORDER BY r.id DESC LIMIT 1)';

    /** Ungkapan SQL keadaan tiket (lihat KEADAAN). */
    private static function sqlKeadaan(): string
    {
        return "CASE WHEN t.status = 0 THEN 'ditutup' WHEN " . self::SQL_PEMBALAS . ' IS NOT NULL AND ' . self::SQL_PEMBALAS
            . " <> COALESCE(t.user_id, 0) THEN 'menunggu_pemohon' ELSE 'menunggu_pegawai' END";
    }

    /** @return array<int, string> id => nama jabatan (semua, termasuk yang tidak dipaparkan kepada pengguna) */
    public function jabatanSemua(): array
    {
        return array_column($this->db->table('tickets_departments')->select('id, name')->orderBy('id')->get()->getResultArray(), 'name', 'id');
    }

    /** Bilangan tiket menunggu tindakan pegawai (bil pada menu sidebar). 0 jika jadual tidak dapat dibaca. */
    public function bilMenungguPegawai(): int
    {
        try {
            return (int) $this->db->table('tickets t')->where('t.status', self::STATUS_TERBUKA)
                ->where(self::sqlKeadaan() . " = 'menunggu_pegawai'", null, false)->countAllResults();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array{jumlah:int, menunggu_pegawai:int, menunggu_pemohon:int, ditutup:int, belum_dibaca:int} */
    public function statistikPegawai(): array
    {
        $r = $this->db->query('SELECT COUNT(*) AS jumlah, SUM(k = \'menunggu_pegawai\') AS menunggu_pegawai, SUM(k = \'menunggu_pemohon\') AS menunggu_pemohon,'
            . ' SUM(k = \'ditutup\') AS ditutup, SUM(k <> \'ditutup\' AND is_read = 0) AS belum_dibaca'
            . ' FROM (SELECT ' . self::sqlKeadaan() . ' AS k, t.is_read FROM tickets t) x')->getRowArray() ?? [];

        return array_map('intval', array_merge(['jumlah' => 0, 'menunggu_pegawai' => 0, 'menunggu_pemohon' => 0, 'ditutup' => 0, 'belum_dibaca' => 0], array_filter($r, static fn ($v) => $v !== null)));
    }

    /**
     * Senarai tiket untuk pegawai.
     *
     * @return array{0: list<array>, 1: int} baris & jumlah
     */
    public function senaraiPegawai(string $carian, string $keadaan, int $jabatan, int $halaman, int $perHalaman): array
    {
        $bina = function () use ($carian, $keadaan, $jabatan) {
            $b = $this->db->table('tickets t')->join('users u', 'u.id = t.user_id', 'left');
            if ($carian !== '') {
                $b->groupStart()->like('t.subject', $carian)->orLike('u.first_name', $carian)->orLike('u.email_address', $carian)->orLike('t.email_address', $carian);
                if (ctype_digit(ltrim($carian, '#'))) {
                    $b->orWhere('t.id', (int) ltrim($carian, '#'));
                }
                $b->groupEnd();
            }
            if (isset(self::KEADAAN[$keadaan])) {
                $b->where(self::sqlKeadaan() . ' = ' . $this->db->escape($keadaan), null, false);
            }
            if ($jabatan > 0) {
                $b->where('t.department_id', $jabatan);
            }

            return $b;
        };

        $jumlah = $bina()->countAllResults();
        $baris  = $bina()
            ->select('t.id, t.subject, t.status, t.is_read, t.priority, t.user_id, t.email_address, t.created_at, t.updated_at, t.department_id,
                      u.first_name AS nama_pemohon, u.email_address AS emel_pemohon, d.name AS jabatan,
                      (SELECT COUNT(*) FROM tickets_replies r3 WHERE r3.ticket_id = t.id) AS bil_balasan', false)
            ->select(self::sqlKeadaan() . ' AS keadaan', false)
            ->join('tickets_departments d', 'd.id = t.department_id', 'left')
            ->orderBy("CASE WHEN t.status = 0 THEN 1 ELSE 0 END", '', false)
            ->orderBy('t.updated_at', 'DESC')
            ->orderBy('t.id', 'DESC')
            ->limit($perHalaman, ($halaman - 1) * $perHalaman)
            ->get()->getResultArray();

        return [$baris, $jumlah];
    }

    /** Satu tiket (mana-mana pemilik) dengan maklumat pemohon & jabatan. */
    public function cariPegawai(int $id): ?array
    {
        $r = $this->db->table('tickets t')
            ->select('t.*, d.name AS jabatan, u.first_name AS nama_pemohon, u.email_address AS emel_pemohon, u.phone AS telefon_pemohon, u.role AS role_pemohon,
                      c.first_name AS nama_penutup', false)
            ->select(self::sqlKeadaan() . ' AS keadaan', false)
            ->join('tickets_departments d', 'd.id = t.department_id', 'left')
            ->join('users u', 'u.id = t.user_id', 'left')
            ->join('users c', 'c.id = t.closed_by', 'left')
            ->where('t.id', $id)
            ->get()->getRowArray();

        return $r ?: null;
    }

    /** Nama pengirim balasan (pemohon / pegawai) bagi paparan pegawai. */
    public function namaPengguna(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        return $ids === [] ? [] : array_column($this->db->table('users')->select('id, first_name, role')->whereIn('id', $ids)->get()->getResultArray(), null, 'id');
    }

    public function tandaDibaca(int $id): void
    {
        $this->db->table('tickets')->where('id', $id)->where('is_read', 0)->update(['is_read' => 1]);
    }

    /**
     * Balasan pegawai. $tutup = tutup tiket selepas membalas.
     *
     * @param list<array{fail:string, nama:string}> $lampiran
     */
    public function balasPegawai(int $tiketId, int $pegawaiId, string $mesej, array $lampiran, bool $tutup): int
    {
        $sekarang = time();
        $this->db->transException(true)->transStart();

        $this->db->table('tickets_replies')->insert([
            'ticket_id' => $tiketId, 'user_id' => $pegawaiId, 'message' => $mesej, 'attachment' => '', 'attachment_name' => '', 'replied_at' => $sekarang,
        ]);
        $balasanId = (int) $this->db->insertID();
        foreach ($lampiran as $l) {
            $this->db->table('tickets_replies_attachments')->insert(['ticket_reply_id' => $balasanId, 'attachment' => $l['fail'], 'attachment_name' => $l['nama']]);
        }

        $kemaskini = ['updated_at' => $sekarang, 'last_reply_area' => self::BALASAN_PEGAWAI, 'last_agent_replied_at' => $sekarang, 'is_read' => 1, 'reopened_awaiting' => 0];
        if ($tutup) {
            $kemaskini += ['status' => self::STATUS_DITUTUP, 'closed_by' => $pegawaiId];
        }
        $this->db->table('tickets')->where('id', $tiketId)->update($kemaskini);

        $this->db->transComplete();

        return $balasanId;
    }

    /** Tutup atau buka semula tiket oleh pegawai. */
    public function tukarStatusPegawai(int $id, bool $buka, int $pegawaiId): bool
    {
        return $this->db->table('tickets')->where('id', $id)->update($buka
            ? ['status' => self::STATUS_TERBUKA, 'closed_by' => null, 'updated_at' => time()]
            : ['status' => self::STATUS_DITUTUP, 'closed_by' => $pegawaiId, 'updated_at' => time(), 'reopened_awaiting' => 0]);
    }

    public function tukarJabatan(int $id, int $jabatanId): bool
    {
        return $this->db->table('tickets')->where('id', $id)->update(['department_id' => $jabatanId, 'updated_at' => time()]);
    }

    /** Nota dalaman pegawai (tidak dipaparkan kepada pemohon). */
    public function nota(int $tiketId): array
    {
        return $this->db->table('tickets_notes n')->select('n.id, n.note, n.created_at, n.user_id, u.first_name AS nama_pegawai')
            ->join('users u', 'u.id = n.user_id', 'left')
            ->where('n.ticket_id', $tiketId)->orderBy('n.id', 'DESC')->get()->getResultArray();
    }

    public function tambahNota(int $tiketId, int $pegawaiId, string $nota): bool
    {
        return $this->db->table('tickets_notes')->insert([
            'ticket_id' => $tiketId, 'user_id' => $pegawaiId, 'note' => $nota, 'attachment' => '', 'attachment_name' => '', 'created_at' => time(),
        ]);
    }

    /** Lampiran tiket (mana-mana pemilik, untuk pegawai). */
    public function lampiranTiket(int $tiketId, int $lampiranId): ?array
    {
        $r = $this->db->table('tickets_attachments')->select('id, attachment, attachment_name')
            ->where('id', $lampiranId)->where('ticket_id', $tiketId)->get()->getRowArray();

        return $r ?: null;
    }

    /** Lampiran balasan (mana-mana pemilik, untuk pegawai). */
    public function lampiranBalasanTiket(int $tiketId, int $balasanId, int $lampiranId): ?array
    {
        $r = $this->db->table('tickets_replies_attachments a')->select('a.id, a.attachment, a.attachment_name')
            ->join('tickets_replies r', 'r.id = a.ticket_reply_id')
            ->where('a.id', $lampiranId)->where('r.id', $balasanId)->where('r.ticket_id', $tiketId)
            ->get()->getRowArray();

        return $r ?: null;
    }
}
