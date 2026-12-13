<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
/**
 * @var array $pegawai
 * @var array $ringkasan  semak, kelulusan, aktif, tamat30, baharu_bulan_ini
 * @var array<int,int> $status
 * @var list<array{bulan:string, bil:int}> $bulanan
 * @var list<array{kategori:string, bil:int}> $kategori
 * @var list<array> $terkini
 * @var list<array> $akanTamat
 * @var int   $aduan
 * @var array $bayaran    bil, amaun
 */
use App\Models\PapanPemukaPegawaiModel;

$bulanP  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$bulanL  = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$hari    = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu'];
$nombor  = static fn (int|float $n): string => number_format($n);
$tarikh  = static fn (?string $t): string => ($t && ! str_starts_with($t, '0000') && $ts = strtotime($t)) ? date('j', $ts) . ' ' . $bulanP[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
$jam     = (int) date('G');
$salam   = match (true) { $jam < 12 => 'Selamat pagi', $jam < 15 => 'Selamat tengah hari', $jam < 19 => 'Selamat petang', default => 'Selamat malam' };

$maksBulan = max(1, ...array_column($bulanan, 'bil'));
$jumlahSetahun = array_sum(array_column($bulanan, 'bil'));
// Skala paksi-y: bundarkan ke atas kepada gandaan 10
$siling = (int) max(10, ceil($maksBulan / 10) * 10);
?>

<!-- ============ Kepala ============ -->
<div class="dash-masuk flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm text-slate-500"><?= $hari[(int) date('w')] ?>, <?= date('j') . ' ' . $bulanL[(int) date('n')] . ' ' . date('Y') ?></p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]"><?= $salam ?>, <?= esc(trim($pegawai['nama'] ?? '') ?: 'Pegawai') ?></h1>
        <p class="mt-1 text-sm text-slate-500">Ringkasan permohonan dan pembekal Sistem Pembekal PAIP.</p>
    </div>
</div>

