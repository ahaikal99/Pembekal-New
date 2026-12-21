<?php

namespace App\Models;

use App\Libraries\StatusPermohonan;
use CodeIgniter\Model;

/**
 * Borang permohonan pemohon (5 bahagian) di atas jadual sistem sedia ada.
 *
 * Pautan jadual (mengikut sistem lama):
 *   maklumat_latar_belakang.vid  (utama) — juga disalin ke master_pembekal
 *   maklumat_perniagaan.vid  -> vbid  -> nama_nama_pemilik_saham / senarai_nama_pengarah /
 *                                        projek_projek_utama / pelanggan_pelanggan_utama
 *   maklumat_pendaftaran.vid -> vrid  -> pendaftaran_kementerian_kewangan / kategori_dan_pengkhususan_cidb /
 *                                        permit_span
 *   maklumat_semak.vid
 *
 * Semua jadual ini MyISAM (tiada transaksi) — setiap operasi ialah satu kenyataan tunggal.
 */
class PermohonanModel extends Model
{
    protected $table         = 'maklumat_latar_belakang';
    protected $primaryKey    = 'vid';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [];

    public const TIADA_TARIKH_TAMAT = '9999-01-01';

    /** jenis => [nama penuh, singkatan, medan fail, medan tarikh tamat, medan bendera] */
    public const DOKUMEN = [
        'ssm'  => ['Suruhanjaya Syarikat Malaysia', 'SSM', 'ssmdokumen', 'SahTempohHinggaSSM', 'SSM'],
        'kkm'  => ['Kementerian Kewangan Malaysia', 'KKM', 'kkmdokumen', 'SahTempohHinggaKKM', 'KKM'],
        'cidb' => ['Lembaga Pembangunan Industri Pembinaan', 'CIDB', 'cidbdokumen', 'SahTempohHinggaCIDB', 'CIDB'],
        'pkk'  => ['Pusat Khidmat Kontraktor', 'PKK', 'pkkdokumen', 'SahTempohHinggaPKK', 'PKK'],
        'spkk' => ['Sijil Perolehan Kerja Kerajaan', 'SPKK', 'spkkdokumen', 'SahTempohHinggaSPKK', 'SPKK'],
        'st'   => ['Suruhanjaya Tenaga', 'ST', 'stdokumen', 'SahTempohHinggaTNB', 'ST'],
        'span' => ['Suruhanjaya Perkhidmatan Air Negara', 'SPAN', 'spandokumen', 'SahTempohHinggaSPAN', 'SPAN'],
    ];

    /** jenis => [jadual, kunci utama] (dipautkan melalui vbid) */
    public const SENARAI = [
        'pemilik-saham' => ['nama_nama_pemilik_saham', 'vbsid'],
        'pengarah'      => ['senarai_nama_pengarah', 'vbpid'],
        'projek'        => ['projek_projek_utama', 'vbpjid'],
        'pelanggan'     => ['pelanggan_pelanggan_utama', 'vbpgid'],
    ];

