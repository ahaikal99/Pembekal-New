<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\StatusPermohonan;
use App\Models\KaunterModel;
use App\Models\PelulusModel;
use App\Models\PenyemakModel;
use App\Models\PermohonanModel;
use App\Models\SyarikatModel;

/**
 * Semakan permohonan oleh penyemak / pelulus (paparan penuh, senarai semak, pihak ketiga, keputusan).
 *
 * @var array       $p           maklumat_latar_belakang + label
 * @var array       $perniagaan  maklumat_perniagaan
 * @var array<string,list<array>> $senarai  pemilik-saham / pengarah / projek / pelanggan
 * @var array       $daftar      maklumat_pendaftaran
 * @var list<array> $kkm, $cidb, $span, $pihakKetiga, $rekod
 * @var array       $semak       maklumat_semak
 * @var array|null  $keputusan   keputusan penyemak terkini
 * @var bool        $boleh       penyemak boleh mengambil tindakan (status 2)
 * @var bool        $bolehLulus  pelulus boleh membuat keputusan (status 3 / 13 / 14)
 * @var string      $peranan     penyemak | pelulus
 * @var array|null  $keputusanPelulus
 * @var callable(string):string $laluanDokumen
 * @var array<string,string> $bank, $jenisKerja
 * @var string      $kembali
 * @var array|null  $syarikat       master_pembekal (mod 'syarikat': paparan syarikat berdaftar, baca sahaja)
 * @var bool|null   $bolehPengguna
 */
$kad    = 'rounded-2xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04)] ring-1 ring-slate-200/80';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static function (?string $t, bool $masa = false) use ($bulan): string {
    $ts = $t !== null && $t > '1000-01-01' ? strtotime($t) : false;

    return $ts !== false ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ($masa ? ', ' . date('g:i a', $ts) : '') : '';
};
$svg = static fn (string $d, string $kelas = 'size-3.5', string $lebar = '2.5'): string => '<svg class="' . $kelas . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $lebar . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
$D   = ['ya' => 'M5 12l5 5L20 7', 'tidak' => 'M6 6l12 12M18 6 6 18', 'kosong' => 'M7 12h10'];

// Penanda medan / dokumen yang tidak diisi oleh pemohon (tidak dipaparkan pada Senarai Syarikat)
$tandaKosong = ($peranan ?? '') !== 'syarikat';
$ikonAmaran = 'M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z';
$tiadaIsi = static fn (string $label = 'Tidak diisi'): string => ! $tandaKosong ? '<span class="text-slate-300">—</span>' : '<span class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold whitespace-nowrap text-amber-700 ring-1 ring-amber-200 ring-inset"><svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $ikonAmaran . '"/></svg>' . esc($label) . '</span>';
$teks   = static fn ($v): string => trim((string) $v) !== '' ? esc(trim((string) $v)) : $tiadaIsi();
$wang   = static fn ($v): string => is_numeric($v) ? 'RM ' . number_format((float) $v, 2) : $teks($v);
$baris  = static fn (string $label, string $nilai, string $lebar = ''): string => '<div class="min-w-0 ' . $lebar . '"><dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">' . esc($label) . '</dt><dd class="mt-1 text-sm font-medium break-words whitespace-pre-line text-slate-800">' . $nilai . '</dd></div>';
$alamat = static fn (string ...$b): string => implode("\n", array_filter(array_map('trim', $b), static fn ($x) => $x !== ''));

// Tajuk bahagian: ikon huruf bergradien (warna berputar)
$warnaHuruf = ['A' => 'from-sky-500 to-blue-600 shadow-sky-500/25', 'B' => 'from-violet-500 to-purple-600 shadow-violet-500/25', 'C' => 'from-amber-400 to-orange-500 shadow-amber-500/25',
    'D' => 'from-teal-400 to-emerald-600 shadow-emerald-500/25', 'E' => 'from-indigo-500 to-blue-700 shadow-indigo-500/25', 'F' => 'from-cyan-500 to-sky-600 shadow-cyan-500/25',
    'G' => 'from-fuchsia-500 to-pink-600 shadow-fuchsia-500/25', 'H' => 'from-amber-500 to-rose-500 shadow-rose-500/25', 'I' => 'from-slate-500 to-slate-700 shadow-slate-500/25'];
$ikonHuruf = static fn (string $huruf, string $saiz = 'size-9'): string => '<span class="grid ' . $saiz . ' shrink-0 place-items-center rounded-xl bg-linear-to-br ' . ($warnaHuruf[$huruf] ?? $warnaHuruf['I']) . ' text-sm font-bold text-white shadow-md" aria-hidden="true">' . $huruf . '</span>';
$tajuk = static fn (string $id, string $huruf, string $label, string $sub = '', string $kanan = ''): string => '<div class="flex items-center gap-3.5 border-b border-slate-100 px-5 py-4 sm:px-6">' . $ikonHuruf($huruf) . '<div class="min-w-0 flex-1"><h2 id="' . $id . '" class="text-sm font-semibold text-slate-900">' . esc($label) . '</h2>' . ($sub !== '' ? '<p class="mt-0.5 text-xs text-slate-500">' . esc($sub) . '</p>' : '') . '</div>' . $kanan . '</div>';
// Kad berasingan bagi setiap bahagian kecil (ikon bergradien ikut warna huruf bahagian)
$tajukKad = static fn (string $id, string $huruf, string $ikon, string $label, ?int $bil = null, string $sub = ''): string => '<div class="flex items-center gap-3.5 border-b border-slate-100 px-5 py-4 sm:px-6"><span class="grid size-9 shrink-0 place-items-center rounded-xl bg-linear-to-br ' . ($warnaHuruf[$huruf] ?? $warnaHuruf['I']) . ' text-white shadow-md" aria-hidden="true">' . $svg($ikon, 'size-[18px]', '2') . '</span><div class="min-w-0 flex-1"><h2 id="' . $id . '" class="text-sm font-semibold text-slate-900">' . esc($label) . '</h2>' . ($sub !== '' ? '<p class="mt-0.5 text-xs text-slate-500">' . esc($sub) . '</p>' : '') . '</div>' . ($bil !== null ? '<span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 tabular-nums">' . $bil . ' rekod</span>' : '') . '</div>';
$subtajuk = static fn (string $label, int $bil): string => '<h3 class="flex items-center gap-2 px-5 pt-4 pb-2 text-xs font-semibold text-slate-700 sm:px-6">' . esc($label) . '<span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500 tabular-nums">' . $bil . '</span></h3>';
$jadual = static function (array $kepala, array $isi, string $kosong) use ($ikonAmaran, $tiadaIsi, $tandaKosong): string {
    if ($isi === [] && ! $tandaKosong) {
        return '<p class="mx-5 mb-4 rounded-xl border border-dashed border-slate-200 px-4 py-3 text-center text-xs text-slate-400 sm:mx-6">Tiada rekod.</p>';
    }
    if ($isi === []) {
        return '<p class="mx-5 mb-4 flex items-center justify-center gap-1.5 rounded-xl border border-dashed border-amber-300 bg-amber-50/60 px-4 py-3 text-center text-xs font-medium text-amber-700 sm:mx-6"><svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $ikonAmaran . '"/></svg>' . esc($kosong) . '</p>';
    }
    $h = '<div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="border-y border-slate-100 bg-slate-50/80 text-[10px] font-semibold tracking-wider text-slate-500 uppercase"><tr>';
    foreach ($kepala as $i => $k) {
        $h .= '<th scope="col" class="py-2 ' . ($i === 0 ? 'pr-4 pl-5 sm:pl-6' : 'px-4') . '">' . esc($k) . '</th>';
    }
    $h .= '</tr></thead><tbody class="divide-y divide-slate-100">';
    foreach ($isi as $r) {
        $h .= '<tr class="transition-colors hover:bg-sky-50/40">';
        foreach (array_values($r) as $i => $sel) {
            $h .= '<td class="py-2.5 align-top text-slate-700 ' . ($i === 0 ? 'pr-4 pl-5 font-medium text-slate-900 sm:pl-6' : 'px-4') . '">' . (trim(strip_tags((string) $sel)) === '' ? $tiadaIsi() : $sel) . '</td>';
        }
        $h .= '</tr>';
    }

    return $h . '</tbody></table></div>';
};
// Penanda jawapan (sama seperti senarai semak kaunter)
$penanda = static function (?string $v) use ($svg, $D): string {
    [$kelas, $label, $d] = match ((string) $v) {
        '1'     => ['bg-emerald-50 text-emerald-600 ring-emerald-200', 'Ya', $D['ya']],
        '0'     => ['bg-rose-50 text-rose-600 ring-rose-200', 'Tidak', $D['tidak']],
        default => ['bg-slate-50 text-slate-300 ring-slate-200', 'Tiada jawapan', $D['kosong']],
    };

    return '<span class="inline-grid size-6 place-items-center rounded-full ring-1 ring-inset ' . $kelas . '" title="' . $label . '">' . $svg($d) . '<span class="sr-only">' . $label . '</span></span>';
};
$inisial = static function (string $nama): string {
    $kata = array_values(array_filter(preg_split('/\s+/', preg_replace('/\b(SDN|BHD|BERHAD|ENTERPRISE|RESOURCES|&)\b/i', '', $nama) ?? '') ?: []));
    $i    = mb_strtoupper(mb_substr($kata[0] ?? $nama, 0, 1) . mb_substr($kata[1] ?? '', 0, 1));

    return $i !== '' ? $i : '?';
};

$status  = (int) $p['status'];
$roc     = trim((string) $p['NoROC']);
$rocBaru = trim((string) $p['NoROCBaru']);
$sijil   = trim((string) $p['NoSijil']);
$modSyarikat = $peranan === 'syarikat' && ! empty($syarikat);
[$labelStatus, $nada] = SyarikatModel::STATUS[$modSyarikat ? (int) $syarikat['status'] : $status] ?? ['Tidak diketahui', 'slate'];
$gaya = [
    'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'red' => 'bg-rose-50 text-rose-700 ring-rose-200', 'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
    'amber' => 'bg-amber-50 text-amber-800 ring-amber-200', 'blue' => 'bg-sky-50 text-sky-700 ring-sky-200', 'sky' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-200', 'violet' => 'bg-violet-50 text-violet-700 ring-violet-200', 'orange' => 'bg-orange-50 text-orange-700 ring-orange-200',
][$nada] ?? 'bg-slate-100 text-slate-600 ring-slate-200';
$titik = ['emerald' => 'bg-emerald-500', 'red' => 'bg-rose-500', 'rose' => 'bg-rose-500', 'amber' => 'bg-amber-500', 'blue' => 'bg-sky-500', 'sky' => 'bg-sky-500', 'indigo' => 'bg-indigo-500', 'violet' => 'bg-violet-500', 'orange' => 'bg-orange-500'][$nada] ?? 'bg-slate-400';
$hariIni = date('Y-m-d');
$kosong  = (array) (session('semak_kosong') ?? []);
$lama    = (array) (old('semakan') ?? []);
$belumSemak = PenyemakModel::semakanBelumLengkap($semak);
$pembaharuan = in_array($status, StatusPermohonan::PEMBAHARUAN, true); // diluluskan terus oleh penyemak, tanpa pelulus
$navigasi = ['latar' => 'Latar Belakang', 'perniagaan' => 'Perniagaan', 'dokumen' => 'Dokumen', 'pendaftaran' => 'Pendaftaran', 'senarai-semak' => 'Senarai Semak', 'pihak-ketiga' => 'Pihak Ketiga', 'keputusan' => 'Keputusan Penyemak'] + (! $pembaharuan && ($peranan === 'pelulus' || $keputusanPelulus !== null) ? ['pelulus' => 'Keputusan Pelulus'] : []) + ['rekod' => 'Rekod Urusan'];
$semakanKemaskini = in_array($status, PenyemakModel::STATUS_SEMAKAN_KEMASKINI, true);

// Tarikh terkini setiap jenis urusan (untuk penunjuk aliran)
$tarikhUrusan = [];
foreach ($rekod as $r) {
    $j = (string) $r['jenis'];
    if (! isset($tarikhUrusan[$j]) || (string) $r['tarikhmasa'] > $tarikhUrusan[$j]) {
        $tarikhUrusan[$j] = (string) $r['tarikhmasa'];
    }
}
$namaUrusan  = static fn (array $r): string => PenyemakModel::AKTIVITI[$r['jenis']] ?? ucwords(strtolower((string) $r['jenis']));
$tarikhJenis = static fn (string ...$jenis): string => $tarikh(max(array_map(static fn ($j) => $tarikhUrusan[$j] ?? '', $jenis)) ?: null);

