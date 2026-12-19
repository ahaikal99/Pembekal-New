<?php

namespace App\Controllers\Manager;

use App\Libraries\LampiranAduan;
use App\Libraries\LogSistem;
use App\Libraries\PenghantarEmel;
use App\Models\TemplatEmelModel;
use App\Models\TetapanSistemModel;
use App\Models\TiketModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Menu "Tiket Bantuan" (ID 19): pegawai menyemak & membalas aduan pemohon.
 * Aduan disimpan dalam helpdesk sedia ada (jadual `tickets`), sama seperti
 * borang Aduan di portal pemohon.
 */
class TiketBantuan extends ManagerController
{
    public const MENU        = 19;
    private const PER_HALAMAN = 20;
    private const MODUL_LOG   = 'Tiket Bantuan';
    private const MAKS_BALASAN = 5000;
    private const MAKS_NOTA    = 500;

    protected $helpers = ['borang'];

    private function model(): TiketModel
    {
        return model(TiketModel::class);
    }

    private function cari(int $id): array
    {
        return $this->model()->cariPegawai($id)
            ?? throw new RedirectException(redirect()->route('manager.tiket')->with('warning', 'Tiket tidak ditemui.'));
    }

    private function keLihat(int $id, string $sauh = ''): RedirectResponse
    {
        return redirect()->to(url_to('manager.tiket.lihat', $id) . $sauh);
    }

    public function index(): string
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $jabatanSemua = $this->model()->jabatanSemua();

