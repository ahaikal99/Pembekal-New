<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Semakan Data (menu 26): senarai semua rekod `master_pembekal`, dan
 * penetapan semula pemilik (loid) rekod yang dipilih.
 */
class SemakanDataModel extends Model
{
    protected $table         = 'master_pembekal';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [];

    /** Lajur jadual pada halaman semakan (semua lajur lain hanya dalam popup JSON). */
    public const LAJUR_SEMAK = ['vid', 'loid', 'NamaSyarikat', 'NoROC', 'Lock', 'NoRujukan', 'NoSijil', 'status', 'Kategori', 'StatusSyarikat', 'TarikhMula', 'TarikhTamat'];

    public const PER_HALAMAN = [25, 50, 100];

    private function asas(string $carian)
    {
        $b = $this->db->table('master_pembekal m');
        if ($carian !== '') {
            $b->groupStart()
                ->like('m.NamaSyarikat', $carian)
                ->orLike('m.NoROC', $carian)
                ->orLike('m.NoROCBaru', $carian)
                ->orLike('m.NoSijil', $carian)
                ->orLike('m.NoRujukan', $carian)
                ->groupEnd();
        }

        return $b;
    }

    public function jumlah(string $carian): int
    {
        return $this->asas($carian)->countAllResults();
    }

    /** @return list<array> rekod terbaharu dahulu */
    public function senarai(string $carian, int $halaman, int $perHalaman): array
    {
        return $this->asas($carian)
            ->select('m.id, m.vid, m.NamaSyarikat, m.NoROC, m.NoROCBaru, m.NoRujukan, m.NoSijil, m.TarikhMula, m.TarikhTamat, m.status, m.StatusSyarikat')
            ->orderBy('m.id', 'DESC')
            ->limit($perHalaman, ($halaman - 1) * $perHalaman)
            ->get()->getResultArray();
    }

    /** Satu rekod mengikut master_pembekal.id (vid tidak unik dalam jadual ini). */
    public function cari(int $id): ?array
    {
        return $this->db->table('master_pembekal')->where('id', $id)->get()->getRowArray();
    }

    /**
     * Rekod maklumat_latar_belakang bagi syarikat yang sama: vid sama, atau No. ROC sama
     * (syarikat yang pernah mendaftar lebih daripada sekali mempunyai vid berlainan).
     *
     * @return list<array>
     */
    public function latarBelakang(array $master): array
    {
        $roc = trim((string) $master['NoROC']);
        $b   = $this->db->table('maklumat_latar_belakang')->where('vid', (int) $master['vid']);
        if ($roc !== '') {
            $b->orWhere('NoROC', $roc);
        }

        return $b->orderBy('vid', 'DESC')->get()->getResultArray();
    }

    /** @return list<array{id:string, first_name:string, email_address:string}> akaun pemohon aktif */
    public function cariPengguna(string $carian, int $had = 10): array
    {
        $b = $this->penggunaAktif()->groupStart()->like('first_name', $carian)->orLike('email_address', $carian);
        if (ctype_digit($carian)) {
            $b->orWhere('id', (int) $carian);
        }

        return $b->groupEnd()->orderBy('first_name')->orderBy('id')->get($had)->getResultArray();
    }

    public function pengguna(int $id): ?array
    {
        return $this->penggunaAktif()->where('id', $id)->get()->getRowArray();
    }

    private function penggunaAktif()
    {
        return $this->db->table('users')->select('id, first_name, email_address')
            ->where('role', UserModel::ROLE_PEMOHON)->where('status', UserModel::STATUS_AKTIF);
    }

    /**
     * Tukar loid satu rekod dan tandakan isUpdate_loid = 1 (seperti pembetulan data terdahulu).
     * Bersyarat pada loid lama supaya perubahan serentak tidak ditindih.
     *
     * @param 'master_pembekal'|'maklumat_latar_belakang' $jadual
     */
    public function tukarLoid(string $jadual, int $kunci, int $lama, int $baharu): bool
    {
        $this->db->table($jadual)
            ->where($jadual === 'master_pembekal' ? 'id' : 'vid', $kunci)
            ->where('loid', $lama)
            ->update(['loid' => $baharu, 'isUpdate_loid' => 1]);

        return $this->db->affectedRows() > 0;
    }

    /**
     * Tukar pemilik semua bil yuran bagi satu permohonan (vid), supaya bil & resit kelihatan kepada pemilik baharu.
     *
     * @return list<array{bid:int, loid_lama:int}> bil yang ditukar
     */
    public function tukarLoidBil(int $vid, int $baharu): array
    {
        $ubah = [];
        foreach ($this->db->table('bilyuran')->select('bid, loid')->where('vid', $vid)->get()->getResultArray() as $b) {
            if ((int) $b['loid'] === $baharu) {
                continue;
            }
            $this->db->table('bilyuran')->where('bid', (int) $b['bid'])->update(['loid' => $baharu]);
            $ubah[] = ['bid' => (int) $b['bid'], 'loid_lama' => (int) $b['loid']];
        }

        return $ubah;
    }

    /**
     * Semua status dalam jadual status_permohonan (sumber rujukan status).
     *
     * @return array<int, array{label:string, StatusSyarikat:int, Lock:string}> mengikut kod status
     */
    public function pilihanStatus(): array
    {
        $hasil = [];
        foreach ($this->db->table('status_permohonan')->where('condition_status IS NOT NULL', null, false)->orderBy('condition_status')->get()->getResultArray() as $r) {
            $hasil[(int) $r['condition_status']] = [
                // Nama sama digunakan bagi beberapa peringkat (Baru / Pembaharuan / Aktif)
                'label'          => trim((string) $r['status']) . (in_array($jenis = trim((string) $r['description']), ['', 'Semua'], true) ? '' : ' · ' . $jenis),
                'StatusSyarikat' => (int) $r['condition_syarikat'],
                'Lock'           => (string) (int) $r['condition_lock'],
            ];
        }

        return $hasil;
    }

    /**
     * Set status, StatusSyarikat & Lock (dan TarikhTamat bagi tamat tempoh) satu rekod. Bersyarat pada status lama supaya
     * perubahan serentak (cth. keputusan Penyemak) tidak ditindih.
     *
     * @param 'master_pembekal'|'maklumat_latar_belakang'           $jadual
     * @param array{status:int, StatusSyarikat:int, Lock:string, TarikhTamat?:string} $baharu
     */
    public function setStatus(string $jadual, int $kunci, ?int $lama, array $baharu): bool
    {
        $this->db->table($jadual)
            ->where($jadual === 'master_pembekal' ? 'id' : 'vid', $kunci)
            ->where('status', $lama)
            ->update($baharu);

        return $this->db->affectedRows() > 0;
    }
}
