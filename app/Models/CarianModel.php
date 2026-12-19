<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Carian syarikat berdaftar mengikut pendaftaran agensi (menu "Carian", ID 9).
 *
 * Syarikat: master_pembekal yang mempunyai No. Sijil PAIP. Pendaftaran agensi melalui
 * maklumat_pendaftaran (vid -> vrid):
 *  - ssm : semua syarikat berdaftar (tarikh sah SSM dalam master_pembekal.ssmValidDate)
 *  - kkm : pendaftaran_kementerian_kewangan (Kod 6 digit, Bidang)
 *  - cidb: kategori_dan_pengkhususan_cidb (Gred -> drop_cidb_gred, Kategori -> drop_cidb_kategori,
 *          Pengkhususan -> drop_cidb_pengkhususan)
 *  - span: permit_span (Kelas, NoPermit, SahSehingga)
 *
 * Penapis agensi menggunakan EXISTS supaya setiap syarikat disenaraikan sekali.
 * Nota: vrid jadual anak ialah VARCHAR manakala maklumat_pendaftaran.vrid INT; CAST
 * memastikan indeks vrid jadual anak digunakan.
 */
class CarianModel extends Model
{
    protected $table         = 'master_pembekal';
    protected $returnType    = 'array';
    protected $allowedFields = [];

    /** tab => [label ringkas, nama agensi] */
    public const TAB = [
        'ssm'  => ['SSM', 'Suruhanjaya Syarikat Malaysia'],
        'kkm'  => ['KKM', 'Kementerian Kewangan Malaysia'],
        'cidb' => ['CIDB', 'Lembaga Pembangunan Industri Pembinaan'],
        'span' => ['SPAN', 'Suruhanjaya Perkhidmatan Air Negara'],
    ];

    public const STATUS = ['aktif' => 'Sijil masih sah', 'tamat' => 'Sijil tamat / tidak sah'];

    /** Bilangan maksimum rekod agensi dipaparkan bagi setiap syarikat. */
    public const MAKS_BUTIRAN = 5;

    /**
     * Penapis: q, status, kategori, negeri, dan khusus agensi:
     * kkm: bidang (2 digit), kod (teks) | cidb: gred, kat, khusus | span: kelas
     *
     * @param array<string,string> $f
     */
    private function asas(string $tab, array $f): BaseBuilder
    {
        $b = $this->db->table('master_pembekal m')
            ->where('m.NoSijil IS NOT NULL', null, false)
            ->where('m.NoSijil <>', '');

        $q = $f['q'] ?? '';
        if ($q !== '') {
            $b->groupStart()
                ->like('m.NamaSyarikat', $q)->orLike('m.NoROC', $q)->orLike('m.NoROCBaru', $q)
                ->orLike('m.NoSijil', $q)->orLike('m.NoRujukan', $q)
                ->groupEnd();
        }
        if (($f['status'] ?? '') === 'aktif') {
            $b->where('m.StatusSyarikat', 1)->where('m.TarikhTamat >=', date('Y-m-d'));
        } elseif (($f['status'] ?? '') === 'tamat') {
            $b->groupStart()->where('m.StatusSyarikat <>', 1)->orWhere('m.StatusSyarikat IS NULL', null, false)
                ->orWhere('m.TarikhTamat <', date('Y-m-d'))->orWhere('m.TarikhTamat IS NULL', null, false)->groupEnd();
        }
        if ((int) ($f['kategori'] ?? 0) > 0) {
            $b->where('m.Kategori', (int) $f['kategori']);
        }
        if (($f['negeri'] ?? '') !== '') {
            $b->where('m.Negeri', $f['negeri']);
        }

        $syarat = $this->syaratAgensi($tab, $f);
        if ($syarat !== null) {
            [$jadual, $alias, $tapis] = $syarat;
            $b->where('EXISTS (SELECT 1 FROM maklumat_pendaftaran d JOIN ' . $jadual . ' ' . $alias . ' ON ' . $alias . '.vrid = CAST(d.vrid AS CHAR)'
                . ' WHERE d.vid = m.vid' . ($tapis !== '' ? ' AND ' . $tapis : '') . ')', null, false);
        }

        return $b;
    }