    /** Senarai semak dokumen sokongan: bahagian => [tajuk, keterangan, [medan => label]] */
    public const SEMAK = [
        'a' => ['A. Dokumen sokongan wajib', 'Untuk semua jenis syarikat', [
            'ProfailSyarikat'     => 'Profail Syarikat (Carta Organisasi, Perkhidmatan yang Ditawarkan, Maklumat Produk & Katalog)',
            'CartaOrganisasi'     => 'Carta Organisasi Syarikat (Anak Syarikat / Syarikat Bersekutu / Alamat Cawangan)',
            'SuratPerlantikan'    => 'Surat Perlantikan daripada Principal / Pengeluar (jika berkenaan)',
            'PerakuanPendaftaran' => 'Perakuan Pendaftaran',
            'PenyataBank'         => 'Penyata Bank Terbaru',
            'PenyataEPF'          => 'Penyata EPF & SOCSO Terbaru',
            'SijilKKM'            => 'Sijil Kementerian Kewangan Malaysia (KKM)',
            'SijilCIDB'           => 'Lembaga Pembangunan Industri Pembinaan (CIDB)',
            'SijilPKK'            => 'Pusat Khidmat Kontraktor (PKK)',
            'SijilSPKK'           => 'Sijil Perolehan Kerja Kerajaan (SPKK)',
            'SijilSSM'            => 'Sijil Suruhanjaya Syarikat Malaysia (SSM)',
            'SijilST'             => 'Lesen Suruhanjaya Tenaga (ST)',
            'SijilSPAN'           => 'Permit Suruhanjaya Perkhidmatan Air Negara (SPAN)',
            'IkrarRasuah'         => 'Ikrar Bebas Rasuah',
        ]],
        'b' => ['B. Syarikat Sendirian Berhad / Awam Berhad', 'Dokumen tambahan bagi Sdn. Bhd. dan Bhd.', [
            'Borang9'          => 'Borang 9 / Borang 13',
            'Borang24'         => 'Borang 24 — Pulangan Syer',
            'Borang32A'        => 'Borang 32A — Pemindahan Syer (jika ada)',
            'Borang49'         => 'Borang 49 — Butiran Terbaru Pengarah, Pengurus dan Setiausaha',
            'BorangAnnual'     => 'Borang Annual Return syarikat dengan modal syer',
            'LaporanTahunan'   => 'Laporan Tahunan Kewangan yang telah diaudit untuk tahun kewangan terakhir',
            'ResolusiPengarah' => 'Resolusi Pengarah bagi Penandatangan Cek Syarikat',
        ]],
        'c' => ['C. Syarikat Perniagaan (Enterprise / Perkongsian)', 'Dokumen tambahan bagi milikan tunggal dan perkongsian', [
            'BorangD'           => 'Borang D (Perakuan Pendaftaran) dan Maklumat Perniagaan & Pemilik Semasa berdaftar di SSM',
            'SijilPendaftaran'  => 'Sijil Pendaftaran di bawah Ordinan Nama-nama Perniagaan bagi negeri Sarawak',
            'BorangB'           => 'Borang B di bawah Ordinan Perlesenan Perdagangan, 1948 bagi negeri Sabah',
            'PenyataPendapatan' => 'Penyata Pendapatan & Lembaran Imbangan untuk tahun kewangan terakhir',
        ]],
    ];

    /** Medan wajib Maklumat Latar Belakang (selain NoROCBaru yang bersyarat). */
    private const WAJIB_LATAR = [
        'JenisNoPendaftaran', 'NoROC', 'NoTIN', 'Kategori', 'JenisOrganisasi', 'TarikhPenubuhan', 'NamaSyarikat', 'Keterangan',
        'AlamatSyarikat', 'Poskod', 'Negeri', 'Bandar', 'AlamatPerniagaan', 'Poskod1', 'Negeri1', 'Bandar1',
        'Email', 'NoTel', 'NamaPegawai', 'Jawatan', 'NoTelBimbit',
    ];

    /** Jenis organisasi (drop_jenisorganisasi) yang wajib mempunyai pengarah: Sdn Berhad, Berhad. */
    public const ORG_BERPENGARAH = ['1', '2'];

    private const WAJIB_PERNIAGAAN = [
        'DaganganTahunanSyarikat', 'ModalBerbayar', 'BankUtama', 'cawanganBank', 'NoAkaun',
        'KemudahanKredit', 'TarafBumiputra', 'PeratusanMilikBumiputra',
    ];

    // ------------------------------------------------------------------
    // Rekod utama
    // ------------------------------------------------------------------

    /** Maklumat latar belakang milik pengguna (null jika bukan miliknya). */
    public function milik(int $vid, int $loid): ?array
    {
        $r = $this->db->table('maklumat_latar_belakang m')
            ->select('m.*, k.Kategori AS nama_kategori, k.Kod AS kod_kategori, s.status AS nama_status')
            ->join('drop_kategori k', 'k.dkid = m.Kategori', 'left')
            ->join('drop_statuspengesahan s', 's.dspid = m.status', 'left')
            ->where('m.vid', $vid)
            ->where('m.loid', $loid)
            ->get()
            ->getRowArray();

        return $r ?: null;
    }