        $carian  = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        // Lalai: tiket yang menunggu tindakan pegawai; "semua" = tanpa tapisan
        $keadaan = (string) ($this->request->getGet('keadaan') ?? 'menunggu_pegawai');
        $keadaan = isset(TiketModel::KEADAAN[$keadaan]) ? $keadaan : '';
        $jabatan = (int) $this->request->getGet('jabatan');
        $jabatan = isset($jabatanSemua[$jabatan]) ? $jabatan : 0;
        $halaman = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senaraiPegawai($carian, $keadaan, $jabatan, $halaman, self::PER_HALAMAN);
        $jumlahMuka = max(1, (int) ceil($jumlah / self::PER_HALAMAN));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senaraiPegawai($carian, $keadaan, $jabatan, $halaman, self::PER_HALAMAN);
        }

        return view('manager/tiket/index', [
            'title'      => 'Tiket Bantuan',
            'menu'       => 'tiket',
            'pegawai'    => $pegawai,
            'statistik'  => $this->model()->statistikPegawai(),
            'senarai'    => $senarai,
            'jumlah'     => $jumlah,
            'halaman'    => $halaman,
            'jumlahMuka' => $jumlahMuka,
            'perHalaman' => self::PER_HALAMAN,
            'carian'     => $carian,
            'keadaan'    => $keadaan,
            'jabatan'    => $jabatan,
            'pilihanJabatan' => $jabatanSemua,
        ]);
    }

    public function lihat(int $id): string
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $tiket   = $this->cari($id);
        $model   = $this->model();
        $model->tandaDibaca($id);

        $tersedia = static fn (array $l): array => $l + ['tersedia' => is_file(LampiranAduan::folder() . basename((string) $l['attachment']))];
        $balasan  = array_map(static fn (array $b): array => ['lampiran' => array_map($tersedia, $b['lampiran'])] + $b, $model->balasan($id));

        // Mesej aduan portal pemohon: maklumat tambahan selepas pemisah "---"
        [$isi, $maklumat] = array_pad(explode("\n\n---\n", (string) $tiket['message'], 2), 2, '');

        $senarai = url_to('manager.tiket');
        $rujukan = (string) $this->request->getServer('HTTP_REFERER');

        return view('manager/tiket/lihat', [
            'title'    => 'Tiket #' . $id,
            'menu'     => 'tiket',
            'pegawai'  => $pegawai,
            'tiket'    => $tiket,
            'isi'      => $isi,
            'maklumat' => self::maklumat($maklumat),
            'lampiran' => array_map($tersedia, $model->lampiran($id)),
            'balasan'  => $balasan,
            'pengguna' => $model->namaPengguna(array_column($balasan, 'user_id')),
            'nota'     => $model->nota($id),
            'jabatan'  => $model->jabatanSemua(),
            'bolehEmel' => self::emelPemohon($tiket) !== '' && TetapanSistemModel::smtpLengkap(model(TetapanSistemModel::class)->smtp()),
            'kembali'  => preg_match('#^' . preg_quote($senarai, '#') . '/?(\?.*)?$#', $rujukan) ? $rujukan : $senarai,
        ]);
    }

    public function balas(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $tiket   = $this->cari($id);
        $kembali = fn (array $ralat) => $this->keLihat($id, '#balas')->withInput()->with('errors', $ralat);

        $mesej = trim(str_replace("\r\n", "\n", (string) $this->request->getPost('mesej')));
        $ralat = $this->validateData(['mesej' => $mesej], [
            'mesej' => ['rules' => 'required|min_length[2]|max_length[' . self::MAKS_BALASAN . ']', 'errors' => [
                'required'   => 'Sila tulis balasan kepada pemohon.',
                'min_length' => 'Balasan terlalu pendek.',
                'max_length' => 'Balasan tidak boleh melebihi ' . number_format(self::MAKS_BALASAN) . ' aksara.',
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

        $tutup    = $this->request->getPost('tutup') === '1';
        $disimpan = [];
        try {
            $disimpan = $pengendali->simpan($fail);
            $this->model()->balasPegawai($id, (int) $pegawai['id'], $mesej, $disimpan, $tutup);
        } catch (Throwable $e) {
            $pengendali->padam($disimpan);
            log_message('error', 'Balasan tiket pegawai gagal disimpan: {msg}', ['msg' => $e->getMessage()]);

            return $kembali(['mesej' => 'Balasan tidak dapat dihantar. Sila cuba semula.']);
        }

        LogSistem::catat('Balas Tiket', self::MODUL_LOG, ['tiket' => $id, 'tajuk' => mb_substr((string) $tiket['subject'], 0, 80), 'tutup' => $tutup, 'lampiran' => count($disimpan)], (int) $pegawai['id']);

        $mesejKejayaan = $tutup ? 'Balasan dihantar dan tiket ditutup.' : 'Balasan dihantar kepada pemohon.';
        if ($this->request->getPost('emel') === '1') {
            $emel = $this->maklumkanPemohon($tiket, $mesej, $tutup);
            if ($emel !== null) {
                return $this->keLihat($id, '#akhir')->with('warning', $mesejKejayaan . ' Namun e-mel makluman gagal dihantar: ' . $emel);
            }
            $mesejKejayaan .= ' Pemohon dimaklumkan melalui e-mel.';
        }

        return $this->keLihat($id, '#akhir')->with('success', $mesejKejayaan);
    }

    public function status(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $tiket   = $this->cari($id);
        $buka    = $this->request->getPost('tindakan') === 'buka';
        $terbuka = (int) $tiket['status'] === TiketModel::STATUS_TERBUKA;

        if ($buka === $terbuka) {
            return $this->keLihat($id)->with('info', $terbuka ? 'Tiket ini masih terbuka.' : 'Tiket ini telah pun ditutup.');
        }

        $this->model()->tukarStatusPegawai($id, $buka, (int) $pegawai['id']);
        LogSistem::catat($buka ? 'Buka Semula Tiket' : 'Tutup Tiket', self::MODUL_LOG, ['tiket' => $id, 'tajuk' => mb_substr((string) $tiket['subject'], 0, 80)], (int) $pegawai['id']);

        return $this->keLihat($id)->with('success', $buka ? 'Tiket dibuka semula.' : 'Tiket ditutup.');
    }

    public function jabatan(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $tiket   = $this->cari($id);
        $semua   = $this->model()->jabatanSemua();
        $baru    = (int) $this->request->getPost('jabatan');

        if (! isset($semua[$baru])) {
            return $this->keLihat($id)->with('errors', ['jabatan' => 'Sila pilih jabatan yang sah.']);
        }
        if ($baru === (int) $tiket['department_id']) {
            return $this->keLihat($id)->with('info', 'Jabatan tidak berubah.');
        }

        $this->model()->tukarJabatan($id, $baru);
        LogSistem::catat('Pindah Jabatan Tiket', self::MODUL_LOG, ['tiket' => $id, 'sebelum' => $semua[(int) $tiket['department_id']] ?? null, 'selepas' => $semua[$baru]], (int) $pegawai['id']);

        return $this->keLihat($id)->with('success', 'Tiket dipindahkan ke jabatan ' . $semua[$baru] . '.');
    }

    public function nota(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $this->cari($id);

        $nota = trim(str_replace("\r\n", "\n", (string) $this->request->getPost('nota')));
        if ($nota === '' || mb_strlen($nota) > self::MAKS_NOTA) {
            return $this->keLihat($id, '#nota')->withInput()->with('errors', ['nota' => $nota === ''
                ? 'Sila tulis nota dalaman.'
                : 'Nota tidak boleh melebihi ' . self::MAKS_NOTA . ' aksara.']);
        }

        $this->model()->tambahNota($id, (int) $pegawai['id'], $nota);
        LogSistem::catat('Tambah Nota Tiket', self::MODUL_LOG, ['tiket' => $id], (int) $pegawai['id']);

        return $this->keLihat($id, '#nota')->with('success', 'Nota dalaman disimpan.');
    }

    public function lampiran(int $id, int $lampiranId): ResponseInterface
    {
        $this->wajibMenu(self::MENU);
        $l = $this->model()->lampiranTiket($id, $lampiranId) ?? throw PageNotFoundException::forPageNotFound();

        return (new LampiranAduan())->respons($l, $this->response);
    }

    public function lampiranBalasan(int $id, int $balasanId, int $lampiranId): ResponseInterface
    {
        $this->wajibMenu(self::MENU);
        $l = $this->model()->lampiranBalasanTiket($id, $balasanId, $lampiranId) ?? throw PageNotFoundException::forPageNotFound();

        return (new LampiranAduan())->respons($l, $this->response);
    }

    // ------------------------------------------------------------------

    /** "Label: nilai" setiap baris → [label => nilai]. */
    private static function maklumat(string $teks): array
    {
        $hasil = [];
        foreach (preg_split('/\R/', trim($teks)) ?: [] as $baris) {
            if (str_contains($baris, ':')) {
                [$k, $v] = array_map('trim', explode(':', $baris, 2));
                if ($k !== '' && $v !== '') {
                    $hasil[$k] = $v;
                }
            }
        }

        return $hasil;
    }

    private static function emelPemohon(array $tiket): string
    {
        $emel = trim((string) ($tiket['emel_pemohon'] ?: $tiket['email_address']));

        return filter_var($emel, FILTER_VALIDATE_EMAIL) ? $emel : '';
    }

    /** Hantar e-mel makluman balasan. Pulangkan mesej ralat atau null jika berjaya. */
    private function maklumkanPemohon(array $tiket, string $mesej, bool $tutup): ?string
    {
        $emel = self::emelPemohon($tiket);
        if ($emel === '') {
            return 'pemohon tiada alamat e-mel yang sah.';
        }

        $nama    = trim((string) ($tiket['nama_pemohon'] ?? '')) ?: 'Tuan/Puan';
        $pautan  = url_to('pemohon.aduan.lihat', (int) $tiket['id']);
        $subjek  = 'Balasan aduan #' . $tiket['id'] . ': ' . mb_substr((string) $tiket['subject'], 0, 60);
        $html    = '<p>Assalamualaikum dan salam sejahtera ' . esc($nama) . ',</p>'
            . '<p>Pegawai PAIP telah membalas aduan anda <strong>#' . (int) $tiket['id'] . ' &ndash; ' . esc((string) $tiket['subject']) . '</strong>:</p>'
            . '<div style="margin:16px 0;padding:14px 16px;background:#f8fafc;border-left:3px solid #0ea5e9;border-radius:8px;white-space:pre-line">' . esc($mesej) . '</div>'
            . ($tutup ? '<p>Aduan ini telah ditandakan <strong>selesai</strong>. Jika masalah masih berlaku, anda boleh membalas dan aduan akan dibuka semula.</p>' : '')
            . '<p><a href="' . esc($pautan, 'attr') . '" style="display:inline-block;padding:10px 18px;background:#0f172a;color:#fff;border-radius:10px;text-decoration:none">Lihat aduan</a></p>'
            . '<p style="font-size:12px;color:#64748b">E-mel ini dijana secara automatik. Sila balas melalui portal, bukan melalui e-mel ini.</p>';

        $penghantar = Factories::libraries(PenghantarEmel::class);

        return $penghantar->hantar($emel, $subjek, TemplatEmelModel::bungkus($html)) ? null : $penghantar->ralat();
    }
}
