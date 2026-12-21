<?php

namespace App\Models;

use App\Libraries\StatusPermohonan;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Kaunter: penerimaan dokumen permohonan (menu 2 "Tindakan Kaunter" & menu 3 "Telah Diterima Kaunter"),
 * port Kaunter / Permohonan_manager::sah_terima_dokumen sistem lama.
 *
 * Permohonan: maklumat_latar_belakang dengan StatusSyarikat = 0 (permohonan baharu / pembaharuan):
 *   status 0 = draf (belum dihantar), 1 = sudah dihantar (menunggu kaunter), 2 = telah diterima kaunter.
 *   Pembaharuan: 8 = sudah dihantar, 9 = telah diterima kaunter.
 * Semakan kaunter disimpan dalam maklumat_semak.<Medan>_Kaunter (1 = Ya, 0 = Tidak), dan penerimaan
 * direkod dalam hantar_permohonan (jenis "SAH TERIMA DOKUMEN").
 *
 * Jadual maklumat_* & master_pembekal ialah MyISAM (tiada transaksi): kemas kini status pertama
 * bersyarat (status = 1 / 8) supaya dua pegawai tidak menerima permohonan yang sama serentak.
 */
class KaunterModel extends Model
{
    protected $table         = 'maklumat_latar_belakang';
    protected $primaryKey    = 'vid';
    protected $returnType    = 'array';
    protected $allowedFields = [];

    public const STATUS_DRAF     = 0;
    /** Permohonan baharu & pembaharuan. */
    public const STATUS_DIHANTAR = [StatusPermohonan::DIHANTAR, StatusPermohonan::BAHARU_DIHANTAR];
    public const STATUS_DITERIMA = [StatusPermohonan::DITERIMA, StatusPermohonan::BAHARU_DITERIMA];

    public const JENIS_TERIMA = 'SAH TERIMA DOKUMEN';

    /** tab => [label, keterangan, status (kod atau senarai kod), menu] */
    public const TAB = [
        'tindakan' => ['Tindakan Kaunter', 'Telah dihantar, menunggu penerimaan', self::STATUS_DIHANTAR, 2],
        'diterima' => ['Telah Diterima', 'Dokumen diterima oleh kaunter', self::STATUS_DITERIMA, 3],
        'belum'    => ['Belum Dihantar', 'Permohonan masih draf', self::STATUS_DRAF, 2],
    ];

    public const PER_HALAMAN = [10, 25, 50];

    private function asas(int|array $status, string $carian = '', int $kategori = 0): BaseBuilder
    {
        $b = $this->db->table('maklumat_latar_belakang m')
            ->whereIn('m.status', (array) $status)
            ->where('m.StatusSyarikat', 0);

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
        foreach (self::TAB as $tab => [, , $status]) {
            $hasil[$tab] = $this->asas($status)->countAllResults();
        }

        return $hasil;
    }

