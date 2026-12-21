<?php

namespace App\Models;

use App\Libraries\StatusPermohonan;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Penyemak: semakan permohonan yang telah diterima kaunter (menu 4 "Tindakan Penyemak", termasuk tab
 * Dibuka Kemas Kini & Semakan Kemas Kini, dan menu 5 "Telah Disemak"). Port Penyemak / Daftar
 * (senarai semak, semakan pihak ketiga & tindakan penyemak) sistem lama.
 *
 * Keputusan penyemak bagi permohonan status 2 (Telah Diterima) — sama seperti sistem lama:
 *   LENGKAP       -> 3 Telah Disemak (ke pelulus, kekal dikunci)
 *   TIDAK LENGKAP -> 4 Dibuka Untuk Kemaskini, Lock 0 (dipulangkan kepada pemohon)
 * Pembaharuan (status 9) tidak melalui pelulus:
 *   LENGKAP       -> 6 Aktif, StatusSyarikat 1, tempoh sah baharu dari hari ini (No. Sijil kekal)
 *   TIDAK LENGKAP -> 10 Dibuka Untuk Kemaskini, Lock 0
 * Direkod dalam hantar_permohonan (jenis LENGKAP / TIDAK LENGKAP, status 3).
 *
 * Jadual maklumat_* & master_pembekal MyISAM (tiada transaksi): kemas kini status pertama
 * bersyarat (status = 2 / 9) supaya keputusan tidak dibuat dua kali serentak.
 */
class PenyemakModel extends Model
{
    protected $table         = 'maklumat_latar_belakang';
    protected $primaryKey    = 'vid';
    protected $returnType    = 'array';
    protected $allowedFields = [];

    public const STATUS_DITERIMA          = StatusPermohonan::DITERIMA;
    /** Menunggu semakan penyemak: permohonan baharu & pembaharuan. */
    public const STATUS_MENUNGGU          = [StatusPermohonan::DITERIMA, StatusPermohonan::BAHARU_DITERIMA];
    public const STATUS_DISEMAK           = StatusPermohonan::DISEMAK;
    public const STATUS_KEMASKINI_SEMULA  = StatusPermohonan::DIPULANG;
    public const STATUS_DILULUSKAN        = StatusPermohonan::DILULUSKAN;
    public const STATUS_DIBUKA_KEMASKINI  = StatusPermohonan::AKTIF_DIBUKA;
    public const STATUS_SEMAKAN_KEMASKINI = StatusPermohonan::SEMAKAN_KEMASKINI; // senarai kod

    public const KEPUTUSAN = ['LENGKAP', 'TIDAK LENGKAP'];

    /** tab => [label, keterangan, status (kod atau senarai kod), menu] */
    public const TAB = [
        'tindakan'  => ['Tindakan Penyemak', 'Diterima kaunter, menunggu semakan', self::STATUS_MENUNGGU, 4],
        'disemak'   => ['Telah Disemak', 'Lengkap, dihantar kepada pelulus', self::STATUS_DISEMAK, 5],
        'kemaskini' => ['Dibuka Kemas Kini', 'Syarikat berdaftar mengemas kini maklumat', self::STATUS_DIBUKA_KEMASKINI, 4],
        'semakan'   => ['Semakan Kemas Kini', 'Kemas kini dihantar, menunggu pelulus', self::STATUS_SEMAKAN_KEMASKINI, 4],
    ];

    public const PER_HALAMAN = [10, 25, 50];

    /** Jenis semakan pihak ketiga (semakan_pihakketiga.JenisSemakan). */
    public const PIHAK_KETIGA = [
        'SSM'  => 'Suruhanjaya Syarikat Malaysia',
        'KKM'  => 'Kementerian Kewangan Malaysia',
        'CIDB' => 'Lembaga Pembangunan Industri Pembinaan',
        'SPAN' => 'Suruhanjaya Perkhidmatan Air Negara',
        'SPRM' => 'Suruhanjaya Pencegahan Rasuah Malaysia',
    ];

