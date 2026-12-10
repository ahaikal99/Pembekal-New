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

$titisan = 'M12 2.5c-.3 0-.6.1-.8.4C9.6 5 5 11 5 14.6 5 18.7 8.1 21.5 12 21.5s7-2.8 7-6.9C19 11 14.4 5 12.8 2.9c-.2-.3-.5-.4-.8-.4Z';
?>

<!-- ============ Sapaan (tema air) ============ -->
<section class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-950 via-brand-900 to-sky-800 px-6 pt-8 pb-20 shadow-2xl shadow-brand-950/20 sm:px-10 sm:pt-10">
    <!-- titisan air besar -->
    <svg class="pointer-events-none absolute -top-10 right-4 -z-10 h-72 text-white/[.06] sm:right-16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="<?= $titisan ?>"/></svg>
    <div class="pointer-events-none absolute -top-24 left-1/3 -z-10 size-80 rounded-full bg-sky-400/20 blur-3xl" aria-hidden="true"></div>

    <!-- gelembung -->
    <div class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-full" aria-hidden="true">
        <span class="gelembung absolute bottom-6 left-[12%] size-3 rounded-full bg-white/30 ring-1 ring-white/40"></span>
        <span class="gelembung absolute bottom-4 left-[38%] size-2 rounded-full bg-white/30 ring-1 ring-white/40"></span>
        <span class="gelembung absolute bottom-8 left-[61%] size-4 rounded-full bg-white/20 ring-1 ring-white/30"></span>
        <span class="gelembung absolute bottom-2 left-[78%] size-2.5 rounded-full bg-white/30 ring-1 ring-white/40"></span>
        <span class="gelembung absolute bottom-5 left-[90%] size-3 rounded-full bg-white/25 ring-1 ring-white/30"></span>
    </div>

    <div class="flex flex-col gap-6 md:flex-row md:items-start md:justify-between">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-sky-100 ring-1 ring-white/15 backdrop-blur">
                <svg class="size-3.5 text-sky-300" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="<?= $titisan ?>"/></svg>
                <?= $hari[(int) date('w')] ?>, <?= $tarikh(time()) ?>
            </p>
            <h1 class="mt-4 text-3xl font-bold tracking-tight text-white sm:text-4xl">
                <?= $salam ?>,<br class="sm:hidden"> <span class="bg-gradient-to-r from-sky-200 to-cyan-300 bg-clip-text text-transparent"><?= esc($user['first_name']) ?></span>
            </h1>
            <p class="mt-3 max-w-xl text-sky-100/80">
                Urus dan pantau permohonan pendaftaran syarikat anda dengan Pengurusan Air Pahang Berhad.
            </p>
        </div>
    </div>

    <!-- gelombang air -->
    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-24 overflow-hidden" aria-hidden="true">
        <svg class="gelombang-perlahan absolute bottom-3 h-20 text-sky-300/25" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 60c240 40 480 40 720 0s480-40 720 0 480 40 720 0 480-40 720 0v60H0Z"/></svg>
        <svg class="gelombang absolute bottom-0 h-16 text-slate-50" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 70c180-30 360-30 540 0s360 30 540 0 360-30 540 0 360 30 540 0 360-30 540 0 360 30 180 15V120H0Z"/></svg>
    </div>
</section>

