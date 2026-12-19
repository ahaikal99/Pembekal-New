<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\KaunterModel;
use App\Models\PermohonanModel;

/**
 * Senarai semak kaunter & sah terima dokumen.
 *
 * @var array      $p           permohonan (maklumat_latar_belakang + label)
 * @var array      $semak       maklumat_semak
 * @var array|null $penerimaan  rekod hantar_permohonan "SAH TERIMA DOKUMEN"
 * @var bool       $diterima
 * @var string     $kembali
 * @var array      $pegawai
 */
$kad    = 'rounded-2xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04)] ring-1 ring-slate-200/80';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static function (?string $t, bool $masa = false) use ($bulan): string {
    $ts = $t !== null && $t > '1000-01-01' ? strtotime($t) : false;

    return $ts !== false ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ($masa ? ', ' . date('g:i a', $ts) : '') : '—';
};
$kosong = (array) (session('semak_kosong') ?? []);
$lama   = (array) (old('semakan') ?? []);
$roc    = trim((string) ($p['NoROCBaru'] ?: $p['NoROC']));
$sijil  = trim((string) $p['NoSijil']);
$jumlahMedan = count(KaunterModel::medanSemak());

// Jawapan kaunter semasa & kiraan awal (dikemas kini secara langsung oleh JavaScript)
$jawapan = [];
foreach (KaunterModel::medanSemak() as $m) {
    $jawapan[$m] = $diterima ? (string) ($semak[$m . '_Kaunter'] ?? '') : (string) ($lama[$m] ?? '');
}
$bilYa      = count(array_filter($jawapan, static fn ($v) => $v === '1'));
$bilTidak   = count(array_filter($jawapan, static fn ($v) => $v === '0'));
$bilDitanda = $bilYa + $bilTidak;
$berbeza    = static fn (string $kaunter, string $pemohon): bool => $kaunter !== '' && in_array($pemohon, ['0', '1'], true) && $kaunter !== $pemohon;
$bilBeza    = count(array_filter(array_keys($jawapan), static fn ($m) => $berbeza($jawapan[$m], (string) ($semak[$m] ?? ''))));
$kod        = static fn (string $v): string => match ($v) { '1' => 'ya', '0' => 'tidak', default => '' };

$svg = static fn (string $d, string $kelas = 'size-3.5', string $lebar = '2.5'): string => '<svg class="' . $kelas . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $lebar . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
$D   = ['ya' => 'M5 12l5 5L20 7', 'tidak' => 'M6 6l12 12M18 6 6 18', 'kosong' => 'M7 12h10'];
// Penanda jawapan (bulatan kecil berikon), sama untuk lajur Pemohon & Kaunter (baca sahaja)
$penanda = static function (?string $v) use ($svg, $D): string {
    [$kelas, $label, $d] = match ((string) $v) {
        '1'     => ['bg-emerald-50 text-emerald-600 ring-emerald-200', 'Ya', $D['ya']],
        '0'     => ['bg-rose-50 text-rose-600 ring-rose-200', 'Tidak', $D['tidak']],
        default => ['bg-slate-50 text-slate-300 ring-slate-200', 'Tiada jawapan', $D['kosong']],
    };

    return '<span class="inline-grid size-6 place-items-center rounded-full ring-1 ring-inset ' . $kelas . '" title="' . $label . '">' . $svg($d) . '<span class="sr-only">' . $label . '</span></span>';
};
$info = [
    'No. Pendaftaran'  => $roc ?: '—',
    'No. Rujukan'      => (string) $p['NoRujukan'] ?: '—',
    'Kategori'         => (string) ($p['nama_kategori'] ?? '') ?: '—',
    'Jenis Organisasi' => (string) ($p['nama_organisasi'] ?? '') ?: '—',
    'Tarikh Dihantar'  => $tarikh($p['Hantar'], true),
];
$grid = 'grid grid-cols-[1.75rem_minmax(0,1fr)] gap-x-4 sm:grid-cols-[1.75rem_minmax(0,1fr)_4rem_9.5rem]';
// Warna bahagian senarai semak
$warnaBhg = [
    'a' => ['from-sky-500 to-blue-600', 'shadow-sky-500/25', 'bg-sky-500'],
    'b' => ['from-violet-500 to-purple-600', 'shadow-violet-500/25', 'bg-violet-500'],
    'c' => ['from-amber-400 to-orange-500', 'shadow-amber-500/25', 'bg-amber-500'],
];
$inisial = static function (string $nama): string {
    $kata = array_values(array_filter(preg_split('/\s+/', preg_replace('/\b(SDN|BHD|BERHAD|ENTERPRISE|RESOURCES|&)\b/i', '', $nama) ?? '') ?: []));
    $i = mb_strtoupper(mb_substr($kata[0] ?? $nama, 0, 1) . mb_substr($kata[1] ?? '', 0, 1));

    return $i !== '' ? $i : '?';
};
$lilitan = round(2 * M_PI * 44, 2);   // cincin kemajuan (r = 44)
$siap    = $bilDitanda === $jumlahMedan;
// Aliran permohonan: [label, keterangan, keadaan selesai|semasa|akan]
$langkah = [
    ['Dihantar', $tarikh($p['Hantar']), 'selesai'],
    ['Kaunter', $diterima ? $tarikh($penerimaan['tarikhmasa'] ?? null) : 'Sedang disemak', $diterima ? 'selesai' : 'semasa'],
    ['Penyemak', $diterima ? 'Menunggu semakan' : '', $diterima ? 'semasa' : 'akan'],
    ['Pelulus', '', 'akan'],
];
?>
<!-- ============ Kepala ============ -->
<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-900">
        <?= $svg('m15 18-6-6 6-6', 'size-4', '2') ?>
        Kembali ke senarai
    </a>