    /** @return array{0:string, 1:string, 2:string}|null [jadual, alias, syarat SQL] */
    private function syaratAgensi(string $tab, array $f): ?array
    {
        $e = fn (string $v): string => (string) $this->db->escape($v);
        $suka = fn (string $v): string => $e('%' . $this->db->escapeLikeString($v) . '%') . " ESCAPE '!'";
        $s = [];

        switch ($tab) {
            case 'kkm':
                if (preg_match('/^\d{2}$/', $f['bidang'] ?? '') === 1) {
                    $s[] = 'p.Kod LIKE ' . $e($f['bidang'] . '%');
                }
                if (($f['kod'] ?? '') !== '') {
                    $s[] = '(p.Kod LIKE ' . $suka($f['kod']) . ' OR p.Bidang LIKE ' . $suka($f['kod']) . ')';
                }

                return ['pendaftaran_kementerian_kewangan', 'p', implode(' AND ', $s)];

            case 'cidb':
                foreach (['gred' => 'Gred', 'kat' => 'Kategori', 'khusus' => 'Pengkhususan'] as $k => $lajur) {
                    if (ctype_digit($f[$k] ?? '')) {
                        $s[] = 'c.' . $lajur . ' = ' . $e($f[$k]);
                    }
                }

                return ['kategori_dan_pengkhususan_cidb', 'c', implode(' AND ', $s)];

            case 'span':
                if (($f['kelas'] ?? '') !== '') {
                    $s[] = 's.Kelas = ' . $e($f['kelas']);
                }

                return ['permit_span', 's', implode(' AND ', $s)];
        }

        return null;
    }

    private const LAJUR = 'm.id, m.vid, m.NamaSyarikat, m.NoROC, m.NoROCBaru, m.NoSijil, m.NoRujukan, m.Kategori, m.Negeri, m.Bandar, m.Daerah,
                           m.TarikhMula, m.TarikhTamat, m.StatusSyarikat, m.status, m.ssmValidDate,
                           k.Kategori AS nama_kategori, n.Negeri AS nama_negeri, COALESCE(db.Daerah, dd.Daerah) AS nama_bandar';

    private function denganLabel(BaseBuilder $b): BaseBuilder
    {
        return $b->select(self::LAJUR, false)
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->join('drop_negeri n', 'n.Kod_Negeri = m.Negeri', 'left')
            ->join('drop_daerah_umum db', "m.Bandar REGEXP '^[0-9]+$' AND db.did = m.Bandar", 'left', false)
            ->join('drop_daerah_umum dd', 'dd.did = m.Daerah', 'left')
            ->orderBy('m.NamaSyarikat')->orderBy('m.id');
    }

    /** @return array{0: list<array>, 1: int} */
    public function senarai(string $tab, array $f, int $halaman, int $perHalaman): array
    {
        $jumlah = $this->asas($tab, $f)->countAllResults();
        $baris  = $this->denganLabel($this->asas($tab, $f))->limit($perHalaman, ($halaman - 1) * $perHalaman)->get()->getResultArray();

        return [$baris, $jumlah];
    }

    /** Semua hasil (untuk eksport), secara berperingkat. @return \Generator<array> */
    public function semua(string $tab, array $f, int $saiz = 500): \Generator
    {
        for ($mula = 0; ; $mula += $saiz) {
            $baris = $this->denganLabel($this->asas($tab, $f))->limit($saiz, $mula)->get()->getResultArray();
            yield from $baris;
            if (count($baris) < $saiz) {
                return;
            }
        }
    }