<!-- ============ KPI ============ -->
<div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?php foreach ([
        ['Menunggu semakan', $ringkasan['semak'] ?? 0, 'Permohonan dalam proses semak', 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm10 2-4.35-4.35', 'bg-sky-50 text-sky-600 ring-sky-100'],
        ['Menunggu kelulusan', $ringkasan['kelulusan'] ?? 0, 'Semakan selesai, proses kelulusan', 'M9 12l2 2 4-4M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z', 'bg-amber-50 text-amber-600 ring-amber-100'],
        ['Pembekal aktif', $ringkasan['aktif'] ?? 0, 'Pendaftaran masih sah', 'M4 21V7l8-4 8 4v14M9 21v-5h6v5', 'bg-emerald-50 text-emerald-600 ring-emerald-100'],
        ['Tamat dalam 30 hari', $ringkasan['tamat30'] ?? 0, 'Pembekal aktif yang akan tamat', 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'bg-rose-50 text-rose-600 ring-rose-100'],
    ] as $i => [$label, $nilai, $ket, $ikon, $warna]): ?>
        <div class="dash-masuk rounded-2xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80" style="--d:<?= 80 + $i * 60 ?>ms">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm font-medium text-slate-500"><?= esc($label) ?></p>
                <span class="grid size-9 shrink-0 place-items-center rounded-xl ring-1 <?= $warna ?>">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikon ?>"/></svg>
                </span>
            </div>
            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 tabular-nums"><?= $nombor($nilai) ?></p>
            <p class="mt-1 text-xs text-slate-400"><?= esc($ket) ?></p>
        </div>
    <?php endforeach ?>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <!-- ============ Carta: permohonan baharu 12 bulan ============ -->
    <section class="dash-masuk rounded-2xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6 lg:col-span-2" style="--d:320ms" aria-labelledby="tajuk-bulanan">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <div>
                <h2 id="tajuk-bulanan" class="text-base font-semibold text-slate-900">Permohonan baharu</h2>
                <p class="text-xs text-slate-500">12 bulan terakhir · ikut tarikh pendaftaran</p>
            </div>
            <p class="text-sm text-slate-500"><span class="font-bold text-slate-900 tabular-nums"><?= $nombor($jumlahSetahun) ?></span> permohonan</p>
        </div>

        <div class="relative mt-6 h-56" aria-hidden="true">
            <!-- garisan grid & label paksi-y (recessive) -->
            <?php foreach ([1, 0.5, 0] as $f): ?>
                <div class="absolute inset-x-0 flex items-center gap-2" style="bottom: <?= $f * 100 ?>%">
                    <span class="w-7 shrink-0 text-right text-[11px] text-slate-400 tabular-nums -translate-y-1/2"><?= (int) round($siling * $f) ?></span>
                    <span class="h-px flex-1 <?= $f === 0 ? 'bg-slate-300' : 'bg-slate-100' ?>"></span>
                </div>
            <?php endforeach ?>
            <div class="absolute inset-y-0 right-0 left-9 flex items-end gap-[2px]">
                <?php foreach ($bulanan as $i => $b): ?>
                    <?php
                    [$y, $m] = explode('-', $b['bulan']);
                    $tinggi  = $b['bil'] > 0 ? max(2, $b['bil'] / $siling * 100) : 0;
                    $akhir   = $i === array_key_last($bulanan);
                    ?>
                    <div class="group relative flex h-full flex-1 items-end justify-center">
                        <!-- kawasan hover lebih besar daripada bar -->
                        <div class="absolute inset-0 rounded-md transition group-hover:bg-slate-50"></div>
                        <div class="relative w-full max-w-9 rounded-t-[4px] transition <?= $akhir ? 'bg-sky-600' : 'bg-sky-400 group-hover:bg-sky-500' ?>" style="height: <?= $tinggi ?>%"></div>
                        <?php if ($akhir): ?>
                            <span class="absolute text-xs font-semibold text-slate-700 tabular-nums" style="bottom: calc(<?= $tinggi ?>% + 4px)"><?= $b['bil'] ?></span>
                        <?php endif ?>
                        <!-- tooltip -->
                        <div class="pointer-events-none absolute z-10 hidden -translate-y-2 rounded-lg bg-slate-900 px-2.5 py-1.5 text-center whitespace-nowrap shadow-lg group-hover:block" style="bottom: calc(<?= $tinggi ?>% + 8px)">
                            <p class="text-[11px] text-slate-300"><?= $bulanL[(int) $m] . ' ' . $y ?></p>
                            <p class="text-sm font-semibold text-white tabular-nums"><?= $b['bil'] ?> permohonan</p>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
        <div class="mt-2 flex gap-[2px] pl-9" aria-hidden="true">
            <?php foreach ($bulanan as $b): ?>
                <?php [, $m] = explode('-', $b['bulan']); ?>
                <span class="flex-1 text-center text-[11px] text-slate-400"><?= $bulanP[(int) $m] ?></span>
            <?php endforeach ?>
        </div>
        <!-- jadual untuk pembaca skrin -->
        <table class="sr-only">
            <caption>Permohonan baharu bagi 12 bulan terakhir</caption>
            <thead><tr><th scope="col">Bulan</th><th scope="col">Bilangan</th></tr></thead>
            <tbody>
                <?php foreach ($bulanan as $b): [$y, $m] = explode('-', $b['bulan']); ?>
                    <tr><td><?= $bulanL[(int) $m] . ' ' . $y ?></td><td><?= $b['bil'] ?></td></tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </section>

    <!-- ============ Bulan ini ============ -->
    <section class="dash-masuk rounded-2xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6" style="--d:380ms" aria-labelledby="tajuk-bulan-ini">
        <h2 id="tajuk-bulan-ini" class="text-base font-semibold text-slate-900">Bulan ini</h2>
        <p class="text-xs text-slate-500"><?= $bulanL[(int) date('n')] . ' ' . date('Y') ?></p>
        <dl class="mt-5 divide-y divide-slate-100">
            <?php foreach ([
                ['Permohonan baharu', $nombor($ringkasan['baharu_bulan_ini'] ?? 0), 'didaftarkan', 'M12 5v14M5 12h14'],
                ['Bayaran berjaya', 'RM ' . number_format($bayaran['amaun'], 2), $nombor($bayaran['bil']) . ' transaksi', 'M2 7h20v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7Zm0 0 1-3h18l1 3M16 14h2'],
                ['Aduan terbuka', $nombor($aduan), 'belum selesai', 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z'],
            ] as [$label, $nilai, $ket, $ikon]): ?>
                <div class="flex items-center gap-3 py-3.5 first:pt-0 last:pb-0">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500">
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikon ?>"/></svg>
                    </span>
                    <dt class="flex-1 text-sm text-slate-600"><?= esc($label) ?><span class="block text-xs text-slate-400"><?= esc($ket) ?></span></dt>
                    <dd class="text-lg font-bold text-slate-900 tabular-nums"><?= esc($nilai) ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
    </section>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <!-- ============ Permohonan terkini ============ -->
    <section class="dash-masuk overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-slate-200/80 lg:col-span-2" style="--d:440ms" aria-labelledby="tajuk-terkini">
        <header class="flex items-center justify-between gap-3 px-5 py-4 sm:px-6">
            <div>
                <h2 id="tajuk-terkini" class="text-base font-semibold text-slate-900">Permohonan terkini</h2>
                <p class="text-xs text-slate-500">Dalam proses semakan dan kelulusan</p>
            </div>
            <a href="#" data-swal="coming-soon" data-feature="Senarai permohonan" class="text-sm font-semibold text-sky-700 hover:text-sky-900">Lihat semua</a>
        </header>
        <?php if ($terkini === []): ?>
            <p class="border-t border-slate-100 px-6 py-10 text-center text-sm text-slate-400">Tiada permohonan dalam proses.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] table-fixed text-left text-sm">
                    <thead class="border-y border-slate-100 bg-slate-50/70 text-xs text-slate-500">
                        <tr>
                            <th scope="col" class="w-[44%] px-5 py-2.5 font-medium sm:px-6">Syarikat</th>
                            <th scope="col" class="w-[18%] px-3 py-2.5 font-medium">No. rujukan</th>
                            <th scope="col" class="w-[15%] px-3 py-2.5 font-medium">Dihantar</th>
                            <th scope="col" class="w-[23%] px-5 py-2.5 font-medium sm:px-6">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($terkini as $r): ?>
                            <?php $semak = (int) $r['status'] === 1; ?>
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-3 sm:px-6">
                                    <p class="truncate font-semibold text-slate-900" title="<?= esc(trim((string) $r['NamaSyarikat']), 'attr') ?>"><?= esc(trim((string) $r['NamaSyarikat']) ?: 'Tanpa nama') ?></p>
                                    <p class="truncate text-xs text-slate-500"><?= esc($r['kategori'] ?? 'Tiada kategori') ?></p>
                                </td>
                                <td class="px-3 py-3 font-mono text-xs text-slate-600"><?= esc($r['NoRujukan']) ?></td>
                                <td class="px-3 py-3 text-xs whitespace-nowrap text-slate-600"><?= esc($tarikh($r['Hantar'] ?: $r['TarikhPendaftaran'])) ?></td>
                                <td class="px-5 py-3 sm:px-6">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap <?= $semak ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-800' ?>">
                                        <span class="size-1.5 rounded-full <?= $semak ? 'bg-sky-500' : 'bg-amber-500' ?>" aria-hidden="true"></span>
                                        <?= $semak ? 'Proses semak' : 'Proses kelulusan' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>

    <!-- ============ Status permohonan ============ -->
    <section class="dash-masuk rounded-2xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6" style="--d:500ms" aria-labelledby="tajuk-status">
        <h2 id="tajuk-status" class="text-base font-semibold text-slate-900">Status permohonan</h2>
        <p class="text-xs text-slate-500">Semua permohonan mengikut status semasa</p>
        <?php $maksStatus = max(1, ...array_values($status ?: [0])); ?>
        <ul class="mt-5 space-y-3.5" role="list">
            <?php foreach (PapanPemukaPegawaiModel::STATUS as $kod => $label): ?>
                <?php if (! isset($status[$kod]) || $status[$kod] === 0) continue; ?>
                <li>
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        <span class="truncate text-slate-600"><?= esc($label) ?></span>
                        <span class="font-semibold text-slate-900 tabular-nums"><?= $nombor($status[$kod]) ?></span>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="<?= esc($label . ': ' . $status[$kod], 'attr') ?>">
                        <div class="dash-isi h-full rounded-full <?= $kod === 0 ? 'bg-slate-300' : 'bg-sky-500' ?>" style="width: <?= max(1, $status[$kod] / $maksStatus * 100) ?>%; --d: 600ms"></div>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <!-- ============ Pembekal aktif ikut kategori ============ -->
    <section class="dash-masuk rounded-2xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6" style="--d:560ms" aria-labelledby="tajuk-kategori">
        <div class="flex items-baseline justify-between gap-3">
            <div>
                <h2 id="tajuk-kategori" class="text-base font-semibold text-slate-900">Pembekal aktif mengikut kategori</h2>
                <p class="text-xs text-slate-500">Pendaftaran yang masih sah</p>
            </div>
            <span class="text-sm font-bold text-slate-900 tabular-nums"><?= $nombor($ringkasan['aktif'] ?? 0) ?></span>
        </div>
        <?php $maksKat = max(1, ...array_column($kategori ?: [['bil' => 0]], 'bil')); ?>
        <ul class="mt-5 space-y-3.5" role="list">
            <?php foreach ($kategori as $k): ?>
                <li>
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        <span class="truncate text-slate-600"><?= esc($k['kategori']) ?></span>
                        <span class="font-semibold text-slate-900 tabular-nums"><?= $nombor($k['bil']) ?></span>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="<?= esc($k['kategori'] . ': ' . $k['bil'], 'attr') ?>">
                        <div class="dash-isi h-full rounded-full bg-sky-500" style="width: <?= max(1, $k['bil'] / $maksKat * 100) ?>%; --d: 650ms"></div>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    </section>

    <!-- ============ Akan tamat tempoh ============ -->
    <section class="dash-masuk overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-slate-200/80" style="--d:620ms" aria-labelledby="tajuk-tamat">
        <header class="flex items-baseline justify-between gap-3 px-5 pt-5 pb-3 sm:px-6 sm:pt-6">
            <div>
                <h2 id="tajuk-tamat" class="text-base font-semibold text-slate-900">Akan tamat tempoh</h2>
                <p class="text-xs text-slate-500">Dalam 30 hari akan datang</p>
            </div>
            <span class="text-sm font-bold text-slate-900 tabular-nums"><?= $nombor($ringkasan['tamat30'] ?? 0) ?></span>
        </header>
        <?php if ($akanTamat === []): ?>
            <p class="px-6 py-10 text-center text-sm text-slate-400">Tiada pembekal yang akan tamat tempoh.</p>
        <?php else: ?>
            <ul class="divide-y divide-slate-100 border-t border-slate-100" role="list">
                <?php foreach ($akanTamat as $r): ?>
                    <?php $baki = (int) floor((strtotime($r['TarikhTamat']) - strtotime(date('Y-m-d'))) / 86400); ?>
                    <li class="flex items-center gap-3 px-5 py-3 sm:px-6">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900"><?= esc(trim((string) $r['NamaSyarikat'])) ?></p>
                            <p class="truncate text-xs text-slate-500"><?= esc(trim((string) $r['NoSijil']) ?: 'Tiada no. sijil') ?> · tamat <?= esc($tarikh($r['TarikhTamat'])) ?></p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums <?= $baki <= 7 ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800' ?>">
                            <?= $baki === 0 ? 'Hari ini' : $baki . ' hari' ?>
                        </span>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>