</div>

<section class="dash-masuk relative mt-3 overflow-hidden rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_12px_32px_-12px_rgba(15,23,42,.12)] ring-1 ring-slate-200/80" style="--d:40ms" aria-labelledby="tajuk-syarikat">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60rem_20rem_at_100%_0%,rgba(14,165,233,.10),transparent_60%),radial-gradient(40rem_16rem_at_0%_0%,rgba(99,102,241,.07),transparent_60%)]" aria-hidden="true"></div>
    <div class="relative flex items-start gap-4 p-5 sm:items-center sm:gap-5 sm:p-6">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-linear-to-br from-sky-500 to-indigo-600 text-base sm:size-14 sm:text-lg font-bold tracking-wide text-white shadow-lg shadow-sky-500/30" aria-hidden="true"><?= esc($inisial((string) $p['NamaSyarikat'])) ?></span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset <?= $diterima ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-amber-200' ?>">
                    <span class="relative flex size-1.5" aria-hidden="true">
                        <?php if (! $diterima): ?><span class="absolute inline-flex size-full animate-ping rounded-full bg-amber-400 opacity-75"></span><?php endif ?>
                        <span class="relative inline-flex size-1.5 rounded-full <?= $diterima ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                    </span>
                    <?= $diterima ? 'Telah Diterima' : 'Menunggu Penerimaan' ?>
                </span>
                <span class="inline-flex items-center rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-slate-200 ring-inset"><?= $sijil !== '' ? 'Pembaharuan · ' . esc($sijil) : 'Permohonan Baru' ?></span>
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
    </div>
    <ol class="relative flex items-start border-t border-slate-100 px-5 py-4 sm:px-6" aria-label="Aliran permohonan">
        <?php foreach ($langkah as $i => [$lbl, $ket, $keadaan]): $akhir = $i === count($langkah) - 1; ?>
            <li class="relative flex min-w-0 flex-1 flex-col items-center text-center" <?= $keadaan === 'semasa' ? 'aria-current="step"' : '' ?>>
                <?php if (! $akhir): ?>
                    <span class="absolute top-3.5 left-1/2 h-0.5 w-full <?= $keadaan === 'selesai' ? 'bg-linear-to-r from-emerald-400 ' . ($langkah[$i + 1][2] === 'selesai' ? 'to-emerald-400' : 'to-sky-400') : 'bg-slate-200' ?>" aria-hidden="true"></span>
                <?php endif ?>
                <span class="relative grid size-7 place-items-center rounded-full text-[11px] font-bold
                    <?= match ($keadaan) {
                        'selesai' => 'bg-emerald-500 text-white shadow-md shadow-emerald-500/30',
                        'semasa'  => 'bg-white text-sky-600 ring-2 ring-sky-500 shadow-md shadow-sky-500/25',
                        default   => 'bg-white text-slate-400 ring-1 ring-slate-200',
                    } ?>">
                    <?php if ($keadaan === 'semasa'): ?><span class="absolute inset-0 animate-ping rounded-full ring-2 ring-sky-400 opacity-40" aria-hidden="true"></span><?php endif ?>
                    <?= $keadaan === 'selesai' ? $svg($D['ya'], 'size-3.5', '3') : $i + 1 ?>
                </span>
                <span class="mt-2 text-xs font-semibold <?= $keadaan === 'akan' ? 'text-slate-400' : 'text-slate-800' ?>"><?= $lbl ?></span>
                <?php if ($ket !== '' && $ket !== '—'): ?><span class="mt-0.5 hidden truncate text-[11px] text-slate-500 sm:block"><?= esc($ket) ?></span><?php endif ?>
                <span class="sr-only"><?= match ($keadaan) { 'selesai' => '(selesai)', 'semasa' => '(peringkat semasa)', default => '(belum)' } ?></span>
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