    /** Bilangan syarikat bagi setiap agensi (tanpa penapis). @return array<string,int> */
    public function statistik(): array
    {
        $hasil = [];
        foreach (array_keys(self::TAB) as $tab) {
            $hasil[$tab] = $this->asas($tab, [])->countAllResults();
        }

        return $hasil;
    }

    /**
     * Rekod agensi bagi syarikat yang dipaparkan, mengikut penapis yang sama.
     *
     * @param list<string> $vid
     *
     * @return array<string, array{senarai: list<string>, jumlah: int}> vid => ringkasan
     */
    public function butiran(string $tab, array $vid, array $f): array
    {
        $syarat = $this->syaratAgensi($tab, $f);
        $vid    = array_values(array_unique(array_filter(array_map('strval', $vid))));
        if ($syarat === null || $vid === []) {
            return [];
        }
        [$jadual, $alias, $tapis] = $syarat;

        $b = $this->db->table('maklumat_pendaftaran d')
            ->join($jadual . ' ' . $alias, $alias . '.vrid = CAST(d.vrid AS CHAR)', '', false)
            ->whereIn('d.vid', $vid);
        if ($tapis !== '') {
            $b->where($tapis, null, false);
        }

        $b = match ($tab) {
            'kkm'  => $b->select('d.vid, p.Kod AS a, p.Bidang AS b')->orderBy('p.Kod'),
            'cidb' => $b->select("d.vid, COALESCE(NULLIF(c.Gred_text, ''), g.gred) AS a, COALESCE(NULLIF(c.Pengkhususan_text, ''), CONCAT(dp.pengkhususan, '-', dp.deskripsi)) AS b", false)
                ->join('drop_cidb_gred g', 'g.dgid = c.Gred', 'left')
                ->join('drop_cidb_pengkhususan dp', 'dp.dpid = c.Pengkhususan', 'left')
                ->orderBy('c.Gred')->orderBy('c.Pengkhususan'),
            default => $b->select('d.vid, s.Kelas AS a, s.NoPermit AS b, s.SahSehingga AS c')->orderBy('s.Kelas'),
        };

        $hasil = [];
        foreach ($b->get()->getResultArray() as $r) {
            $v = (string) $r['vid'];
            $hasil[$v] ??= ['senarai' => [], 'jumlah' => 0];
            $hasil[$v]['jumlah']++;
            if (count($hasil[$v]['senarai']) < self::MAKS_BUTIRAN) {
                $hasil[$v]['senarai'][] = self::teksButiran($tab, $r);
            }
        }

        return $hasil;
    }

    private static function teksButiran(string $tab, array $r): string
    {
        $a = trim((string) $r['a']);
        $b = trim(preg_replace('/\s+/', ' ', (string) $r['b']));

        return match ($tab) {
            'kkm'  => $a . ($b !== '' ? ' – ' . $b : ''),
            'cidb' => ($a !== '' ? $a . ' · ' : '') . ($b !== '' ? $b : '—'),
            default => ($a !== '' ? 'Kelas ' . $a : 'Kelas —') . ($b !== '' ? ' · ' . $b : '')
                . (($r['c'] ?? '') > '1000-01-01' ? ' · sah hingga ' . date('d/m/Y', strtotime((string) $r['c'])) : ''),
        };
    }

    /* ------------------------- Pilihan penapis ------------------------- */

    /** @return array<string,string> */
    public function pilihanGred(): array
    {
        return array_column($this->db->table('drop_cidb_gred')->orderBy('dgid')->get()->getResultArray(), 'gred', 'dgid');
    }

    /** @return list<string> kelas SPAN yang digunakan (selain kosong / "Sila Pilih") */
    public function pilihanKelasSpan(): array
    {
        $kelas = array_column($this->db->table('drop_kelasspan')->select('Kelas')->orderBy('Kelas')->get()->getResultArray(), 'Kelas');

        return array_values(array_filter(array_map('trim', $kelas), static fn (string $k) => $k !== ''));
    }
}