    /** Bilangan menunggu tindakan kaunter (lencana menu); 0 jika gagal. */
    public function bilMenunggu(): int
    {
        try {
            return $this->asas(self::STATUS_DIHANTAR)->countAllResults();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** SQL subkueri rekod penerimaan terkini bagi m.vid. */
    private function sqlTerima(string $lajur): string
    {
        return '(SELECT h.' . $lajur . ' FROM hantar_permohonan h WHERE h.vid = CAST(m.vid AS CHAR) AND h.jenis = '
            . $this->db->escape(self::JENIS_TERIMA) . ' ORDER BY h.id DESC LIMIT 1)';
    }

    /** @return array{0: list<array>, 1: int} */
    public function senarai(string $tab, string $carian, int $kategori, int $halaman, int $perHalaman): array
    {
        $status = self::TAB[$tab][2];
        $jumlah = $this->asas($status, $carian, $kategori)->countAllResults();

        $b = $this->asas($status, $carian, $kategori)
            ->select('m.vid, m.NamaSyarikat, m.NoROC, m.NoROCBaru, m.NoSijil, m.NoRujukan, m.Kategori, m.TarikhPendaftaran, m.Hantar, m.status,
                      m.NamaPegawai, m.NoTelBimbit, m.Email, k.Kategori AS nama_kategori')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left');

        if ($status === self::STATUS_DITERIMA) {
            $b->select($this->sqlTerima('tarikhmasa') . ' AS tarikh_terima, ' . $this->sqlTerima('nama_penuh') . ' AS nama_penerima', false)
                ->orderBy('tarikh_terima', 'DESC', false);
        } elseif ($status === self::STATUS_DIHANTAR) {
            $b->orderBy('m.Hantar', 'ASC');   // paling lama menunggu dahulu
        } else {
            $b->orderBy('m.TarikhPendaftaran', 'DESC');
        }

        $baris = $b->orderBy('m.vid', 'DESC')->limit($perHalaman, ($halaman - 1) * $perHalaman)->get()->getResultArray();

        return [$baris, $jumlah];
    }

    /** Permohonan (StatusSyarikat = 0) berserta label rujukan, atau null. */
    public function cari(int $vid): ?array
    {
        $r = $this->db->table('maklumat_latar_belakang m')
            ->select('m.*, k.Kategori AS nama_kategori, o.JenisOrganisasi AS nama_organisasi, n.Negeri AS nama_negeri', false)
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->join('drop_jenisorganisasi o', 'o.djoid = m.JenisOrganisasi', 'left')
            ->join('drop_negeri n', 'n.Kod_Negeri = m.Negeri', 'left')
            ->where('m.vid', $vid)
            ->where('m.StatusSyarikat', 0)
            ->get()->getRowArray();

        return $r ?: null;
    }

    public function semak(int $vid): array
    {
        return $this->db->table('maklumat_semak')->where('vid', (string) $vid)->orderBy('vsid')->get()->getRowArray() ?? [];
    }

    /** Rekod penerimaan kaunter terkini, atau null. */
    public function penerimaan(int $vid): ?array
    {
        return $this->db->table('hantar_permohonan')
            ->where('vid', (string) $vid)->where('jenis', self::JENIS_TERIMA)
            ->orderBy('id', 'DESC')->get(1)->getRowArray() ?: null;
    }

    /** Jawatan & bahagian pegawai (untuk rekod penerimaan). @return array{jawatan: string, bahagian: string} */
    public function butiranPegawai(int $id): array
    {
        $u = $this->db->table('users')->select('JawatanID, BahagianID')->where('id', $id)->get()->getRowArray() ?? [];

        return ['jawatan' => trim((string) ($u['JawatanID'] ?? '')), 'bahagian' => trim((string) ($u['BahagianID'] ?? ''))];
    }

    /** Senarai medan senarai semak dokumen. @return list<string> */
    public static function medanSemak(): array
    {
        $medan = [];
        foreach (PermohonanModel::SEMAK as [, , $senarai]) {
            array_push($medan, ...array_keys($senarai));
        }

        return $medan;
    }

    private function statusSemasa(int $vid): ?int
    {
        $r = $this->db->table('maklumat_latar_belakang')->select('status')->where('vid', $vid)->get()->getRowArray();

        return $r === null ? null : (int) $r['status'];
    }

    /**
     * Sah terima dokumen: status 1 -> 2 (pembaharuan 8 -> 9), simpan semakan kaunter & rekod penerimaan.
     *
     * @param array<string,int> $semakan medan => 1/0 (semua medan senarai semak)
     * @param array{loid:int, nama_penuh:string, jawatan:string, bahagian:string, role:int} $pegawai
     *
     * @return 'success'|'not_found'|'received'|'invalid_status'
     */
    public function sahTerima(int $vid, array $semakan, array $pegawai): string
    {
        $asal   = $this->statusSemasa($vid);
        $status = $asal === StatusPermohonan::BAHARU_DIHANTAR
            ? ['status' => StatusPermohonan::BAHARU_DITERIMA, 'StatusSyarikat' => 0, 'Lock' => '1']
            : ['status' => StatusPermohonan::DITERIMA];

        $berjaya = false;
        if (in_array($asal, self::STATUS_DIHANTAR, true)) {
            $this->db->table('maklumat_latar_belakang')
                ->where('vid', $vid)->where('status', $asal)->where('StatusSyarikat', 0)
                ->update($status);
            $berjaya = $this->db->affectedRows() === 1;
        }
        if (! $berjaya) {
            $semasa = $this->statusSemasa($vid);

            return match (true) {
                $semasa === null                                 => 'not_found',
                in_array($semasa, self::STATUS_DITERIMA, true) => 'received',
                default                                          => 'invalid_status',
            };
        }

        $this->db->table('master_pembekal')->where('vid', (string) $vid)->update($status);

        $data = [];
        foreach ($semakan as $medan => $nilai) {
            $data[$medan . '_Kaunter'] = (int) $nilai;
        }
        $this->db->table('maklumat_semak')->where('vid', (string) $vid)->update($data);

        $this->db->table('hantar_permohonan')->insert([
            'vid'        => (string) $vid,
            'loid'       => (string) $pegawai['loid'],
            'nama_penuh' => mb_strtoupper($pegawai['nama_penuh']),
            'jawatan'    => $pegawai['jawatan'],
            'bahagian'   => $pegawai['bahagian'],
            'jenis'      => self::JENIS_TERIMA,
            'role'       => $pegawai['role'],
            'ulasan'     => '',
            'tarikhmasa' => date('Y-m-d H:i:s'),
        ]);

        return 'success';
    }
}
