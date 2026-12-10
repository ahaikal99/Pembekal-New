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
}