    /** semakan_pihakketiga.Jenis: 1 = permohonan, 2 = syarikat berdaftar. */
    public const PIHAK_KETIGA_PERMOHONAN = 1;

    /** Label aktiviti hantar_permohonan (rekod urusan). */
    public const AKTIVITI = [
        'PERMOHONAN BARU'    => 'Hantar permohonan',
        'PEMBAHARUAN'        => 'Hantar pembaharuan',
        'HANTAR SEMULA'      => 'Hantar semula permohonan',
        'SAH TERIMA DOKUMEN' => 'Terima permohonan (kaunter)',
        'LENGKAP'            => 'Semak permohonan: Lengkap',
        'TIDAK LENGKAP'      => 'Semak permohonan: Tidak Lengkap',
        'LULUS'              => 'Lulus permohonan',
        'TOLAK'              => 'Tolak: dipulangkan kepada pemohon',
        'BAYARAN'            => 'Bayaran yuran',
    ];

    private function asas(string $tab, string $carian = '', int $kategori = 0): BaseBuilder
    {
        $status = self::TAB[$tab][2];
        $b      = $this->db->table('maklumat_latar_belakang m')->whereIn('m.status', (array) $status);

        if ($tab === 'tindakan' || $tab === 'disemak') {
            // Seperti sistem lama: kedua-dua jadual mesti pada status yang sama
            $b->join('master_pembekal p', 'p.vid = m.vid')->where('p.status = m.status', null, false);
        } else {
            $b->where('m.NoSijil IS NOT NULL', null, false)->where('m.NoSijil <>', '');
        }

        if ($carian !== '') {
            $b->groupStart()
                ->like('m.NamaSyarikat', $carian)->orLike('m.NoROC', $carian)->orLike('m.NoROCBaru', $carian)
                ->orLike('m.NoSijil', $carian)->orLike('m.NoRujukan', $carian)
                ->groupEnd();
        }
        if ($kategori > 0) {
            $b->where('m.Kategori', $kategori);
        }

        return $b;
    }

    /** @return array<string,int> */
    public function statistik(): array
    {
        $hasil = [];
        foreach (array_keys(self::TAB) as $tab) {
            $hasil[$tab] = $this->asas($tab)->countAllResults();
        }

        return $hasil;
    }

