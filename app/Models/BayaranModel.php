<?php

namespace App\Models;

use App\Libraries\StatusPermohonan;
use CodeIgniter\Model;
use RuntimeException;

/**
 * Bayaran yuran pendaftaran baharu & pembaharuan (jadual `bilyuran`, dikongsi dengan sistem lama) dan
 * pengaktifan pendaftaran selepas bayaran: status 5 Telah Diluluskan -> 6 Aktif.
 *
 * Pembaharuan (Jenis 2) dibayar SEBELUM kemas kini & hantar: tamat tempoh -> 7 Kemaskini (Pembaharuan).
 * Syarikat lama yang tamat tempoh mungkin masih berstatus 5 / 6 tetapi sudah mempunyai No. Sijil.
 *
 * Jadual MyISAM (tiada transaksi): pengesahan & penjanaan No. Sijil dilindungi GET_LOCK
 * (kunci yang sama dengan sistem lama), dan boleh diulang dengan selamat jika terputus.
 */
class BayaranModel extends Model
{
    protected $table         = 'bilyuran';
    protected $primaryKey    = 'bid';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [];

    public const JENIS_BAHARU    = 1;
    public const JENIS_PEMBAHARUAN = 2;
    public const STATUS_BERJAYA  = '00';
    public const STATUS_GAGAL    = '99';
    public const TEMPOH_TAHUN    = 3;

    /** hantar_permohonan.jenis bagi bayaran yuran. */
    public const JENIS_REKOD = 'BAYARAN';

    private const KUNCI = 'paip_jana_no_sijil';

    /** Permohonan telah diluluskan dan menunggu bayaran yuran pendaftaran? */
    public static function perluBayar(array $r): bool
    {
        return (int) ($r['status'] ?? 0) === PelulusModel::STATUS_DILULUSKAN
            && (int) ($r['StatusSyarikat'] ?? 0) === 0
            && trim((string) ($r['NoSijil'] ?? '')) === '';
    }

    /**
     * Pendaftaran telah tamat tempoh dan perlu bayaran pembaharuan? Status 99, atau rekod lama (5 / 6)
     * yang ada No. Sijil dan tarikh tamatnya telah lepas. StatusSyarikat negatif (kod khas sistem lama) tidak terlibat.
     */
    public static function perluBaharui(array $r): bool
    {
        if ((int) ($r['StatusSyarikat'] ?? 0) < 0) {
            return false;
        }
        $status = (int) ($r['status'] ?? 0);
        $tamat  = substr((string) ($r['TarikhTamat'] ?? ''), 0, 10);

        return $status === StatusPermohonan::TAMAT_TEMPOH
            || (in_array($status, [StatusPermohonan::DILULUSKAN, StatusPermohonan::AKTIF], true)
                && trim((string) ($r['NoSijil'] ?? '')) !== ''
                && $tamat > '1000-01-01' && $tamat < date('Y-m-d'));
    }

    /** Jenis bil yang perlu dibayar bagi permohonan ini, atau null. */
    public static function jenisPerluBayar(array $r): ?int
    {
        return match (true) {
            self::perluBayar($r)   => self::JENIS_BAHARU,
            self::perluBaharui($r) => self::JENIS_PEMBAHARUAN,
            default                => null,
        };
    }

    /** Bil milik pengguna, atau null. */
    public function bil(int $bid, int $loid): ?array
    {
        return $this->db->table('bilyuran')->where('bid', $bid)->where('loid', $loid)->get()->getRowArray() ?: null;
    }

    /** Bil pendaftaran yang telah dibayar bagi permohonan ini, atau null. */
    public function bilDibayar(int $vid): ?array
    {
        return $this->db->table('bilyuran')
            ->where('vid', $vid)->where('Jenis', self::JENIS_BAHARU)->where('status', self::STATUS_BERJAYA)
            ->orderBy('bid', 'DESC')->get(1)->getRowArray() ?: null;
    }

