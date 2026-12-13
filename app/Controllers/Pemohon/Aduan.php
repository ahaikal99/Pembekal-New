<?php

namespace App\Controllers\Pemohon;

use App\Libraries\LampiranAduan;
use App\Models\MaklumatLatarBelakangModel;
use App\Models\TiketModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Bantuan & aduan pemohon (fasa 1): hantar aduan berserta lampiran, senarai & paparan aduan.
 * Aduan disimpan dalam helpdesk sedia ada (jadual `tickets`).
 */
class Aduan extends PemohonController
{
    /** Had aduan baharu bagi setiap akaun dalam sejam. */
    private const HAD_SEJAM = 5;

    /** Had balasan bagi setiap akaun dalam sejam. */
    private const HAD_BALASAN_SEJAM = 30;

    /** Jenis aduan (dicatat dalam mesej tiket untuk rujukan pegawai). */
    public const JENIS = [
        'ralat'     => 'Ralat sistem',
        'akaun'     => 'Log masuk / akaun',
        'syarikat'  => 'Pendaftaran syarikat',
        'dokumen'   => 'Dokumen',
        'bayaran'   => 'Bayaran',
        'lain'      => 'Lain-lain',
    ];

    public function index(): RedirectResponse|string
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        return view('pemohon/aduan/senarai', [
            'title'  => 'Aduan Saya',
            'aduan'  => model(TiketModel::class)->senaraiUntukPengguna((int) $user['id']),
        ]);
    }

    public function baru(): RedirectResponse|string
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        return view('pemohon/aduan/baru', [
            'title'    => 'Hantar Aduan',
            'jabatan'  => model(TiketModel::class)->jabatanAwam(),
            'syarikat' => model(MaklumatLatarBelakangModel::class)->senaraiUntukPengguna((int) $user['id']),
            'jenis'    => self::JENIS,
            'halaman'  => $this->halamanAsal(),
        ]);
    }

    public function simpan(): RedirectResponse
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        $kembali = fn (array $ralat) => redirect()->route('pemohon.aduan.baru')->withInput()->with('errors', $ralat);

        $tiket    = model(TiketModel::class);
        $jabatan  = $tiket->jabatanAwam();
        $syarikat = array_column(model(MaklumatLatarBelakangModel::class)->senaraiUntukPengguna((int) $user['id']), null, 'vid');

        $data = [
            'jabatan'    => (string) ($this->request->getPost('jabatan') ?: (count($jabatan) === 1 ? $jabatan[0]['id'] : '')),
            'jenis'      => (string) $this->request->getPost('jenis'),
            'syarikat'   => (string) $this->request->getPost('syarikat'),
            'tajuk'      => preg_replace('/\s+/u', ' ', trim((string) $this->request->getPost('tajuk'))),
            'keterangan' => trim(str_replace("\r\n", "\n", (string) $this->request->getPost('keterangan'))),
        ];

        $peraturan = [
            'jabatan'    => ['rules' => 'required|in_list[' . implode(',', array_column($jabatan, 'id')) . ']', 'errors' => ['required' => 'Sila pilih bahagian.', 'in_list' => 'Bahagian tidak sah.']],
            'jenis'      => ['rules' => 'required|in_list[' . implode(',', array_keys(self::JENIS)) . ']', 'errors' => ['required' => 'Sila pilih jenis aduan.', 'in_list' => 'Jenis aduan tidak sah.']],
            'syarikat'   => ['rules' => 'permit_empty|in_list[' . implode(',', array_keys($syarikat) ?: ['0']) . ']', 'errors' => ['in_list' => 'Syarikat tidak sah.']],
            'tajuk'      => ['rules' => 'required|min_length[5]|max_length[90]', 'errors' => ['required' => 'Sila masukkan tajuk aduan.', 'min_length' => 'Tajuk terlalu pendek.', 'max_length' => 'Tajuk tidak boleh melebihi 90 aksara.']],
            'keterangan' => ['rules' => 'required|min_length[10]|max_length[3000]', 'errors' => ['required' => 'Sila terangkan masalah yang dihadapi.', 'min_length' => 'Keterangan terlalu pendek. Sila berikan butiran lanjut.', 'max_length' => 'Keterangan tidak boleh melebihi 3000 aksara.']],
        ];

        $ralat = $this->validateData($data, $peraturan) ? [] : $this->validator->getErrors();

        // Lampiran (pilihan)
        $fail = array_values(array_filter(
            $this->request->getFileMultiple('lampiran') ?? [],
            static fn ($f) => $f !== null && $f->getError() !== UPLOAD_ERR_NO_FILE,
        ));
        $pengendali = new LampiranAduan();
        if (($mesejLampiran = $pengendali->sahkan($fail)) !== null) {
            $ralat['lampiran'] = $mesejLampiran;
        }

        if ($ralat !== []) {
            return $kembali($ralat);
        }

        if (service('throttler')->check('aduan-' . $user['id'], self::HAD_SEJAM, HOUR) === false) {
            return $kembali(['keterangan' => 'Anda telah menghantar terlalu banyak aduan. Sila cuba semula kemudian.']);
        }

        // Maklumat tambahan untuk pegawai (teks biasa, seperti format helpdesk)
        $s = $data['syarikat'] !== '' ? $syarikat[(int) $data['syarikat']] : null;
        $mesej = $data['keterangan'] . "\n\n---\n"
            . 'Jenis aduan: ' . self::JENIS[$data['jenis']] . "\n"
            . ($s ? 'Syarikat: ' . $s['nama_syarikat'] . ' (No. rujukan: ' . ($s['no_rujukan'] ?: '-') . ', SSM: ' . ($s['no_ssm'] ?: '-') . ")\n" : '')
            . 'Halaman: ' . mb_substr($this->bersihkanHalaman((string) $this->request->getPost('halaman')), 0, 200) . "\n"
            . 'Pelayar: ' . mb_substr((string) $this->request->getUserAgent(), 0, 200) . "\n"
            . 'Dihantar melalui: Portal Pemohon Sistem Pendaftaran Pembekal';

        $disimpan = [];
        try {
            $disimpan = $pengendali->simpan($fail);
            $id = $tiket->cipta((int) $user['id'], (int) $data['jabatan'], $data['tajuk'], $mesej, $disimpan);
        } catch (Throwable $e) {
            $pengendali->padam($disimpan);
            log_message('error', 'Aduan gagal disimpan: {msg}', ['msg' => $e->getMessage()]);

            return $kembali(['lampiran' => 'Aduan tidak dapat dihantar. Sila cuba semula.']);
        }

        return redirect()->route('pemohon.aduan.lihat', [$id])
            ->with('success', 'Aduan #' . $id . ' telah dihantar. Pegawai kami akan menyemak aduan anda.');
    }

    public function lihat(int $id): RedirectResponse|string
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        $tiket = model(TiketModel::class);
        $aduan = $tiket->cariMilik($id, (int) $user['id']) ?? throw PageNotFoundException::forPageNotFound();

        $tersedia = static fn (array $l): array => $l + ['tersedia' => is_file(LampiranAduan::folder() . basename((string) $l['attachment']))];
        $balasan  = array_map(static fn (array $b): array => ['lampiran' => array_map($tersedia, $b['lampiran'])] + $b, $tiket->balasan($id));

        return view('pemohon/aduan/lihat', [
            'title'    => 'Aduan #' . $id,
            'aduan'    => $aduan,
            'lampiran' => array_map($tersedia, $tiket->lampiran($id)),
            'balasan'  => $balasan,
            'userId'   => (int) $user['id'],
        ]);
    }

    /** Balasan pemohon (membuka semula aduan yang telah ditutup). */
    public function balas(int $id): RedirectResponse
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        $tiket = model(TiketModel::class);
        $aduan = $tiket->cariMilik($id, (int) $user['id']) ?? throw PageNotFoundException::forPageNotFound();
        $kembali = fn (array $ralat) => redirect()->to(url_to('pemohon.aduan.lihat', $id) . '#balas')->withInput()->with('errors', $ralat);

        $mesej = trim(str_replace("\r\n", "\n", (string) $this->request->getPost('mesej')));
        $ralat = $this->validateData(['mesej' => $mesej], [
            'mesej' => ['rules' => 'required|min_length[2]|max_length[3000]', 'errors' => [
                'required'   => 'Sila tulis balasan anda.',
                'min_length' => 'Balasan terlalu pendek.',
                'max_length' => 'Balasan tidak boleh melebihi 3000 aksara.',
            ]],
        ]) ? [] : $this->validator->getErrors();

        $fail = array_values(array_filter(
            $this->request->getFileMultiple('lampiran') ?? [],
            static fn ($f) => $f !== null && $f->getError() !== UPLOAD_ERR_NO_FILE,
        ));
        $pengendali = new LampiranAduan();
        if (($mesejLampiran = $pengendali->sahkan($fail)) !== null) {
            $ralat['lampiran'] = $mesejLampiran;
        }

        if ($ralat !== []) {
            return $kembali($ralat);
        }

        if (service('throttler')->check('balas-aduan-' . $user['id'], self::HAD_BALASAN_SEJAM, HOUR) === false) {
            return $kembali(['mesej' => 'Terlalu banyak balasan. Sila cuba semula kemudian.']);
        }

        $dibukaSemula = (int) $aduan['status'] === TiketModel::STATUS_DITUTUP;
        $disimpan = [];
        try {
            $disimpan = $pengendali->simpan($fail);
            $tiket->balas($aduan, (int) $user['id'], $mesej, $disimpan);
        } catch (Throwable $e) {
            $pengendali->padam($disimpan);
            log_message('error', 'Balasan aduan gagal disimpan: {msg}', ['msg' => $e->getMessage()]);

            return $kembali(['mesej' => 'Balasan tidak dapat dihantar. Sila cuba semula.']);
        }

        return redirect()->to(url_to('pemohon.aduan.lihat', $id) . '#akhir')
            ->with('success', $dibukaSemula ? 'Balasan dihantar dan aduan dibuka semula.' : 'Balasan anda telah dihantar.');
    }

    /** Pemohon menandakan aduan sebagai selesai. */
    public function tutup(int $id): RedirectResponse
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        $tiket = model(TiketModel::class);
        $aduan = $tiket->cariMilik($id, (int) $user['id']) ?? throw PageNotFoundException::forPageNotFound();

        if ((int) $aduan['status'] === TiketModel::STATUS_TERBUKA) {
            $tiket->tutup($id, (int) $user['id']);
        }

        return redirect()->route('pemohon.aduan.lihat', [$id])->with('success', 'Aduan #' . $id . ' ditandakan selesai. Terima kasih.');
    }

    /** Hantar fail lampiran (hanya kepada pemilik aduan). */
    public function lampiran(int $id, int $lampiranId): ResponseInterface|RedirectResponse
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        $l = model(TiketModel::class)->lampiranMilik($id, $lampiranId, (int) $user['id'])
            ?? throw PageNotFoundException::forPageNotFound();

        return $this->hantarFail($l);
    }

    /** Hantar fail lampiran balasan (hanya kepada pemilik aduan). */
    public function lampiranBalasan(int $id, int $balasanId, int $lampiranId): ResponseInterface|RedirectResponse
    {
        $user = $this->pengguna();
        if ($user === null) {
            return $this->tamatSesi();
        }

        $l = model(TiketModel::class)->lampiranBalasanMilik($id, $balasanId, $lampiranId, (int) $user['id'])
            ?? throw PageNotFoundException::forPageNotFound();

        return $this->hantarFail($l);
    }

    // ------------------------------------------------------------------

    private function hantarFail(array $l): ResponseInterface
    {
        $laluan = LampiranAduan::folder() . basename((string) $l['attachment']);
        if (! is_file($laluan)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $jenis = (new LampiranAduan())->jenisSebenar($laluan);
        if (! isset(LampiranAduan::JENIS_SAH[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', $jenis)
            ->setHeader('Content-Disposition', 'inline; filename="' . rawurlencode((string) $l['attachment_name']) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox")
            ->setHeader('Cache-Control', 'private, max-age=600')
            ->setBody((string) file_get_contents($laluan));
    }

    /** Laluan halaman asal (dari pautan "Hantar Aduan") untuk membantu pegawai menyiasat. */
    private function halamanAsal(): string
    {
        $dari = (string) $this->request->getGet('dari');
        if ($dari === '') {
            $dari = (string) parse_url((string) $this->request->getHeaderLine('Referer'), PHP_URL_PATH);
        }

        return $this->bersihkanHalaman($dari);
    }

    /** Hanya laluan relatif dalam laman ini (tiada domain luar / skrip). */
    private function bersihkanHalaman(string $laluan): string
    {
        $laluan = (string) parse_url($laluan, PHP_URL_PATH);

        return preg_match('#^/[A-Za-z0-9/_\-]*$#', $laluan) ? $laluan : '-';
    }
}
