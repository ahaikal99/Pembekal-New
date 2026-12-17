<?php

namespace App\Models;

use App\Libraries\PosterNotis;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use Throwable;

/**
 * Notis pengumuman (menu ID 15).
 *
 * Struktur & nilai kod sama dengan sistem lama (Pembekal-main, Announcement_model):
 *   announcements            kandungan, status, tempoh siaran (deleted_at = dipadam)
 *   announcement_placements  (announcement_id, placement) lokasi paparan
 */
class NotisModel extends Model
{
    protected $table      = 'announcements';
    protected $returnType = 'array';

    public const JENIS  = ['MESSAGE' => 'Pengumuman', 'REMINDER' => 'Peringatan', 'POSTER' => 'Poster'];
    public const TAHAP  = ['INFO' => 'Maklumat', 'SUCCESS' => 'Berita baik', 'WARNING' => 'Amaran', 'DANGER' => 'Kritikal'];
    public const STATUS = ['DRAFT' => 'Draf', 'PUBLISHED' => 'Terbit', 'ARCHIVED' => 'Arkib'];

    /** CARD & CAROUSEL (sistem lama) dipaparkan sama seperti BANNER. */
    public const BENTUK = ['BANNER' => 'Dalam halaman', 'MODAL' => 'Popup'];

    /** Lokasi yang memaparkan notis. APPLICATION & PAYMENT wujud dalam sistem lama tetapi tidak pernah dipaparkan. */
    public const LOKASI = [
        'WELCOME'           => 'Halaman utama',
        'PUBLIC_DASHBOARD'  => 'Dashboard pemohon',
        'MANAGER_DASHBOARD' => 'Papan pemuka pegawai',
    ];

    /** Keadaan siaran (gabungan status & tempoh). */
    public const KEADAAN = ['aktif' => 'Sedang disiarkan', 'dijadual' => 'Dijadualkan', 'tamat' => 'Tamat siaran', 'draf' => 'Draf', 'arkib' => 'Arkib'];

    public static function keadaan(array $n, ?string $kini = null): string
    {
        $kini ??= date('Y-m-d H:i:s');

        return match (true) {
            $n['status'] === 'ARCHIVED'                              => 'arkib',
            $n['status'] !== 'PUBLISHED'                             => 'draf',
            ! empty($n['ends_at']) && $n['ends_at'] < $kini          => 'tamat',
            ! empty($n['starts_at']) && $n['starts_at'] > $kini      => 'dijadual',
            default                                                  => 'aktif',
        };
    }