    /** Borang boleh diubah selagi permohonan belum dihantar (Lock = 1). */
    public static function bolehUbah(array $lb): bool
    {
        return trim((string) ($lb['Lock'] ?? '')) !== '1';
    }

    /** Nilai lalai baris maklumat_pendaftaran baharu (mengikut sistem lama). */
    public static function lalaiPendaftaran(int $vid): array
    {
        return [
            'vid'                => (string) $vid,
            'KDN'                => '', 'JBE' => '', 'BOA' => '', 'CIDB' => '', 'LJTM' => '', 'PIAM' => '',
            'BEM'                => '', 'ST' => '', 'PKK' => '', 'KKM' => '', 'Lain' => '', 'SPKK' => '', 'SSM' => '',
            'NoSijilSPKK'        => '',
            'SahTempohHinggaKKM' => '0000-00-00',
        ];
    }

    /** Pastikan baris jadual berkaitan wujud (rekod lama mungkin tidak lengkap). */
    public function pastikanRekod(int $vid): void
    {
        $baru = [
            'maklumat_perniagaan'  => ['vid' => (string) $vid, 'cawanganBank' => ''],
            'maklumat_pendaftaran' => self::lalaiPendaftaran($vid),
            'maklumat_semak'       => ['vid' => (string) $vid],
        ];
        foreach ($baru as $jadual => $data) {
            if ($this->db->table($jadual)->where('vid', (string) $vid)->countAllResults() === 0) {
                $this->db->table($jadual)->insert($data);
            }
        }
    }

    // ------------------------------------------------------------------
    // 1. Maklumat latar belakang
    // ------------------------------------------------------------------

    /** Kemas kini maklumat_latar_belakang & master_pembekal. */
    public function simpanLatarBelakang(int $vid, array $data): void
    {
        $this->db->table('maklumat_latar_belakang')->where('vid', $vid)->update($data);
        $this->db->table('master_pembekal')->where('vid', (string) $vid)->update($data);
    }

    public function noRocBaruDigunakan(string $no, int $kecualiVid): bool
    {
        return $no !== '' && $this->db->table('maklumat_latar_belakang')
            ->where('TRIM(NoROCBaru)', $no)
            ->where('vid <>', $kecualiVid)
            ->countAllResults() > 0;
    }

    // ------------------------------------------------------------------
    // 2. Maklumat perniagaan
    // ------------------------------------------------------------------

    public function perniagaan(int $vid): array
    {
        return $this->db->table('maklumat_perniagaan')->where('vid', (string) $vid)->orderBy('vbid')->get()->getRowArray() ?? [];
    }

    public function simpanPerniagaan(int $vid, array $data): void
    {
        $this->db->table('maklumat_perniagaan')->where('vid', (string) $vid)->update($data);
    }

    /** @return list<array> */
    public function senarai(string $jenis, int $vbid): array
    {
        [$jadual, $pk] = self::SENARAI[$jenis];

        return $this->db->table($jadual)->where('vbid', $vbid)->orderBy($pk)->get()->getResultArray();
    }

    /** Tambah (id null) atau kemas kini rekod senarai. Pulangkan false jika rekod tidak dijumpai. */
    public function simpanSenarai(string $jenis, int $vbid, array $data, ?int $id): bool
    {
        [$jadual, $pk] = self::SENARAI[$jenis];

        if ($id === null) {
            return (bool) $this->db->table($jadual)->insert($data + ['vbid' => $vbid]);
        }

        if ($this->db->table($jadual)->where($pk, $id)->where('vbid', $vbid)->countAllResults() === 0) {
            return false;
        }

        $this->db->table($jadual)->where($pk, $id)->where('vbid', $vbid)->update($data);

        return true;
    }

    public function padamSenarai(string $jenis, int $vbid, int $id): bool
    {
        [$jadual, $pk] = self::SENARAI[$jenis];
        $this->db->table($jadual)->where($pk, $id)->where('vbid', $vbid)->delete();

        return $this->db->affectedRows() > 0;
    }