// Penunjuk aliran: [label, keterangan, selesai|semasa|gagal|akan]
if ($semakanKemaskini || $status === PenyemakModel::STATUS_DIBUKA_KEMASKINI) {
    $langkah = [
        ['Syarikat Aktif', $sijil, 'selesai'],
        ['Kemas Kini', $status === PenyemakModel::STATUS_DIBUKA_KEMASKINI ? 'Sedang dikemas kini' : $tarikh($p['TarikhKemaskini'] ?? null), $status === PenyemakModel::STATUS_DIBUKA_KEMASKINI ? 'semasa' : 'selesai'],
        ['Pelulus', $semakanKemaskini ? 'Menunggu keputusan' : '', $semakanKemaskini ? 'semasa' : 'akan'],
    ];
} elseif ($pembaharuan) {
    $hantar  = in_array($status, [StatusPermohonan::BAHARU_DIHANTAR, StatusPermohonan::BAHARU_DITERIMA, StatusPermohonan::BAHARU_DIPULANG], true);
    $terima  = in_array($status, [StatusPermohonan::BAHARU_DITERIMA, StatusPermohonan::BAHARU_DIPULANG], true);
    $langkah = [
        ['Bayaran', $tarikhJenis('BAYARAN'), 'selesai'],
        ['Dihantar', $hantar ? $tarikhJenis('PEMBAHARUAN') : 'Sedang dikemas kini', $hantar ? 'selesai' : 'semasa'],
        ['Kaunter', $terima ? $tarikhJenis('SAH TERIMA DOKUMEN') : ($hantar ? 'Menunggu penerimaan' : ''), $terima ? 'selesai' : ($hantar ? 'semasa' : 'akan')],
        ['Penyemak', match ($status) { StatusPermohonan::BAHARU_DITERIMA => 'Sedang disemak', StatusPermohonan::BAHARU_DIPULANG => 'Tidak lengkap', default => '' }, match ($status) { StatusPermohonan::BAHARU_DITERIMA => 'semasa', StatusPermohonan::BAHARU_DIPULANG => 'gagal', default => 'akan' }],
        ['Aktif', '', 'akan'],
    ];
} else {
    $tahap = [11 => 5, 99 => 6][$status] ?? $status;
    // Status 4: dipulangkan oleh pelulus (TOLAK) atau penyemak (TIDAK LENGKAP), mengikut keputusan terkini
    $olehPelulus = $tahap === 4 && ($tarikhUrusan['TOLAK'] ?? '') > ($tarikhUrusan['TIDAK LENGKAP'] ?? '');
    $langkah = [
        ['Dihantar', $tarikh($p['Hantar'] ?? null), $tahap >= 1 ? 'selesai' : 'semasa'],
        ['Kaunter', $tahap === 1 ? 'Menunggu penerimaan' : $tarikhJenis('SAH TERIMA DOKUMEN'), match (true) { $tahap <= 0 => 'akan', $tahap === 1 => 'semasa', default => 'selesai' }],
        ['Penyemak', match (true) { $tahap === 2 => 'Sedang disemak', $tahap === 4 && ! $olehPelulus => 'Tidak lengkap', default => $tarikhJenis('LENGKAP', 'TIDAK LENGKAP') }, match (true) { $tahap === 2 => 'semasa', $tahap === 4 && ! $olehPelulus => 'gagal', $tahap >= 3 => 'selesai', default => 'akan' }],
        ['Pelulus', match (true) { $tahap === 3 => 'Menunggu keputusan', $olehPelulus => 'Dipulangkan', $tahap >= 5 => $tarikhJenis('LULUS'), default => '' }, match (true) { $tahap === 3 => 'semasa', $olehPelulus => 'gagal', $tahap >= 5 => 'selesai', default => 'akan' }],
    ];
}