    /** Pautan tindakan: http(s) atau laluan dalam laman ini sahaja. */
    public static function pautanSah(string $url): bool
    {
        return preg_match('#^/(?![/\\\\])[^\s\\\\]*$#', $url) === 1
            || (preg_match('#^https?://[^\s]+$#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false);
    }

    /**
     * Notis yang sedang disiarkan di sesuatu lokasi. Kegagalan (cth. jadual belum
     * dikemas kini) tidak menjejaskan halaman yang memaparkannya.
     *
     * @return list<array>
     */
    public function aktif(string $lokasi, int $had = 10): array
    {
        try {
            $b = $this->db->table('announcements a')->select('a.*')
                ->join('announcement_placements p', 'p.announcement_id = a.id')
                ->where('p.placement', $lokasi)
                ->where('a.deleted_at', null);
            $this->tapisKeadaan($b, 'aktif');

            return array_map(self::lengkapkan(...), $b->orderBy('a.priority', 'DESC')->orderBy('a.created_at', 'DESC')->limit($had)->get()->getResultArray());
        } catch (Throwable $e) {
            log_message('error', 'Notis tidak dapat dibaca: {msg}', ['msg' => $e->getMessage()]);

            return [];
        }
    }

    /** @return array{0: list<array>, 1: int} senarai & jumlah */
    public function senarai(string $carian, string $lokasi, string $keadaan, int $halaman, int $perHalaman): array
    {
        $bina = function () use ($carian, $lokasi, $keadaan): BaseBuilder {
            $b = $this->db->table('announcements a')->where('a.deleted_at', null);
            if ($carian !== '') {
                $b->groupStart()->like('a.title', $carian)->orLike('a.summary', $carian)->orLike('a.content', $carian)->groupEnd();
            }
            if ($lokasi !== '') {
                $b->join('announcement_placements t', 't.announcement_id = a.id AND t.placement = ' . $this->db->escape($lokasi));
            }
            if (isset(self::KEADAAN[$keadaan])) {
                $this->tapisKeadaan($b, $keadaan);
            }

            return $b;
        };

        $jumlah  = $bina()->countAllResults();
        $senarai = $bina()->select('a.*, u.first_name AS nama_pegawai')
            ->join('users u', 'u.id = COALESCE(a.updated_by, a.created_by)', 'left')
            ->orderBy('a.priority', 'DESC')->orderBy('a.created_at', 'DESC')->orderBy('a.id', 'DESC')
            ->limit($perHalaman, ($halaman - 1) * $perHalaman)
            ->get()->getResultArray();

        $ikut = $this->lokasiBanyak(array_column($senarai, 'id'));

        return [array_map(static fn (array $n): array => self::lengkapkan($n) + ['lokasi' => $ikut[(int) $n['id']] ?? []], $senarai), $jumlah];
    }

    /** @return array<string, int> jumlah & bilangan setiap keadaan */
    public function statistik(): array
    {
        $kira = array_fill_keys(array_keys(self::KEADAAN), 0);
        $baris = $this->db->table('announcements')->select('status, starts_at, ends_at')->where('deleted_at', null)->get()->getResultArray();
        foreach ($baris as $n) {
            $kira[self::keadaan($n)]++;
        }

        return ['jumlah' => count($baris)] + $kira;
    }

    public function cari(int $id): ?array
    {
        $n = $this->db->table('announcements')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();

        return $n === null ? null : self::lengkapkan($n) + ['lokasi' => $this->lokasiBanyak([$id])[$id] ?? []];
    }

    /**
     * Cipta ($id null) atau kemas kini notis bersama lokasinya.
     *
     * @param list<string> $lokasi
     */
    public function simpan(array $data, array $lokasi, int $pegawaiId, ?int $id = null): ?int
    {
        $kini = date('Y-m-d H:i:s');
        $this->db->transStart();
        if ($id === null) {
            $this->db->table('announcements')->insert($data + ['created_by' => $pegawaiId, 'created_at' => $kini, 'updated_at' => $kini]);
            $id = (int) $this->db->insertID();
        } else {
            $this->db->table('announcements')->where('id', $id)->update($data + ['updated_by' => $pegawaiId, 'updated_at' => $kini]);
            $this->db->table('announcement_placements')->where('announcement_id', $id)->delete();
        }
        $this->db->table('announcement_placements')->insertBatch(array_map(static fn (string $l): array => ['announcement_id' => $id, 'placement' => $l], $lokasi));
        $this->db->transComplete();

        return $this->db->transStatus() ? $id : null;
    }

    public function tukarStatus(int $id, string $status, int $pegawaiId): bool
    {
        return $this->ubah($id, ['status' => $status], $pegawaiId);
    }

    public function padam(int $id, int $pegawaiId): bool
    {
        return $this->ubah($id, ['deleted_at' => date('Y-m-d H:i:s')], $pegawaiId);
    }

    private function ubah(int $id, array $data, int $pegawaiId): bool
    {
        return (bool) $this->db->table('announcements')->where('id', $id)->where('deleted_at', null)
            ->update($data + ['updated_by' => $pegawaiId, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    private static function lengkapkan(array $n): array
    {
        $n['ada_poster'] = PosterNotis::laluan($n['poster_path'] ?? null) !== null;

        return $n;
    }

    /** @return array<int, list<string>> */
    private function lokasiBanyak(array $ids): array
    {
        $hasil = [];
        if ($ids !== []) {
            foreach ($this->db->table('announcement_placements')->whereIn('announcement_id', $ids)->get()->getResultArray() as $r) {
                $hasil[(int) $r['announcement_id']][] = (string) $r['placement'];
            }
        }

        return $hasil;
    }

    /** Syarat SQL yang sepadan dengan keadaan(). */
    private function tapisKeadaan(BaseBuilder $b, string $keadaan): void
    {
        $kini = date('Y-m-d H:i:s');
        if ($keadaan === 'draf' || $keadaan === 'arkib') {
            $b->where('a.status', $keadaan === 'draf' ? 'DRAFT' : 'ARCHIVED');

            return;
        }

        $b->where('a.status', 'PUBLISHED');
        if ($keadaan === 'tamat') {
            $b->where('a.ends_at <', $kini);

            return;
        }
        $b->groupStart()->where('a.ends_at', null)->orWhere('a.ends_at >=', $kini)->groupEnd();
        if ($keadaan === 'dijadual') {
            $b->where('a.starts_at >', $kini);
        } else {
            $b->groupStart()->where('a.starts_at', null)->orWhere('a.starts_at <=', $kini)->groupEnd();
        }
    }
}