    // ------------------------------------------------------------------
    // 3 & 4. Dokumen & maklumat pendaftaran
    // ------------------------------------------------------------------

    public function pendaftaran(int $vid): array
    {
        return $this->db->table('maklumat_pendaftaran')->where('vid', (string) $vid)->orderBy('vrid')->get()->getRowArray() ?? [];
    }

    public function simpanDokumen(int $vid, string $jenis, string $fail, string $tarikhTamat): void
    {
        [, , $medanFail, $medanTarikh, $medanBendera] = self::DOKUMEN[$jenis];

        $this->db->table('maklumat_pendaftaran')->where('vid', (string) $vid)->update([
            $medanFail    => $fail,
            $medanTarikh  => $tarikhTamat,
            $medanBendera => '1',
        ]);
    }

    /**
     * Kosongkan dokumen. Bagi ST, bendera & tarikh tamat juga digunakan oleh soalan
     * "Mempunyai lesen ST?" (bahagian pendaftaran) maka hanya fail dikosongkan.
     */
    public function padamDokumen(int $vid, string $jenis): void
    {
        [, , $medanFail, $medanTarikh, $medanBendera] = self::DOKUMEN[$jenis];

        $data = [$medanFail => null];
        if ($jenis !== 'st') {
            $data[$medanTarikh]  = $medanTarikh === 'SahTempohHinggaKKM' ? '0000-00-00' : null;
            $data[$medanBendera] = '0';
        }

        $this->db->table('maklumat_pendaftaran')->where('vid', (string) $vid)->update($data);
    }

    /** @return list<array> */
    public function kodKkm(int $vrid): array
    {
        return $this->db->table('pendaftaran_kementerian_kewangan')->where('vrid', (string) $vrid)->orderBy('Kod')->get()->getResultArray();
    }

    /** @return list<array> */
    public function cidb(int $vrid): array
    {
        return $this->db->table('kategori_dan_pengkhususan_cidb')->where('vrid', (string) $vrid)->orderBy('vrkid')->get()->getResultArray();
    }

    /** @return list<array> */
    public function span(int $vrid): array
    {
        return $this->db->table('permit_span')->where('vrid', (string) $vrid)->orderBy('vrpid')->get()->getResultArray();
    }

    /** Tambah kod bidang KKM. Pulangkan mesej ralat atau null jika berjaya. */
    public function tambahKkm(int $vrid, string $kod, string $bidang): ?string
    {
        if ($this->db->table('pendaftaran_kementerian_kewangan')->where('vrid', (string) $vrid)->where('Kod', $kod)->countAllResults() > 0) {
            return 'Kod bidang ' . $kod . ' telah ditambah.';
        }

        $this->db->table('pendaftaran_kementerian_kewangan')->insert(['vrid' => (string) $vrid, 'Kod' => $kod, 'Bidang' => $bidang]);

        return null;
    }

    /** @param array{Gred:string, Gred_text:string, Kategori:string, Kategori_kod:string, Kategori_text:string, Pengkhususan:string, Pengkhususan_text:string} $d */
    public function tambahCidb(int $vrid, array $d): ?string
    {
        $wujud = $this->db->table('kategori_dan_pengkhususan_cidb')
            ->where('vrid', (string) $vrid)
            ->where('Gred', $d['Gred'])
            ->where('Kategori', $d['Kategori'])
            ->where('Pengkhususan', $d['Pengkhususan'])
            ->countAllResults();
        if ($wujud > 0) {
            return 'Rekod CIDB ini telah ditambah.';
        }

        $this->db->table('kategori_dan_pengkhususan_cidb')->insert($d + ['vrid' => (string) $vrid]);

        return null;
    }

    public function tambahSpan(int $vrid, string $kelas, string $noPermit, string $tarikh): ?string
    {
        $wujud = $this->db->table('permit_span')
            ->where('vrid', (string) $vrid)->where('Kelas', $kelas)->where('NoPermit', $noPermit)
            ->countAllResults();
        if ($wujud > 0) {
            return 'Permit SPAN ini telah ditambah.';
        }

        $this->db->table('permit_span')->insert(['vrid' => (string) $vrid, 'Kelas' => $kelas, 'NoPermit' => $noPermit, 'SahSehingga' => $tarikh]);

        return null;
    }