<div class="mt-8">
    <!-- ============ Senarai permohonan ============ -->
    <section class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-200" aria-labelledby="tajuk-permohonan">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-6">
            <div>
                <h2 id="tajuk-permohonan" class="text-lg font-bold text-brand-950">Permohonan saya</h2>
                <p class="mt-0.5 text-sm text-slate-500">Senarai syarikat yang telah didaftarkan melalui akaun ini.</p>
            </div>
            <a href="<?= url_to('pemohon.syarikat.daftar') ?>" class="btn-primary !py-2.5">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
                Daftar Syarikat
            </a>
        </div>


        <?php if ($permohonan === []): ?>
            <!-- Keadaan kosong -->
            <div class="flex flex-col items-center px-6 py-14 text-center">
                <div class="relative">
                    <div class="absolute inset-0 rounded-full bg-sky-200/50 blur-2xl" aria-hidden="true"></div>
                    <svg class="relative h-28" viewBox="0 0 120 140" aria-hidden="true">
                        <defs>
                            <linearGradient id="titis" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8eceff"/><stop offset="1" stop-color="#1d70f1"/></linearGradient>
                            <clipPath id="titis-klip"><path d="M60 6C52 18 18 62 18 88a42 42 0 0 0 84 0C102 62 68 18 60 6Z"/></clipPath>
                        </defs>
                        <path d="M60 6C52 18 18 62 18 88a42 42 0 0 0 84 0C102 62 68 18 60 6Z" fill="#eef7ff" stroke="#bce0ff" stroke-width="3"/>
                        <g clip-path="url(#titis-klip)">
                            <path d="M0 96c20-8 40-8 60 0s40 8 60 0v50H0Z" fill="url(#titis)"/>
                            <path d="M0 104c20-6 40-6 60 0s40 6 60 0v50H0Z" fill="#155ade" opacity=".5"/>
                        </g>
                        <circle cx="44" cy="70" r="5" fill="#fff" opacity=".9"/>
                    </svg>
                </div>
                <h3 class="mt-6 text-base font-bold text-brand-950">Belum ada permohonan</h3>
                <p class="mt-1 max-w-sm text-sm text-slate-500">
                    Syarikat yang anda daftarkan akan dipaparkan di sini bersama status permohonan terkini.
                </p>
                <a href="<?= url_to('pemohon.syarikat.daftar') ?>" class="btn-outline mt-6">Daftar syarikat pertama</a>
            </div>
        <?php else: ?>
            <!-- Kad permohonan -->
            <div class="flex items-center justify-between px-6 pt-6 text-sm">
                <p class="text-slate-500"><span class="font-semibold text-brand-950"><?= count($permohonan) ?></span> syarikat didaftarkan</p>
            </div>
            <?php
            // [label, panel, segmen selesai, segmen semasa, cincin hover, ikon]
            $tema = [
                'aktif'     => ['Aktif', 'from-emerald-500 via-emerald-600 to-teal-700', 'bg-emerald-500', 'bg-emerald-300', 'hover:ring-emerald-300', 'M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Zm-3 9 2 2 4-4'],
                'kemaskini' => ['Perlu Kemaskini', 'from-amber-400 via-orange-500 to-orange-600', 'bg-sky-500', 'bg-amber-400', 'hover:ring-amber-300', 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z'],
                'proses'    => ['Dalam Proses', 'from-sky-500 via-brand-600 to-brand-800', 'bg-sky-500', 'bg-sky-300', 'hover:ring-sky-300', 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
                'ditolak'   => ['Ditolak', 'from-rose-500 via-red-600 to-red-700', 'bg-slate-400', 'bg-red-500', 'hover:ring-red-300', 'M15 9l-6 6m0-6 6 6m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
                'tamat'     => ['Tamat Tempoh', 'from-slate-500 via-slate-600 to-slate-700', 'bg-slate-400', 'bg-slate-400', 'hover:ring-slate-300', 'M8 3v4M16 3v4M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm5 8 4 4m0-4-4 4'],
                'draf'      => ['Belum Dihantar', 'from-slate-400 via-slate-500 to-slate-600', 'bg-sky-500', 'bg-slate-300', 'hover:ring-slate-300', 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h4'],
            ];
            $langkahNama = \App\Models\MaklumatLatarBelakangModel::LANGKAH;
            ?>
            <ul class="space-y-5 p-6" role="list">
                <?php foreach ($permohonan as $p): ?>
                    <?php
                    [$tLabel, $tPanel, $tSelesai, $tSemasa, $tHover, $tIkon] = $tema[$p['keadaan']] ?? $tema['draf'];
                    [$tCip, $tTitik] = [
                        'aktif'     => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'bg-emerald-500'],
                        'kemaskini' => ['bg-amber-50 text-amber-800 ring-amber-300', 'bg-amber-500'],
                        'proses'    => ['bg-sky-50 text-sky-700 ring-sky-200', 'bg-sky-500'],
                        'ditolak'   => ['bg-red-50 text-red-700 ring-red-200', 'bg-red-500'],
                        'tamat'     => ['bg-slate-100 text-slate-600 ring-slate-300', 'bg-slate-400'],
                        'draf'      => ['bg-slate-100 text-slate-600 ring-slate-200', 'bg-slate-400'],
                    ][$p['keadaan']] ?? ['bg-slate-100 text-slate-600 ring-slate-200', 'bg-slate-400'];
                    $semasa  = (int) $p['langkah'];
                    $peratus = $p['keadaan'] === 'aktif' ? 100 : (int) round($semasa / (count($langkahNama) - 1) * 100);
                    ?>
                    <li class="group flex flex-col overflow-hidden rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-[0_2px_4px_rgba(15,23,42,.04),0_20px_40px_-12px_rgba(15,23,42,.18)] md:flex-row <?= $tHover ?>">

                        <!-- Panel status -->
                        <div class="relative isolate flex shrink-0 items-center gap-4 overflow-hidden bg-gradient-to-br px-6 py-5 text-white md:w-56 md:flex-col md:items-start md:justify-between md:py-6 <?= $tPanel ?>">
                            <svg class="pointer-events-none absolute inset-x-0 -bottom-1 -z-10 h-14 w-full text-white/10" viewBox="0 0 400 60" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 30c50-20 100-20 150 0s100 20 150 0 75-15 100-8V60H0Z"/></svg>
                            <svg class="pointer-events-none absolute -top-6 -right-6 -z-10 h-28 text-white/10" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="<?= $titisan ?>"/></svg>

                            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white/20 text-xl font-extrabold shadow-inner ring-1 ring-white/30 backdrop-blur">
                                <?php if ($p['kategori_kod'] !== ''): ?>
                                    <?= esc($p['kategori_kod']) ?>
                                <?php else: ?>
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V7l8-4 8 4v14M9 21v-5h6v5"/></svg>
                                <?php endif ?>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium tracking-wider text-white/70 uppercase">Kategori</p>
                                <p class="text-lg leading-tight font-bold"><?= esc($p['kategori'] !== '' ? $p['kategori'] : 'Tiada kategori') ?></p>
                            </div>
                        </div>

                        <!-- Kandungan -->
                        <div class="flex min-w-0 flex-1 flex-col gap-5 p-5 sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-lg leading-snug font-bold text-brand-950" title="<?= esc($p['nama_syarikat'], 'attr') ?>"><?= esc($p['nama_syarikat'] ?: 'Tanpa nama') ?></h3>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 <?= $tCip ?>">
                                            <span class="relative flex size-2">
                                                <?php if (in_array($p['keadaan'], ['aktif', 'kemaskini', 'proses'], true)): ?>
                                                    <span class="absolute inline-flex size-full animate-ping rounded-full opacity-60 <?= $tTitik ?>"></span>
                                                <?php endif ?>
                                                <span class="relative inline-flex size-2 rounded-full <?= $tTitik ?>"></span>
                                            </span>
                                            <?= esc($tLabel) ?>
                                        </span>
                                        <?php if (($p['keadaan'] === 'aktif' || $p['keadaan'] === 'tamat') && $p['tarikh_tamat']): ?>
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-xs font-semibold ring-1 <?= $p['keadaan'] === 'aktif' ? 'text-emerald-700 ring-emerald-200' : 'text-slate-500 ring-slate-200' ?>">
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3v4M16 3v4M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/></svg>
                                                <?= $p['keadaan'] === 'aktif' ? 'Sah hingga' : 'Tamat pada' ?> <?= esc($tarikhPendek($p['tarikh_tamat'])) ?>
                                            </span>
                                        <?php endif ?>
                                        <?php if ($p['status_label'] !== '' && $p['keadaan'] !== 'aktif'): ?>
                                            <span class="text-xs text-slate-500"><?= esc($p['status_label']) ?></span>
                                        <?php endif ?>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <?php if ($p['keadaan'] === 'aktif'): ?>
                                        <a href="#" data-swal="coming-soon" data-feature="Cetak sijil"
                                           class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 transition hover:-translate-y-0.5 hover:shadow-xl">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>
                                            Cetak Sijil<span class="sr-only"> <?= esc($p['nama_syarikat']) ?></span>
                                        </a>
                                    <?php elseif ($p['keadaan'] === 'kemaskini'): ?>
                                        <a href="#" data-swal="coming-soon" data-feature="Kemaskini permohonan"
                                           class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-orange-500/25 transition hover:-translate-y-0.5 hover:shadow-xl">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15.2 5.2l3.6 3.6M4 20l1-4.4L16.6 4a1.8 1.8 0 0 1 2.5 0l.9.9a1.8 1.8 0 0 1 0 2.5L8.4 19 4 20Z"/></svg>
                                            Kemaskini<span class="sr-only"> <?= esc($p['nama_syarikat']) ?></span>
                                        </a>
                                    <?php endif ?>
                                    <a href="#" data-swal="coming-soon" data-feature="Maklumat permohonan"
                                       class="inline-flex items-center gap-1 rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-brand-600 hover:text-white">
                                        Lihat<span class="sr-only"> permohonan <?= esc($p['nama_syarikat']) ?></span>
                                        <svg class="size-4 transition group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
                                    </a>
                                </div>
                            </div>

                            <!-- Jubin maklumat -->
                            <dl class="grid grid-cols-2 gap-2.5 text-sm sm:grid-cols-3">
                                <?php foreach ([
                                    ['No. rujukan', $p['no_rujukan'], 'M7 7h10M7 12h10M7 17h6M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z'],
                                    ['No. SSM', $p['no_ssm'], 'M4 21V7l8-4 8 4v14M9 21v-5h6v5'],
                                    ['Tarikh daftar', $tarikhPendek($p['tarikh_daftar'] ?? ''), 'M8 3v4M16 3v4M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z'],
                                ] as [$label, $nilai, $ikon]): ?>
                                    <div class="flex min-w-0 items-center gap-3 rounded-2xl bg-slate-50 px-3.5 py-2.5 ring-1 ring-slate-100 last:col-span-2 sm:last:col-span-1">
                                        <span class="hidden size-8 shrink-0 place-items-center rounded-xl bg-white text-slate-400 shadow-sm ring-1 ring-slate-100 sm:grid">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikon ?>"/></svg>
                                        </span>
                                        <div class="min-w-0">
                                            <dt class="text-[11px] text-slate-500"><?= esc($label) ?></dt>
                                            <dd class="truncate font-semibold text-brand-950" title="<?= esc($nilai ?: '', 'attr') ?>"><?= esc($nilai ?: '—') ?></dd>
                                        </div>
                                    </div>
                                <?php endforeach ?>
                            </dl>

                            <!-- Pergerakan proses -->
                            <div>
                                <div class="mb-4 flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-600">Pergerakan proses</span>
                                    <span class="font-bold text-brand-950"><?= $peratus ?>%</span>
                                </div>
                                <?php
                                $ikonLangkah = [
                                    'M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z',                                   // Dihantar
                                    'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm10 2-4.35-4.35',                   // Semakan
                                    'M9 12l2 2 4-4M7.8 4.7a3.4 3.4 0 0 0 1.9-.8 3.4 3.4 0 0 1 4.6 0c.5.5 1.2.8 1.9.8a3.4 3.4 0 0 1 3.1 3.1c.1.7.3 1.4.8 1.9a3.4 3.4 0 0 1 0 4.6 3.4 3.4 0 0 0-.8 1.9 3.4 3.4 0 0 1-3.1 3.1 3.4 3.4 0 0 0-1.9.8 3.4 3.4 0 0 1-4.6 0 3.4 3.4 0 0 0-1.9-.8 3.4 3.4 0 0 1-3.1-3.1 3.4 3.4 0 0 0-.8-1.9 3.4 3.4 0 0 1 0-4.6c.5-.5.8-1.2.8-1.9a3.4 3.4 0 0 1 3.1-3.1Z', // Kelulusan
                                    'M2 7h20v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7Zm0 0 1-3h18l1 3M6 15h4',     // Bayaran
                                    'M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z',                  // Aktif
                                ];
                                $cincinKini = ['aktif' => 'ring-emerald-500 text-emerald-600', 'kemaskini' => 'ring-amber-500 text-amber-600', 'proses' => 'ring-sky-500 text-sky-600', 'ditolak' => 'ring-red-500 text-red-600', 'tamat' => 'ring-slate-400 text-slate-500', 'draf' => 'ring-sky-500 text-sky-600'][$p['keadaan']] ?? 'ring-sky-500 text-sky-600';
                                ?>
                                <ol class="flex items-start" aria-label="Pergerakan proses permohonan">
                                    <?php foreach ($langkahNama as $i => $namaLangkah): ?>
                                        <?php
                                        $gagal   = $p['keadaan'] === 'ditolak' && $i === $semasa;
                                        $amaran  = $p['keadaan'] === 'kemaskini' && $i === $semasa;
                                        $tamat   = $p['keadaan'] === 'tamat' && $i === $semasa;
                                        $selesai = ! $tamat && ($i < $semasa || ($i === $semasa && $p['keadaan'] === 'aktif'));
                                        $kini    = $i === $semasa && ! $selesai && ! $gagal && ! $amaran && ! $tamat;
                                        $label   = $tamat ? 'Tamat tempoh' : ($gagal ? 'Ditolak' : ($amaran ? 'Kemaskini' : $namaLangkah));
                                        ?>
                                        <li class="relative flex flex-1 flex-col items-center text-center" <?= $i === $semasa ? 'aria-current="step"' : '' ?>>
                                            <?php if ($i > 0): ?>
                                                <span class="absolute top-[18px] right-[calc(50%+22px)] left-[calc(-50%+22px)] h-[3px] rounded-full <?= $i <= $semasa ? $tSelesai : 'bg-slate-200' ?>" aria-hidden="true"></span>
                                            <?php endif ?>

                                            <?php if ($gagal): ?>
                                                <span class="relative grid size-9 place-items-center rounded-full bg-gradient-to-br from-rose-500 to-red-600 text-white shadow-lg shadow-red-500/30 ring-4 ring-red-100">
                                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                                </span>
                                            <?php elseif ($amaran): ?>
                                                <span class="relative grid size-9 place-items-center rounded-full bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-lg shadow-orange-500/30 ring-4 ring-amber-100">
                                                    <span class="absolute inset-0 animate-ping rounded-full bg-amber-400 opacity-30"></span>
                                                    <svg class="relative size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 7v6M12 17h.01"/></svg>
                                                </span>
                                            <?php elseif ($tamat): ?>
                                                <span class="relative grid size-9 place-items-center rounded-full bg-gradient-to-br from-slate-400 to-slate-500 text-white shadow-md ring-4 ring-slate-100">
                                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                                </span>
                                            <?php elseif ($selesai): ?>
                                                <span class="relative grid size-9 place-items-center rounded-full <?= $tSelesai ?> text-white shadow-md ring-4 ring-white">
                                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                                                </span>
                                            <?php elseif ($kini): ?>
                                                <span class="relative grid size-9 place-items-center rounded-full bg-white shadow-md ring-[3px] <?= $cincinKini ?>">
                                                    <span class="absolute -inset-1 animate-ping rounded-full ring-2 opacity-30 <?= $cincinKini ?>"></span>
                                                    <svg class="relative size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikonLangkah[$i] ?>"/></svg>
                                                </span>
                                            <?php else: ?>
                                                <span class="relative grid size-9 place-items-center rounded-full bg-slate-100 text-slate-400 ring-4 ring-white">
                                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikonLangkah[$i] ?>"/></svg>
                                                </span>
                                            <?php endif ?>

                                            <span class="mt-2 text-[11px] leading-tight sm:text-xs <?= $gagal ? 'font-bold text-red-600' : ($amaran ? 'font-bold text-amber-700' : ($kini ? 'font-bold text-brand-950' : ($selesai || $tamat ? 'font-semibold text-slate-700' : 'text-slate-400'))) ?>"><?= esc($label) ?></span>
                                            <span class="mt-0.5 hidden text-[10px] text-slate-400 sm:block"><?= $selesai ? 'Selesai' : ($kini ? 'Sedang diproses' : ($gagal || $amaran || $tamat ? '' : 'Belum')) ?></span>
                                        </li>
                                    <?php endforeach ?>
                                </ol>
                            </div>

                            <?php if ($p['ulasan'] !== null): ?>
                                <!-- Ulasan kemaskini -->
                                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-50 to-orange-50/60 p-4 ring-1 ring-amber-200/80">
                                    <span class="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-amber-400 to-orange-500" aria-hidden="true"></span>
                                    <div class="flex items-start gap-3 pl-1">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-amber-600 shadow-sm ring-1 ring-amber-100">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center justify-between gap-x-3">
                                                <p class="text-sm font-bold text-amber-900">Ulasan pegawai</p>
                                                <?php if ($p['ulasan_tarikh']): ?>
                                                    <span class="text-xs text-amber-700/80"><?= esc($tarikhPendek($p['ulasan_tarikh'])) ?></span>
                                                <?php endif ?>
                                            </div>
                                            <p class="mt-1 max-h-40 overflow-y-auto text-sm leading-relaxed text-amber-900/90"><?= nl2br(esc($p['ulasan'] !== '' ? $p['ulasan'] : 'Sila semak dan lengkapkan maklumat permohonan.')) ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endif ?>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>

</div>
<?= $this->endSection() ?>
