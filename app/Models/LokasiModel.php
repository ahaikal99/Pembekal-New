<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Data rujukan lokasi untuk borang alamat (menu "Tetapan Negeri & Bandar", ID 25),
 * sama seperti Lokasi_model sistem lama:
 *  - Negeri: drop_negeri (Kod_Negeri 2 digit, Negeri, Sortid)
 *  - Bandar: drop_daerah_umum (did, Daerah, nid -> drop_negeri.Kod_Negeri)
 */
class LokasiModel extends Model
{
    protected $table         = 'drop_negeri';
    protected $returnType    = 'array';
    protected $allowedFields = [];

    /**
     * Jadual yang merujuk negeri / bandar: jadual => [lajur negeri, lajur bandar].
     * Bandar: Bandar/Bandar1 (borang baharu) dan Daerah (data lama) menyimpan did.
     */
    private const RUJUKAN = [
        'maklumat_latar_belakang'            => [['Negeri', 'Negeri1'], ['Bandar', 'Bandar1', 'Daerah']],
        'maklumat_latar_belakang_permohonan' => [['Negeri', 'Negeri1'], ['Bandar', 'Bandar1', 'Daerah']],
        'master_pembekal'                    => [['Negeri', 'Negeri1'], ['Bandar', 'Bandar1', 'Daerah']],
    ];

    /* ---------------------------- Negeri ---------------------------- */

    public function senaraiNegeri(string $carian = ''): array
    {
        $b = $this->db->table('drop_negeri n')
            ->select('n.Kod_Negeri, n.Negeri, n.Sortid, COUNT(d.did) AS bil_bandar', false)
            ->join('drop_daerah_umum d', 'd.nid = n.Kod_Negeri', 'left');
        if ($carian !== '') {
            $b->groupStart()->like('n.Negeri', $carian)->orLike('n.Kod_Negeri', $carian)->groupEnd();
        }

        return $b->groupBy('n.Kod_Negeri, n.Negeri, n.Sortid')->orderBy('n.Sortid')->orderBy('n.Kod_Negeri')->get()->getResultArray();
    }

    /** @return array<string,string> Kod_Negeri => nama */
    public function pilihanNegeri(): array
    {
        return array_column($this->db->table('drop_negeri')->orderBy('Sortid')->orderBy('Negeri')->get()->getResultArray(), 'Negeri', 'Kod_Negeri');
    }

    public function cariNegeri(string $kod): ?array
    {
        return $this->db->table('drop_negeri')->where('Kod_Negeri', $kod)->get()->getRowArray() ?: null;
    }

    public function namaNegeriWujud(string $nama, ?string $kecuali = null): bool
    {
        $b = $this->db->table('drop_negeri')->where('LOWER(Negeri)', mb_strtolower($nama));
        if ($kecuali !== null) {
            $b->where('Kod_Negeri <>', $kecuali);
        }

        return $b->countAllResults() > 0;
    }

    public function tambahNegeri(array $data): bool
    {
        return $this->db->table('drop_negeri')->insert($data);
    }

    public function kemaskiniNegeri(string $kod, array $data): bool
    {
        return $this->db->table('drop_negeri')->where('Kod_Negeri', $kod)->update($data);
    }

    public function padamNegeri(string $kod): bool
    {
        $this->db->table('drop_negeri')->where('Kod_Negeri', $kod)->delete();

        return $this->db->affectedRows() > 0;
    }

    /** Sebab negeri tidak boleh dipadam, atau null jika selamat. */
    public function halanganPadamNegeri(string $kod): ?string
    {
        $bandar = $this->db->table('drop_daerah_umum')->where('nid', $kod)->countAllResults();
        if ($bandar > 0) {
            return 'Negeri ini masih mempunyai ' . number_format($bandar) . ' bandar. Padam atau pindahkan bandar tersebut dahulu.';
        }
        $guna = $this->kiraRujukan(0, $kod);

        return $guna > 0 ? 'Negeri ini sedang digunakan oleh ' . number_format($guna) . ' rekod syarikat / permohonan.' : null;
    }

    /* ---------------------------- Bandar ---------------------------- */

    private function tapisBandar(string $carian, string $negeri)
    {
        $b = $this->db->table('drop_daerah_umum d')->join('drop_negeri n', 'n.Kod_Negeri = d.nid', 'left');
        if ($carian !== '') {
            $b->like('d.Daerah', $carian);
        }
        if ($negeri !== '') {
            $b->where('d.nid', $negeri);
        }

        return $b;
    }

    /** @return array{0: list<array>, 1: int} */
    public function senaraiBandar(string $carian, string $negeri, int $halaman, int $perHalaman): array
    {
        $jumlah = $this->tapisBandar($carian, $negeri)->countAllResults();
        $baris  = $this->tapisBandar($carian, $negeri)->select('d.did, d.Daerah, d.nid, n.Negeri')
            ->orderBy('n.Sortid')->orderBy('n.Negeri')->orderBy('d.Daerah')
            ->limit($perHalaman, ($halaman - 1) * $perHalaman)->get()->getResultArray();

        return [$baris, $jumlah];
    }

    /** @return array{negeri:int, bandar:int} */
    public function statistik(): array
    {
        return ['negeri' => $this->db->table('drop_negeri')->countAllResults(), 'bandar' => $this->db->table('drop_daerah_umum')->countAllResults()];
    }

    public function cariBandar(int $id): ?array
    {
        return $this->db->table('drop_daerah_umum')->where('did', $id)->get()->getRowArray() ?: null;
    }

    public function namaBandarWujud(string $nama, string $nid, ?int $kecuali = null): bool
    {
        $b = $this->db->table('drop_daerah_umum')->where('LOWER(Daerah)', mb_strtolower($nama))->where('nid', $nid);
        if ($kecuali !== null) {
            $b->where('did <>', $kecuali);
        }

        return $b->countAllResults() > 0;
    }

    public function simpanBandar(array $data, ?int $id = null): int
    {
        if ($id !== null) {
            $this->db->table('drop_daerah_umum')->where('did', $id)->update($data);

            return $id;
        }
        $this->db->table('drop_daerah_umum')->insert($data);

        return (int) $this->db->insertID();
    }

    public function padamBandar(int $id): bool
    {
        $this->db->table('drop_daerah_umum')->where('did', $id)->delete();

        return $this->db->affectedRows() > 0;
    }

    /** Sebab bandar tidak boleh dipadam, atau null jika selamat. */
    public function halanganPadamBandar(int $id): ?string
    {
        $guna = $this->kiraRujukan(1, (string) $id);

        return $guna > 0 ? 'Bandar ini sedang digunakan oleh ' . number_format($guna) . ' rekod syarikat / permohonan.' : null;
    }

    /** $jenis: 0 = lajur negeri, 1 = lajur bandar. */
    private function kiraRujukan(int $jenis, string $nilai): int
    {
        $jumlah = 0;
        foreach (self::RUJUKAN as $jadual => $lajur) {
            if (! $this->db->tableExists($jadual)) {
                continue;
            }
            $b = $this->db->table($jadual)->groupStart();
            foreach ($lajur[$jenis] as $kol) {
                if ($this->db->fieldExists($kol, $jadual)) {
                    $b->orWhere($kol, $nilai);
                }
            }
            $jumlah += $b->groupEnd()->countAllResults();
        }

        return $jumlah;
    }
}