    /**
     * Bil pembaharuan yang telah dibayar bagi tempoh tamat semasa (peraturan sistem lama: dibayar
     * pada / selepas TarikhTamat), atau null. Bil pembaharuan terdahulu tidak dikira.
     */
    public function bilPembaharuanDibayar(array $lb): ?array
    {
        $tamat = substr((string) ($lb['TarikhTamat'] ?? ''), 0, 10);
        if ($tamat <= '1000-01-01') {
            return null;
        }

        return $this->db->table('bilyuran')
            ->where('vid', (int) $lb['vid'])->where('Jenis', self::JENIS_PEMBAHARUAN)->where('status', self::STATUS_BERJAYA)
            ->where('TarikhMasa >=', $tamat)
            ->orderBy('bid', 'DESC')->get(1)->getRowArray() ?: null;
    }

    /**
     * Bil berresit terkini bagi setiap permohonan milik pengguna.
     *
     * @param list<int|string> $vids
     *
     * @return array<int,int> vid => bid
     */
    public function resitTerkini(array $vids, int $loid): array
    {
        if ($vids === []) {
            return [];
        }
        $rows = $this->db->table('bilyuran')->select('vid, bid')
            ->whereIn('vid', array_map('intval', $vids))->where('loid', $loid)
            ->where('status', self::STATUS_BERJAYA)->where('NoResit <>', '')
            ->orderBy('bid', 'ASC')->get()->getResultArray();

        return array_map('intval', array_column($rows, 'bid', 'vid'));
    }

    /**
     * Sejarah pembayaran pengguna: bil yang berjaya atau gagal, terbaharu dahulu. Bil yang belum
     * dibayar tidak disertakan. Bil gagal yang dibayar semula ialah baris yang sama.
     *
     * @return list<array>
     */
    public function sejarah(int $loid): array
    {
        return $this->db->table('bilyuran')
            ->select('bid, vid, NamaSyarikat, NoRujukan, Jenis, Caj, status, NoResit, COALESCE(TarikhMasa, Tarikh) AS masa', false)
            ->where('loid', $loid)->whereIn('status', [self::STATUS_BERJAYA, self::STATUS_GAGAL])
            ->orderBy('masa', 'DESC')->orderBy('bid', 'DESC')
            ->get()->getResultArray();
    }

    /** Cipta bil yuran pendaftaran / pembaharuan, atau guna semula bil yang belum dibayar. @return int bid */
    public function sediakanBil(array $lb, float $caj, int $jenis = self::JENIS_BAHARU): int
    {
        $data = [
            'loid'         => (int) $lb['loid'],
            'vid'          => (int) $lb['vid'],
            'NoRujukan'    => $lb['NoRujukan'],
            'NamaSyarikat' => $lb['NamaSyarikat'],
            'NoROC'        => $lb['NoROC'],
            'Email'        => $lb['Email'],
            'Nama'         => $lb['NamaPegawai'],
            'Jenis'        => $jenis,
            'Tahun'        => date('Y'),
            'Tempoh'       => (string) self::TEMPOH_TAHUN,
            'Caj'          => $caj,
            'status'       => null,
        ];

        $lama = $this->db->table('bilyuran')->select('bid')
            ->where('vid', (int) $lb['vid'])->where('Jenis', $jenis)
            ->groupStart()->where('status', null)->orWhere('status <>', self::STATUS_BERJAYA)->groupEnd()
            ->orderBy('bid', 'DESC')->get(1)->getRowArray();
        if ($lama !== null) {
            $this->belumDibayar((int) $lama['bid'])->update($data);

            return (int) $lama['bid'];
        }

        $this->db->table('bilyuran')->insert($data);

        return (int) $this->db->insertID();
    }

    public function tandaGagal(int $bid): void
    {
        $this->belumDibayar($bid)->update(['status' => self::STATUS_GAGAL, 'Tarikh' => date('Y-m-d H:i:s')]);
    }

    /**
     * Sahkan bayaran berjaya dan aktifkan pendaftaran. Hanya panggil selepas bayaran disahkan
     * oleh gerbang pembayaran — jangan sekali-kali berdasarkan parameter URL daripada pelayar.
     *
     * @return string No. Sijil
     */
    public function sahkanBayaran(int $bid, int $vid, string $noResit): string
    {
        return $this->denganKunci(function () use ($bid, $vid, $noResit): string {
            $masa = time();
            $this->tandaBerjaya($bid, $vid, $noResit, $masa, date('Y-m-d', $masa), self::tarikhTamat($masa));

            return $this->aktifkanDanRekod($vid);
        });
    }

