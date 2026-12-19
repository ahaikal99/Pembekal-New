<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Jadual rujukan (drop_*) untuk senarai pilihan borang.
 */
class RujukanModel extends Model
{
    protected $table      = 'drop_kategori';
    protected $returnType = 'array';

    /** @return list<array{id:int, nama:string, kod:string}> */
    public function kategori(): array
    {
        return array_map(static fn (array $r): array => [
            'id'   => (int) $r['dkid'],
            'nama' => (string) $r['Kategori'],
            'kod'  => (string) $r['Kod'],
        ], $this->db->table('drop_kategori')->orderBy('dkid')->get()->getResultArray());
    }

    /** @return list<array{id:int, nama:string, kod:string, regex:string, mesej:string}> */
    public function jenisPendaftaran(): array
    {
        return array_map(static fn (array $r): array => [
            'id'    => (int) $r['dnpid'],
            'nama'  => (string) $r['JenisNoPendaftaran'],
            'kod'   => (string) $r['Kod'],
            'regex' => (string) $r['Regex'],
            'mesej' => (string) $r['Reason'],
        ], $this->db->table('drop_jenisnopendaftaran')->orderBy('dnpid')->get()->getResultArray());
    }

    // ------------------------------------------------------------------
    // Senarai pilihan borang permohonan
    // ------------------------------------------------------------------

    /** @return array<string,string> kod => nama */
    public function jenisOrganisasi(): array
    {
        return $this->pasangan('drop_jenisorganisasi', 'djoid', 'JenisOrganisasi');
    }

    /** @return array<string,string> Kod_Negeri => nama (tanpa "Semenanjung Malaysia") */
    public function negeri(): array
    {
        $rows = $this->db->table('drop_negeri')->where('Kod_Negeri <>', '00')->orderBy('Negeri')->get()->getResultArray();

        return array_column($rows, 'Negeri', 'Kod_Negeri');
    }

    /** @return list<array{id:string, nama:string, negeri:string}> */
    public function bandar(): array
    {
        return array_map(static fn (array $r): array => [
            'id'     => (string) $r['did'],
            'nama'   => (string) $r['Daerah'],
            'negeri' => (string) $r['nid'],
        ], $this->db->table('drop_daerah_umum')->orderBy('Daerah')->get()->getResultArray());
    }

    /** @return array<string,string> */
    public function bank(): array
    {
        return $this->pasangan('drop_bank', 'baid', 'NamaBank', 'NamaBank');
    }

    /** @return array<string,string> */
    public function jenisKerja(): array
    {
        return $this->pasangan('drop_jeniskerja', 'djkid', 'jenisKerja', 'jenisKerja');
    }

    /**
     * @return array<string,string> kod bidang (6 digit) => keterangan
     *
     * Daripada drop_kewangan_pecahan_sub_bidang, jadual yang sama dengan borang sistem lama
     * dan yang diurus melalui menu Tetapan Kod Bidang.
     */
    public function kodKkm(): array
    {
        $rows = $this->db->table('drop_kewangan_pecahan_sub_bidang')
            ->select("CONCAT(bidang, subBidang, pecahanSubBidang) AS kod, keterangan", false)
            ->orderBy('bidang')->orderBy('subBidang')->orderBy('pecahanSubBidang')
            ->get()->getResultArray();

        $hasil = [];
        foreach ($rows as $r) {
            $kod = trim((string) $r['kod']);
            if (preg_match('/^\d{6}$/', $kod) === 1) {
                $hasil[$kod] = trim(preg_replace('/\s+/', ' ', (string) $r['keterangan']));
            }
        }

        return $hasil;
    }

    /** @return array<string,string> kategori bidang KKM (2 digit pertama kod) => keterangan */
    public function kategoriKkm(): array
    {
        $hasil = [];
        foreach ($this->db->table('drop_kewangan_bidang')->orderBy('bidang')->get()->getResultArray() as $r) {
            $kod = trim((string) $r['bidang']);
            if (preg_match('/^\d{2}$/', $kod) === 1) {
                $hasil[$kod] = trim(preg_replace('/\s+/', ' ', (string) $r['keterangan']));
            }
        }

        return $hasil;
    }

    /** @return array<string,string> */
    public function cidbGred(): array
    {
        return $this->pasangan('drop_cidb_gred', 'dgid', 'gred');
    }

    /** @return array<string,array{kod:string, nama:string}> */
    public function cidbKategori(): array
    {
        $hasil = [];
        foreach ($this->db->table('drop_cidb_kategori')->orderBy('dkpid')->get()->getResultArray() as $r) {
            $hasil[(string) $r['dkpid']] = ['kod' => (string) $r['kategori'], 'nama' => (string) $r['keterangan']];
        }

        return $hasil;
    }

    /** @return array<string,array{kod:string, nama:string, kategori:string}> */
    public function cidbPengkhususan(): array
    {
        $hasil = [];
        foreach ($this->db->table('drop_cidb_pengkhususan')->orderBy('pengkhususan')->get()->getResultArray() as $r) {
            $hasil[(string) $r['dpid']] = ['kod' => (string) $r['pengkhususan'], 'nama' => (string) $r['deskripsi'], 'kategori' => (string) $r['kategori']];
        }

        return $hasil;
    }

    /** @return list<string> */
    public function kelasSpan(): array
    {
        return array_column($this->db->table('drop_kelasspan')->orderBy('Kelas')->get()->getResultArray(), 'Kelas');
    }

    /** @return array<string,string> */
    private function pasangan(string $jadual, string $kunci, string $nama, ?string $susun = null): array
    {
        $rows = $this->db->table($jadual)->orderBy($susun ?? $kunci)->get()->getResultArray();
        $hasil = [];
        foreach ($rows as $r) {
            $hasil[(string) $r[$kunci]] = trim((string) $r[$nama]);
        }

        return $hasil;
    }
}
