<?php

namespace App\Controllers\Manager;

use App\Libraries\LogSistem;
use App\Libraries\PosterNotis;
use App\Models\NotisModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;
use Throwable;

/**
 * Menu "Notis Pengumuman" (ID 15): cipta, jadual & siarkan notis di halaman utama,
 * dashboard pemohon dan papan pemuka pegawai.
 */
class Notis extends ManagerController
{
    public const MENU         = 15;
    private const PER_HALAMAN = 10;
    private const MODUL_LOG   = 'Notis Pengumuman';

    protected $helpers = ['borang'];

    private function model(): NotisModel
    {
        return model(NotisModel::class);
    }

    private function cari(int $id): array
    {
        return $this->model()->cari($id) ?? throw PageNotFoundException::forPageNotFound();
    }

    public function index(): string
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $carian  = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $lokasi  = (string) $this->request->getGet('lokasi');
        $lokasi  = isset(NotisModel::LOKASI[$lokasi]) ? $lokasi : '';
        $keadaan = (string) $this->request->getGet('keadaan');
        $keadaan = isset(NotisModel::KEADAAN[$keadaan]) ? $keadaan : '';
        $halaman = max(1, (int) $this->request->getGet('halaman'));

        [$senarai, $jumlah] = $this->model()->senarai($carian, $lokasi, $keadaan, $halaman, self::PER_HALAMAN);
        $jumlahMuka = max(1, (int) ceil($jumlah / self::PER_HALAMAN));
        if ($halaman > $jumlahMuka) {
            $halaman   = $jumlahMuka;
            [$senarai] = $this->model()->senarai($carian, $lokasi, $keadaan, $halaman, self::PER_HALAMAN);
        }