    /**
     * Sahkan bayaran pembaharuan dan buka permohonan untuk dikemas kini (status 7).
     * Syarat panggilan sama seperti sahkanBayaran(). Tempoh sah belum diketahui sehingga
     * pembaharuan diluluskan, jadi Mula / Tamat bil dibiarkan kosong.
     */
    public function sahkanPembaharuan(int $bid, int $vid, string $noResit): void
    {
        $this->denganKunci(function () use ($bid, $vid, $noResit): string {
            $this->tandaBerjaya($bid, $vid, $noResit, time(), null, null);

            return $this->bukaPembaharuan($bid, $vid);
        });
    }

    /** Buka pembaharuan yang bilnya telah dibayar tetapi prosesnya terputus. */
    public function bukaPembaharuanSemula(int $bid, int $vid): void
    {
        $this->denganKunci(fn (): string => $this->bukaPembaharuan($bid, $vid));
    }

    /**
     * Status 7, StatusSyarikat 0, Lock 0 dan senarai semak dikosongkan (jawapan pemohon serta tanda
     * Kaunter & Penyemak bagi kitaran lalu). Dipanggil dalam kunci sahaja; maklumat_latar_belakang
     * dikemas kini terakhir supaya boleh diulang jika terputus.
     */
    private function bukaPembaharuan(int $bid, int $vid): string
    {
        $bil = $this->db->table('bilyuran')->where('bid', $bid)->where('vid', $vid)
            ->where('Jenis', self::JENIS_PEMBAHARUAN)->where('status', self::STATUS_BERJAYA)->get()->getRowArray();
        if ($bil === null) {
            throw new RuntimeException("Tiada bayaran pembaharuan disahkan bagi vid {$vid}.");
        }
        $lb = $this->db->table('maklumat_latar_belakang')->select('status, StatusSyarikat, NoSijil, TarikhTamat')->where('vid', $vid)->get()->getRowArray();
        if ($lb === null || ((int) $lb['status'] !== StatusPermohonan::BAHARU_KEMASKINI && ! self::perluBaharui($lb))) {
            throw new RuntimeException("Permohonan vid {$vid} tidak menunggu bayaran pembaharuan.");
        }

        if ((int) $lb['status'] !== StatusPermohonan::BAHARU_KEMASKINI) {
            $tanda = array_diff($this->db->getFieldNames('maklumat_semak'), ['vsid', 'vid']);
            $this->db->table('maklumat_semak')->where('vid', (string) $vid)->update(array_fill_keys($tanda, null));

            $data = ['status' => StatusPermohonan::BAHARU_KEMASKINI, 'StatusSyarikat' => 0, 'Lock' => '0'];
            $this->db->table('master_pembekal')->where('vid', (string) $vid)->update($data);
            $this->db->table('maklumat_latar_belakang')->where('vid', $vid)->update($data);
        }
        $this->rekodBayaran($bil, StatusPermohonan::BAHARU_KEMASKINI);

        return '';
    }

    private function tandaBerjaya(int $bid, int $vid, string $noResit, int $masa, ?string $mula, ?string $tamat): void
    {
        $this->belumDibayar($bid)->where('vid', $vid)->update([
            'status'      => self::STATUS_BERJAYA,
            'Tarikh'      => date('Y-m-d H:i:s', $masa),
            'TarikhMasa'  => date('Y-m-d H:i:s', $masa),
            'fpxTime'     => date('YmdHis', $masa),
            'NoResit'     => $noResit,
            'TransaksiID' => $noResit,
            'Tahun'       => date('Y', $masa),
            'Mula'        => $mula,
            'Tamat'       => $tamat,
        ]);
    }

    /** Aktifkan permohonan yang bilnya telah dibayar tetapi pengaktifan terputus. */
    public function aktifkanSemula(int $vid): string
    {
        return $this->denganKunci(fn (): string => $this->aktifkanDanRekod($vid));
    }