// Bahagian semakan (seperti langkah permohonan di akaun pemohon)
$bilSemakTab  = count(array_filter(KaunterModel::medanSemak(), static fn ($m) => in_array((string) ($lama[$m] ?? ($semak[$m . '_Penyemak'] ?? '')), ['0', '1'], true)));
$jumlahSemakTab = count(KaunterModel::medanSemak());
$bilFail      = count(array_filter(PermohonanModel::DOKUMEN, static fn ($d) => trim((string) ($daftar[$d[2]] ?? '')) !== ''));
$semakSiap    = $belumSemak === [] && $bilSemakTab === $jumlahSemakTab;
// kunci => [tajuk, ikon, keterangan, status (HTML), siap]
$amaran = '<span class="font-semibold text-amber-600">Menunggu tindakan anda</span>';
$tindakanSaya = $boleh || $bolehLulus;
$tabs = ($modSyarikat ? [
    'sijil' => ['Sijil & Akaun', 'M9 12l2 2 4-4M12 2l2.4 2.1 3.2-.3.8 3.1 2.8 1.6-1.2 3 1.2 3-2.8 1.6-.8 3.1-3.2-.3L12 22l-2.4-2.1-3.2.3-.8-3.1L2.8 15.5 4 12.5l-1.2-3 2.8-1.6.8-3.1 3.2.3z', 'Sijil pendaftaran PAIP, tarikh sah pendaftaran agensi dan akaun pemohon.', SyarikatModel::sijilSah($syarikat) ? 'Sijil masih sah' : '<span class="font-semibold text-rose-600">Tidak sah / tamat</span>', SyarikatModel::sijilSah($syarikat)],
] : []) + [
    'latar'       => ['Maklumat Latar Belakang', 'M4 21V7l8-4 8 4v14M9 21v-5h6v5M9 10h.01M15 10h.01', 'Butiran pendaftaran, alamat dan perhubungan syarikat seperti yang diisi oleh pemohon.', esc((string) ($p['nama_organisasi'] ?? '') ?: 'Untuk disemak'), false],
    'perniagaan'  => ['Maklumat Perniagaan', 'M3 3v18h18M7 15l4-4 3 3 5-6', 'Kewangan syarikat, pemilik saham, pengarah, projek dan pelanggan utama.', count($senarai['projek']) . ' projek · ' . count($senarai['pengarah']) . ' pengarah', false],
    'dokumen'     => ['Dokumen', 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5', 'Sijil yang dimuat naik oleh pemohon beserta tarikh sah.', $bilFail . ' fail dimuat naik', false],
    'pendaftaran' => ['Maklumat Pendaftaran', 'M9 12l2 2 4-4M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'Kod bidang KKM, gred CIDB, permit SPAN dan lesen Suruhanjaya Tenaga.', 'KKM ' . count($kkm) . ' · CIDB ' . count($cidb) . ' · SPAN ' . count($span), false],
    'senarai-semak' => ['Senarai Semak', 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11', $boleh ? 'Bandingkan jawapan pemohon dan kaunter, kemudian tandakan semakan penyemak.' : 'Jawapan pemohon, kaunter dan penyemak bagi setiap dokumen sokongan.',
        $semakSiap ? ($boleh ? 'Telah disimpan' : 'Telah disemak') : '<span data-kiraan-tab-semak>' . $bilSemakTab . '</span>/' . $jumlahSemakTab . ' ditanda', $semakSiap],
    'pihak-ketiga'  => ['Pihak Ketiga', 'M21 21l-4.3-4.3M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14Z', 'Hasil semakan dengan agensi berkaitan (SSM, KKM, CIDB, SPAN, SPRM).', $pihakKetiga !== [] ? count($pihakKetiga) . ' semakan' : 'Tiada semakan', $pihakKetiga !== []],
    'keputusan'   => ['Keputusan Penyemak', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10zM9 12l2 2 4-4', $pembaharuan ? 'Lengkap: pembaharuan diluluskan dan syarikat aktif semula. Tidak lengkap: dipulangkan kepada pemohon.' : 'Lengkap: dihantar kepada pelulus. Tidak lengkap: dipulangkan kepada pemohon.',
        $boleh ? $amaran : ($keputusan !== null ? esc(ucwords(strtolower((string) $keputusan['jenis']))) : 'Belum ada keputusan'), ! $boleh && $keputusan !== null],
] + (isset($navigasi['pelulus']) ? [
    'pelulus'     => ['Keputusan Pelulus', 'M9 12l2 2 4-4M12 2l2.4 2.1 3.2-.3.8 3.1 2.8 1.6-1.2 3 1.2 3-2.8 1.6-.8 3.1-3.2-.3L12 22l-2.4-2.1-3.2.3-.8-3.1L2.8 15.5 4 12.5l-1.2-3 2.8-1.6.8-3.1 3.2.3z', $semakanKemaskini ? 'Kemas kini maklumat syarikat berdaftar.' : 'Lulus: pemohon membuat bayaran. Tolak: dipulangkan kepada pemohon.',
        $bolehLulus ? $amaran : ($keputusanPelulus !== null ? ($keputusanPelulus['jenis'] === 'LULUS' ? 'Lulus' : 'Tolak') : 'Belum ada keputusan'), ! $bolehLulus && $keputusanPelulus !== null],
] : []);
$kunciTab = array_keys($tabs);

// Penunjuk semakan: perkara yang perlu perhatian (dikesan automatik) bagi setiap bahagian
$sudahTamat = static fn ($t): bool => is_string($t) && $t > '1000-01-01' && $t !== PermohonanModel::TIADA_TARIKH_TAMAT && $t < $hariIni;
$perhatian = array_fill_keys($kunciTab, []);
$bilIsu    = array_fill_keys($kunciTab, 0); // bilangan medan/dokumen sebenar bagi lencana
foreach (PermohonanModel::DOKUMEN as [, $singkat, $medanFail, $medanTarikh]) {
    if (trim((string) ($daftar[$medanFail] ?? '')) !== '' && $sudahTamat($daftar[$medanTarikh] ?? null)) {
        $bilIsu['dokumen']++;
        $perhatian['dokumen'][] = 'Sijil ' . $singkat . ' telah tamat tempoh (' . $tarikh($daftar[$medanTarikh]) . ').';
    }
}
foreach ($span as $r) {
    if ($sudahTamat($r['SahSehingga'] ?? null)) {
        $bilIsu['pendaftaran']++;
        $perhatian['pendaftaran'][] = 'Permit SPAN ' . trim((string) $r['NoPermit']) . ' telah tamat tempoh (' . $tarikh($r['SahSehingga']) . ').';
    }
}
if ((string) ($daftar['ST'] ?? '') === '1' && $sudahTamat($daftar['SahTempohHinggaTNB'] ?? null)) {
    $bilIsu['pendaftaran']++;
    $perhatian['pendaftaran'][] = 'Lesen Suruhanjaya Tenaga telah tamat tempoh (' . $tarikh($daftar['SahTempohHinggaTNB']) . ').';
}
$bilBeza = count(array_filter(KaunterModel::medanSemak(), static fn ($m) => in_array((string) ($semak[$m] ?? ''), ['0', '1'], true)
    && in_array((string) ($semak[$m . '_Kaunter'] ?? ''), ['0', '1'], true) && (string) $semak[$m] !== (string) $semak[$m . '_Kaunter']));
if ($bilBeza > 0) {
    $bilIsu['senarai-semak'] += $bilBeza;
    $perhatian['senarai-semak'][] = $bilBeza . ' dokumen dengan jawapan pemohon dan kaunter yang berbeza.';
}
if ($pihakKetiga === [] && $boleh) {
    $bilIsu['pihak-ketiga']++;
    $perhatian['pihak-ketiga'][] = 'Belum ada semakan dengan agensi berkaitan.';
}
$kosongMedan = static fn (array $m): array => array_keys(array_filter($m, static fn ($v) => trim((string) $v) === ''));
$senaraiKosong = static fn (string $jenis, array $label): string => $jenis . ' tidak diisi: ' . implode(', ', $label) . '.';
$medanLatar = $kosongMedan([
    'Jenis no. pendaftaran' => $p['nama_jenis_pendaftaran'] ?? '', 'No. pendaftaran' => $roc, 'No. daftar baru' => $rocBaru, 'No. TIN' => $p['NoTIN'] ?? '',
    'Tarikh penubuhan' => $tarikh($p['TarikhPenubuhan'] ?? null), 'Kategori' => $p['nama_kategori'] ?? '', 'Jenis organisasi' => $p['nama_organisasi'] ?? '',
    'Keterangan perniagaan' => $p['Keterangan'] ?? '', 'Alamat syarikat' => $p['AlamatSyarikat'] ?? '', 'Alamat perniagaan' => $p['AlamatPerniagaan'] ?? '',
    'E-mel' => $p['Email'] ?? '', 'No. telefon / faks' => trim(($p['NoTel'] ?? '') . ($p['NoFax'] ?? '')), 'No. telefon bimbit' => $p['NoTelBimbit'] ?? '',
    'Pegawai untuk dihubungi' => $p['NamaPegawai'] ?? '',
]);
if ($tandaKosong && $medanLatar !== []) {
    $bilIsu['latar'] += count($medanLatar);
    $perhatian['latar'][] = $senaraiKosong(count($medanLatar) . ' medan', $medanLatar);
}
$medanNiaga = $kosongMedan([
    'Dagangan tahunan' => $perniagaan['DaganganTahunanSyarikat'] ?? '', 'Modal berbayar' => $perniagaan['ModalBerbayar'] ?? '', 'Taraf Bumiputera' => $perniagaan['TarafBumiputra'] ?? '',
    'Milik Bumiputera' => $perniagaan['PeratusanMilikBumiputra'] ?? '', 'Bank utama' => $perniagaan['BankUtama'] ?? '',
    'Cawangan / no. akaun' => trim(($perniagaan['cawanganBank'] ?? '') . ($perniagaan['NoAkaun'] ?? '')), 'Kemudahan kredit' => $perniagaan['KemudahanKredit'] ?? '',
]);
if ($tandaKosong && $medanNiaga !== []) {
    $bilIsu['perniagaan'] += count($medanNiaga);
    $perhatian['perniagaan'][] = $senaraiKosong(count($medanNiaga) . ' medan', $medanNiaga);
}
$senaraiNiaga = array_keys(array_filter(['Pemilik saham' => 'pemilik-saham', 'Pengarah' => 'pengarah', 'Projek utama' => 'projek', 'Pelanggan utama' => 'pelanggan'], static fn ($k) => ($senarai[$k] ?? []) === []));
if ($tandaKosong && $senaraiNiaga !== []) {
    $bilIsu['perniagaan'] += count($senaraiNiaga);
    $perhatian['perniagaan'][] = $senaraiKosong('Senarai', $senaraiNiaga);
}
$tiadaFail = array_values(array_map(static fn ($d) => $d[1], array_filter(PermohonanModel::DOKUMEN, static fn ($d) => trim((string) ($daftar[$d[2]] ?? '')) === '')));
if ($tandaKosong && $tiadaFail !== []) {
    $bilIsu['dokumen'] += count($tiadaFail);
    $perhatian['dokumen'][] = count($tiadaFail) . ' dokumen tidak dimuat naik: ' . implode(', ', $tiadaFail) . '.';
}
$senaraiDaftar = array_keys(array_filter(['Kod bidang KKM' => $kkm, 'CIDB' => $cidb, 'Permit SPAN' => $span], static fn ($v) => $v === []));
if (! in_array((string) ($daftar['ST'] ?? ''), ['0', '1'], true)) {
    $senaraiDaftar[] = 'Lesen Suruhanjaya Tenaga';
}
if ($tandaKosong && $senaraiDaftar !== []) {
    $bilIsu['pendaftaran'] += count($senaraiDaftar);
    $perhatian['pendaftaran'][] = $senaraiKosong('Maklumat', $senaraiDaftar);
}
$bilPerhatian = array_sum($bilIsu);
// Bahagian yang ditanda "telah disemak" oleh pegawai (disimpan dalam pelayar); keputusan tidak dikira
$bahagianSemak = array_values(array_diff($kunciTab, ['keputusan', 'pelulus']));
$pantauSemak   = $tindakanSaya;
$tabAwal  = $modSyarikat ? 'sijil' : ($kosong !== [] ? 'senarai-semak' : 'latar');
$anak = '<svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-4.22a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>';
$bukaPanel = static function (string $k) use ($tabs, $kunciTab, $tabAwal, $svg, $perhatian): string {
    [$tajukTab, $ikon, $ket] = $tabs[$k];
    $amaran = $perhatian[$k] === [] ? '' : '<div class="mb-6 flex gap-3 rounded-2xl bg-amber-50 px-4 py-3 ring-1 ring-amber-200/70" role="note">'
        . '<span class="grid size-7 shrink-0 place-items-center rounded-full bg-amber-100 text-amber-600">' . $svg('M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z', 'size-3.5', '2.2') . '</span>'
        . '<div class="text-sm text-amber-900"><p class="font-semibold">Perlu perhatian</p><ul class="mt-0.5 list-disc space-y-0.5 pl-4 text-xs text-amber-800">'
        . implode('', array_map(static fn ($x) => '<li>' . esc($x) . '</li>', $perhatian[$k])) . '</ul></div></div>';

    return '<div id="panel-' . $k . '" role="tabpanel" aria-labelledby="tab-' . $k . '" data-tab-panel="' . $k . '" tabindex="-1" class="outline-none" ' . ($k === $tabAwal ? '' : 'hidden') . '>'
        . '<div class="mb-6 flex items-start gap-4"><span class="ikon-lembut size-11 shrink-0 !rounded-2xl">' . $svg($ikon, 'size-5', '1.8') . '</span><div>'
        . '<p class="text-xs font-semibold tracking-wider text-sky-600 uppercase">Bahagian ' . (array_search($k, $kunciTab, true) + 1) . ' daripada ' . count($kunciTab) . '</p>'
        . '<h2 class="mt-0.5 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">' . esc($tajukTab) . '</h2>'
        . '<p class="mt-1 text-sm text-slate-500">' . esc($ket) . '</p></div></div>' . $amaran;
};
$tutupPanel = static function (string $k) use ($tabs, $kunciTab, $kembali, $anak, $svg, $pantauSemak, $bahagianSemak): string {
    $i       = array_search($k, $kunciTab, true);
    $sebelum = $kunciTab[$i - 1] ?? null;
    $selepas = $kunciTab[$i + 1] ?? null;
    $h  = '<div class="sticky bottom-4 z-30 mt-8"><div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white/90 p-2.5 shadow-[0_12px_32px_-12px_rgba(15,23,42,.28)] backdrop-blur">';
    $h .= $sebelum !== null
        ? '<button type="button" data-tab-pergi="' . $sebelum . '" class="btn-lembut !px-3 sm:!px-4"><span class="rotate-180">' . $anak . '</span><span class="hidden sm:inline">Sebelumnya</span><span class="sr-only sm:hidden">Sebelumnya</span></button>'
        : '<a href="' . esc($kembali, 'attr') . '" class="btn-lembut !px-3 sm:!px-4">Kembali ke senarai</a>';
    if ($pantauSemak && in_array($k, $bahagianSemak, true)) {
        $h .= '<button type="button" data-tanda-bahagian="' . $k . '" aria-pressed="false" class="group/tanda ml-auto inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-50 aria-pressed:bg-emerald-50 aria-pressed:text-emerald-700 aria-pressed:ring-emerald-300">'
            . '<span class="grid size-5 place-items-center rounded-md ring-1 ring-slate-300 transition group-aria-pressed/tanda:bg-emerald-500 group-aria-pressed/tanda:text-white group-aria-pressed/tanda:ring-emerald-500">' . $svg('m5 12 5 5L20 7', 'size-3.5 opacity-0 group-aria-pressed/tanda:opacity-100', '3') . '</span>'
            . '<span class="hidden sm:inline group-aria-pressed/tanda:hidden">Tanda telah disemak</span><span class="hidden sm:group-aria-pressed/tanda:inline">Telah disemak</span><span class="sm:hidden">Disemak</span></button>';
    }
    $h .= $selepas !== null
        ? '<button type="button" data-tab-pergi="' . $selepas . '" class="btn-gelap"><span class="hidden sm:inline">Seterusnya: ' . esc($tabs[$selepas][0]) . '</span><span class="sm:hidden">Seterusnya</span>' . $anak . '</button>'
        : '<a href="' . esc($kembali, 'attr') . '" class="btn-gelap">Kembali ke senarai</a>';

    return $h . '</div></div></div>';
};

$info = $modSyarikat ? [
    'No. Sijil'        => trim((string) $syarikat['NoSijil']) ?: '—',
    'No. Pendaftaran'  => ($rocBaru ?: $roc) ?: '—',
    'Kategori'         => (string) ($syarikat['nama_kategori'] ?? '') ?: '—',
    'Sah Hingga'       => $tarikh($syarikat['TarikhTamat'] ?? null) ?: '—',
    'Kemas Kini Terakhir' => $tarikh($syarikat['TarikhKemaskini'] ?? null) ?: '—',
] : [
    'No. Pendaftaran'  => ($rocBaru ?: $roc) ?: '—',
    'No. Rujukan'      => (string) $p['NoRujukan'] ?: '—',
    'Kategori'         => (string) ($p['nama_kategori'] ?? '') ?: '—',
    'Jenis Organisasi' => (string) ($p['nama_organisasi'] ?? '') ?: '—',
    'Tarikh Dihantar'  => $tarikh($p['Hantar'] ?? null, true) ?: '—',
];
?>
<!-- ============ Kepala ============ -->
<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-900">
        <?= $svg('m15 18-6-6 6-6', 'size-4', '2') ?>
        <?= $modSyarikat ? 'Senarai syarikat' : 'Kembali ke senarai' ?>
    </a>
</div>

<section class="dash-masuk relative mt-3 overflow-hidden rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_12px_32px_-12px_rgba(15,23,42,.12)] ring-1 ring-slate-200/80" style="--d:40ms" aria-labelledby="tajuk-syarikat">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60rem_20rem_at_100%_0%,rgba(14,165,233,.10),transparent_60%),radial-gradient(40rem_16rem_at_0%_0%,rgba(99,102,241,.07),transparent_60%)]" aria-hidden="true"></div>
    <div class="relative flex items-start gap-4 p-5 sm:items-center sm:gap-5 sm:p-6">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-linear-to-br from-sky-500 to-indigo-600 text-base font-bold tracking-wide text-white shadow-lg shadow-sky-500/30 sm:size-14 sm:text-lg" aria-hidden="true"><?= esc($inisial((string) $p['NamaSyarikat'])) ?></span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset <?= $gaya ?>">
                    <span class="size-1.5 rounded-full <?= $titik ?>" aria-hidden="true"></span><?= esc($labelStatus) ?>
                </span>
                <?php if ($modSyarikat): ?>
                    <span class="inline-flex items-center rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-slate-200 ring-inset">No. Sijil · <?= esc(trim((string) $syarikat['NoSijil'])) ?></span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset <?= (string) $syarikat['Lock'] === '1' ? 'bg-slate-100 text-slate-600 ring-slate-200' : 'bg-amber-50 text-amber-800 ring-amber-200' ?>"><?= (string) $syarikat['Lock'] === '1' ? 'Akses dikunci' : 'Akses kemas kini dibuka' ?></span>
                <?php else: ?>
                    <span class="inline-flex items-center rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-slate-200 ring-inset"><?= $sijil !== '' ? 'Pembaharuan · ' . esc($sijil) : 'Permohonan Baru' ?></span>
                <?php endif ?>
            </div>
            <h1 id="tajuk-syarikat" class="mt-2 text-xl font-bold tracking-tight break-words text-slate-900 uppercase sm:text-2xl"><?= esc((string) $p['NamaSyarikat']) ?></h1>
            <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                <span class="inline-flex items-center gap-1.5"><?= $svg('M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z', 'size-3.5 text-slate-400', '2') ?><span class="font-medium text-slate-700"><?= esc((string) $p['NamaPegawai'] ?: '—') ?></span><?php if (trim((string) $p['Jawatan']) !== ''): ?><span>· <?= esc((string) $p['Jawatan']) ?></span><?php endif ?></span>
                <?php if (trim((string) $p['NoTelBimbit']) !== ''): ?>
                    <a href="tel:<?= esc(preg_replace('/[^\d+]/', '', (string) $p['NoTelBimbit']), 'attr') ?>" class="inline-flex items-center gap-1.5 hover:text-sky-700"><?= $svg('M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2Z', 'size-3.5 text-slate-400', '2') ?><?= esc((string) $p['NoTelBimbit']) ?></a>
                <?php endif ?>
                <?php if (trim((string) $p['Email']) !== ''): ?>
                    <a href="mailto:<?= esc((string) $p['Email'], 'attr') ?>" class="inline-flex min-w-0 items-center gap-1.5 hover:text-sky-700"><?= $svg('M4 4h16v16H4zM22 6l-10 7L2 6', 'size-3.5 shrink-0 text-slate-400', '2') ?><span class="truncate"><?= esc((string) $p['Email']) ?></span></a>
                <?php endif ?>
            </div>
        </div>
        <?php if ($modSyarikat): ?>
            <div class="hidden shrink-0 flex-col gap-2 sm:flex lg:flex-row">
                <a href="<?= url_to('manager.syarikat.cetak.sijil', (int) $syarikat['vid']) ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-xl bg-linear-to-r from-emerald-500 to-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-500/25 transition hover:brightness-110"><?= $svg('M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z', 'size-4', '2') ?>Cetak Sijil<span class="sr-only"> (tab baharu)</span></a>
                <a href="<?= url_to('manager.syarikat.cetak.permohonan', (int) $syarikat['vid']) ?>" target="_blank" rel="noopener" class="btn-gelap justify-center"><?= $svg('M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z', 'size-4', '2') ?>Cetak Permohonan<span class="sr-only"> (tab baharu)</span></a>
            </div>
        <?php endif ?>
    </div>
    <?php if ($modSyarikat): ?>
        <div class="relative grid grid-cols-2 gap-2 px-5 pb-5 sm:hidden">
            <a href="<?= url_to('manager.syarikat.cetak.sijil', (int) $syarikat['vid']) ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-linear-to-r from-emerald-500 to-teal-600 px-3 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-500/25"><?= $svg('M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z', 'size-4', '2') ?>Cetak Sijil</a>
            <a href="<?= url_to('manager.syarikat.cetak.permohonan', (int) $syarikat['vid']) ?>" target="_blank" rel="noopener" class="btn-gelap justify-center !px-3"><?= $svg('M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z', 'size-4', '2') ?>Cetak Permohonan</a>
        </div>
    <?php endif ?>

    <ol class="relative flex items-start border-t border-slate-100 px-5 py-4 sm:px-6" aria-label="Aliran permohonan">
        <?php foreach ($langkah as $i => [$lbl, $ket, $keadaan]): $akhir = $i === count($langkah) - 1; ?>
            <li class="relative flex min-w-0 flex-1 flex-col items-center text-center" <?= $keadaan === 'semasa' ? 'aria-current="step"' : '' ?>>
                <?php if (! $akhir): ?>
                    <span class="absolute top-3.5 left-1/2 h-0.5 w-full <?= $keadaan === 'selesai' ? 'bg-linear-to-r from-emerald-400 ' . ($langkah[$i + 1][2] === 'selesai' ? 'to-emerald-400' : ($langkah[$i + 1][2] === 'gagal' ? 'to-rose-400' : 'to-sky-400')) : 'bg-slate-200' ?>" aria-hidden="true"></span>
                <?php endif ?>
                <span class="relative grid size-7 place-items-center rounded-full text-[11px] font-bold
                    <?= match ($keadaan) {
                        'selesai' => 'bg-emerald-500 text-white shadow-md shadow-emerald-500/30',
                        'gagal'   => 'bg-rose-500 text-white shadow-md shadow-rose-500/30',
                        'semasa'  => 'bg-white text-sky-600 ring-2 ring-sky-500 shadow-md shadow-sky-500/25',
                        default   => 'bg-white text-slate-400 ring-1 ring-slate-200',
                    } ?>">
                    <?php if ($keadaan === 'semasa'): ?><span class="absolute inset-0 animate-ping rounded-full ring-2 ring-sky-400 opacity-40" aria-hidden="true"></span><?php endif ?>
                    <?= match ($keadaan) { 'selesai' => $svg($D['ya'], 'size-3.5', '3'), 'gagal' => $svg($D['tidak'], 'size-3.5', '3'), default => $i + 1 } ?>
                </span>
                <span class="mt-2 text-xs font-semibold <?= $keadaan === 'akan' ? 'text-slate-400' : 'text-slate-800' ?>"><?= esc($lbl) ?></span>
                <?php if ($ket !== ''): ?><span class="mt-0.5 hidden max-w-full truncate text-[11px] <?= $keadaan === 'gagal' ? 'font-medium text-rose-600' : 'text-slate-500' ?> sm:block"><?= esc($ket) ?></span><?php endif ?>
                <span class="sr-only"><?= match ($keadaan) { 'selesai' => '(selesai)', 'gagal' => '(tidak berjaya)', 'semasa' => '(peringkat semasa)', default => '(belum)' } ?></span>
            </li>
        <?php endforeach ?>
    </ol>

    <dl class="relative grid grid-cols-2 border-t border-slate-100 bg-slate-50/60 sm:grid-cols-3 lg:grid-cols-5 lg:divide-x lg:divide-slate-100">
        <?php foreach ($info as $k => $v): ?>
            <div class="min-w-0 px-5 py-3.5 sm:px-6">
                <dt class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase"><?= esc($k) ?></dt>
                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800" title="<?= esc($v, 'attr') ?>"><?= esc($v) ?></dd>
            </div>
        <?php endforeach ?>
    </dl>
