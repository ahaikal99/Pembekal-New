<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
/**
 * Papan pemuka pegawai — susun atur bento.
 *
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

$bulanP = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$bulanL = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$hari   = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu'];
$nombor = static fn (int|float $n): string => number_format($n);
$tarikh = static fn (?string $t): string => ($t && ! str_starts_with($t, '0000') && $ts = strtotime($t)) ? date('j', $ts) . ' ' . $bulanP[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
$jam    = (int) date('G');
$salam  = match (true) { $jam < 12 => 'Selamat pagi', $jam < 15 => 'Selamat tengah hari', $jam < 19 => 'Selamat petang', default => 'Selamat malam' };

$semak     = (int) ($ringkasan['semak'] ?? 0);
$kelulusan = (int) ($ringkasan['kelulusan'] ?? 0);

// Perbandingan bulan ini dengan bulan lepas (permohonan baharu)
$bilKini  = (int) ($bulanan[count($bulanan) - 1]['bil'] ?? 0);
$bilLepas = (int) ($bulanan[count($bulanan) - 2]['bil'] ?? 0);
$beza     = $bilLepas > 0 ? (int) round(($bilKini - $bilLepas) / $bilLepas * 100) : null;

// ---- Carta kawasan: titik dalam koordinat 0..100 ----
$maks   = max(1, ...array_column($bulanan, 'bil'));
$siling = (int) max(10, ceil($maks / 10) * 10);
$n      = count($bulanan);
$titik  = [];
foreach ($bulanan as $i => $b) {
    $titik[] = [$n > 1 ? $i / ($n - 1) * 100 : 50, 100 - $b['bil'] / $siling * 100];
}
// Laluan licin monotonik (Fritsch-Carlson): tidak melepasi nilai data sebenar antara titik
$laluan = sprintf('M%.2f,%.2f', $titik[0][0], $titik[0][1]);
if ($n > 1) {
    $h = $titik[1][0] - $titik[0][0];
    $d = [];
    for ($i = 0; $i < $n - 1; $i++) {
        $d[$i] = ($titik[$i + 1][1] - $titik[$i][1]) / $h;
    }
    $m = [$d[0]];
    for ($i = 1; $i < $n - 1; $i++) {
        $m[$i] = ($d[$i - 1] * $d[$i] <= 0) ? 0.0 : ($d[$i - 1] + $d[$i]) / 2;
    }
    $m[$n - 1] = $d[$n - 2];
    for ($i = 0; $i < $n - 1; $i++) {
        if ($d[$i] == 0.0) {
            $m[$i] = $m[$i + 1] = 0.0;
            continue;
        }
        $a = $m[$i] / $d[$i];
        $bb = $m[$i + 1] / $d[$i];
        if ($a * $a + $bb * $bb > 9) {
            $t = 3 / sqrt($a * $a + $bb * $bb);
            $m[$i] = $t * $a * $d[$i];
            $m[$i + 1] = $t * $bb * $d[$i];
        }
    }
    for ($i = 0; $i < $n - 1; $i++) {
        [$x1, $y1] = $titik[$i];
        [$x2, $y2] = $titik[$i + 1];
        $laluan .= sprintf(' C%.2f,%.2f %.2f,%.2f %.2f,%.2f', $x1 + $h / 3, $y1 + $m[$i] * $h / 3, $x2 - $h / 3, $y2 - $m[$i + 1] * $h / 3, $x2, $y2);
    }
}
$kawasan = $laluan . ' L100,100 L0,100 Z';
[$xAkhir, $yAkhir] = $titik[$n - 1];

// ---- Taburan status (permohonan yang telah dihantar; draf dipaparkan berasingan) ----
// Warna tetap mengikut status — palet rujukan, disahkan (bersebelahan, CVD) dengan validate_palette.js
$warnaStatus = [1 => '#257de0', 2 => '#f47230', 3 => '#00b894', 5 => '#f2a600', 6 => '#ee7fac', 8 => '#008a17', 9 => '#6a4ce2', 4 => '#ec4647'];
$segmen = [];
foreach (PapanPemukaPegawaiModel::STATUS as $kod => $label) {
    if ($kod !== 0 && ($status[$kod] ?? 0) > 0) {
        $segmen[] = ['label' => $label, 'bil' => $status[$kod], 'warna' => $warnaStatus[$kod] ?? '#257de0'];
    }
}
$jumlahDihantar = array_sum(array_column($segmen, 'bil'));
$draf           = (int) ($status[0] ?? 0);
$jumlahAktif    = (int) ($ringkasan['aktif'] ?? 0);

$kad = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
?>

<!-- ============ Kepala ============ -->
<div class="dash-masuk flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm text-slate-500"><?= $hari[(int) date('w')] ?>, <?= date('j') . ' ' . $bulanL[(int) date('n')] . ' ' . date('Y') ?></p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"><?= $salam ?>, <?= esc(trim($pegawai['nama'] ?? '') ?: 'Pegawai') ?></h1>
    </div>
    <div class="flex gap-2">
        <a href="#" data-swal="coming-soon" data-feature="Laporan" class="inline-flex items-center gap-2 rounded-xl bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-xs ring-1 ring-slate-200 transition hover:bg-slate-50">
            <svg class="size-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
            Laporan
        </a>
        <a href="#" data-swal="coming-soon" data-feature="Senarai permohonan" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800">
            Senarai permohonan
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-4.22a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
        </a>
    </div>
</div>

<!-- ============ Notis ============ -->
<?= view('partials/notis', ['notis' => $notis ?? [], 'kelas' => 'mt-6'], ['saveData' => false]) ?>

<!-- ============ Kad utama (gelap) ============ -->
<section class="dash-masuk relative isolate mt-6 overflow-hidden rounded-3xl bg-slate-950 p-6 text-slate-300 sm:p-8" style="--d:80ms" aria-label="Ringkasan utama">
    <div class="latar-grid-pegawai pointer-events-none absolute inset-0 -z-10" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-32 -left-20 -z-10 size-96 rounded-full bg-sky-500/25 blur-3xl" aria-hidden="true"></div>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)] lg:items-center">
        <div>
            <p class="text-sm font-medium text-slate-400">Permohonan perlu tindakan</p>
            <p class="mt-2 text-5xl font-bold tracking-tight text-white tabular-nums sm:text-6xl"><?= $nombor($semak + $kelulusan) ?></p>
            <div class="mt-4 flex flex-wrap gap-2">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1 text-xs font-medium text-slate-200 ring-1 ring-white/10">
                    <span class="size-2 rounded-full" style="background:<?= $warnaStatus[1] ?>" aria-hidden="true"></span><?= $nombor($semak) ?> proses semak
                </span>
                <span class="inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1 text-xs font-medium text-slate-200 ring-1 ring-white/10">
                    <span class="size-2 rounded-full" style="background:<?= $warnaStatus[2] ?>" aria-hidden="true"></span><?= $nombor($kelulusan) ?> proses kelulusan
                </span>
            </div>
        </div>

        <dl class="grid gap-3 sm:grid-cols-3">
            <?php foreach ([
                ['Pembekal aktif', $nombor($jumlahAktif), 'Pendaftaran masih sah', null],
                ['Tamat dalam 30 hari', $nombor($ringkasan['tamat30'] ?? 0), 'Perlu pembaharuan', 'rose'],
                ['Permohonan baharu', $nombor($bilKini), $bulanL[(int) date('n')] . ' ' . date('Y'), 'beza'],
            ] as [$label, $nilai, $ket, $jenis]): ?>
                <div class="rounded-2xl bg-white/[.04] p-4 ring-1 ring-white/10 backdrop-blur">
                    <dt class="text-xs font-medium text-slate-400"><?= esc($label) ?></dt>
                    <dd class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-bold text-white tabular-nums"><?= esc($nilai) ?></span>
                        <?php if ($jenis === 'beza' && $beza !== null): ?>
                            <span class="inline-flex items-center gap-0.5 rounded-md px-1.5 py-0.5 text-[11px] font-semibold <?= $beza >= 0 ? 'bg-emerald-400/10 text-emerald-300' : 'bg-rose-400/10 text-rose-300' ?>"
                                  title="Berbanding <?= $bilLepas ?> pada bulan lepas">
                                <svg class="size-3 <?= $beza >= 0 ? '' : 'rotate-180' ?>" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 17a.75.75 0 0 1-.75-.75V5.6L5.3 9.55a.75.75 0 1 1-1.1-1.02l5.25-5.5a.75.75 0 0 1 1.1 0l5.25 5.5a.75.75 0 1 1-1.1 1.02L10.75 5.6v10.65A.75.75 0 0 1 10 17Z" clip-rule="evenodd"/></svg>
                                <?= abs($beza) ?>%
                                <span class="sr-only"><?= $beza >= 0 ? 'meningkat' : 'menurun' ?> berbanding bulan lepas</span>
                            </span>
                        <?php endif ?>
                    </dd>
                    <p class="mt-1 text-xs <?= $jenis === 'rose' ? 'text-rose-300/90' : 'text-slate-500' ?>"><?= esc($ket) ?></p>
                </div>
            <?php endforeach ?>
        </dl>
    </div>
</section>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <!-- ============ Carta kawasan: permohonan baharu ============ -->
    <section class="dash-masuk <?= $kad ?> p-6 lg:col-span-2" style="--d:160ms" aria-labelledby="tajuk-bulanan">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="tajuk-bulanan" class="text-base font-semibold text-slate-900">Permohonan baharu</h2>
                <p class="text-xs text-slate-500">12 bulan terakhir</p>
            </div>
            <p class="text-right text-xs text-slate-500"><span class="block text-2xl font-bold text-slate-900 tabular-nums"><?= $nombor(array_sum(array_column($bulanan, 'bil'))) ?></span>jumlah permohonan</p>
        </div>

        <div class="mt-6 flex gap-3">
            <div class="flex h-56 w-6 flex-col justify-between text-right text-[11px] text-slate-400 tabular-nums" aria-hidden="true">
                <span class="-translate-y-1/2"><?= $siling ?></span><span><?= (int) ($siling / 2) ?></span><span class="translate-y-1/2">0</span>
            </div>
            <div class="relative h-56 flex-1" aria-hidden="true">
                <div class="absolute inset-0 flex flex-col justify-between">
                    <span class="h-px bg-slate-100"></span><span class="h-px bg-slate-100"></span><span class="h-px bg-slate-200"></span>
                </div>
                <svg class="absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="isi-kawasan" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#257de0" stop-opacity=".22"/>
                            <stop offset="1" stop-color="#257de0" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path d="<?= $kawasan ?>" fill="url(#isi-kawasan)"/>
                    <path d="<?= $laluan ?>" fill="none" stroke="#257de0" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                </svg>
                <!-- titik bulan semasa + label -->
                <span class="absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-[#257de0] ring-2 ring-white" style="left:<?= $xAkhir ?>%; top:<?= $yAkhir ?>%"></span>
                <span class="absolute -translate-x-full -translate-y-full pr-2 pb-1 text-xs font-semibold text-slate-700 tabular-nums" style="left:<?= $xAkhir ?>%; top:<?= $yAkhir ?>%"><?= $bilKini ?></span>
                <!-- lapisan hover: garis panduan + titik + tooltip -->
                <div class="absolute inset-0 flex">
                    <?php foreach ($bulanan as $i => $b): ?>
                        <?php
                        [$y, $m] = explode('-', $b['bulan']);
                        [$x, $yy] = $titik[$i];
                        $kiri = ($x - $i / $n * 100) * $n; // kedudukan titik dalam lajur (%)
                        ?>
                        <div class="group relative h-full flex-1">
                            <div class="pointer-events-none absolute inset-y-0 hidden w-px -translate-x-1/2 bg-slate-300 group-hover:block" style="left:<?= $kiri ?>%"></div>
                            <span class="pointer-events-none absolute hidden size-3 -translate-x-1/2 -translate-y-1/2 rounded-full bg-[#257de0] ring-[3px] ring-white group-hover:block" style="left:<?= $kiri ?>%; top:<?= $yy ?>%"></span>
                            <div class="pointer-events-none absolute z-10 hidden -translate-x-1/2 rounded-xl bg-slate-900 px-3 py-2 text-center whitespace-nowrap shadow-xl group-hover:block" style="left:<?= $kiri ?>%; top:calc(<?= $yy ?>% - 64px)">
                                <p class="text-[11px] text-slate-400"><?= $bulanL[(int) $m] . ' ' . $y ?></p>
                                <p class="text-sm font-semibold text-white tabular-nums"><?= $b['bil'] ?> permohonan</p>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
        <div class="relative mt-2 ml-9 h-4" aria-hidden="true">
            <?php foreach ($bulanan as $i => $b): ?>
                <?php [, $m] = explode('-', $b['bulan']); ?>
                <span class="absolute text-[11px] text-slate-400 <?= $i === 0 ? '' : ($i === $n - 1 ? '-translate-x-full' : '-translate-x-1/2') ?>" style="left:<?= $titik[$i][0] ?>%"><?= $bulanP[(int) $m] ?></span>
            <?php endforeach ?>
        </div>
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

    <!-- ============ Taburan status ============ -->
    <section class="dash-masuk <?= $kad ?> flex flex-col p-6" style="--d:220ms" aria-labelledby="tajuk-status">
        <h2 id="tajuk-status" class="text-base font-semibold text-slate-900">Status permohonan</h2>
        <p class="text-xs text-slate-500"><?= $nombor($jumlahDihantar) ?> permohonan telah dihantar</p>

        <!-- bar bersegmen (jarak 2px antara segmen) -->
        <div class="mt-6 flex h-3 gap-[2px] overflow-hidden rounded-full" role="img"
             aria-label="<?= esc(implode(', ', array_map(static fn (array $s): string => $s['label'] . ' ' . $s['bil'], $segmen)), 'attr') ?>">
            <?php foreach ($segmen as $s): ?>
                <span class="dash-isi h-full" style="width: <?= max(1.5, $s['bil'] / max(1, $jumlahDihantar) * 100) ?>%; background: <?= $s['warna'] ?>; --d: 400ms" title="<?= esc($s['label'] . ': ' . $s['bil'], 'attr') ?>"></span>
            <?php endforeach ?>
        </div>

        <!-- legenda: label & nilai kelihatan (identiti bukan warna sahaja) -->
        <ul class="mt-6 flex-1 space-y-3" role="list">
            <?php foreach ($segmen as $s): ?>
                <li class="flex items-center gap-3 text-sm">
                    <span class="size-2.5 shrink-0 rounded-[3px]" style="background: <?= $s['warna'] ?>" aria-hidden="true"></span>
                    <span class="flex-1 truncate text-slate-600"><?= esc($s['label']) ?></span>
                    <span class="font-semibold text-slate-900 tabular-nums"><?= $nombor($s['bil']) ?></span>
                    <span class="w-10 text-right text-xs text-slate-400 tabular-nums"><?= round($s['bil'] / max(1, $jumlahDihantar) * 100) ?>%</span>
                </li>
            <?php endforeach ?>
        </ul>

        <?php if ($draf > 0): ?>
            <p class="mt-5 flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2.5 text-xs text-slate-500 ring-1 ring-slate-100">
                <svg class="size-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5"/></svg>
                <span><span class="font-semibold text-slate-700 tabular-nums"><?= $nombor($draf) ?></span> draf belum dihantar oleh pemohon</span>
            </p>
        <?php endif ?>
    </section>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <!-- ============ Permohonan terkini ============ -->
    <section class="dash-masuk <?= $kad ?> overflow-hidden lg:col-span-2" style="--d:280ms" aria-labelledby="tajuk-terkini">
        <header class="flex items-center justify-between gap-3 px-6 pt-6 pb-4">
            <div>
                <h2 id="tajuk-terkini" class="text-base font-semibold text-slate-900">Permohonan terkini</h2>
                <p class="text-xs text-slate-500">Dalam proses semakan dan kelulusan</p>
            </div>
            <a href="#" data-swal="coming-soon" data-feature="Senarai permohonan" class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-sm font-semibold text-sky-700 transition hover:bg-sky-50">
                Lihat semua
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
            </a>
        </header>
        <?php if ($terkini === []): ?>
            <p class="px-6 pb-10 text-center text-sm text-slate-400">Tiada permohonan dalam proses.</p>
        <?php else: ?>
            <ul class="divide-y divide-slate-100 border-t border-slate-100" role="list">
                <?php foreach ($terkini as $r): ?>
                    <?php
                    $semakR = (int) $r['status'] === 1;
                    $nama   = trim((string) $r['NamaSyarikat']) ?: 'Tanpa nama';
                    ?>
                    <li class="flex items-center gap-4 px-6 py-3.5 transition hover:bg-slate-50/70">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-sm font-bold text-slate-600" title="<?= esc($r['kategori'] ?? 'Tiada kategori', 'attr') ?>"><?= esc(($r['kod_kategori'] ?? '') ?: mb_substr($nama, 0, 1)) ?></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900" title="<?= esc($nama, 'attr') ?>"><?= esc($nama) ?></p>
                            <p class="truncate text-xs text-slate-500"><span class="font-mono"><?= esc($r['NoRujukan']) ?></span> · <?= esc($r['kategori'] ?? 'Tiada kategori') ?></p>
                        </div>
                        <span class="hidden text-xs whitespace-nowrap text-slate-500 sm:block"><?= esc($tarikh($r['Hantar'] ?: $r['TarikhPendaftaran'])) ?></span>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                            <span class="size-2 rounded-full" style="background: <?= $warnaStatus[$semakR ? 1 : 2] ?>" aria-hidden="true"></span>
                            <?= $semakR ? 'Proses semak' : 'Proses kelulusan' ?>
                        </span>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>

    <!-- ============ Akan tamat tempoh ============ -->
    <section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:340ms" aria-labelledby="tajuk-tamat">
        <header class="flex items-start justify-between gap-3 px-6 pt-6 pb-4">
            <div>
                <h2 id="tajuk-tamat" class="text-base font-semibold text-slate-900">Akan tamat tempoh</h2>
                <p class="text-xs text-slate-500">Dalam 30 hari akan datang</p>
            </div>
            <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-700 tabular-nums"><?= $nombor($ringkasan['tamat30'] ?? 0) ?></span>
        </header>
        <?php if ($akanTamat === []): ?>
            <p class="px-6 pb-10 text-center text-sm text-slate-400">Tiada pembekal yang akan tamat tempoh.</p>
        <?php else: ?>
            <ul class="divide-y divide-slate-100 border-t border-slate-100" role="list">
                <?php foreach ($akanTamat as $r): ?>
                    <?php $baki = (int) floor((strtotime($r['TarikhTamat']) - strtotime(date('Y-m-d'))) / 86400); ?>
                    <li class="flex items-center gap-3 px-6 py-3">
                        <div class="grid w-11 shrink-0 place-items-center rounded-xl py-1.5 text-center <?= $baki <= 7 ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800' ?>">
                            <span class="text-base leading-none font-bold tabular-nums"><?= $baki ?></span>
                            <span class="text-[10px] font-semibold">hari</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900"><?= esc(trim((string) $r['NamaSyarikat'])) ?></p>
                            <p class="truncate text-xs text-slate-500"><?= esc(trim((string) $r['NoSijil']) ?: 'Tiada no. sijil') ?> · <?= esc($tarikh($r['TarikhTamat'])) ?></p>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <!-- ============ Pembekal aktif ikut kategori ============ -->
    <section class="dash-masuk <?= $kad ?> p-6 lg:col-span-2" style="--d:400ms" aria-labelledby="tajuk-kategori">
        <h2 id="tajuk-kategori" class="text-base font-semibold text-slate-900">Pembekal aktif mengikut kategori</h2>
        <p class="text-xs text-slate-500"><?= $nombor($jumlahAktif) ?> pendaftaran masih sah</p>
        <?php $maksKat = max(1, ...array_column($kategori ?: [['bil' => 0]], 'bil')); ?>
        <ul class="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-2" role="list">
            <?php foreach ($kategori as $k): ?>
                <li>
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        <span class="truncate text-slate-600"><?= esc($k['kategori']) ?></span>
                        <span class="shrink-0"><span class="font-semibold text-slate-900 tabular-nums"><?= $nombor($k['bil']) ?></span> <span class="text-xs text-slate-400 tabular-nums"><?= round($k['bil'] / max(1, $jumlahAktif) * 100) ?>%</span></span>
                    </div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="<?= esc($k['kategori'] . ': ' . $k['bil'], 'attr') ?>">
                        <div class="dash-isi h-full rounded-full bg-[#257de0]" style="width: <?= max(1, $k['bil'] / $maksKat * 100) ?>%; --d: 500ms"></div>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    </section>

    <!-- ============ Bulan ini: bayaran & aduan ============ -->
    <div class="grid gap-6">
        <section class="dash-masuk <?= $kad ?> p-6" style="--d:460ms" aria-labelledby="tajuk-bayaran">
            <div class="flex items-start justify-between gap-3">
                <h2 id="tajuk-bayaran" class="text-sm font-medium text-slate-500">Bayaran berjaya · <?= $bulanP[(int) date('n')] ?> <?= date('Y') ?></h2>
                <span class="grid size-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 7h20v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7Zm0 0 1-3h18l1 3M16 14h2"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">RM <?= number_format($bayaran['amaun'], 2) ?></p>
            <p class="mt-1 text-xs text-slate-500"><?= $nombor($bayaran['bil']) ?> transaksi bulan ini</p>
        </section>
        <section class="dash-masuk <?= $kad ?> p-6" style="--d:520ms" aria-labelledby="tajuk-aduan">
            <div class="flex items-start justify-between gap-3">
                <h2 id="tajuk-aduan" class="text-sm font-medium text-slate-500">Aduan terbuka</h2>
                <span class="grid size-9 place-items-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums"><?= $nombor($aduan) ?></p>
            <a href="#" data-swal="coming-soon" data-feature="Aduan" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:text-sky-900">Lihat aduan <span aria-hidden="true">→</span></a>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