    private function aktifkanDanRekod(int $vid): string
    {
        $noSijil = $this->aktifkan($vid);
        $this->rekodBayaran($this->bilDibayar($vid), PelulusModel::STATUS_AKTIF);

        return $noSijil;
    }

    /**
     * Data pengaktifan semula bagi pembaharuan yang diluluskan penyemak: aktif, dan sah 3 tahun
     * dari hari ini. No. Sijil kekal; nombor baharu dijana hanya jika syarikat belum mempunyainya.
     *
     * @return array<string, int|string>
     */
    public function dataPembaharuanLulus(int $vid): array
    {
        $tamat = self::tarikhTamat(time());
        $data  = [
            'status'             => StatusPermohonan::AKTIF,
            'StatusSyarikat'     => 1,
            'Lock'               => '1',
            'TarikhMula'         => date('Y-m-d'),
            'TarikhTamat'        => $tamat,
            'TarikhLuputSahlaku' => $tamat,
        ];
        $lb = $this->db->table('maklumat_latar_belakang')->select('Kategori, NoSijil')->where('vid', $vid)->get()->getRowArray();
        if ($lb !== null && trim((string) $lb['NoSijil']) === '') {
            $data['NoSijil'] = $this->denganKunci(fn (): string => $this->janaNoSijil((int) $lb['Kategori']));
        }

        return $data;
    }

    /** Isi tempoh sah pada bil pembaharuan terkini yang telah dibayar (dipaparkan pada resit). */
    public function tetapkanTempohBil(int $vid, string $mula, string $tamat): void
    {
        $bil = $this->db->table('bilyuran')->select('bid')
            ->where('vid', $vid)->where('Jenis', self::JENIS_PEMBAHARUAN)->where('status', self::STATUS_BERJAYA)
            ->orderBy('bid', 'DESC')->get(1)->getRowArray();
        if ($bil !== null) {
            $this->db->table('bilyuran')->where('bid', $bil['bid'])->update(['Mula' => $mula, 'Tamat' => $tamat]);
        }
    }

    /** Rekod bayaran dalam hantar_permohonan (rekod urusan), sekali bagi setiap bil. */
    private function rekodBayaran(array $bil, int $status): void
    {
        $vid     = (int) $bil['vid'];
        $jawatan = $this->db->table('maklumat_latar_belakang')->select('Jawatan')->where('vid', $vid)->get()->getRowArray()['Jawatan'] ?? '';
        $ulasan  = 'No. resit ' . ($bil['NoResit'] ?: '-') . ' (bil ' . $bil['bid'] . '), RM ' . number_format((float) $bil['Caj'], 2);

        $ada = $this->db->table('hantar_permohonan')
            ->where('vid', (string) $vid)->where('jenis', self::JENIS_REKOD)->where('ulasan', $ulasan)->countAllResults() > 0;
        if ($ada) {
            return;
        }
        $this->db->table('hantar_permohonan')->insert([
            'vid'        => (string) $vid,
            'loid'       => null, // tindakan pemohon (loid diisi bagi pegawai sahaja)
            'nama_penuh' => (string) $bil['Nama'],
            'jawatan'    => (string) $jawatan,
            'jenis'      => self::JENIS_REKOD,
            'ulasan'     => $ulasan,
            'status'     => $status,
            'tarikhmasa' => $bil['TarikhMasa'] ?: date('Y-m-d H:i:s'),
        ]);
    }