</section>

<!-- ============ Bahagian semakan (navigasi langkah seperti akaun pemohon) ============ -->
<div id="mula-tab" class="scroll-mt-20"></div>
<div class="mt-8 grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[16rem_minmax(0,1fr)] lg:grid-rows-[auto_1fr] lg:gap-x-8">
    <aside class="dash-masuk min-w-0 lg:col-start-1 lg:row-start-1" style="--d:120ms">
        <?php if ($pantauSemak): ?>
            <!-- Penunjuk kemajuan semakan -->
            <div data-kemajuan-semakan="<?= esc('semakan:' . $peranan . ':' . (int) $p['vid'], 'attr') ?>" data-jumlah="<?= count($bahagianSemak) ?>" <?= $semakSiap ? 'data-auto="senarai-semak"' : '' ?>
                 class="group/kemajuan mb-3 overflow-hidden rounded-3xl bg-linear-to-br from-slate-900 to-slate-800 p-4 text-white shadow-lg shadow-slate-900/20 lg:mb-4">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Kemajuan semakan anda</p>
                    <span class="hidden rounded-full bg-emerald-400/15 px-2 py-0.5 text-[10px] font-bold text-emerald-300 group-data-[lengkap]/kemajuan:inline">SEDIA</span>
                </div>
                <p class="mt-1.5 flex items-baseline gap-1"><span class="text-2xl font-bold tabular-nums" data-kemajuan-bil>0</span><span class="text-sm text-slate-400">/ <?= count($bahagianSemak) ?> bahagian disemak</span></p>
                <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-white/10"><div class="h-full w-0 rounded-full bg-linear-to-r from-sky-400 to-emerald-400 transition-all duration-500" data-kemajuan-bar></div></div>
                <?php if ($bilPerhatian > 0): ?>
                    <p class="mt-3 flex items-center gap-1.5 text-xs text-amber-300"><?= $svg('M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z', 'size-3.5 shrink-0', '2.2') ?><?= $bilPerhatian ?> perkara perlu perhatian</p>
                <?php endif ?>
                <p class="mt-3 text-xs text-slate-400 group-data-[lengkap]/kemajuan:hidden">Tanda setiap bahagian selepas disemak menggunakan butang di bar bawah.</p>
                <button type="button" data-tab-pergi="<?= $bolehLulus ? 'pelulus' : 'keputusan' ?>" class="mt-3 hidden w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-500 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-400 group-data-[lengkap]/kemajuan:inline-flex">Teruskan ke keputusan<?= $anak ?></button>
            </div>
        <?php endif ?>
        <nav aria-label="Bahagian semakan permohonan" data-tab-kumpulan>
            <div role="tablist" aria-orientation="vertical" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 lg:mx-0 lg:flex-col lg:gap-1 lg:overflow-visible lg:rounded-3xl lg:border lg:border-slate-200/80 lg:bg-white lg:p-2.5 lg:shadow-[0_1px_2px_rgba(15,23,42,.04)]">
                <?php $no = 0; foreach ($tabs as $k => [$lbl, , , $statusTab, $siapTab]): $no++; $aktif = $k === $tabAwal;
                    // Bila kemajuan dipantau, tanda ✓ hanya untuk bahagian yang ditanda pegawai (senarai semak tersimpan ditanda automatik)
                    $siapTab = $siapTab && ! ($pantauSemak && in_array($k, $bahagianSemak, true)); ?>
                    <button type="button" role="tab" id="tab-<?= $k ?>" aria-controls="panel-<?= $k ?>" aria-selected="<?= $aktif ? 'true' : 'false' ?>" tabindex="<?= $aktif ? '0' : '-1' ?>" data-tab="<?= $k ?>"
                            class="group flex shrink-0 items-center gap-3 rounded-2xl bg-white px-3 py-2.5 text-left ring-1 ring-slate-200 transition hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:outline-none aria-selected:bg-sky-50 aria-selected:ring-sky-200 lg:bg-transparent lg:ring-0 lg:aria-selected:ring-1">
                        <span class="relative grid size-9 shrink-0 place-items-center rounded-full text-sm font-bold transition
                            <?= $siapTab ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-white group-hover:ring-1 group-hover:ring-slate-200 group-aria-selected:bg-white group-aria-selected:text-sky-600 group-aria-selected:ring-2 group-aria-selected:ring-sky-500 group-data-disemak:bg-emerald-500 group-data-disemak:text-white group-data-disemak:ring-0' ?>">
                            <?php if ($siapTab): ?><?= $svg('m5 12 5 5L20 7', 'size-4', '3') ?><?php else: ?><span class="group-data-disemak:hidden"><?= $no ?></span><?= $svg('m5 12 5 5L20 7', 'hidden size-4 group-data-disemak:block', '3') ?><?php endif ?>
                            <?php if ($perhatian[$k] !== []): ?><span class="absolute -top-1 -right-1 grid h-4 min-w-4 place-items-center rounded-full bg-amber-500 px-1 text-[10px] font-bold text-white ring-2 ring-white" title="<?= $bilIsu[$k] ?> perkara perlu perhatian"><?= min($bilIsu[$k], 99) ?></span><?php endif ?>
                        </span>
                        <span class="min-w-0 leading-tight">
                            <span class="block text-sm font-semibold whitespace-nowrap text-slate-800 group-aria-selected:text-sky-900 lg:whitespace-normal"><?= esc($lbl) ?></span>
                            <span class="mt-0.5 block text-xs whitespace-nowrap <?= $siapTab ? 'text-emerald-600' : 'text-slate-400' ?>"><?= $statusTab ?></span>
                        </span>
                    </button>
                <?php endforeach ?>
            </div>
        </nav>
    </aside>

    <div class="min-w-0 lg:col-start-2 lg:row-span-2 lg:row-start-1">
<?php if ($modSyarikat):
    $sy   = $syarikat;
    $sah  = SyarikatModel::sijilSah($sy);
    $agensi = ['SSM' => 'ssmValidDate', 'CIDB' => 'cidbValidDate', 'KKM' => 'kkmValidDate', 'SPAN' => 'spanValidDate', 'PKK' => 'pkkValidDate', 'SPKK' => 'spkkValidDate', 'TNB / ST' => 'tnbValidDate'];