    /** Padam rekod kkm / cidb / span milik vrid. */
    public function padamPendaftaran(string $jenis, int $vrid, int $id): bool
    {
        [$jadual, $pk] = match ($jenis) {
            'kkm'  => ['pendaftaran_kementerian_kewangan', 'vrpdid'],
            'cidb' => ['kategori_dan_pengkhususan_cidb', 'vrkid'],
            'span' => ['permit_span', 'vrpid'],
            default => throw new \InvalidArgumentException('Jenis pendaftaran tidak sah: ' . $jenis),
        };
        $this->db->table($jadual)->where($pk, $id)->where('vrid', (string) $vrid)->delete();

        return $this->db->affectedRows() > 0;
    }

    public function simpanSt(int $vrid, array $data): void
    {
        $this->db->table('maklumat_pendaftaran')->where('vrid', $vrid)->update($data);
    }

    // ------------------------------------------------------------------
    // 5. Senarai semak
    // ------------------------------------------------------------------

    public function semak(int $vid): array
    {
        return $this->db->table('maklumat_semak')->where('vid', (string) $vid)->orderBy('vsid')->get()->getRowArray() ?? [];
    }

    public function simpanSemak(int $vid, array $data): void
    {
        $this->db->table('maklumat_semak')->where('vid', (string) $vid)->update($data);
    }

    // ------------------------------------------------------------------
    // 6. Akuan & hantar
    // ------------------------------------------------------------------

    /** Status permohonan baharu selepas dihantar (status_permohonan): 1 = Telah Dihantar. */
    public const STATUS_DIHANTAR = 1;

    /**
     * Ulasan terkini Penyemak (TIDAK LENGKAP) atau Pelulus (TOLAK) bagi permohonan yang dipulangkan.
     * Nama pegawai sengaja tidak disertakan kerana dipaparkan kepada pemohon.
     *
     * @param list<int|string> $vids
     *
     * @return array<int,array{vid:string, jenis:string, ulasan:?string, tarikhmasa:string}> vid => rekod
     */
    public function ulasanDipulangkan(array $vids): array
    {
        if ($vids === []) {
            return [];
        }

        $rows = $this->db->table('hantar_permohonan')
            ->select('vid, jenis, ulasan, tarikhmasa')
            ->whereIn('vid', array_map('strval', $vids))
            ->whereIn('jenis', ['TIDAK LENGKAP', 'TOLAK'])
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        return array_column($rows, null, 'vid'); // rekod terakhir (terkini) menggantikan yang lama
    }

    /** Akuan penghantaran terkini (hantar_permohonan) atau null. */
    public function akuan(int $vid): ?array
    {
        return $this->db->table('hantar_permohonan')
            ->where('vid', (string) $vid)
            ->whereIn('jenis', ['PERMOHONAN BARU', 'PEMBAHARUAN'])
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray() ?: null;
    }