    /** Dipanggil dalam kunci sahaja. */
    private function aktifkan(int $vid): string
    {
        if ($this->bilDibayar($vid) === null) {
            throw new RuntimeException("Tiada bayaran disahkan bagi vid {$vid}.");
        }
        $lb = $this->db->table('maklumat_latar_belakang')->select('Kategori, NoSijil, status, StatusSyarikat')->where('vid', $vid)->get()->getRowArray();
        if ($lb !== null && (int) $lb['status'] === PelulusModel::STATUS_AKTIF && trim((string) $lb['NoSijil']) !== '') {
            return (string) $lb['NoSijil']; // telah diaktifkan
        }
        if ($lb === null || ! self::perluBayar($lb)) {
            throw new RuntimeException("Permohonan vid {$vid} tidak menunggu bayaran.");
        }

        // Jika terputus selepas master dikemas kini, guna semula No. Sijil yang telah diberikan
        $master  = $this->db->table('master_pembekal')->select('NoSijil')->where('vid', (string) $vid)->get()->getRowArray();
        if ($master === null) {
            throw new RuntimeException("Rekod master_pembekal bagi vid {$vid} tiada.");
        }
        $noSijil = trim((string) $master['NoSijil']) ?: $this->janaNoSijil((int) $lb['Kategori']);
        $hariIni = date('Y-m-d');
        $tamat   = self::tarikhTamat(time());
        $data    = [
            'NoSijil'            => $noSijil,
            'status'             => PelulusModel::STATUS_AKTIF,
            'StatusSyarikat'     => 1,
            'Lock'               => '1',
            'TarikhDidaftarkan'  => $hariIni,
            'TarikhMula'         => $hariIni,
            'TarikhTamat'        => $tamat,
            'TarikhLuputSahlaku' => $tamat,
        ];
        $this->db->table('master_pembekal')->where('vid', (string) $vid)->update($data);
        $this->db->table('maklumat_latar_belakang')->where('vid', $vid)->update($data);

        return $noSijil;
    }

    /**
     * No. Sijil seterusnya: TAHUN-NOMBOR-KOD (cth. 2026-0285-E).
     * NOMBOR = sijil_running.no (nombor terakhir digunakan bagi tahun semasa) + 1, 4 digit;
     * KOD    = drop_kategori.Kod. Tahun baharu bermula semula dari 0001.
     */
    private function janaNoSijil(int $kategori): string
    {
        $kod = trim((string) ($this->db->table('drop_kategori')->select('Kod')->where('dkid', $kategori)->get()->getRowArray()['Kod'] ?? ''));
        if ($kod === '') {
            throw new RuntimeException("Kod kategori {$kategori} tiada dalam drop_kategori.");
        }

        $tahun  = date('Y');
        $larian = $this->db->table('sijil_running')->where('year', $tahun)->orderBy('srid', 'DESC')->get(1)->getRowArray();
        $no     = (int) ($larian['no'] ?? 0);
        do {
            $no++; // langkau nombor yang telah digunakan jika sijil_running ketinggalan
        } while ($this->noDigunakan($tahun, $no));

        $larian !== null
            ? $this->db->table('sijil_running')->where('srid', $larian['srid'])->update(['no' => (string) $no])
            : $this->db->table('sijil_running')->insert(['year' => $tahun, 'no' => (string) $no]);

        return sprintf('%s-%04d-%s', $tahun, $no, $kod);
    }

    /** Nombor telah ada pada mana-mana sijil tahun ini (format 0284 atau 284)? */
    private function noDigunakan(string $tahun, int $no): bool
    {
        return $this->db->table('master_pembekal')
            ->groupStart()
            ->like('NoSijil', sprintf('%s-%04d-', $tahun, $no), 'after')
            ->orLike('NoSijil', $tahun . '-' . $no . '-', 'after')
            ->groupEnd()
            ->countAllResults() > 0;
    }

    private static function tarikhTamat(int $masa): string
    {
        return date('Y-m-d', strtotime('+' . self::TEMPOH_TAHUN . ' years', $masa));
    }

    private function belumDibayar(int $bid): \CodeIgniter\Database\BaseBuilder
    {
        return $this->db->table('bilyuran')->where('bid', $bid)
            ->groupStart()->where('status', null)->orWhere('status <>', self::STATUS_BERJAYA)->groupEnd();
    }

    private function denganKunci(callable $kerja): string
    {
        $mysql = $this->db->DBDriver === 'MySQLi'; // ujian menggunakan SQLite
        if ($mysql && (int) $this->db->query('SELECT GET_LOCK(?, 10) AS k', [self::KUNCI])->getRow()->k !== 1) {
            throw new RuntimeException('Kunci penjanaan No. Sijil tidak diperoleh.');
        }

        try {
            return $kerja();
        } finally {
            if ($mysql) {
                $this->db->query('SELECT RELEASE_LOCK(?)', [self::KUNCI]);
            }
        }
    }
}