?>
<?= $bukaPanel('sijil') ?>
<div class="space-y-6">
    <!-- Sijil PAIP -->
    <section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:60ms" aria-labelledby="tajuk-sijil">
        <?= $tajukKad('tajuk-sijil', 'A', 'M9 12l2 2 4-4M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'Sijil PAIP', null, 'Pendaftaran pembekal Pengurusan Air Pahang Berhad.') ?>
        <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
            <span class="grid size-14 shrink-0 place-items-center rounded-2xl <?= $sah ? 'bg-emerald-500 shadow-emerald-500/30' : 'bg-rose-500 shadow-rose-500/30' ?> text-white shadow-lg"><?= $svg($sah ? $D['ya'] : $D['tidak'], 'size-7', '2.5') ?></span>
            <div class="min-w-0 flex-1">
                <p class="text-lg font-bold <?= $sah ? 'text-emerald-700' : 'text-rose-700' ?>"><?= $sah ? 'Sijil masih sah' : 'Sijil tidak sah / tamat' ?></p>
                <p class="font-mono text-sm text-slate-500">No. Sijil <?= esc(trim((string) $sy['NoSijil'])) ?></p>
            </div>
        </div>
        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 border-t border-slate-100 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
            <?= $baris('Tarikh daftar', $teks($tarikh($sy['TarikhPendaftaran'] ?? null))) ?>
            <?= $baris('Tarikh mula', $teks($tarikh($sy['TarikhMula'] ?? null))) ?>
            <?= $baris('Tarikh tamat', $teks($tarikh($sy['TarikhTamat'] ?? null))) ?>
            <?= $baris('Kemas kini terakhir', $teks($tarikh($sy['TarikhKemaskini'] ?? null))) ?>
            <?= $baris('Syarikat induk', $teks($sy['NamaSyarkatInduk'] ?? '')) ?>
            <?= $baris('Akses kemas kini', (string) $sy['Lock'] === '1' ? 'Dikunci' : '<span class="font-semibold text-amber-700">Dibuka</span>') ?>
        </dl>
    </section>

    <!-- Tarikh sah pendaftaran agensi -->
    <section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:70ms" aria-labelledby="tajuk-agensi">
        <?= $tajukKad('tajuk-agensi', 'D', 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z', 'Tarikh Sah Pendaftaran Agensi', null, 'Seperti yang direkodkan pada sijil syarikat.') ?>
        <ul class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3" role="list">
            <?php foreach ($agensi as $nama => $col):
                $t = (string) ($sy[$col] ?? '');
                $ada = $tarikh($t) !== '';
                $luput = $ada && $t < $hariIni;
            ?>
                <li class="flex items-center justify-between gap-3 rounded-xl px-4 py-3 ring-1 <?= ! $ada ? 'bg-white ring-slate-200/80' : ($luput ? 'bg-rose-50/60 ring-rose-200' : 'bg-white ring-slate-200/80') ?>">
                    <span class="text-sm font-semibold text-slate-800"><?= esc($nama) ?></span>
                    <?php if (! $ada): ?><?= $tiadaIsi('Tiada tarikh') ?>
                    <?php else: ?><span class="text-right text-sm <?= $luput ? 'font-semibold text-rose-600' : 'text-slate-600' ?>"><?= esc($tarikh($t)) ?><?= $luput ? '<span class="block text-[10px] font-semibold tracking-wide uppercase">Luput</span>' : '' ?></span><?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    </section>

    <!-- Akaun pemohon -->
    <section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:80ms" aria-labelledby="tajuk-akaun">
        <?= $tajukKad('tajuk-akaun', 'F', 'M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z', 'Akaun Pemohon', null, 'Akaun portal yang dipautkan kepada syarikat ini.') ?>
        <?php if (! empty($sy['id_pemohon'])): ?>
            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-sky-50 text-base font-bold text-sky-700"><?= esc($inisial((string) $sy['nama_pemohon'])) ?></span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold break-words text-slate-900"><?= esc((string) $sy['nama_pemohon']) ?></p>
                    <p class="text-sm break-all text-slate-500"><?= esc((string) $sy['emel_pemohon']) ?></p>
                    <?php if ((int) $sy['status_pemohon'] !== 1): ?><p class="mt-1 text-xs font-medium text-rose-600">Akaun tidak aktif</p><?php endif ?>
                </div>
                <?php if (! empty($bolehPengguna)): ?><a href="<?= url_to('manager.pengguna.lihat', (int) $sy['id_pemohon']) ?>" class="btn-lembut justify-center">Lihat akaun</a><?php endif ?>
            </div>
        <?php else: ?>
            <p class="px-5 py-6 text-sm text-slate-500 sm:px-6">Tiada akaun pemohon dipautkan.</p>
        <?php endif ?>
    </section>
</div>
<?= $tutupPanel('sijil') ?>
<?php endif ?>

<?= $bukaPanel('latar') ?>
<!-- ============ A. Latar belakang ============ -->
<section class="dash-masuk <?= $kad ?> scroll-mt-32 overflow-hidden" style="--d:60ms" aria-labelledby="tajuk-latar">
    <?= $tajuk('tajuk-latar', 'A', 'Butiran Syarikat') ?>
    <dl class="grid grid-cols-1 gap-x-6 gap-y-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
        <?= $baris('Jenis no. pendaftaran', $teks($p['nama_jenis_pendaftaran'] ?? '')) ?>
        <?= $baris('No. pendaftaran', $teks($roc)) ?>
        <?= $baris('No. daftar baru', $teks($rocBaru)) ?>
        <?= $baris('No. TIN', $teks($p['NoTIN'])) ?>
        <?= $baris('Tarikh penubuhan', $teks($tarikh($p['TarikhPenubuhan']))) ?>
        <?= $baris('Kategori', $teks($p['nama_kategori'] ?? '')) ?>
        <?= $baris('Jenis organisasi', $teks($p['nama_organisasi'] ?? '')) ?>
        <?= $baris('Keterangan / skop perniagaan', $teks($p['Keterangan']), 'sm:col-span-2') ?>
    </dl>
    <div class="grid grid-cols-1 gap-4 border-t border-slate-100 bg-slate-50/50 p-5 sm:grid-cols-2 sm:p-6">
        <?php foreach ([
            ['Alamat syarikat', $alamat((string) $p['AlamatSyarikat'], trim($p['Poskod'] . ' ' . $p['nama_bandar']), (string) ($p['nama_negeri'] ?? ''))],
            ['Alamat perniagaan', $alamat((string) $p['AlamatPerniagaan'], trim($p['Poskod1'] . ' ' . $p['nama_bandar1']), (string) ($p['nama_negeri1'] ?? ''))],
        ] as [$lbl, $al]): ?>
            <div class="flex gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200/70">
                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-sky-50 text-sky-600"><?= $svg('M12 21s-7-5.5-7-11a7 7 0 0 1 14 0c0 5.5-7 11-7 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z', 'size-4', '2') ?></span>
                <dl class="min-w-0"><?= $baris($lbl, $teks($al)) ?></dl>
            </div>
        <?php endforeach ?>
    </div>
    <dl class="grid grid-cols-1 gap-x-6 gap-y-5 border-t border-slate-100 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
        <?= $baris('E-mel rasmi', trim((string) $p['Email']) !== '' ? '<a href="mailto:' . esc((string) $p['Email'], 'attr') . '" class="text-sky-700 hover:underline">' . esc((string) $p['Email']) . '</a>' : $teks('')) ?>
        <?= $baris('No. telefon / faks', $teks(implode(' / ', array_filter([trim((string) $p['NoTel']), trim((string) $p['NoFax'])])))) ?>
        <?= $baris('No. telefon bimbit', $teks($p['NoTelBimbit'])) ?>
        <?= $baris('Pegawai untuk dihubungi', $teks(implode(', ', array_filter([trim((string) $p['NamaPegawai']), trim((string) $p['Jawatan'])])))) ?>
        <?= $baris('Akaun pemohon', $teks(implode(' · ', array_filter([trim((string) ($p['nama_pemohon'] ?? '')), trim((string) ($p['emel_pemohon'] ?? ''))]))), 'sm:col-span-2') ?>
    </dl>
</section>
<?= $tutupPanel('latar') ?>

<?= $bukaPanel('perniagaan') ?>
<!-- ============ B. Perniagaan: setiap bahagian dalam kad berasingan ============ -->
<div class="space-y-6">
<section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:70ms" aria-labelledby="tajuk-kewangan">
    <?= $tajukKad('tajuk-kewangan', 'B', 'M3 17l6-6 4 4 8-8M14 7h7v7', 'Kewangan Syarikat', null, 'Dagangan, modal, taraf Bumiputera dan maklumat bank.') ?>
    <div class="grid grid-cols-2 gap-3 p-5 sm:p-6 lg:grid-cols-4">
        <?php foreach ([
            ['Dagangan tahunan', $wang($perniagaan['DaganganTahunanSyarikat'] ?? ''), 'M3 17l6-6 4 4 8-8M14 7h7v7', 'bg-emerald-50 text-emerald-600'],
            ['Modal berbayar', $wang($perniagaan['ModalBerbayar'] ?? ''), 'M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6', 'bg-sky-50 text-sky-600'],
            ['Taraf Bumiputera', $teks($perniagaan['TarafBumiputra'] ?? ''), 'M12 2l3 7h7l-5.5 4.5L18 21l-6-4-6 4 1.5-7.5L2 9h7z', 'bg-amber-50 text-amber-600'],
            ['Milik Bumiputera', is_numeric($perniagaan['PeratusanMilikBumiputra'] ?? null) ? esc((string) (float) $perniagaan['PeratusanMilikBumiputra']) . '%' : $teks(''), 'M21 12a9 9 0 1 1-9-9v9z', 'bg-violet-50 text-violet-600'],
        ] as [$lbl, $nilai, $d, $warna]): ?>
            <div class="rounded-xl bg-slate-50/70 p-4 ring-1 ring-slate-200/60">
                <span class="grid size-8 place-items-center rounded-lg <?= $warna ?>"><?= $svg($d, 'size-4', '2') ?></span>
                <p class="mt-3 text-[10px] font-semibold tracking-wider text-slate-400 uppercase"><?= esc($lbl) ?></p>
                <p class="mt-0.5 truncate text-sm font-bold text-slate-900"><?= $nilai ?></p>
            </div>
        <?php endforeach ?>
    </div>
    <dl class="grid grid-cols-1 gap-x-6 gap-y-5 border-t border-slate-100 p-5 sm:grid-cols-3 sm:p-6">
        <?= $baris('Bank utama', $teks($bank[(string) ($perniagaan['BankUtama'] ?? '')] ?? ($perniagaan['BankUtama'] ?? ''))) ?>
        <?= $baris('Cawangan / No. akaun', $teks(implode(' · ', array_filter([trim((string) ($perniagaan['cawanganBank'] ?? '')), trim((string) ($perniagaan['NoAkaun'] ?? ''))])))) ?>
        <?= $baris('Kemudahan kredit', $teks($perniagaan['KemudahanKredit'] ?? '')) ?>
    </dl>
</section>
    <?php
    $ikonSub = [
        'pemilik-saham' => 'M21 12a9 9 0 1 1-9-9v9z',
        'pengarah'      => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
        'projek'        => 'M2 20h20M5 20V8l7-5 7 5v12M9 20v-6h6v6',
        'pelanggan'     => 'M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z',
    ];
    $sub = [
        'pemilik-saham' => ['Pemilik Saham', ['Nama', 'No. KP / Pasport', 'Jawatan', 'Pegangan'], static fn (array $r) => [esc((string) $r['Nama']), esc((string) $r['ICNo']), esc((string) $r['Jawatan']), is_numeric($r['Pegangan']) ? esc((string) (float) $r['Pegangan']) . '%' : esc((string) $r['Pegangan'])]],
        'pengarah'      => ['Pengarah', ['Nama', 'No. KP / Pasport', 'Jawatan'], static fn (array $r) => [esc((string) $r['Nama']), esc((string) $r['ICNo']), esc((string) $r['Jawatan'])]],
        'projek'        => ['Projek Utama', ['Projek', 'Jenis kerja', 'Pemaju / klien', 'Nilai', 'Tempoh'], static fn (array $r) => [esc((string) $r['JenisProjek']), esc($jenisKerja[(string) $r['JenisKerja']] ?? (string) $r['JenisKerja']), esc((string) $r['Pemaju']), $wang($r['NilaiRM']), '<span class="whitespace-nowrap">' . esc($tarikh($r['Mula']) ?: '—') . ' – ' . esc($tarikh($r['Siap']) ?: '—') . '</span>']],
        'pelanggan'     => ['Pelanggan Utama', ['Pelanggan', 'Projek / perkhidmatan'], static fn (array $r) => [esc((string) $r['Nama']), esc((string) $r['Projek'])]],
    ];
    ?>
    <?php foreach ($sub as $k => [$label, $kepala, $fn]): ?>
        <section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:80ms" aria-labelledby="tajuk-<?= $k ?>">
            <?= $tajukKad('tajuk-' . $k, 'B', $ikonSub[$k], $label, count($senarai[$k])) ?>
            <div class="[&_thead]:border-t-0 <?= $senarai[$k] === [] ? 'pt-4' : '' ?>"><?= $jadual($kepala, array_map($fn, $senarai[$k]), 'Tidak diisi oleh pemohon.') ?></div>
        </section>
    <?php endforeach ?>
</div>

<?= $tutupPanel('perniagaan') ?>

<?= $bukaPanel('dokumen') ?>
<!-- ============ C. Dokumen ============ -->
<section class="dash-masuk <?= $kad ?> scroll-mt-32 overflow-hidden" style="--d:80ms" aria-labelledby="tajuk-dokumen">
    <?= $tajuk('tajuk-dokumen', 'C', 'Sijil Dimuat Naik') ?>
    <ul class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 sm:p-6" role="list">
        <?php foreach (PermohonanModel::DOKUMEN as $j => [$nama, $singkat, $medanFail, $medanTarikh]):
            $fail  = trim((string) ($daftar[$medanFail] ?? ''));
            $tamat = (string) ($daftar[$medanTarikh] ?? '');
            $tiadaTamat = $tamat === PermohonanModel::TIADA_TARIKH_TAMAT;
            $luput = ! $tiadaTamat && $tamat > '1000-01-01' && $tamat < $hariIni;
            [$cip, $cipKelas] = match (true) {
                $fail === ''  => $tandaKosong ? ['Tidak dimuat naik', 'bg-amber-50 text-amber-700 ring-1 ring-amber-200 ring-inset'] : ['Tiada fail', 'bg-slate-100 text-slate-500'],
                $luput        => ['Tamat tempoh', 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 ring-inset'],
                default       => ['Sah', 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 ring-inset'],
            };
        ?>
            <li class="flex items-center gap-3 rounded-xl p-3.5 ring-1 transition <?= $fail === '' ? ($tandaKosong ? 'border border-dashed border-amber-300 bg-amber-50/40 ring-transparent' : 'bg-slate-50/50 ring-slate-200/60') : 'bg-white ring-slate-200/80 hover:ring-sky-300 hover:shadow-sm' ?>">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl <?= $fail === '' ? ($tandaKosong ? 'bg-amber-100 text-amber-600' : 'bg-slate-100 text-slate-400') : ($luput ? 'bg-rose-50 text-rose-600' : 'bg-sky-50 text-sky-600') ?>">
                    <?= $svg('M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M9 13h6M9 17h4', 'size-5', '1.8') ?>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="flex items-center gap-2 text-sm font-semibold text-slate-900"><?= esc($singkat) ?><span class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold <?= $cipKelas ?>"><?= $cip ?></span></p>
                    <p class="truncate text-xs text-slate-500" title="<?= esc($nama, 'attr') ?>"><?= esc($nama) ?></p>
                    <p class="mt-0.5 text-[11px] <?= $luput ? 'font-semibold text-rose-600' : 'text-slate-400' ?>">
                        <?php if ($fail === ''): ?><?= $tandaKosong ? '<span class="font-medium text-amber-700">Fail belum dimuat naik oleh pemohon</span>' : 'Tiada fail dimuat naik' ?>
                        <?php elseif ($tiadaTamat): ?>Tiada tarikh tamat
                        <?php elseif ($tarikh($tamat) !== ''): ?><?= $luput ? 'Tamat' : 'Sah hingga' ?> <?= esc($tarikh($tamat)) ?>
                        <?php else: ?><?= $tandaKosong ? $tiadaIsi('Tarikh tamat tidak diisi') : 'Tarikh tamat tidak diisi' ?><?php endif ?>
                    </p>
                </div>
                <?php if ($fail !== ''): ?>
                    <a href="<?= esc($laluanDokumen($j), 'attr') ?>" target="_blank" rel="noopener" class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-700">
                        Buka<?= $svg('M7 17 17 7M8 7h9v9', 'size-3', '2.5') ?><span class="sr-only"> fail <?= esc($singkat) ?> (tab baharu)</span>
                    </a>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
</section>
<?= $tutupPanel('dokumen') ?>

<?= $bukaPanel('pendaftaran') ?>
<!-- ============ D. Pendaftaran: setiap agensi dalam kad berasingan ============ -->
<div class="space-y-6">
<section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:80ms" aria-labelledby="tajuk-kkm">
    <?= $tajukKad('tajuk-kkm', 'D', 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h4', 'Kod Bidang KKM', count($kkm), 'Kementerian Kewangan Malaysia') ?>
    <div class="[&_thead]:border-t-0 <?= $kkm === [] ? 'pt-4' : '' ?>"><?= $jadual(['Kod', 'Bidang'], array_map(static fn (array $r) => ['<span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-700">' . esc((string) $r['Kod']) . '</span>', esc((string) $r['Bidang'])], $kkm), 'Kod bidang KKM tidak diisi oleh pemohon.') ?></div>
</section>
<section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:90ms" aria-labelledby="tajuk-cidb">
    <?= $tajukKad('tajuk-cidb', 'D', 'M2 20h20M5 20V8l7-5 7 5v12M9 20v-6h6v6', 'CIDB', count($cidb), 'Lembaga Pembangunan Industri Pembinaan') ?>
    <div class="[&_thead]:border-t-0 <?= $cidb === [] ? 'pt-4' : '' ?>"><?= $jadual(['Gred', 'Kategori', 'Pengkhususan'], array_map(static fn (array $r) => ['<span class="rounded-md bg-teal-50 px-1.5 py-0.5 text-xs font-semibold text-teal-700">' . esc((string) $r['gred_label'] ?: '—') . '</span>', esc((string) $r['kategori_label'] ?: '—'), esc((string) $r['pengkhususan_label'] ?: '—')], $cidb), 'Maklumat CIDB tidak diisi oleh pemohon.') ?></div>
</section>
<section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:100ms" aria-labelledby="tajuk-span">
    <?= $tajukKad('tajuk-span', 'D', 'M12 2.7s-6 6.4-6 11a6 6 0 0 0 12 0c0-4.6-6-11-6-11Z', 'Permit SPAN', count($span), 'Suruhanjaya Perkhidmatan Air Negara') ?>
    <div class="[&_thead]:border-t-0 <?= $span === [] ? 'pt-4' : '' ?>"><?= $jadual(['Kelas', 'No. permit', 'Sah sehingga'], array_map(static fn (array $r) => [esc((string) $r['Kelas']), esc((string) $r['NoPermit']), ($sudahTamat($r['SahSehingga'] ?? null) ? '<span class="font-semibold text-rose-600">' . esc($tarikh($r['SahSehingga'])) . '</span> <span class="ml-1 inline-block rounded-full bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold whitespace-nowrap text-rose-700 ring-1 ring-rose-200 ring-inset">Tamat tempoh</span>' : esc($tarikh($r['SahSehingga']) ?: '—'))], $span), 'Permit SPAN tidak diisi oleh pemohon.') ?></div>
</section>
<section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:110ms" aria-labelledby="tajuk-st">
    <?= $tajukKad('tajuk-st', 'D', 'M13 2 3 14h9l-1 8 10-12h-9l1-8z', 'Lesen Suruhanjaya Tenaga', null, 'Lesen elektrik daripada Suruhanjaya Tenaga.') ?>
    <?php $st = (string) ($daftar['ST'] ?? ''); ?>
    <div class="flex flex-wrap items-center gap-x-8 gap-y-4 px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="grid size-8 place-items-center rounded-lg bg-amber-50 text-amber-600"><?= $svg('M13 2 3 14h9l-1 8 10-12h-9l1-8z', 'size-4', '2') ?></span>
            <dl><?= $baris('Status lesen', $st === '1' ? $penanda('1') : ($st === '0' ? $penanda('0') : $teks(''))) ?></dl>
        </div>
        <?php if ($st === '1'): ?>
            <dl><?= $baris('No. lesen / kelas', $teks(implode(' · ', array_filter([trim((string) $daftar['NoLesenST']), trim((string) $daftar['KelasTNB'])])))) ?></dl>
            <dl><?= $baris('Sah hingga', $teks($tarikh($daftar['SahTempohHinggaTNB'] ?? null))) ?></dl>
        <?php endif ?>
    </div>
</section>
</div>

<?= $tutupPanel('pendaftaran') ?>

<?= $bukaPanel('senarai-semak') ?>
<!-- ============ E. Senarai semak ============ -->
<?php
$jumlahMedan = count(KaunterModel::medanSemak());
$nilaiPenyemak = [];
foreach (KaunterModel::medanSemak() as $m) {
    $nilaiPenyemak[$m] = (string) ($lama[$m] ?? ($semak[$m . '_Penyemak'] ?? ''));
}
$bilYa      = count(array_filter($nilaiPenyemak, static fn ($v) => $v === '1'));
$bilTidak   = count(array_filter($nilaiPenyemak, static fn ($v) => $v === '0'));
$bilDitanda = $bilYa + $bilTidak;
$siap       = $bilDitanda === $jumlahMedan;
$berbeza    = static fn (string $a, string $b): bool => $a !== '' && in_array($b, ['0', '1'], true) && $a !== $b;
$grid       = 'grid grid-cols-[1.75rem_minmax(0,1fr)] gap-x-4 sm:grid-cols-[1.75rem_minmax(0,1fr)_4rem_4rem_9.5rem]';
$warnaBhg   = ['a' => 'bg-sky-500', 'b' => 'bg-violet-500', 'c' => 'bg-amber-500'];
$warnaKadBhg = ['a' => 'from-sky-500 to-blue-600 shadow-sky-500/25', 'b' => 'from-violet-500 to-purple-600 shadow-violet-500/25', 'c' => 'from-amber-400 to-orange-500 shadow-amber-500/25'];
?>
<?php if ($boleh): ?>
<form method="post" action="<?= url_to('manager.penyemak.semak', (int) $p['vid']) ?>" data-semak-kaunter <?= $siap ? 'data-siap' : '' ?> data-simpan="Simpan senarai semak penyemak?" data-sahkan-teks="Semakan boleh dikemas kini semula sebelum keputusan dibuat.">
    <?= csrf_field() ?>
<?php endif ?>
    <div class="space-y-6">
    <!-- Ringkasan senarai semak -->
    <section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:100ms" aria-labelledby="tajuk-semak">
        <?= $tajuk('tajuk-semak', 'E', 'Senarai Semak Dokumen', count(PermohonanModel::SEMAK) . ' bahagian · ' . $jumlahMedan . ' dokumen sokongan', '
            <div class="hidden w-40 shrink-0 sm:block">
                <p class="text-right text-xs text-slate-500 tabular-nums" aria-live="polite"><span class="font-semibold text-slate-900" data-kiraan-ditanda>' . $bilDitanda . '</span> / ' . $jumlahMedan . ' ditanda</p>
                <div class="mt-1.5 flex h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Semakan penyemak" aria-valuemin="0" aria-valuemax="' . $jumlahMedan . '" aria-valuenow="' . $bilDitanda . '" data-bar-semak>
                    <span class="h-full bg-emerald-500 transition-all duration-300" style="width: ' . ($bilYa / $jumlahMedan * 100) . '%" data-bar-ya></span>
                    <span class="h-full bg-rose-500 transition-all duration-300" style="width: ' . ($bilTidak / $jumlahMedan * 100) . '%" data-bar-tidak></span>
                </div>
            </div>') ?>
    </section>

    <!-- Setiap bahagian senarai semak dalam kad berasingan -->
        <?php $n = 0; $nBhg = 0; foreach (PermohonanModel::SEMAK as $kodBhg => [$tajukBhg, $ketBhg, $medan]):
            $ditandaBhg = count(array_filter(array_keys($medan), static fn ($m) => $nilaiPenyemak[$m] !== ''));
        ?>
            <section data-bahagian-semak <?= $ditandaBhg === count($medan) ? 'data-lengkap' : '' ?> class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:<?= 110 + $nBhg++ * 10 ?>ms" aria-labelledby="tajuk-semak-<?= $kodBhg ?>">
                <div class="flex items-center gap-3.5 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-linear-to-br <?= $warnaKadBhg[$kodBhg] ?? 'from-slate-500 to-slate-700 shadow-slate-500/25' ?> text-sm font-bold text-white shadow-md" aria-hidden="true"><?= strtoupper($kodBhg) ?></span>
                    <div class="min-w-0 flex-1">
                        <h3 id="tajuk-semak-<?= $kodBhg ?>" class="text-sm font-semibold text-slate-900"><?= esc(preg_replace('/^[A-Z]\.\s*/', '', $tajukBhg)) ?></h3>
                        <p class="mt-0.5 text-xs text-slate-500"><?= esc($ketBhg) ?></p>
                    </div>
                    <div class="w-24 shrink-0 text-right sm:w-32">
                        <p class="inline-flex items-center gap-1.5 text-xs text-slate-500 tabular-nums">
                            <span class="semak-lencana-siap hidden size-4 place-items-center rounded-full bg-emerald-500 text-white"><?= $svg($D['ya'], 'size-2.5', '3.5') ?></span>
                            <span><span data-kiraan-bahagian class="font-semibold text-slate-900"><?= $ditandaBhg ?></span> / <?= count($medan) ?></span>
                        </p>
                        <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full <?= $warnaBhg[$kodBhg] ?? 'bg-slate-400' ?> transition-all duration-300" style="width: <?= count($medan) ? $ditandaBhg / count($medan) * 100 : 0 ?>%" data-bar-bahagian></span></div>
                    </div>
                </div>
                <div class="<?= $grid ?> hidden border-b border-slate-100 bg-slate-50/80 px-5 py-2 text-[10px] font-semibold tracking-wider text-slate-400 uppercase sm:grid sm:px-6" aria-hidden="true">
                    <span class="text-right">#</span><span>Dokumen</span><span class="text-center">Pemohon</span><span class="text-center">Kaunter</span><span class="text-center">Penyemak</span>
                </div>
                <ul class="divide-y divide-slate-100" role="list">
                    <?php foreach ($medan as $m => $label): $n++;
                        $nilai   = $nilaiPenyemak[$m];
                        $kaunter = isset($semak[$m . '_Kaunter']) ? (string) $semak[$m . '_Kaunter'] : '';
                        $ralat   = in_array($m, $kosong, true);
                        $kodJ    = match ($nilai) { '1' => 'ya', '0' => 'tidak', default => '' };
                    ?>
                        <li class="<?= $grid ?> group/item items-center gap-y-3 px-5 py-3 transition-colors hover:bg-sky-50/40 data-ralat-semak:bg-rose-50/70 sm:px-6"
                            data-item-semak data-pemohon="<?= esc($kaunter, 'attr') ?>" data-jawapan="<?= $kodJ ?>" <?= $ralat ? 'data-ralat-semak' : '' ?>>
                            <span class="grid size-7 place-items-center rounded-lg bg-slate-100 text-[11px] font-bold text-slate-500 tabular-nums transition-colors group-data-[jawapan=tidak]/item:bg-rose-100 group-data-[jawapan=tidak]/item:text-rose-700 group-data-[jawapan=ya]/item:bg-emerald-100 group-data-[jawapan=ya]/item:text-emerald-700"><?= $n ?></span>
                            <div class="min-w-0">
                                <p class="text-sm leading-snug text-slate-800" id="pdok-<?= esc($m, 'attr') ?>"><?= esc($label) ?></p>
                                <?php if ($ralat): ?><p class="mt-0.5 text-xs font-medium text-rose-600" data-ralat-teks>Sila tandakan Ya atau Tidak.</p><?php endif ?>
                            </div>
                            <div class="col-start-2 flex items-center gap-4 sm:contents">
                                <span class="flex items-center gap-2 sm:col-start-3 sm:row-start-1 sm:justify-center"><span class="text-xs text-slate-500 sm:hidden">Pemohon</span><?= $penanda($semak[$m] ?? null) ?></span>
                                <span class="flex items-center gap-2 sm:col-start-4 sm:row-start-1 sm:justify-center">
                                    <span class="text-xs text-slate-500 sm:hidden">Kaunter</span>
                                    <span class="relative inline-flex">
                                        <?= $penanda($kaunter !== '' ? $kaunter : null) ?>
                                        <span data-beza <?= $berbeza($nilai, $kaunter) ? '' : 'hidden' ?> class="absolute -top-1 -right-1 grid size-3.5 place-items-center rounded-full bg-amber-400 text-[9px] leading-none font-bold text-white ring-2 ring-white" title="Berbeza dengan jawapan penyemak">!<span class="sr-only">Berbeza dengan jawapan penyemak</span></span>
                                    </span>
                                </span>
                            </div>
                            <div class="col-start-2 sm:col-start-5 sm:row-start-1 sm:justify-self-center">
                                <?php if ($boleh): ?>
                                    <div class="grid w-full grid-cols-2 rounded-xl bg-slate-100/80 p-1 ring-1 ring-slate-200/60 ring-inset sm:w-38" role="radiogroup" aria-labelledby="pdok-<?= esc($m, 'attr') ?>">
                                        <?php foreach (['1' => ['Ya', 'ya', 'peer-checked:from-emerald-500 peer-checked:to-emerald-600 peer-checked:shadow-emerald-600/30'], '0' => ['Tidak', 'tidak', 'peer-checked:from-rose-500 peer-checked:to-rose-600 peer-checked:shadow-rose-600/30']] as $v => [$t, $k, $warna]): ?>
                                            <label class="cursor-pointer">
                                                <input type="radio" name="semakan[<?= esc($m, 'attr') ?>]" value="<?= $v ?>" class="peer sr-only" <?= $nilai === (string) $v ? 'checked' : '' ?>>
                                                <span class="semak-pilih flex h-7 items-center justify-center gap-1 rounded-lg bg-linear-to-b text-xs font-semibold text-slate-500 transition select-none hover:text-slate-900 active:scale-95 peer-checked:text-white peer-checked:shadow-md peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500 <?= $warna ?>"><?= $svg($D[$k]) ?><?= $t ?></span>
                                            </label>
                                        <?php endforeach ?>
                                    </div>
                                <?php else: ?>
                                    <span class="flex items-center gap-2"><span class="text-xs text-slate-500 sm:hidden">Penyemak</span><?= $penanda($nilai !== '' ? $nilai : null) ?></span>
                                <?php endif ?>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ul>
            </section>
        <?php endforeach ?>


        <?php if ($boleh): ?>
            <section class="dash-masuk <?= $kad ?> flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6" style="--d:150ms" aria-label="Simpan senarai semak">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-tanda-semua="1" class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50">Tanda semua Ya</button>
                    <button type="button" data-tanda-pemohon class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50">Ikut kaunter</button>
                    <span class="text-xs <?= $belumSemak === [] ? 'font-medium text-emerald-700' : 'text-slate-500' ?>"><?= $belumSemak === [] ? 'Senarai semak telah disimpan.' : 'Belum disimpan.' ?></span>
                </div>
                <button type="submit" data-perlu-siap <?= $siap ? '' : 'disabled' ?> title="<?= $siap ? '' : 'Tandakan semua dokumen terlebih dahulu' ?>"
                        class="semak-cahaya inline-flex items-center justify-center gap-2 rounded-xl bg-linear-to-r from-sky-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-600/25 transition hover:brightness-110 focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 focus-visible:outline-none active:scale-[.98] in-data-siap:from-emerald-500 in-data-siap:to-teal-600 in-data-siap:shadow-emerald-500/30 disabled:cursor-not-allowed disabled:from-slate-300 disabled:to-slate-400 disabled:shadow-none disabled:hover:brightness-100 disabled:active:scale-100">
                    <?= $svg($D['ya'], 'size-4') ?>Simpan senarai semak
                </button>
            </section>
        <?php endif ?>
    </div>
<?php if ($boleh): ?></form><?php endif ?>

<?= $tutupPanel('senarai-semak') ?>

<?= $bukaPanel('pihak-ketiga') ?>
<!-- ============ F. Semakan pihak ketiga ============ -->
<section class="dash-masuk <?= $kad ?> scroll-mt-32 overflow-hidden" style="--d:110ms" aria-labelledby="tajuk-pihak">
    <?= $tajuk('tajuk-pihak', 'F', 'Semakan Pihak Ketiga', '', $boleh ? '<button type="button" data-buka-dialog="dialog-pihak-ketiga" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-700">' . $svg('M12 5v14M5 12h14', 'size-3.5', '2.5') . 'Tambah</button>' : '') ?>
    <?php if ($pihakKetiga === []): ?>
        <div class="px-5 py-8 text-center sm:px-6">
            <span class="mx-auto grid size-10 place-items-center rounded-full bg-slate-100 text-slate-400"><?= $svg('M21 21l-4.3-4.3M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14Z', 'size-5', '2') ?></span>
            <p class="mt-2 text-xs text-slate-400">Tiada semakan pihak ketiga direkodkan.</p>
        </div>
    <?php else: ?>
        <?php $warnaAgensi = ['SSM' => 'from-sky-500 to-blue-600', 'KKM' => 'from-amber-400 to-orange-500', 'CIDB' => 'from-teal-400 to-emerald-600', 'SPAN' => 'from-cyan-500 to-sky-600', 'SPRM' => 'from-rose-500 to-red-600']; ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($pihakKetiga as $s): ?>
                <li class="flex items-start gap-3.5 px-5 py-4 transition-colors hover:bg-slate-50/60 sm:px-6">
                    <span class="grid h-9 w-14 shrink-0 place-items-center rounded-xl bg-linear-to-br <?= $warnaAgensi[$s['JenisSemakan']] ?? 'from-slate-500 to-slate-700' ?> text-[11px] font-bold text-white shadow-sm" title="<?= esc(PenyemakModel::PIHAK_KETIGA[$s['JenisSemakan']] ?? '', 'attr') ?>"><?= esc((string) $s['JenisSemakan']) ?></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium break-words whitespace-pre-line text-slate-900"><?= esc((string) $s['Ulasan']) ?></p>
                        <p class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-slate-400"><span><?= esc(trim((string) ($s['nama_penyemak'] ?? '')) ?: 'Pegawai #' . $s['DisemakOleh']) ?></span><span aria-hidden="true">·</span><span><?= esc($tarikh($s['TarikhSemak'], true)) ?></span></p>
                    </div>
                    <?php if ($boleh): ?><?= butang_padam(url_to('manager.penyemak.pihakketiga.padam', (int) $p['vid'], (int) $s['sid']), 'Semakan ' . $s['JenisSemakan']) ?><?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>

<?= $tutupPanel('pihak-ketiga') ?>

<?= $bukaPanel('keputusan') ?>
<?php
// Kad keputusan (baca sahaja)
$kadKeputusan = static function (array $k, bool $positif, string $label) use ($tarikh, $teks, $svg, $D): string {
    $warna = $positif ? ['from-emerald-50', 'bg-emerald-500 shadow-emerald-500/30', 'text-emerald-700'] : ['from-rose-50', 'bg-rose-500 shadow-rose-500/30', 'text-rose-700'];

    return '<div class="m-5 overflow-hidden rounded-2xl bg-linear-to-br ' . $warna[0] . ' to-white p-5 ring-1 ring-slate-200/70 sm:m-6">
        <div class="flex items-center gap-3">
            <span class="grid size-10 place-items-center rounded-full ' . $warna[1] . ' text-white shadow-md">' . $svg($positif ? $D['ya'] : $D['tidak'], 'size-5', '3') . '</span>
            <div><p class="text-base font-bold ' . $warna[2] . '">' . esc($label) . '</p><p class="text-xs text-slate-500">' . esc(trim((string) $k['nama_penuh']) ?: '—') . ' · ' . esc($tarikh($k['tarikhmasa'], true) ?: '—') . '</p></div>
        </div>
        <p class="mt-4 rounded-xl bg-white/80 px-4 py-3 text-sm break-words whitespace-pre-line text-slate-700 ring-1 ring-slate-200/60">' . $teks($k['ulasan']) . '</p>
    </div>';
};
$kosongKad = static fn (string $mesej, string $ikon) => '<div class="px-5 py-8 text-center sm:px-6"><span class="mx-auto grid size-10 place-items-center rounded-full bg-slate-100 text-slate-400">' . $svg($ikon, 'size-5', '2') . '</span><p class="mt-2 text-xs text-slate-400">' . esc($mesej) . '</p></div>';
// Surat perakuan pegawai (gaya akuan pemohon) + kotak setuju
$perakuan = static function (string $tajuk, string $kepada, array $perkara, string $nama, string $teksSetuju) use ($svg): string {
    $pegawai = (array) session("pegawai");
    $li = implode('', array_map(static fn (string $x) => '<li>' . $x . '</li>', $perkara));
    $ralat = borang_ralat($nama);

    return '<div class="overflow-hidden rounded-2xl ring-1 ring-slate-200/80">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-white px-4 py-3">
            <span class="ikon-lembut size-9">' . $svg('M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h4', 'size-[18px]', '1.8') . '</span>
            <div><p class="text-sm font-semibold text-slate-900">' . esc($tajuk) . '</p><p class="text-xs text-slate-500">Pengurusan Air Pahang Berhad (PAIP)</p></div>
        </div>
        <div class="space-y-3 bg-slate-50 px-5 py-4 text-sm leading-relaxed text-slate-700">
            <p class="font-semibold text-slate-900">' . esc($kepada) . '</p>
            <ol class="list-decimal space-y-2.5 pl-5">' . $li . '</ol>
        </div>
        <label class="flex cursor-pointer items-start gap-3 border-t border-amber-200 bg-amber-50/70 p-4 transition has-[:checked]:border-emerald-300 has-[:checked]:bg-emerald-50/70">
            <input type="checkbox" id="f-' . $nama . '" name="' . $nama . '" value="1" required class="mt-0.5 size-5 shrink-0 accent-emerald-600" ' . (old($nama) === '1' ? 'checked' : '') . ($ralat ? ' aria-invalid="true"' : '') . '>
            <span class="text-sm leading-relaxed font-medium text-slate-800">' . $teksSetuju . ' <span class="text-rose-500" aria-hidden="true">*</span>
                <span class="mt-1 block text-xs font-normal text-slate-500">Diakui oleh ' . esc(trim((string) ($pegawai['nama'] ?? '')) ?: '—') . '</span></span>
        </label>
    </div>' . ($ralat ? '<p class="-mt-3 text-xs font-medium text-rose-600">' . esc($ralat) . '</p>' : '');
};
$jam = 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM12 6v6l4 2';
$butangSimpan = '<button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-linear-to-r from-sky-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-600/25 transition hover:brightness-110 focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 focus-visible:outline-none active:scale-[.98]">' . $svg($D['ya'], 'size-4') . 'Simpan keputusan</button>';
?>

<!-- ============ G. Keputusan ============ -->
<section class="dash-masuk <?= $kad ?> scroll-mt-32 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-keputusan">
    <?= $tajuk('tajuk-keputusan', 'G', $boleh ? 'Buat Keputusan' : 'Keputusan') ?>
    <?php if ($boleh): ?>
        <form method="post" action="<?= url_to('manager.penyemak.keputusan', (int) $p['vid']) ?>" class="grid gap-5 p-5 sm:p-6"
              data-sahkan="Simpan keputusan semakan?" data-sahkan-teks="<?= $pembaharuan ? 'LENGKAP: pembaharuan diluluskan dan syarikat aktif semula selama 3 tahun dari hari ini.' : 'LENGKAP: dihantar kepada pelulus.' ?> TIDAK LENGKAP: dipulangkan kepada pemohon untuk dikemas kini. Keputusan tidak boleh diubah." data-sahkan-butang="Ya, simpan keputusan">
            <?= csrf_field() ?>
            <?php if ($belumSemak !== []): ?>
                <p class="flex items-start gap-2 rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-900 ring-1 ring-amber-200/70"><?= $svg('M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z', 'size-4 shrink-0', '2') ?><span>Simpan senarai semak penyemak (tab <button type="button" data-tab-pergi="senarai-semak" class="font-semibold underline underline-offset-2">Senarai Semak</button>) dahulu sebelum membuat keputusan.</span></p>
            <?php endif ?>
            <?= medan_radio('keputusan', 'Keputusan semakan', ['LENGKAP' => $pembaharuan ? 'Lengkap: luluskan pembaharuan' : 'Lengkap: hantar kepada pelulus', 'TIDAK LENGKAP' => 'Tidak lengkap: pulangkan kepada pemohon'], '', ['wajib' => true]) ?>
            <?= medan('textarea', 'ulasan', 'Ulasan', '', ['wajib' => true, 'baris' => 3, 'petunjuk' => 'Bagi Tidak Lengkap, nyatakan perkara yang perlu dikemas kini. Ulasan dihantar kepada pemohon melalui emel.', 'attrs' => ['maxlength' => 255]]) ?>
            <?= $perakuan('Perakuan Pegawai Penyemak', 'Dengan ini, saya selaku pegawai penyemak memperakui bahawa:', [
                'Saya telah menyemak <strong>maklumat syarikat, dokumen sokongan dan senarai semak</strong> permohonan ini berdasarkan dokumen yang dikemukakan oleh pemohon dan pegawai kaunter.',
                'Saya telah meneliti hasil <strong>semakan pihak ketiga</strong> dengan agensi berkaitan (SSM, KKM, CIDB, SPAN, SPRM) bagi permohonan ini.',
                'Keputusan yang dibuat adalah berdasarkan penilaian saya yang <strong>bebas, telus dan adil</strong>, serta tiada sebarang konflik kepentingan antara saya dengan syarikat pemohon.',
                'Saya sedia maklum bahawa keputusan ini direkodkan atas nama saya dan <strong>tidak boleh diubah</strong> selepas disimpan.',
            ], 'akuan', 'Saya telah membaca dan bersetuju dengan perakuan di atas, dan mengesahkan bahawa permohonan ini telah disemak dengan teliti.') ?>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="<?= esc($kembali, 'attr') ?>" class="btn-lembut justify-center">Batal</a>
                <?= $butangSimpan ?>
            </div>
        </form>
    <?php elseif ($keputusan !== null): ?>
        <?= $kadKeputusan($keputusan, $keputusan['jenis'] === 'LENGKAP', ucwords(strtolower((string) $keputusan['jenis']))) ?>
    <?php else: ?>
        <?= $kosongKad('Tiada keputusan penyemak bagi permohonan ini' . (in_array($status, PenyemakModel::STATUS_MENUNGGU, true) ? ' (anda tiada akses Tindakan Penyemak)' : '') . '.', $jam) ?>
    <?php endif ?>
</section>
<?= $tutupPanel('keputusan') ?>

<?php if (isset($navigasi['pelulus'])): ?>
<?= $bukaPanel('pelulus') ?>
<!-- ============ H. Keputusan pelulus ============ -->
<section class="dash-masuk <?= $kad ?> scroll-mt-32 overflow-hidden" style="--d:125ms" aria-labelledby="tajuk-pelulus">
    <?= $tajuk('tajuk-pelulus', 'H', $bolehLulus ? 'Buat Keputusan' : 'Keputusan') ?>
    <?php if ($bolehLulus): ?>
        <form method="post" action="<?= url_to('manager.pelulus.keputusan', (int) $p['vid']) ?>" class="grid gap-5 p-5 sm:p-6"
              data-sahkan="Simpan keputusan pelulus?" data-sahkan-teks="<?= esc($semakanKemaskini ? 'LULUS: kemas kini diterima dan syarikat kekal aktif. TOLAK: dipulangkan kepada syarikat untuk dibetulkan.' : 'LULUS: pemohon perlu membuat bayaran yuran untuk diaktifkan. TOLAK: dipulangkan kepada pemohon untuk dikemas kini.', 'attr') ?> Keputusan tidak boleh diubah." data-sahkan-butang="Ya, simpan keputusan">
            <?= csrf_field() ?>
            <?= medan_radio('keputusan_lulus', 'Keputusan', $semakanKemaskini
                ? ['LULUS' => 'Lulus: terima kemas kini', 'TOLAK' => 'Tolak: pulangkan untuk dibetulkan']
                : ['LULUS' => 'Lulus: pemohon membuat bayaran', 'TOLAK' => 'Tolak: pulangkan kepada pemohon'], '', ['wajib' => true]) ?>
            <?= medan('textarea', 'ulasan_lulus', 'Ulasan pelulus', '', ['wajib' => true, 'baris' => 3, 'petunjuk' => $semakanKemaskini ? 'Bagi Tolak, nyatakan perkara yang perlu dibetulkan. Ulasan dihantar kepada syarikat melalui emel.' : 'Bagi Tolak, nyatakan perkara yang perlu dikemas kini. Ulasan dipaparkan kepada pemohon.', 'attrs' => ['maxlength' => 255]]) ?>
            <?= $perakuan('Perakuan Pegawai Pelulus', 'Dengan ini, saya selaku pegawai pelulus memperakui bahawa:', [
                'Saya telah meneliti <strong>maklumat permohonan, senarai semak, semakan pihak ketiga dan keputusan penyemak</strong> sebelum membuat keputusan ini.',
                'Keputusan ini dibuat mengikut <strong>dasar dan prosedur pendaftaran pembekal</strong> Pengurusan Air Pahang Berhad.',
                'Saya mematuhi <strong>dasar anti-rasuah dan integriti</strong> PAIP, serta tiada sebarang konflik kepentingan antara saya dengan syarikat pemohon.',
                $semakanKemaskini
                    ? 'Sekiranya diluluskan, kemas kini maklumat syarikat akan diterima; sekiranya ditolak, syarikat akan dimaklumkan untuk membuat pembetulan.'
                    : 'Sekiranya diluluskan, pemohon akan dimaklumkan untuk <strong>membuat bayaran yuran</strong> sebelum pendaftaran diaktifkan; sekiranya ditolak, permohonan akan dipulangkan kepada pemohon untuk dikemas kini.',
                'Saya sedia maklum bahawa keputusan ini direkodkan atas nama saya dan <strong>tidak boleh diubah</strong> selepas disimpan.',
            ], 'akuan_lulus', 'Saya telah membaca dan bersetuju dengan perakuan di atas.') ?>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="<?= esc($kembali, 'attr') ?>" class="btn-lembut justify-center">Batal</a>
                <?= $butangSimpan ?>
            </div>
        </form>
    <?php elseif ($keputusanPelulus !== null && ! in_array($status, PelulusModel::STATUS_MENUNGGU, true)): ?>
        <?= $kadKeputusan($keputusanPelulus, $keputusanPelulus['jenis'] === 'LULUS', $keputusanPelulus['jenis'] === 'LULUS' ? 'Lulus' : 'Tolak') ?>
    <?php else: ?>
        <?= $kosongKad(in_array($status, PelulusModel::STATUS_MENUNGGU, true) ? 'Menunggu keputusan pelulus.' : 'Tiada keputusan pelulus bagi permohonan ini.', $jam) ?>
    <?php endif ?>
</section>
<?= $tutupPanel('pelulus') ?>
<?php endif ?>

    </div>

    <!-- ============ Rekod urusan (di bawah navigasi; di bawah kandungan pada skrin kecil) ============ -->
    <section class="dash-masuk min-w-0 self-start overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-[0_1px_2px_rgba(15,23,42,.04)] lg:col-start-1 lg:row-start-2" style="--d:160ms" aria-labelledby="tajuk-rekod">
        <div class="flex items-center gap-2.5 border-b border-slate-100 px-4 py-3">
            <span class="grid size-7 place-items-center rounded-lg bg-slate-100 text-slate-500"><?= $svg($jam, 'size-3.5', '2') ?></span>
            <h2 id="tajuk-rekod" class="flex-1 text-sm font-semibold text-slate-900">Rekod Urusan</h2>
            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500"><?= count($rekod) ?></span>
        </div>
        <?php if ($rekod === []): ?>
        <p class="px-4 py-6 text-center text-xs text-slate-400">Tiada rekod urusan.</p>
    <?php else: ?>
        <ol class="relative max-h-[28rem] overflow-y-auto p-4">
            <?php foreach ($rekod as $i => $r):
                $negatif = in_array($r['jenis'], ['TIDAK LENGKAP', 'TOLAK'], true);
                $positif = in_array($r['jenis'], ['LENGKAP', 'LULUS', 'SAH TERIMA DOKUMEN', 'BAYARAN'], true);
            ?>
                <li class="relative flex gap-3 pb-4 last:pb-0">
                    <?php if ($i < count($rekod) - 1): ?><span class="absolute top-8 bottom-0 left-4 w-px bg-slate-200" aria-hidden="true"></span><?php endif ?>
                    <span class="relative grid size-8 shrink-0 place-items-center rounded-full ring-4 ring-white <?= $negatif ? 'bg-rose-100 text-rose-600' : ($positif ? 'bg-emerald-100 text-emerald-600' : 'bg-sky-100 text-sky-600') ?>">
                        <?= $svg($negatif ? $D['tidak'] : ($positif ? $D['ya'] : 'M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z'), 'size-3.5', '2.5') ?>
                    </span>
                    <button type="button" data-buka-dialog="dialog-urusan-<?= $i ?>" aria-haspopup="dialog" class="-my-1 min-w-0 flex-1 cursor-pointer rounded-xl px-2 py-2 text-left transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-slate-400">
                        <span class="flex flex-wrap items-baseline justify-between gap-x-3">
                            <span class="text-[13px] font-semibold text-slate-900"><?= esc($namaUrusan($r)) ?></span>
                            <span class="text-[11px] text-slate-400 tabular-nums"><?= esc($tarikh($r['tarikhmasa'], true) ?: '—') ?></span>
                        </span>
                        <span class="block text-xs text-slate-500"><?= esc(trim((string) $r['nama_penuh']) ?: '—') ?></span>
                        <?php if (trim((string) $r['ulasan']) !== ''): ?><span class="mt-1 line-clamp-2 text-xs break-words text-slate-600">“<?= esc((string) $r['ulasan']) ?>”</span><?php endif ?>
                    </button>
                </li>
            <?php endforeach ?>
        </ol>
    <?php endif ?>
    </section>
</div>

<!-- ============ Popup butiran rekod urusan ============ -->
<?php foreach ($rekod as $i => $r):
    $pegawaiUrusan = ($r['role'] ?? null) !== null; // rekod pemohon tiada peranan
    $butiranUrusan = [
        'Tarikh & masa' => $tarikh($r['tarikhmasa'], true),
        'Nama'          => trim((string) $r['nama_penuh']),
        'Jawatan'       => trim((string) ($pegawaiUrusan ? $r['nama_jawatan'] ?? '' : $r['jawatan'] ?? '')),
    ] + ($pegawaiUrusan ? ['Bahagian' => trim((string) ($r['nama_bahagian'] ?? '')), 'Peranan' => trim((string) ($r['nama_peranan'] ?? ''))] : []);
?>
    <dialog id="dialog-urusan-<?= $i ?>" class="dialog-borang" aria-labelledby="dialog-urusan-<?= $i ?>-tajuk">
        <div class="border-b border-slate-100 px-6 py-4">
            <h2 id="dialog-urusan-<?= $i ?>-tajuk" class="text-base font-bold text-slate-900"><?= esc($namaUrusan($r)) ?></h2>
            <p class="mt-0.5 text-xs text-slate-500">Urusan <?= $i + 1 ?> daripada <?= count($rekod) ?></p>
        </div>
        <dl class="grid gap-4 p-6 sm:grid-cols-2">
            <?php foreach ($butiranUrusan as $label => $nilai): ?>
                <div class="min-w-0"><dt class="text-xs text-slate-500"><?= esc($label) ?></dt><dd class="mt-0.5 text-sm font-medium break-words text-slate-900"><?= esc($nilai !== '' ? $nilai : '—') ?></dd></div>
            <?php endforeach ?>
            <div class="min-w-0 sm:col-span-2"><dt class="text-xs text-slate-500">Ulasan</dt><dd class="mt-0.5 text-sm break-words whitespace-pre-line text-slate-700"><?= esc(trim((string) $r['ulasan']) ?: 'Tiada ulasan.') ?></dd></div>
        </dl>
        <div class="flex justify-end border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <button type="button" data-tutup-dialog class="btn-lembut">Tutup</button>
        </div>
    </dialog>
<?php endforeach ?>

<?php if ($boleh): ?>
    <?php if (session('buka_dialog')): ?><div hidden data-buka-dialog-auto="<?= esc(session('buka_dialog'), 'attr') ?>"></div><?php endif ?>
    <?= dialog_buka('dialog-pihak-ketiga', 'Tambah semakan pihak ketiga', 'Tambah semakan pihak ketiga', url_to('manager.penyemak.pihakketiga', (int) $p['vid']), 'Rekod hasil semakan dengan agensi berkaitan.') ?>
        <?= medan('pilih', 'jenis_semakan', 'Agensi', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pilihan' => array_combine(array_keys(PenyemakModel::PIHAK_KETIGA), array_map(static fn ($k, $v) => $k . ' – ' . $v, array_keys(PenyemakModel::PIHAK_KETIGA), PenyemakModel::PIHAK_KETIGA))]) ?>
        <?= medan('textarea', 'ulasan_pihak', 'Hasil semakan', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pemegang' => 'cth. AKTIF, REKOD BERSIH - G2, TIADA REKOD', 'attrs' => ['maxlength' => 1000]]) ?>
    <?= dialog_tutup('Simpan') ?>
<?php endif ?>
<?= $this->endSection() ?>
