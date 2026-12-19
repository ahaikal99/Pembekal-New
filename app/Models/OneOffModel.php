<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Permohonan One-Off (menu ID 10 Permohonan, ID 24 Kelulusan).
 *
 * Jadual & nilai sama dengan sistem lama (Pembekal-main, Oneoff_model):
 *   permohonanoneoff  Status: Menunggu | Lulus | Tolak
 *   DimasukkanOleh / DiluluskanOleh menyimpan ID Pekerja (users.username, maks. 15 aksara)
 *   CatatanKelulusan / TarikhKelulusan: lihat db_change.txt [8]
 */
class OneOffModel extends Model
{
    protected $table      = 'permohonanoneoff';
    protected $primaryKey = 'pooid';
    protected $returnType = 'array';

    public const MENUNGGU = 'Menunggu';
    public const LULUS    = 'Lulus';
    public const TOLAK    = 'Tolak';
    public const STATUS   = [self::MENUNGGU => 'Menunggu kelulusan', self::LULUS => 'Lulus', self::TOLAK => 'Tolak'];

    /** @return array{jumlah:int, Menunggu:int, Lulus:int, Tolak:int} */
    public function statistik(): array
    {
        $hasil = ['jumlah' => 0, self::MENUNGGU => 0, self::LULUS => 0, self::TOLAK => 0];
        foreach ($this->db->table($this->table)->select('Status, COUNT(*) AS bil')->groupBy('Status')->get()->getResultArray() as $r) {
            $hasil['jumlah'] += (int) $r['bil'];
            $status = trim((string) $r['Status']);
            if (isset(self::STATUS[$status])) {
                $hasil[$status] += (int) $r['bil'];
            }
        }

        return $hasil;
    }

    private function asas(): BaseBuilder
    {
        return $this->db->table('permohonanoneoff o')
            ->join('bahagian b', 'b.BahagianID = o.Bahagian', 'left')
            ->join('drop_bank k', 'k.baid = o.JenisBank', 'left')
            ->join('users um', "um.username = o.DimasukkanOleh AND o.DimasukkanOleh <> ''", 'left')
            ->join('users ul', "ul.username = o.DiluluskanOleh AND o.DiluluskanOleh <> ''", 'left');
    }

    /**
     * @return array{0: list<array>, 1: int} baris & jumlah
     */
    public function senarai(string $carian, string $status, int $bahagian, int $halaman, int $perHalaman): array
    {
        $tapis = function (BaseBuilder $b) use ($carian, $status, $bahagian): BaseBuilder {
            if ($carian !== '') {
                $b->groupStart()->like('o.SyarikatIndividu', $carian)->orLike('o.NoPendaftaran', $carian)->orLike('o.NoAkaunBank', $carian)->groupEnd();
            }
            if ($status !== '') {
                $b->where('o.Status', $status);
            }
            if ($bahagian > 0) {
                $b->where('o.Bahagian', $bahagian);
            }

            return $b;
        };

        $jumlah = $tapis($this->db->table('permohonanoneoff o'))->countAllResults();
        $baris  = $tapis($this->asas())
            ->select('o.pooid, o.Tarikh, o.Created, o.SyarikatIndividu, o.NoPendaftaran, o.Status, o.DimasukkanOleh, b.Label AS nama_bahagian, um.first_name AS nama_pemasuk')
            ->orderBy('o.pooid', 'DESC')
            ->limit($perHalaman, ($halaman - 1) * $perHalaman)
            ->get()->getResultArray();

        return [$baris, $jumlah];
    }

    public function cari(int $id): ?array
    {
        return $this->asas()
            ->select('o.*, b.Label AS nama_bahagian, k.NamaBank AS nama_bank, um.first_name AS nama_pemasuk, ul.first_name AS nama_pelulus')
            ->where('o.pooid', $id)
            ->get()->getRowArray();
    }

    /** Permohonan lain yang masih menunggu kelulusan bagi No. Pendaftaran yang sama. */
    public function adaMenunggu(string $noPendaftaran, int $kecuali = 0): bool
    {
        return $this->db->table($this->table)
            ->where('NoPendaftaran', $noPendaftaran)
            ->where('Status', self::MENUNGGU)
            ->where('pooid <>', $kecuali)
            ->countAllResults() > 0;
    }

    /**
     * @param array{bahagian:int, nama:string, no_pendaftaran:string, tujuan:string, telefon:string, emel:string, alamat:string, bank:int, no_akaun:string} $d
     */
    public function tambah(array $d, string $idPekerja): int
    {
        $kini = date('Y-m-d H:i:s');
        $this->db->table($this->table)->insert(self::lajur($d) + [
            'Tarikh'         => date('Y-m-d'),
            'Status'         => self::MENUNGGU,
            'DimasukkanOleh' => mb_substr($idPekerja, 0, 15),
            'DiluluskanOleh' => '',
            'Created'        => $kini,
            'Updated'        => $kini,
        ]);

        return (int) $this->db->insertID();
    }

    /** Kemas kini maklumat; hanya permohonan yang masih menunggu kelulusan. */
    public function kemaskini(int $id, array $d): bool
    {
        $this->db->table($this->table)->where('pooid', $id)->where('Status', self::MENUNGGU)->update(self::lajur($d));

        // Tiada baris berubah juga berlaku jika maklumat sama; pastikan ia masih menunggu
        return $this->db->affectedRows() > 0 || ($this->cari($id)['Status'] ?? '') === self::MENUNGGU;
    }

    /** Rekod keputusan; hanya permohonan berstatus Menunggu boleh diputuskan (elak dua pegawai serentak). */
    public function putuskan(int $id, string $status, string $catatan, string $idPekerja): bool
    {
        $this->db->table($this->table)
            ->where('pooid', $id)
            ->where('Status', self::MENUNGGU)
            ->update([
                'Status'           => $status,
                'DiluluskanOleh'   => mb_substr($idPekerja, 0, 15),
                'CatatanKelulusan' => $catatan !== '' ? $catatan : null,
                'TarikhKelulusan'  => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows() > 0;
    }

    private static function lajur(array $d): array
    {
        return [
            'Bahagian'         => $d['bahagian'],
            'SyarikatIndividu' => $d['nama'],
            'NoPendaftaran'    => $d['no_pendaftaran'],
            'SebabPendaftaran' => $d['tujuan'],
            'NoTel'            => $d['telefon'],
            'Email'            => $d['emel'],
            'Alamat'           => $d['alamat'],
            'JenisBank'        => $d['bank'],
            'NoAkaunBank'      => $d['no_akaun'],
        ];
    }
}
