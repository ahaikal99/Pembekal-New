<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/** @var array $user */
/** @var list<array> $permohonan */
$bulan  = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$bulanP = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$hari   = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu'];
$tarikh = static fn (int $ts): string => date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
$tarikhPendek = static fn (string $ymd): string => ($ymd !== '' && $ts = strtotime($ymd)) ? date('j', $ts) . ' ' . $bulanP[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
$jam    = (int) date('G');
$salam  = match (true) {
    $jam < 12 => 'Selamat pagi',
    $jam < 15 => 'Selamat tengah hari',
    $jam < 19 => 'Selamat petang',
    default   => 'Selamat malam',
};

// keadaan => [label, jalur kiri, kotak status, ikon status, garis/bulatan selesai, cincin langkah semasa, ikon (path)]
$tema = [
    'aktif'     => ['Aktif',           'bg-emerald-500', 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'bg-emerald-500 text-white', 'bg-emerald-500', 'ring-emerald-500 text-emerald-600', 'M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Zm-3 9 2 2 4-4'],
    'kemaskini' => ['Perlu Kemaskini', 'bg-amber-400',   'bg-amber-50 text-amber-800 ring-amber-200',       'bg-amber-500 text-white',   'bg-sky-500',     'ring-amber-500 text-amber-600',     'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z'],
    'proses'    => ['Dalam Proses',    'bg-sky-500',     'bg-sky-50 text-sky-800 ring-sky-200',             'bg-sky-500 text-white',     'bg-sky-500',     'ring-sky-500 text-sky-600',         'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    'bayaran'   => ['Menunggu Bayaran', 'bg-indigo-500',  'bg-indigo-50 text-indigo-800 ring-indigo-200',    'bg-indigo-500 text-white',  'bg-sky-500',     'ring-indigo-500 text-indigo-600',   'M3 7h18v11H3zM3 11h18M7 15h3'],
    'tamat'     => ['Tamat Tempoh',    'bg-red-500',     'bg-red-50 text-red-800 ring-red-200',             'bg-red-500 text-white',     'bg-red-400',     'ring-red-500 text-red-600',         'M8 3v4M16 3v4M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm5 8 4 4m0-4-4 4'],
    'draf'      => ['Belum Dihantar',  'bg-violet-400',  'bg-violet-50 text-violet-800 ring-violet-200',    'bg-violet-500 text-white',  'bg-violet-500',  'ring-violet-500 text-violet-600',   'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h4'],
];
$langkahNama = \App\Models\MaklumatLatarBelakangModel::LANGKAH;
?>

<!-- ============ Sapaan ============ -->
<section class="dash-masuk relative overflow-hidden rounded-3xl border border-sky-100 bg-gradient-to-br from-sky-50 via-white to-cyan-50/60 px-6 pt-8 pb-24 sm:px-10 sm:pt-10 sm:pb-28">
    <div class="relative z-10 flex flex-col gap-6 lg:max-w-[60%]">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-600 shadow-xs ring-1 ring-slate-200/80">
                <span class="size-1.5 rounded-full bg-sky-500" aria-hidden="true"></span>
                <?= $hari[(int) date('w')] ?>, <?= $tarikh(time()) ?>
            </p>
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                <?= $salam ?>, <span class="text-sky-600"><?= esc($user['first_name']) ?></span>
            </h1>
            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">
                Urus dan pantau permohonan pendaftaran syarikat anda dengan Pengurusan Air Pahang Berhad.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="<?= url_to('pemohon.syarikat.daftar') ?>"
               class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
                Daftar Syarikat
            </a>
            <a href="<?= url_to('landing') ?>#soalan" class="inline-flex items-center gap-1 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-white hover:shadow-xs">
                Soalan lazim
                <svg class="size-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
            </a>
        </div>
    </div>

    <!-- Ilustrasi: titisan air -->
    <div class="pointer-events-none absolute top-1/2 right-6 hidden h-[115%] -translate-y-1/2 lg:block lg:right-14" aria-hidden="true">
    <svg class="dash-apung h-full" viewBox="0 0 260 240" fill="none" aria-hidden="true">
        <circle cx="130" cy="120" r="112" fill="#e0f2fe" opacity=".55"/>
        <circle cx="130" cy="120" r="80" fill="#e0f2fe"/>
        <ellipse cx="130" cy="196" rx="70" ry="9" fill="#bae6fd" opacity=".6"/>
        <path d="M130 44c-9 13-46 60-46 92a46 46 0 0 0 92 0c0-32-37-79-46-92Z" fill="#fff" stroke="#7dd3fc" stroke-width="3"/>
        <clipPath id="klip-titis"><path d="M130 44c-9 13-46 60-46 92a46 46 0 0 0 92 0c0-32-37-79-46-92Z"/></clipPath>
        <g clip-path="url(#klip-titis)">
            <path class="dash-ombak-perlahan" d="M8 140c12-6 24-6 36 0s24 6 36 0c12-6 24-6 36 0s24 6 36 0c12-6 24-6 36 0s24 6 36 0c12-6 24-6 36 0s24 6 36 0V200H8Z" fill="#38bdf8"/>
            <path class="dash-ombak" d="M8 152c12-5 24-5 36 0s24 5 36 0c12-5 24-5 36 0s24 5 36 0c12-5 24-5 36 0s24 5 36 0c12-5 24-5 36 0s24 5 36 0V200H8Z" fill="#0ea5e9"/>
        </g>
        <path d="M108 112c2-9 7-17 12-23" stroke="#bae6fd" stroke-width="5" stroke-linecap="round"/>
        <circle class="dash-naik" cx="206" cy="90" r="7" fill="#fff" stroke="#7dd3fc" stroke-width="2.5"/>
        <circle class="dash-naik" style="--d:1.4s" cx="54" cy="116" r="5" fill="#fff" stroke="#7dd3fc" stroke-width="2.5"/>
        <circle class="dash-naik" style="--d:2.6s" cx="216" cy="170" r="4" fill="#7dd3fc"/>
    </svg>
    </div>

    <!-- Ombak -->
    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-24 overflow-hidden" aria-hidden="true">
        <svg class="gelombang-perlahan absolute bottom-3 h-20 text-sky-200/60" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 60c240 40 480 40 720 0s480-40 720 0 480 40 720 0 480-40 720 0v60H0Z"/></svg>
        <svg class="gelombang absolute bottom-0 h-16 text-sky-300/50" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 70c240-34 480-34 720 0s480 34 720 0 480-34 720 0 480 34 720 0V120H0Z"/></svg>
        <svg class="gelombang absolute bottom-0 h-10 text-white [animation-duration:9s]" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 70c240 30 480 30 720 0s480-30 720 0 480 30 720 0 480-30 720 0V120H0Z"/></svg>
    </div>
</section>

<!-- ============ Notis ============ -->
<?= view('partials/notis', ['notis' => $notis ?? [], 'kelas' => 'mt-6'], ['saveData' => false]) ?>

<!-- ============ Senarai permohonan ============ -->
<section class="mt-10" aria-labelledby="tajuk-permohonan">
    <div class="dash-masuk mb-5 flex flex-wrap items-center justify-between gap-3" style="--d:120ms">
        <div>
            <h2 id="tajuk-permohonan" class="text-lg font-bold tracking-tight text-slate-900">Permohonan saya</h2>
            <p class="mt-0.5 text-sm text-slate-500">Senarai syarikat yang telah didaftarkan melalui akaun ini.</p>
        </div>
        <a href="<?= url_to('pemohon.bayaran.sejarah') ?>" class="btn-lembut">Sejarah Pembayaran</a>
    </div>

    <?php if ($permohonan === []): ?>
        <!-- Keadaan kosong -->
        <div class="dash-masuk rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-sky-50 text-sky-600">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V7l8-4 8 4v14M9 21v-5h6v5"/></svg>
            </span>
            <h3 class="mt-5 text-base font-semibold text-slate-900">Belum ada permohonan</h3>
            <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
                Syarikat yang anda daftarkan akan dipaparkan di sini bersama status permohonan terkini.
            </p>
            <a href="<?= url_to('pemohon.syarikat.daftar') ?>" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">Daftar syarikat pertama</a>
        </div>
    <?php else: ?>
        <ul class="space-y-4" role="list">
            <?php foreach ($permohonan as $k => $p): ?>
                <?php
                [$tLabel, $tJalur, $tKotak, $tIkonBg, $tSelesai, $tCincin, $tIkon] = $tema[$p['keadaan']] ?? $tema['draf'];
                $semasa = (int) $p['langkah'];
                $nota = match (true) {
                    $p['keadaan'] === 'aktif' && $p['tarikh_tamat'] !== null => 'Sah hingga ' . $tarikhPendek($p['tarikh_tamat']),
                    $p['keadaan'] === 'tamat' && $p['tarikh_tamat'] !== null => 'Tamat pada ' . $tarikhPendek($p['tarikh_tamat']),
                    $p['keadaan'] === 'kemaskini' && $p['ulasan'] !== null   => 'Sila semak ulasan ' . ($p['ulasan_oleh'] ?? 'pegawai'),
                    $p['status_label'] !== '' && $p['status_label'] !== $tLabel => $p['status_label'],
                    default                                                  => '',
                };
                ?>
                <li class="dash-masuk relative overflow-hidden rounded-2xl border <?= $p['keadaan'] === 'tamat' ? 'border-red-300' : 'border-slate-200/80' ?> bg-white shadow-[0_1px_2px_rgba(15,23,42,.04)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_12px_32px_-12px_rgba(15,23,42,.18)]" style="--d:<?= 180 + $k * 90 ?>ms">
                    <span class="absolute inset-y-0 left-0 w-1.5 <?= $tJalur ?>" aria-hidden="true"></span>

                    <div class="flex flex-col gap-5 py-5 pr-5 pl-6 sm:pr-6 sm:pl-7 lg:flex-row lg:items-center lg:gap-8">
                        <!-- Syarikat & kategori -->
                        <div class="min-w-0 lg:w-72 lg:shrink-0">
                            <h3 class="text-base leading-snug font-semibold text-slate-900"><?= esc($p['nama_syarikat'] ?: 'Tanpa nama') ?></h3>
                            <span class="mt-2 inline-flex max-w-full items-center gap-2 rounded-lg bg-slate-100 py-1 pr-2.5 pl-1 text-xs font-semibold text-slate-700" title="Kategori">
                                <span class="grid size-5 shrink-0 place-items-center rounded-md bg-slate-800 text-[11px] font-bold text-white"><?= esc($p['kategori_kod'] !== '' ? $p['kategori_kod'] : '–') ?></span>
                                <span class="truncate"><?= esc($p['kategori'] !== '' ? $p['kategori'] : 'Tiada kategori') ?></span>
                            </span>
                        </div>

                        <!-- Pergerakan proses -->
                        <div class="min-w-0 flex-1">
                            <ol class="flex items-start" aria-label="Pergerakan proses permohonan">
                                <?php foreach ($p['langkah_nama'] ?? $langkahNama as $i => $namaLangkah): ?>
                                    <?php
                                    $amaran  = $p['keadaan'] === 'kemaskini' && $i === $semasa;
                                    $tamat   = $p['keadaan'] === 'tamat' && $i === $semasa;
                                    $selesai = ! $tamat && ($i < $semasa || ($i === $semasa && $p['keadaan'] === 'aktif'));
                                    $kini    = $i === $semasa && ! $selesai;
                                    $label   = $tamat ? 'Tamat tempoh' : ($amaran ? 'Kemaskini' : $namaLangkah);
                                    $teks    = $kini ? 'font-semibold text-slate-900' : ($selesai ? 'font-medium text-slate-600' : 'text-slate-400');
                                    $ikon    = $amaran ? 'M12 7v6M12 17h.01' : ($tamat ? 'M12 7v5l3 2' : '');
                                    ?>
                                    <li class="relative flex flex-1 flex-col items-center text-center" <?= $i === $semasa ? 'aria-current="step"' : '' ?>>
                                        <?php if ($i > 0): ?>
                                            <span class="absolute top-3 right-[calc(50%+16px)] left-[calc(-50%+16px)] h-0.5 rounded-full bg-slate-200" aria-hidden="true">
                                                <?php if ($i <= $semasa): ?>
                                                    <span class="dash-isi block h-full rounded-full <?= $tSelesai ?>" style="--d:<?= 450 + $k * 90 + $i * 120 ?>ms"></span>
                                                <?php endif ?>
                                            </span>
                                        <?php endif ?>
                                        <?php if ($selesai): ?>
                                            <span class="dash-pop grid size-6 place-items-center rounded-full text-white <?= $tSelesai ?>" style="--d:<?= 420 + $k * 90 + $i * 120 ?>ms">
                                                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                                            </span>
                                        <?php elseif ($kini): ?>
                                            <span class="dash-pop grid size-6 place-items-center rounded-full bg-white ring-2 <?= $tCincin ?>" style="--d:<?= 420 + $k * 90 + $i * 120 ?>ms">
                                                <?php if ($ikon !== ''): ?>
                                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikon ?>"/></svg>
                                                <?php else: ?>
                                                    <span class="size-2 rounded-full bg-current" aria-hidden="true"></span>
                                                <?php endif ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="grid size-6 place-items-center rounded-full bg-white ring-1 ring-slate-200">
                                                <span class="size-1.5 rounded-full bg-slate-300" aria-hidden="true"></span>
                                            </span>
                                        <?php endif ?>
                                        <span class="mt-2 px-0.5 text-[11px] leading-tight sm:text-xs <?= $teks ?>"><?= esc($label) ?></span>
                                        <span class="sr-only"><?= $selesai ? 'Selesai' : ($kini ? 'Semasa' : 'Belum') ?></span>
                                    </li>
                                <?php endforeach ?>
                            </ol>
                        </div>

                        <!-- Status -->
                        <div class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 ring-1 ring-inset lg:w-56 lg:shrink-0 <?= $tKotak ?>">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg <?= $tIkonBg ?>">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $tIkon ?>"/></svg>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <p class="text-sm font-bold"><?= esc($tLabel) ?></p>
                                <?php if ($nota !== ''): ?>
                                    <p class="mt-0.5 truncate text-xs opacity-80" title="<?= esc($nota, 'attr') ?>"><?= esc($nota) ?></p>
                                <?php endif ?>
                            </div>
                        </div>
                    </div>

                        <?php if ($p['ulasan'] !== null): ?>
                            <!-- Ulasan kemaskini -->
                            <div class="mr-5 mb-5 ml-6 rounded-2xl bg-amber-50 sm:mr-6 sm:ml-7 px-4 py-3.5 ring-1 ring-amber-200/70">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                    <p class="flex items-center gap-2 text-sm font-semibold text-amber-900">
                                        <svg class="size-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                        Ulasan <?= esc($p['ulasan_oleh'] ?? 'pegawai') ?>
                                    </p>
                                    <?php if ($p['ulasan_tarikh']): ?>
                                        <span class="text-xs text-amber-700/70"><?= esc($tarikhPendek($p['ulasan_tarikh'])) ?></span>
                                    <?php endif ?>
                                </div>
                                <p class="mt-1.5 max-h-40 overflow-y-auto text-sm leading-relaxed text-amber-900/85"><?= nl2br(esc($p['ulasan'] !== '' ? $p['ulasan'] : 'Sila semak dan lengkapkan maklumat permohonan.')) ?></p>
                            </div>
                        <?php endif ?>

                    <!-- Butiran & tindakan -->
                    <div class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/70 py-3 pr-5 pl-6 sm:flex-row sm:items-center sm:pr-6 sm:pl-7">
                        <dl class="flex flex-wrap gap-x-8 gap-y-1.5 text-xs">
                            <?php foreach ([
                                ['No. rujukan', $p['no_rujukan']],
                                ['No. SSM', $p['no_ssm']],
                                ['Tarikh daftar', $tarikhPendek($p['tarikh_daftar'] ?? '')],
                            ] as [$label, $nilai]): ?>
                                <div class="flex items-baseline gap-2">
                                    <dt class="text-slate-400"><?= esc($label) ?></dt>
                                    <dd class="font-semibold text-slate-700 tabular-nums"><?= esc($nilai ?: '—') ?></dd>
                                </div>
                            <?php endforeach ?>
                        </dl>
                        <div class="flex shrink-0 items-center gap-2 sm:ml-auto">
                            <?php if ($p['keadaan'] === 'aktif'): ?>
                                <a href="<?= url_to('pemohon.sijil.cetak', $p['vid']) ?>" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>
                                    Cetak Sijil<span class="sr-only"> <?= esc($p['nama_syarikat']) ?> (tab baharu)</span>
                                </a>
                            <?php elseif ($p['keadaan'] === 'bayaran'): ?>
                                <a href="<?= url_to('pemohon.bayaran', $p['vid']) ?>"
                                   class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h18v11H3zM3 11h18M7 15h3"/></svg>
                                    Buat Bayaran<span class="sr-only"> <?= esc($p['nama_syarikat']) ?></span>
                                </a>
                            <?php elseif (! empty($p['perlu_baharui'])): ?>
                                <a href="<?= url_to('pemohon.bayaran', $p['vid']) ?>"
                                   class="inline-flex items-center gap-1.5 rounded-xl bg-red-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-red-700">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h18v11H3zM3 11h18M7 15h3"/></svg>
                                    Bayar Pembaharuan<span class="sr-only"> <?= esc($p['nama_syarikat']) ?></span>
                                </a>
                            <?php elseif ($p['keadaan'] === 'kemaskini'): ?>
                                <a href="<?= url_to('pemohon.permohonan', $p['vid']) ?>"
                                   class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-amber-600">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15.2 5.2l3.6 3.6M4 20l1-4.4L16.6 4a1.8 1.8 0 0 1 2.5 0l.9.9a1.8 1.8 0 0 1 0 2.5L8.4 19 4 20Z"/></svg>
                                    Kemaskini<span class="sr-only"> <?= esc($p['nama_syarikat']) ?></span>
                                </a>
                            <?php endif ?>
                            <?php if (! empty($p['resit_bid'])): ?>
                                <a href="<?= url_to('pemohon.bayaran.resit.cetak', $p['resit_bid']) ?>" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1 rounded-xl bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">
                                    Resit<span class="sr-only"> bayaran <?= esc($p['nama_syarikat']) ?> (tab baharu)</span>
                                </a>
                            <?php endif ?>
                            <a href="<?= url_to('pemohon.permohonan', $p['vid']) ?>"
                               class="inline-flex items-center gap-1 rounded-xl bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">
                                Lihat<span class="sr-only"> permohonan <?= esc($p['nama_syarikat']) ?></span>
                                <svg class="size-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
                            </a>
                        </div>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