        return view('manager/notis/index', [
            'title'      => 'Notis Pengumuman',
            'menu'       => 'notis',
            'pegawai'    => $pegawai,
            'statistik'  => $this->model()->statistik(),
            'senarai'    => $senarai,
            'jumlah'     => $jumlah,
            'halaman'    => $halaman,
            'jumlahMuka' => $jumlahMuka,
            'perHalaman' => self::PER_HALAMAN,
            'carian'     => $carian,
            'lokasi'     => $lokasi,
            'keadaan'    => $keadaan,
        ]);
    }

    public function baru(): string
    {
        return $this->borang($this->wajibMenu(self::MENU), null);
    }

    public function ubah(int $id): string
    {
        $pegawai = $this->wajibMenu(self::MENU);

        return $this->borang($pegawai, $this->cari($id));
    }

    private function borang(array $pegawai, ?array $notis): string
    {
        return view('manager/notis/borang', [
            'title'   => $notis === null ? 'Cipta Notis' : 'Kemas Kini Notis',
            'menu'    => 'notis',
            'pegawai' => $pegawai,
            'notis'   => $notis,
        ]);
    }

    public function simpan(?int $id = null): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $asal    = $id === null ? null : $this->cari($id);
        $ralat   = [];

        $teks = fn (string $k): string => trim(str_replace("\r\n", "\n", (string) $this->request->getPost($k)));
        $d    = [
            'title'          => (string) preg_replace('/\s+/u', ' ', $teks('tajuk')),
            'summary'        => $teks('ringkasan'),
            'content'        => $teks('kandungan'),
            'content_type'   => $teks('jenis'),
            'severity'       => $teks('tahap'),
            'display_type'   => $teks('bentuk'),
            'status'         => $teks('status'),
            'poster_alt'     => $teks('poster_alt'),
            'action_label'   => $teks('label_butang'),
            'action_url'     => $teks('pautan'),
            'open_new_tab'   => $this->request->getPost('tab_baharu') ? 1 : 0,
            'is_dismissible' => $this->request->getPost('boleh_tutup') ? 1 : 0,
        ];

        if ($d['title'] === '') {
            $ralat['tajuk'] = 'Sila masukkan tajuk notis.';
        }
        foreach (['tajuk' => ['title', 'Tajuk', 255], 'ringkasan' => ['summary', 'Ringkasan', 500], 'kandungan' => ['content', 'Mesej penuh', 10000],
            'poster_alt' => ['poster_alt', 'Keterangan poster', 255], 'label_butang' => ['action_label', 'Label butang', 100], 'pautan' => ['action_url', 'Pautan', 500]] as $medan => [$lajur, $nama, $maks]) {
            if (mb_strlen($d[$lajur]) > $maks) {
                $ralat[$medan] = $nama . ' tidak boleh melebihi ' . number_format($maks) . ' aksara.';
            }
        }
        foreach (['jenis' => ['content_type', NotisModel::JENIS, 'jenis notis'], 'tahap' => ['severity', NotisModel::TAHAP, 'tahap kepentingan'],
            'bentuk' => ['display_type', NotisModel::BENTUK, 'bentuk paparan'], 'status' => ['status', NotisModel::STATUS, 'status']] as $medan => [$lajur, $sah, $nama]) {
            if (! isset($sah[$d[$lajur]])) {
                $ralat[$medan] = 'Sila pilih ' . $nama . '.';
            }
        }
        // Bentuk sistem lama (CARD / CAROUSEL) dikekalkan jika pegawai tidak menukarnya kepada popup
        if ($asal !== null && $d['display_type'] === 'BANNER' && $asal['display_type'] !== 'MODAL') {
            $d['display_type'] = $asal['display_type'];
        }

        $dipilih = array_filter((array) $this->request->getPost('lokasi'), 'is_string');
        $lokasi  = array_values(array_intersect(array_keys(NotisModel::LOKASI), $dipilih));
        if ($lokasi === []) {
            $ralat['lokasi'] = 'Sila pilih sekurang-kurangnya satu lokasi paparan.';
        }
        // Lokasi sistem lama yang tiada dalam borang ini tidak dibuang
        $lokasi = array_merge($lokasi, array_diff($asal['lokasi'] ?? [], array_keys(NotisModel::LOKASI)));

        if ($d['action_url'] !== '' && ! NotisModel::pautanSah($d['action_url'])) {
            $ralat['pautan'] ??= 'Pautan mesti bermula dengan https://, http:// atau / (halaman dalam sistem ini).';
        }
        if (($d['action_url'] === '') !== ($d['action_label'] === '')) {
            $ralat[$d['action_url'] === '' ? 'pautan' : 'label_butang'] ??= 'Isi kedua-dua label butang dan pautan, atau kosongkan kedua-duanya.';
        }

        $utama = $teks('keutamaan');
        if ($utama !== '' && (! ctype_digit($utama) || (int) $utama > 999)) {
            $ralat['keutamaan'] = 'Keutamaan mesti nombor antara 0 hingga 999.';
        }
        $d['priority'] = (int) $utama;

        foreach (['mula' => ['starts_at', 'Tarikh mula'], 'tamat' => ['ends_at', 'Tarikh tamat']] as $medan => [$lajur, $nama]) {
            $mentah    = $teks($medan);
            $d[$lajur] = self::tarikhMasa($mentah);
            if ($mentah !== '' && $d[$lajur] === null) {
                $ralat[$medan] = $nama . ' tidak sah.';
            }
        }
        if ($d['starts_at'] !== null && $d['ends_at'] !== null && $d['ends_at'] <= $d['starts_at']) {
            $ralat['tamat'] = 'Tarikh tamat mesti selepas tarikh mula.';
        }

        // Poster
        $fail      = $this->request->getFile('poster');
        $fail      = $fail !== null && $fail->getError() !== UPLOAD_ERR_NO_FILE ? $fail : null;
        $posterAsal = $asal['poster_path'] ?? null;
        $buang     = (bool) $this->request->getPost('buang_poster');
        if ($fail !== null && ($mesej = PosterNotis::sahkan($fail)) !== null) {
            $ralat['poster'] = $mesej;
        }
        $adaPoster = $fail !== null || (! $buang && (string) $posterAsal !== '');
        if ($d['content_type'] === 'POSTER' && ! $adaPoster) {
            $ralat['poster'] = 'Sila muat naik poster bagi notis jenis Poster.';
        }

        $halamanBorang = $id === null ? url_to('manager.notis.baru') : url_to('manager.notis.ubah', $id);
        if ($ralat !== []) {
            return redirect()->to($halamanBorang)->withInput()->with('errors', $ralat);
        }

        $posterBaharu = null;
        $idBaharu     = null;
        try {
            $posterBaharu     = $fail !== null ? PosterNotis::simpan($fail) : null;
            $d['poster_path'] = $posterBaharu ?? ($buang ? null : $posterAsal);
            $idBaharu         = $this->model()->simpan($d, $lokasi, (int) $pegawai['id'], $id);
        } catch (Throwable $e) {
            log_message('error', 'Notis gagal disimpan: {msg}', ['msg' => $e->getMessage()]);
        }
        if ($idBaharu === null) {
            PosterNotis::padam($posterBaharu);

            return redirect()->to($halamanBorang)->withInput()->with('error', 'Notis gagal disimpan. Sila cuba lagi.');
        }
        if ($posterAsal !== $d['poster_path']) {
            PosterNotis::padam($posterAsal);
        }

        LogSistem::catat($id === null ? 'Cipta Notis' : 'Kemas Kini Notis', self::MODUL_LOG, [
            'announcement_id' => $idBaharu, 'tajuk' => $d['title'], 'status' => $d['status'], 'lokasi' => $lokasi, 'mula' => $d['starts_at'], 'tamat' => $d['ends_at'],
        ], (int) $pegawai['id']);

        $mesej = match (NotisModel::keadaan($d)) {
            'aktif'    => 'Notis telah disimpan dan sedang disiarkan.',
            'dijadual' => 'Notis telah disimpan dan akan disiarkan pada tarikh mula.',
            'tamat'    => 'Notis telah disimpan, tetapi tempoh siarannya sudah tamat.',
            'arkib'    => 'Notis telah disimpan dalam arkib.',
            default    => 'Notis telah disimpan sebagai draf.',
        };

        return redirect()->route('manager.notis')->with('success', $mesej);
    }

    public function tukarStatus(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $notis   = $this->cari($id);
        $status  = (string) $this->request->getPost('status');
        if (! isset(NotisModel::STATUS[$status])) {
            return redirect()->route('manager.notis')->with('error', 'Status notis tidak sah.');
        }
        if (! $this->model()->tukarStatus($id, $status, (int) $pegawai['id'])) {
            return redirect()->route('manager.notis')->with('error', 'Status notis gagal dikemas kini. Sila cuba lagi.');
        }
        LogSistem::catat('Tukar Status Notis', self::MODUL_LOG, ['announcement_id' => $id, 'tajuk' => $notis['title'], 'sebelum' => $notis['status'], 'selepas' => $status], (int) $pegawai['id']);

        return redirect()->route('manager.notis')->with('success', match (NotisModel::keadaan(['status' => $status] + $notis)) {
            'aktif'    => 'Notis kini disiarkan.',
            'dijadual' => 'Notis akan disiarkan pada tarikh mula.',
            'tamat'    => 'Notis diterbitkan, tetapi tempoh siarannya sudah tamat. Kemas kini tarikh tamat untuk menyiarkannya.',
            'arkib'    => 'Notis telah diarkibkan dan tidak lagi disiarkan.',
            default    => 'Notis dikembalikan kepada draf.',
        });
    }

    public function padam(int $id): RedirectResponse
    {
        $pegawai = $this->wajibMenu(self::MENU);
        $notis   = $this->cari($id);
        if (! $this->model()->padam($id, (int) $pegawai['id'])) {
            return redirect()->route('manager.notis')->with('error', 'Notis gagal dipadam. Sila cuba lagi.');
        }
        LogSistem::catat('Padam Notis', self::MODUL_LOG, ['announcement_id' => $id, 'tajuk' => $notis['title']], (int) $pegawai['id']);

        return redirect()->route('manager.notis')->with('success', 'Notis telah dipadam.');
    }

    /** Nilai input datetime-local kepada format pangkalan data; null jika kosong / tidak sah. */
    private static function tarikhMasa(string $nilai): ?string
    {
        $t = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', substr($nilai, 0, 16));

        return $t !== false && $t->format('Y-m-d\TH:i') === substr($nilai, 0, 16) ? $t->format('Y-m-d H:i:s') : null;
    }
}