<form method="post" action="<?= url_to('manager.kaunter.terima', (int) $p['vid']) ?>" id="borang-terima" <?= $diterima ? '' : 'data-semak-kaunter' ?> <?= $siap ? 'data-siap' : '' ?>
      data-sahkan="Sah terima dokumen permohonan ini?" data-sahkan-teks="Permohonan akan diserahkan kepada penyemak. Tindakan ini tidak boleh dibatalkan." data-sahkan-butang="Ya, sah terima"
      class="mt-6 grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
    <?= csrf_field() ?>

    <!-- ============ Senarai semak ============ -->
    <div class="min-w-0 space-y-5">
        <?php $n = 0; foreach (PermohonanModel::SEMAK as $kodBhg => [$tajukBhg, $ketBhg, $medan]):
            $ditandaBhg = count(array_filter(array_keys($medan), static fn ($m) => $jawapan[$m] !== ''));
        ?>
            <section class="dash-masuk <?= $kad ?> overflow-hidden transition-shadow hover:shadow-[0_1px_2px_rgba(15,23,42,.04),0_12px_32px_-16px_rgba(15,23,42,.15)]" style="--d:<?= 70 + $n * 8 ?>ms" aria-labelledby="tajuk-semak-<?= $kodBhg ?>" data-bahagian-semak <?= $ditandaBhg === count($medan) ? 'data-lengkap' : '' ?>>
                <div class="flex items-center gap-4 px-5 py-4">
                    <span class="relative grid size-10 shrink-0 place-items-center rounded-xl bg-linear-to-br <?= $warnaBhg[$kodBhg][0] ?> text-sm font-bold text-white uppercase shadow-md <?= $warnaBhg[$kodBhg][1] ?>" aria-hidden="true">
                        <?= esc($kodBhg) ?>
                        <span class="semak-lencana-siap absolute -right-1.5 -bottom-1.5 hidden size-5 place-items-center rounded-full bg-emerald-500 text-white ring-2 ring-white" title="Bahagian lengkap"><?= $svg($D['ya'], 'size-3', '3.5') ?></span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 id="tajuk-semak-<?= $kodBhg ?>" class="text-sm font-semibold text-slate-900"><?= esc(preg_replace('/^[A-C]\.\s*/', '', $tajukBhg)) ?></h2>
                        <p class="mt-0.5 text-xs text-slate-500"><?= esc($ketBhg) ?></p>
                    </div>
                    <div class="hidden w-28 shrink-0 sm:block">
                        <p class="text-right text-xs text-slate-500 tabular-nums"><span data-kiraan-bahagian class="font-semibold text-slate-900"><?= $ditandaBhg ?></span> / <?= count($medan) ?></p>
                        <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full <?= $warnaBhg[$kodBhg][2] ?> transition-all duration-300" style="width: <?= count($medan) ? $ditandaBhg / count($medan) * 100 : 0 ?>%" data-bar-bahagian></span></div>
                    </div>
                    <span class="shrink-0 text-xs text-slate-500 tabular-nums sm:hidden"><span data-kiraan-bahagian class="font-semibold text-slate-900"><?= $ditandaBhg ?></span>/<?= count($medan) ?></span>
                </div>

                <div class="<?= $grid ?> hidden border-y border-slate-100 bg-slate-50/80 px-5 py-2 text-[11px] font-semibold tracking-wide text-slate-500 uppercase sm:grid" aria-hidden="true">
                    <span class="text-right">#</span>
                    <span>Dokumen</span>
                    <span class="text-center">Pemohon</span>
                    <span class="text-center">Kaunter</span>
                </div>

                <ul class="divide-y divide-slate-100 border-t border-slate-100 sm:border-t-0" role="list">
                    <?php foreach ($medan as $m => $labelDok): $n++;
                        $nilai   = $jawapan[$m];
                        $pemohon = (string) ($semak[$m] ?? '');
                        $ralat   = in_array($m, $kosong, true);
                    ?>
                        <li class="<?= $grid ?> group/item items-center gap-y-3 px-5 py-3 transition-colors hover:bg-sky-50/40 data-ralat-semak:bg-rose-50/70"
                            data-item-semak data-pemohon="<?= esc($pemohon, 'attr') ?>" data-jawapan="<?= $kod($nilai) ?>" <?= $ralat ? 'data-ralat-semak' : '' ?>>
                            <span class="grid size-7 place-items-center rounded-lg bg-slate-100 text-[11px] font-bold text-slate-500 tabular-nums transition-colors group-data-[jawapan=tidak]/item:bg-rose-100 group-data-[jawapan=tidak]/item:text-rose-700 group-data-[jawapan=ya]/item:bg-emerald-100 group-data-[jawapan=ya]/item:text-emerald-700"><?= $n ?></span>
                            <div class="min-w-0">
                                <p class="text-sm leading-snug text-slate-800" id="dok-<?= esc($m, 'attr') ?>"><?= esc($labelDok) ?></p>
                                <?php if ($ralat): ?><p class="mt-0.5 text-xs font-medium text-rose-600" data-ralat-teks>Sila tandakan Ya atau Tidak.</p><?php endif ?>
                            </div>

                            <!-- Pemohon -->
                            <div class="col-start-2 flex items-center gap-2 sm:col-start-3 sm:justify-center">
                                <span class="text-xs text-slate-500 sm:hidden">Pemohon</span>
                                <span class="relative inline-flex">
                                    <?= $penanda($pemohon) ?>
                                    <span data-beza <?= $berbeza($nilai, $pemohon) ? '' : 'hidden' ?> class="absolute -top-1 -right-1 grid size-3.5 place-items-center rounded-full bg-amber-400 text-[9px] leading-none font-bold text-white ring-2 ring-white" title="Berbeza dengan jawapan kaunter">!<span class="sr-only">Berbeza dengan jawapan kaunter</span></span>
                                </span>
                            </div>

                            <!-- Kaunter -->
                            <div class="col-start-2 sm:col-start-4 sm:row-start-1 sm:justify-self-center">
                                <?php if ($diterima): ?>
                                    <span class="flex items-center gap-2"><span class="text-xs text-slate-500 sm:hidden">Kaunter</span><?= $penanda($nilai) ?></span>
                                <?php else: ?>
                                    <div class="grid w-full grid-cols-2 rounded-xl bg-slate-100/80 p-1 ring-1 ring-slate-200/60 ring-inset sm:w-38" role="radiogroup" aria-labelledby="dok-<?= esc($m, 'attr') ?>">
                                        <?php foreach (['1' => ['Ya', 'ya', 'peer-checked:from-emerald-500 peer-checked:to-emerald-600 peer-checked:shadow-emerald-600/30'], '0' => ['Tidak', 'tidak', 'peer-checked:from-rose-500 peer-checked:to-rose-600 peer-checked:shadow-rose-600/30']] as $v => [$teks, $k, $warna]): ?>
                                            <label class="cursor-pointer">
                                                <input type="radio" name="semakan[<?= esc($m, 'attr') ?>]" value="<?= $v ?>" class="peer sr-only" <?= $nilai === (string) $v ? 'checked' : '' ?>>
                                                <span class="semak-pilih flex h-7 items-center justify-center gap-1 rounded-lg bg-linear-to-b text-xs font-semibold text-slate-500 transition select-none hover:text-slate-900 active:scale-95 peer-checked:text-white peer-checked:shadow-md peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500 <?= $warna ?>"><?= $svg($D[$k], 'size-3.5') ?><?= $teks ?></span>
                                            </label>
                                        <?php endforeach ?>
                                    </div>
                                <?php endif ?>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ul>
            </section>
        <?php endforeach ?>
    </div>

    <!-- ============ Panel ringkasan & tindakan ============ -->
    <aside class="dash-masuk min-w-0 overflow-hidden rounded-2xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_12px_32px_-12px_rgba(15,23,42,.12)] ring-1 ring-slate-200/80 lg:sticky lg:top-24" style="--d:110ms" aria-label="Ringkasan semakan">
        <div class="p-5">
            <h2 class="text-sm font-semibold text-slate-900"><?= $diterima ? 'Hasil Semakan' : 'Kemajuan Semakan' ?></h2>
            <div class="mt-4 flex items-center gap-4">
                <div class="relative size-26 shrink-0" role="progressbar" aria-label="Dokumen ditanda" aria-valuemin="0" aria-valuemax="<?= $jumlahMedan ?>" aria-valuenow="<?= $bilDitanda ?>" data-bar-semak>
                    <svg class="size-full -rotate-90" viewBox="0 0 100 100" aria-hidden="true">
                        <defs>
                            <linearGradient id="grad-cincin" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0ea5e9"/><stop offset="100%" stop-color="#6366f1"/></linearGradient>
                            <linearGradient id="grad-cincin-siap" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#34d399"/><stop offset="100%" stop-color="#0d9488"/></linearGradient>
                        </defs>
                        <circle cx="50" cy="50" r="44" fill="none" stroke="#f1f5f9" stroke-width="9"/>
                        <circle cx="50" cy="50" r="44" fill="none" stroke="url(#grad-cincin)" stroke-width="9" stroke-linecap="round" class="transition-[stroke-dashoffset] duration-500 ease-out in-data-siap:[stroke:url(#grad-cincin-siap)]"
                                stroke-dasharray="<?= $lilitan ?>" stroke-dashoffset="<?= $jumlahMedan ? round($lilitan * (1 - $bilDitanda / $jumlahMedan), 2) : $lilitan ?>" data-cincin="<?= $lilitan ?>"/>
                    </svg>
                    <div class="absolute inset-0 grid place-content-center text-center" aria-live="polite">
                        <span class="text-2xl leading-none font-bold text-slate-900 tabular-nums in-data-siap:text-emerald-600" data-kiraan-ditanda><?= $bilDitanda ?></span>
                        <span class="mt-1 text-[11px] text-slate-500">daripada <?= $jumlahMedan ?></span>
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs leading-relaxed text-slate-500" data-mesej-belum <?= $siap ? 'hidden' : '' ?>><?= $diterima ? 'Dokumen yang tidak dijawab oleh kaunter.' : 'Tandakan setiap dokumen sebagai Ya atau Tidak.' ?></p>
                    <p class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 ring-inset whitespace-nowrap" data-mesej-siap <?= $siap ? '' : 'hidden' ?>><?= $svg($D['ya'], 'size-3.5', '3') ?>Semua ditanda</p>
                </div>
            </div>
            <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                <div class="flex items-center justify-between"><dt class="flex items-center gap-2 text-slate-600"><span class="size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>Ya</dt><dd class="font-semibold text-slate-900 tabular-nums" data-kiraan-ya><?= $bilYa ?></dd></div>
                <div class="flex items-center justify-between"><dt class="flex items-center gap-2 text-slate-600"><span class="size-2 rounded-full bg-rose-500" aria-hidden="true"></span>Tidak</dt><dd class="font-semibold text-slate-900 tabular-nums" data-kiraan-tidak><?= $bilTidak ?></dd></div>
                <div class="flex items-center justify-between"><dt class="flex items-center gap-2 text-slate-600"><span class="size-2 rounded-full bg-slate-300" aria-hidden="true"></span><?= $diterima ? 'Tiada jawapan' : 'Belum ditanda' ?></dt><dd class="font-semibold text-slate-900 tabular-nums" data-kiraan-belum><?= $jumlahMedan - $bilDitanda ?></dd></div>
                <div class="flex items-center justify-between" data-ringkasan-beza <?= $bilBeza > 0 ? '' : 'hidden' ?>><dt class="flex items-center gap-2 text-amber-700"><span class="size-2 rounded-full bg-amber-400" aria-hidden="true"></span>Berbeza dengan pemohon</dt><dd class="font-semibold text-amber-700 tabular-nums" data-kiraan-beza><?= $bilBeza ?></dd></div>
            </dl>
            <?php if (! $diterima): ?>
                <div class="mt-4 flex gap-2">
                    <button type="button" data-tanda-semua="1" class="flex-1 rounded-lg px-2 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50">Tanda semua Ya</button>
                    <button type="button" data-tanda-pemohon class="flex-1 rounded-lg px-2 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50">Ikut pemohon</button>
                </div>
            <?php endif ?>
        </div>

        <div class="border-t border-slate-100 bg-slate-50/60 p-5">
            <h2 class="text-sm font-semibold text-slate-900">Penerimaan Dokumen</h2>
            <?php if ($diterima): ?>
                <dl class="mt-3 space-y-2.5 text-sm">
                    <div><dt class="text-xs text-slate-500">Diterima oleh</dt><dd class="font-medium text-slate-900 uppercase"><?= esc((string) ($penerimaan['nama_penuh'] ?? '') ?: '—') ?></dd></div>
                    <div><dt class="text-xs text-slate-500">Jawatan</dt><dd class="text-slate-900"><?= esc((string) ($penerimaan['jawatan'] ?? '') ?: '—') ?></dd></div>
                    <div><dt class="text-xs text-slate-500">Tarikh diterima</dt><dd class="text-slate-900"><?= esc($tarikh($penerimaan['tarikhmasa'] ?? null, true)) ?></dd></div>
                </dl>
                <p class="mt-4 rounded-lg bg-emerald-50 px-3 py-2.5 text-xs leading-relaxed text-emerald-800">Dokumen telah diterima dan diserahkan kepada penyemak.</p>
            <?php else: ?>
                <div class="mt-3 flex items-center gap-3 rounded-xl bg-white p-3 ring-1 ring-slate-200/80">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-linear-to-br from-slate-700 to-slate-900 text-xs font-bold text-white" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr(trim((string) $pegawai['nama']) ?: '?', 0, 1))) ?></span>
                    <div class="min-w-0">
                        <p class="text-[11px] text-slate-500">Direkod atas nama</p>
                        <p class="truncate text-sm font-semibold text-slate-900 uppercase"><?= esc((string) $pegawai['nama']) ?></p>
                    </div>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-slate-500">Dengan menekan <strong class="text-slate-700">Sah Terima</strong>, saya mengesahkan semua dokumen telah diterima dan disemak mengikut senarai ini.</p>
                <div class="mt-3 grid gap-2">
                    <button type="submit" data-perlu-siap <?= $siap ? '' : 'disabled' ?> title="<?= $siap ? '' : 'Tandakan semua dokumen terlebih dahulu' ?>" class="semak-cahaya group/btn inline-flex disabled:cursor-not-allowed disabled:from-slate-300 disabled:to-slate-400 disabled:shadow-none disabled:hover:brightness-100 disabled:active:scale-100 items-center justify-center gap-2 rounded-xl bg-linear-to-r from-sky-600 to-indigo-600 in-data-siap:from-emerald-500 in-data-siap:to-teal-600 in-data-siap:shadow-emerald-500/30 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-600/25 transition hover:shadow-xl hover:shadow-indigo-600/30 hover:brightness-110 focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 focus-visible:outline-none active:scale-[.98]">
                        <?= $svg($D['ya'], 'size-4') ?>Sah Terima
                        <?= $svg('M5 12h14M13 6l6 6-6 6', 'size-4 transition-transform group-hover/btn:translate-x-0.5', '2') ?>
                    </button>
                    <a href="<?= esc($kembali, 'attr') ?>" class="btn-lembut justify-center">Batal</a>
                </div>
            <?php endif ?>
        </div>
    </aside>
</form>
<?= $this->endSection() ?>
