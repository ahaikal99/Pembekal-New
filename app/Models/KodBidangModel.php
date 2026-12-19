<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Kod bidang pendaftaran agensi untuk borang permohonan (menu "Tetapan Kod Bidang", ID 14),
 * jadual & peraturan sama seperti Kodbidang_model sistem lama:
 *  - kkm : drop_kewangan_pecahan_sub_bidang (bidang + subBidang + pecahanSubBidang = kod 6 digit)
 *  - cidb: drop_cidb_pengkhususan (kod pengkhususan, kategori -> drop_cidb_kategori)
 *  - span: drop_kelasspan (kelas)
 */
class KodBidangModel extends Model
{
    protected $table         = 'drop_kewangan_pecahan_sub_bidang';
    protected $returnType    = 'array';
    protected $allowedFields = [];

    /** jenis => [label, jadual, kunci utama, keterangan] */
    public const JENIS = [
        'kkm'  => ['KKM', 'drop_kewangan_pecahan_sub_bidang', 'ID', 'Kementerian Kewangan: bidang, sub bidang & pecahan'],
        'cidb' => ['CIDB', 'drop_cidb_pengkhususan', 'dpid', 'Pengkhususan CIDB mengikut kategori'],
        'span' => ['SPAN', 'drop_kelasspan', 'dksid', 'Kelas permit SPAN'],
    ];

    private function binaSenarai(string $jenis, string $carian, string $tapis)
    {
        if ($jenis === 'kkm') {
            $b = $this->db->table('drop_kewangan_pecahan_sub_bidang p')
                ->select('p.ID AS id, p.bidang, p.subBidang, p.pecahanSubBidang, p.keterangan, CONCAT(p.bidang, p.subBidang, p.pecahanSubBidang) AS kod, b.keterangan AS kumpulan', false)
                ->join('drop_kewangan_bidang b', 'b.bidang = p.bidang', 'left');
            if ($tapis !== '') {
                $b->where('p.bidang', $tapis);
            }
            if ($carian !== '') {
                $b->groupStart()
                    ->where("CONCAT(p.bidang, p.subBidang, p.pecahanSubBidang) LIKE " . $this->db->escape('%' . $this->db->escapeLikeString($carian) . '%') . " ESCAPE '!'", null, false)
                    ->orLike('p.keterangan', $carian)
                    ->groupEnd();
            }

            return $b->orderBy('p.bidang')->orderBy('p.subBidang')->orderBy('p.pecahanSubBidang');
        }

        if ($jenis === 'cidb') {
            $b = $this->db->table('drop_cidb_pengkhususan p')
                ->select('p.dpid AS id, p.pengkhususan AS kod, p.deskripsi AS keterangan, p.kategori, CONCAT(k.kategori, " – ", k.keterangan) AS kumpulan', false)
                ->join('drop_cidb_kategori k', 'k.dkpid = p.kategori', 'left');
            if ($tapis !== '') {
                $b->where('p.kategori', $tapis);
            }
            if ($carian !== '') {
                $b->groupStart()->like('p.pengkhususan', $carian)->orLike('p.deskripsi', $carian)->groupEnd();
            }

            return $b->orderBy('p.kategori')->orderBy('p.pengkhususan');
        }

        $b = $this->db->table('drop_kelasspan')->select('dksid AS id, Kelas AS kod');
        if ($carian !== '') {
            $b->like('Kelas', $carian);
        }

        return $b->orderBy('Kelas');
    }

    /** @return array{0: list<array>, 1: int} */
    public function senarai(string $jenis, string $carian, string $tapis, int $halaman, int $perHalaman): array
    {
        $jumlah = $this->binaSenarai($jenis, $carian, $tapis)->countAllResults();
        $baris  = $this->binaSenarai($jenis, $carian, $tapis)->limit($perHalaman, ($halaman - 1) * $perHalaman)->get()->getResultArray();

        return [$baris, $jumlah];
    }

    /** @return array<string,int> */
    public function statistik(): array
    {
        return array_map(fn (array $j): int => $this->db->table($j[1])->countAllResults(), self::JENIS);
    }

    /** Pilihan kumpulan (tapisan & borang): KKM = bidang, CIDB = kategori. @return array<string,string> */
    public function kumpulan(string $jenis): array
    {
        return match ($jenis) {
            'kkm'  => array_map(static fn ($v) => trim(preg_replace('/\s+/', ' ', (string) $v)), array_column(
                $this->db->table('drop_kewangan_bidang')->where("bidang REGEXP '^[0-9]{2}$'", null, false)->orderBy('bidang')->get()->getResultArray(), 'keterangan', 'bidang',
            )),
            'cidb' => array_map(static fn (array $r): string => $r['kategori'] . ' – ' . $r['keterangan'], array_column(
                $this->db->table('drop_cidb_kategori')->orderBy('dkpid')->get()->getResultArray(), null, 'dkpid',
            )),
            default => [],
        };
    }

    public function cari(string $jenis, int $id): ?array
    {
        [, $jadual, $pk] = self::JENIS[$jenis];

        return $this->db->table($jadual)->where($pk, $id)->get()->getRowArray() ?: null;
    }

    /** Kod telah wujud (selain rekod $kecuali). */
    public function pendua(string $jenis, array $data, ?int $kecuali = null): bool
    {
        [, $jadual, $pk] = self::JENIS[$jenis];
        $b = $this->db->table($jadual);
        match ($jenis) {
            'kkm'  => $b->where(['bidang' => $data['bidang'], 'subBidang' => $data['subBidang'], 'pecahanSubBidang' => $data['pecahanSubBidang']]),
            'cidb' => $b->where('pengkhususan', $data['pengkhususan']),
            default => $b->where('Kelas', $data['Kelas']),
        };
        if ($kecuali !== null) {
            $b->where($pk . ' <>', $kecuali);
        }

        return $b->countAllResults() > 0;
    }

    /** Tambah ($id null) atau kemas kini. Pulangkan id rekod. */
    public function simpan(string $jenis, array $data, ?int $id = null): int
    {
        [, $jadual, $pk] = self::JENIS[$jenis];
        if ($id !== null) {
            $this->db->table($jadual)->where($pk, $id)->update($data);

            return $id;
        }
        $this->db->table($jadual)->insert($data);

        return (int) $this->db->insertID();
    }

    public function padam(string $jenis, int $id): bool
    {
        [, $jadual, $pk] = self::JENIS[$jenis];
        $this->db->table($jadual)->where($pk, $id)->delete();

        return $this->db->affectedRows() > 0;
    }
}