    /**
     * Hantar permohonan: Lock = 1, StatusSyarikat = 0, status baharu dan tarikh hantar dalam
     * maklumat_latar_belakang & master_pembekal, serta simpan akuan dalam hantar_permohonan.
     *
     * Boleh dihantar (selagi belum dikunci):
     *   0 draf, atau 1 rekod lama yang dibuka semula -> 1 (menunggu kaunter)
     *   4 dipulangkan oleh Penyemak / Pelulus        -> 2 (terus kepada Penyemak, tanpa kaunter)
     *   7 pembaharuan telah dibayar, atau 10 pembaharuan dipulangkan -> 8 (menunggu kaunter)
     * Syarikat berdaftar (StatusSyarikat 1) tidak terlibat.
     *
     * Kemas kini pertama bersyarat (belum dikunci) supaya penghantaran
     * berganda serentak tidak berlaku walaupun jadual MyISAM.
     *
     * @param int $semasa status permohonan semasa
     *
     * @return bool false jika permohonan telah dihantar / tidak boleh dihantar
     */
    public function hantar(int $vid, int $loid, string $namaPenuh, string $jawatan, int $semasa = 0): bool
    {
        [$asal, $baharu, $jenis] = match ($semasa) {
            StatusPermohonan::DIPULANG         => [[$semasa], StatusPermohonan::DITERIMA, 'PERMOHONAN BARU'],
            StatusPermohonan::BAHARU_KEMASKINI,
            StatusPermohonan::BAHARU_DIPULANG  => [[$semasa], StatusPermohonan::BAHARU_DIHANTAR, 'PEMBAHARUAN'],
            default                            => [[0, self::STATUS_DIHANTAR], self::STATUS_DIHANTAR, 'PERMOHONAN BARU'],
        };

        $kini   = date('Y-m-d H:i:s');
        $status = ['Lock' => '1', 'status' => $baharu, 'Hantar' => $kini, 'StatusSyarikat' => 0];

        $this->db->table('maklumat_latar_belakang')
            ->where('vid', $vid)
            ->where('loid', $loid)
            ->whereIn('status', $asal)
            ->where('StatusSyarikat', 0)
            ->groupStart()->where('Lock', null)->orWhere('Lock <>', '1')->groupEnd()
            ->update($status);
        if ($this->db->affectedRows() !== 1) {
            return false;
        }

        $this->db->table('master_pembekal')->where('vid', (string) $vid)->update($status);

        $this->db->table('hantar_permohonan')->insert([
            'vid'        => (string) $vid,
            'loid'       => null, // sistem lama: null bagi penghantaran oleh pemohon (loid pegawai bagi tindakan pegawai)
            'nama_penuh' => $namaPenuh,
            'jawatan'    => $jawatan,
            'jenis'      => $jenis,
            'ulasan'     => '',
            'tarikhmasa' => $kini,
        ]);

        return true;
    }

    // ------------------------------------------------------------------
    // Status kelengkapan
    // ------------------------------------------------------------------

    /** @return array<string,bool> slug bahagian => lengkap */
    public function statusBahagian(int $vid, array $lb): array
    {
        $ada = static fn ($v): bool => trim((string) $v) !== '' && trim((string) $v) !== '0000-00-00';

        $latar = true;
        foreach (self::WAJIB_LATAR as $m) {
            $latar = $latar && $ada($lb[$m] ?? '');
        }
        if ((string) ($lb['isNoROCBaru'] ?? '') === '1') {
            $latar = $latar && $ada($lb['NoROCBaru'] ?? '');
        }

        $pn = $this->perniagaan($vid);
        $perniagaan = $pn !== [];
        foreach (self::WAJIB_PERNIAGAAN as $m) {
            $perniagaan = $perniagaan && $ada($pn[$m] ?? '');
        }
        if ($perniagaan) {
            $vbid = (int) $pn['vbid'];
            $perniagaan = $this->senarai('pemilik-saham', $vbid) !== []
                && (! in_array((string) ($lb['JenisOrganisasi'] ?? ''), self::ORG_BERPENGARAH, true) || $this->senarai('pengarah', $vbid) !== []);
        }

        $pd = $this->pendaftaran($vid);
        $dokumen = false;
        foreach (self::DOKUMEN as [, , $medanFail]) {
            $dokumen = $dokumen || $ada($pd[$medanFail] ?? '');
        }

        $sm = $this->semak($vid);
        $semak = $sm !== [];
        foreach (self::SEMAK as [, , $medan]) {
            foreach (array_keys($medan) as $m) {
                $semak = $semak && in_array((string) ($sm[$m] ?? ''), ['0', '1'], true);
            }
        }

        return [
            'latar-belakang' => $latar,
            'perniagaan'     => $perniagaan,
            'dokumen'        => $dokumen,
            'pendaftaran'    => in_array((string) ($pd['ST'] ?? ''), ['0', '1'], true),
            'senarai-semak'  => $semak,
            'akuan'          => ! self::bolehUbah($lb), // telah dihantar
        ];
    }
}