    /** Bilangan menunggu tindakan penyemak (lencana menu); 0 jika gagal. */
    public function bilMenunggu(): int
    {
        try {
            return $this->asas('tindakan')->countAllResults();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** Subkueri rekod hantar_permohonan terkini bagi m.vid & jenis tertentu. */
    private function sqlRekod(string $lajur, array $jenis): string
    {
        return '(SELECT h.' . $lajur . ' FROM hantar_permohonan h WHERE h.vid = CAST(m.vid AS CHAR) AND h.jenis IN ('
            . implode(', ', array_map(fn (string $j) => $this->db->escape($j), $jenis)) . ') ORDER BY h.id DESC LIMIT 1)';
    }

    /** @return array{0: list<array>, 1: int} */
    public function senarai(string $tab, string $carian, int $kategori, int $halaman, int $perHalaman): array
    {
        $jumlah = $this->asas($tab, $carian, $kategori)->countAllResults();

        $b = $this->asas($tab, $carian, $kategori)
            ->select('m.vid, m.NamaSyarikat, m.NoROC, m.NoROCBaru, m.NoSijil, m.NoRujukan, m.Kategori, m.Hantar, m.TarikhKemaskini, m.status, k.Kategori AS nama_kategori')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left');

        if ($tab === 'tindakan') {
            // Diterima kaunter, atau dihantar semula oleh pemohon selepas dipulangkan (yang terkini)
            $b->select($this->sqlRekod('tarikhmasa', ['SAH TERIMA DOKUMEN', 'PERMOHONAN BARU']) . ' AS tarikh_rekod', false)
                ->orderBy('tarikh_rekod IS NULL', 'ASC', false)->orderBy('tarikh_rekod', 'ASC', false);   // paling lama menunggu dahulu
        } elseif ($tab === 'disemak') {
            $b->select($this->sqlRekod('tarikhmasa', ['LENGKAP']) . ' AS tarikh_rekod, ' . $this->sqlRekod('nama_penuh', ['LENGKAP']) . ' AS nama_pegawai_rekod', false)
                ->orderBy('tarikh_rekod', 'DESC', false);
        } else {
            $b->orderBy('m.TarikhKemaskini', 'DESC');
        }

        $baris = $b->orderBy('m.vid', 'DESC')->limit($perHalaman, ($halaman - 1) * $perHalaman)->get()->getResultArray();

        return [$baris, $jumlah];
    }

    /** Permohonan berserta label rujukan, status master & akaun pemohon. */
    public function cari(int $vid): ?array
    {
        $r = $this->db->table('maklumat_latar_belakang m')
            ->select("m.*, p.status AS status_master, k.Kategori AS nama_kategori, o.JenisOrganisasi AS nama_organisasi, jp.JenisNoPendaftaran AS nama_jenis_pendaftaran,
                      n.Negeri AS nama_negeri, n1.Negeri AS nama_negeri1, COALESCE(d.Daerah, m.Bandar) AS nama_bandar, COALESCE(d1.Daerah, m.Bandar1) AS nama_bandar1,
                      u.first_name AS nama_pemohon, u.email_address AS emel_pemohon", false)
            ->join('master_pembekal p', 'p.vid = m.vid', 'left')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->join('drop_jenisorganisasi o', 'o.djoid = m.JenisOrganisasi', 'left')
            ->join('drop_jenisnopendaftaran jp', 'jp.dnpid = m.JenisNoPendaftaran', 'left')
            ->join('drop_negeri n', 'n.Kod_Negeri = m.Negeri', 'left')
            ->join('drop_negeri n1', 'n1.Kod_Negeri = m.Negeri1', 'left')
            ->join('drop_daerah_umum d', "m.Bandar REGEXP '^[0-9]+$' AND d.did = m.Bandar", 'left', false)
            ->join('drop_daerah_umum d1', "m.Bandar1 REGEXP '^[0-9]+$' AND d1.did = m.Bandar1", 'left', false)
            ->join('users u', 'u.id = m.loid', 'left')
            ->where('m.vid', $vid)
            ->get()->getRowArray();

        return $r ?: null;
    }

    /** Rekod CIDB berserta label gred / kategori / pengkhususan. @return list<array> */
    public function cidb(int $vrid): array
    {
        return $this->db->table('kategori_dan_pengkhususan_cidb c')
            ->select("c.*, COALESCE(NULLIF(c.Gred_text, ''), g.gred) AS gred_label,
                      COALESCE(NULLIF(c.Kategori_text, ''), CONCAT(dk.kategori, '-', dk.keterangan)) AS kategori_label,
                      COALESCE(NULLIF(c.Pengkhususan_text, ''), CONCAT(dp.pengkhususan, '-', dp.deskripsi)) AS pengkhususan_label", false)
            ->join('drop_cidb_gred g', 'g.dgid = c.Gred', 'left')
            ->join('drop_cidb_kategori dk', 'dk.dkpid = c.Kategori', 'left')
            ->join('drop_cidb_pengkhususan dp', 'dp.dpid = c.Pengkhususan', 'left')
            ->where('c.vrid', (string) $vrid)
            ->orderBy('c.Gred')->orderBy('c.vrkid')
            ->get()->getResultArray();
    }

    // ------------------------------------------------------------------
    // Semakan pihak ketiga
    // ------------------------------------------------------------------

    /** @return list<array> */
    public function pihakKetiga(int $vid): array
    {
        return $this->db->table('semakan_pihakketiga s')
            ->select('s.*, u.first_name AS nama_penyemak')
            ->join('users u', 'u.id = s.DisemakOleh', 'left')
            ->where('s.vid', (string) $vid)
            ->where('s.Jenis', self::PIHAK_KETIGA_PERMOHONAN)
            ->orderBy('s.sid', 'DESC')
            ->get()->getResultArray();
    }

    public function tambahPihakKetiga(int $vid, string $noRujukan, int $pegawaiId, string $jenis, string $ulasan): void
    {
        $this->db->table('semakan_pihakketiga')->insert([
            'vid'          => (string) $vid,
            'NoRujukan'    => $noRujukan,
            'DisemakOleh'  => (string) $pegawaiId,
            'TarikhSemak'  => date('Y-m-d H:i:s'),
            'Jenis'        => self::PIHAK_KETIGA_PERMOHONAN,
            'JenisSemakan' => $jenis,
            'Ulasan'       => $ulasan,
        ]);
    }

    public function padamPihakKetiga(int $sid, int $vid): bool
    {
        $this->db->table('semakan_pihakketiga')
            ->where('sid', $sid)->where('vid', (string) $vid)->where('Jenis', self::PIHAK_KETIGA_PERMOHONAN)
            ->delete();

        return $this->db->affectedRows() === 1;
    }

    // ------------------------------------------------------------------
    // Senarai semak, keputusan & rekod urusan
    // ------------------------------------------------------------------

    /** @param array<string,int> $semakan medan => 1/0 */
    public function simpanSemakan(int $vid, array $semakan): void
    {
        $data = [];
        foreach ($semakan as $medan => $nilai) {
            $data[$medan . '_Penyemak'] = (int) $nilai;
        }
        $this->db->table('maklumat_semak')->where('vid', (string) $vid)->update($data);
    }

    /** Medan senarai semak yang belum ditanda penyemak. @return list<string> */
    public static function semakanBelumLengkap(array $semak): array
    {
        return array_values(array_filter(
            KaunterModel::medanSemak(),
            static fn (string $m) => ! in_array((string) ($semak[$m . '_Penyemak'] ?? ''), ['0', '1'], true),
        ));
    }

    /** Keputusan penyemak terkini (hantar_permohonan), atau null. */
    public function keputusanTerkini(int $vid): ?array
    {
        return $this->db->table('hantar_permohonan')
            ->where('vid', (string) $vid)->where('status', self::STATUS_DISEMAK)->whereIn('jenis', self::KEPUTUSAN)
            ->orderBy('id', 'DESC')->get(1)->getRowArray() ?: null;
    }

    /** Keputusan pelulus terkini (LULUS / TOLAK), atau null. */
    public function keputusanPelulus(int $vid): ?array
    {
        return $this->db->table('hantar_permohonan')
            ->where('vid', (string) $vid)->whereIn('jenis', ['LULUS', 'TOLAK'])
            ->orderBy('id', 'DESC')->get(1)->getRowArray() ?: null;
    }

    /**
     * Semua rekod hantar_permohonan mengikut masa. Rekod pegawai (role diisi) menyimpan ID jawatan
     * dan bahagian, jadi labelnya diambil daripada jadual rujukan; jawatan pemohon ialah teks.
     *
     * @return list<array>
     */
    public function rekodUrusan(int $vid): array
    {
        return $this->db->table('hantar_permohonan h')
            ->select('h.id, h.jenis, h.nama_penuh, h.jawatan, h.role, h.ulasan, h.tarikhmasa, j.Label AS nama_jawatan, b.Label AS nama_bahagian, r.name AS nama_peranan')
            ->join('jawatan j', 'j.JenisPegawaiID = h.jawatan AND h.role IS NOT NULL', 'left')
            ->join('bahagian b', 'b.BahagianID = h.bahagian AND h.role IS NOT NULL', 'left')
            ->join('roles r', 'r.id = h.role', 'left')
            ->where('h.vid', (string) $vid)
            ->orderBy('h.tarikhmasa')->orderBy('h.id')
            ->get()->getResultArray();
    }

    /**
     * Pembaharuan yang telah dibayar (Bayaran_model::bil_pembaharuan_dibayar & Permohonan_model::
     * adalah_pembaharuan_dibayar sistem lama): bil pembaharuan (Jenis 2) berstatus "00" selepas tarikh
     * tamat semasa, dan pembaharuan dihantar selepas bil itu.
     */
    public function pembaharuanDibayar(int $vid): bool
    {
        $tamat = (string) ($this->db->table('master_pembekal')->select('TarikhTamat')->where('vid', (string) $vid)->get(1)->getRow()->TarikhTamat ?? '');

        $b = $this->db->table('bilyuran')->select('TarikhMasa')->where('vid', $vid)->where('Jenis', 2)->where('status', '00');
        if ($tamat > '1000-01-01') {
            $b->where('TarikhMasa >=', $tamat);
        }
        $bil = $b->orderBy('bid', 'DESC')->get(1)->getRowArray();
        if ($bil === null) {
            return false;
        }

        return $this->db->table('hantar_permohonan')
            ->where('vid', (string) $vid)->where('jenis', 'PEMBAHARUAN')->where('tarikhmasa >=', $bil['TarikhMasa'])
            ->countAllResults() > 0;
    }

    /**
     * Simpan keputusan penyemak.
     *
     * @param array{loid:int, nama_penuh:string, jawatan:string, bahagian:string, role:int} $pegawai
     *
     * @param int $semasa status permohonan yang dipaparkan kepada penyemak (2 / 9)
     *
     * @return int|false status baharu, atau false jika permohonan tidak lagi berstatus $semasa
     */
    public function simpanKeputusan(int $vid, int $semasa, string $keputusan, string $ulasan, array $pegawai): int|false
    {
        if (! in_array($semasa, self::STATUS_MENUNGGU, true)) {
            return false;
        }
        $pembaharuan = $semasa === StatusPermohonan::BAHARU_DITERIMA;
        $lengkap     = $keputusan === 'LENGKAP';
        $bayaran     = new BayaranModel($this->db);
        $status      = match (true) {
            $pembaharuan && $lengkap => $bayaran->dataPembaharuanLulus($vid),
            $pembaharuan             => ['status' => StatusPermohonan::BAHARU_DIPULANG, 'StatusSyarikat' => 0, 'Lock' => '0'],
            $lengkap                 => ['status' => self::STATUS_DISEMAK, 'StatusSyarikat' => 0, 'Lock' => '1'],
            default                  => ['status' => self::STATUS_KEMASKINI_SEMULA, 'StatusSyarikat' => 0, 'Lock' => '0'],
        };

        $this->db->table('maklumat_latar_belakang')->where('vid', $vid)->where('status', $semasa)->update($status);
        if ($this->db->affectedRows() !== 1) {
            return false;
        }

        $this->db->table('master_pembekal')->where('vid', (string) $vid)->update($status);
        if ($pembaharuan && $lengkap) {
            $bayaran->tetapkanTempohBil($vid, $status['TarikhMula'], $status['TarikhTamat']);
        }
        $this->db->table('hantar_permohonan')->insert([
            'vid'        => (string) $vid,
            'loid'       => (string) $pegawai['loid'],
            'nama_penuh' => mb_strtoupper($pegawai['nama_penuh']),
            'jawatan'    => $pegawai['jawatan'],
            'bahagian'   => $pegawai['bahagian'],
            'jenis'      => $keputusan,
            'role'       => $pegawai['role'],
            'ulasan'     => $ulasan,
            'status'     => self::STATUS_DISEMAK,
            'tarikhmasa' => date('Y-m-d H:i:s'),
        ]);

        return $status['status'];
    }
}
