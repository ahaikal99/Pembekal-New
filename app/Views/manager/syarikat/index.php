<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\SyarikatModel;

/**
 * Senarai Syarikat (menu 8).
 *
 * @var string            $tab
 * @var array<string,int> $statistik
 * @var list<array>       $senarai
 * @var int    $jumlah, $halaman, $jumlahMuka, $perHalaman, $kategori
 * @var string $carian
 * @var array<int,string> $pilihanKategori
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static function (?string $t) use ($bulan): string {
    $ts = $t !== null && $t > '1000-01-01' ? strtotime($t) : false;

    return $ts !== false ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
};
$laluanTab = static fn (string $t): string => $t === 'semua' ? url_to('manager.syarikat') : url_to('manager.syarikat.tab', $t);
$url = static function (array $ubah) use ($tab, $carian, $kategori, $perHalaman, $laluanTab): string {
    $q = array_merge(['q' => $carian, 'kategori' => $kategori ?: '', 'per' => $perHalaman === SyarikatModel::PER_HALAMAN[0] ? '' : $perHalaman], $ubah);
    $t = $q['tab'] ?? $tab;
    unset($q['tab']);
    $q = array_filter($q, static fn ($v) => $v !== '' && $v !== 1);

    return $laluanTab($t) . ($q !== [] ? '?' . http_build_query($q) : '');
};
$dari     = $jumlah === 0 ? 0 : ($halaman - 1) * $perHalaman + 1;
$hingga   = min($jumlah, $halaman * $perHalaman);
$bertapis = $carian !== '' || $kategori > 0;
$hariIni  = date('Y-m-d');
$nada     = [
    'emerald' => 'bg-emerald-50 text-emerald-700', 'red' => 'bg-rose-50 text-rose-700', 'rose' => 'bg-rose-50 text-rose-700', 'amber' => 'bg-amber-50 text-amber-800',
    'blue' => 'bg-sky-50 text-sky-700', 'sky' => 'bg-sky-50 text-sky-700', 'indigo' => 'bg-indigo-50 text-indigo-700', 'violet' => 'bg-violet-50 text-violet-700', 'orange' => 'bg-orange-50 text-orange-700',
];
$lencana = static function (array $r) use ($nada): string {
    [$label, $warna] = SyarikatModel::STATUS[(int) $r['status']] ?? ['Tidak diketahui', 'slate'];

    return '<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap ' . ($nada[$warna] ?? 'bg-slate-100 text-slate-600') . '">' . esc($label) . '</span>';
};
$warnaTab = ['semua' => 'text-slate-900', 'aktif' => 'text-emerald-600', 'tamat' => 'text-rose-600', 'kemaskini' => 'text-amber-600', 'semakan' => 'text-sky-600'];
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Senarai Syarikat</h1>
    <p class="mt-1 text-sm text-slate-500">Semua syarikat yang berdaftar sebagai pembekal PAIP (mempunyai No. Sijil).</p>
</div>

<!-- ============ Tab ============ -->
<nav id="tab-syarikat" data-kemas-langsung class="dash-masuk mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5" style="--d:60ms" aria-label="Tapis status syarikat">
    <?php foreach (SyarikatModel::TAB as $k => [$label, $sub]): ?>
        <a href="<?= esc($url(['tab' => $k, 'halaman' => 1]), 'attr') ?>" <?= $tab === $k ? 'aria-current="page"' : '' ?>
           class="<?= $kad ?> block p-4 transition hover:ring-slate-300 <?= $tab === $k ? 'ring-2 ring-sky-500! hover:ring-sky-500' : '' ?>">
            <span class="block text-xs font-semibold text-slate-700"><?= esc($label) ?></span>
            <span class="mt-2 block text-2xl font-bold tracking-tight tabular-nums <?= $warnaTab[$k] ?>"><?= number_format($statistik[$k] ?? 0) ?></span>
            <span class="mt-0.5 block text-[11px] text-slate-400"><?= esc($sub) ?></span>
        </a>
    <?php endforeach ?>
</nav>

<!-- ============ Senarai ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-senarai">
    <h2 id="tajuk-senarai" class="sr-only"><?= esc(SyarikatModel::TAB[$tab][0]) ?></h2>
    <form method="get" action="<?= esc($laluanTab($tab), 'attr') ?>" role="search" data-carian-langsung class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:p-5 md:flex-row">
        <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="Cari nama, No. ROC, No. Sijil atau No. Rujukan" aria-label="Cari syarikat" autocomplete="off" aria-controls="hasil-syarikat" class="medan ring-slate-200 md:flex-1">
        <select name="kategori" class="medan ring-slate-200 md:w-56" aria-label="Tapis kategori" aria-controls="hasil-syarikat">
            <option value="">Semua kategori</option>
            <?php foreach ($pilihanKategori as $k => $label): ?><option value="<?= (int) $k ?>" <?= $kategori === (int) $k ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
        </select>
        <select name="per" class="medan ring-slate-200 md:w-36" aria-label="Bilangan rekod setiap halaman" aria-controls="hasil-syarikat">
            <?php foreach (SyarikatModel::PER_HALAMAN as $p): ?><option value="<?= $p ?>" <?= $perHalaman === $p ? 'selected' : '' ?>><?= $p ?> / halaman</option><?php endforeach ?>
        </select>
        <noscript><button type="submit" class="btn-gelap">Cari</button></noscript>
    </form>

    <div id="hasil-syarikat" data-kemas-langsung aria-live="polite" class="transition-opacity aria-busy:opacity-50">
    <?php if ($senarai === []): ?>
        <div class="px-6 py-16 text-center">
            <p class="text-sm font-semibold text-slate-900"><?= $bertapis ? 'Tiada syarikat ditemui' : 'Tiada syarikat dalam kategori ini' ?></p>
            <p class="mt-1 text-xs text-slate-500"><?= $bertapis ? 'Cuba perkataan carian lain atau buang tapisan.' : 'Pilih tab lain untuk melihat syarikat.' ?></p>
            <?php if ($bertapis): ?><a href="<?= esc($laluanTab($tab), 'attr') ?>" class="btn-lembut mt-4">Kosongkan carian</a><?php endif ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="hidden w-14 py-3 pr-2 pl-5 text-right sm:table-cell">No.</th>
                        <th scope="col" class="px-4 py-3">Syarikat</th>
                        <th scope="col" class="hidden px-4 py-3 md:table-cell">No. Sijil PAIP</th>
                        <th scope="col" class="hidden px-4 py-3 xl:table-cell">Kategori</th>
                        <th scope="col" class="hidden px-4 py-3 lg:table-cell">Tempoh Sah</th>
                        <th scope="col" class="hidden px-4 py-3 sm:table-cell">Status</th>
                        <th scope="col" class="w-px py-3 pr-5 pl-2 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($senarai as $i => $r):
                        $lihat = url_to('manager.syarikat.lihat', (int) $r['vid']);
                        $sah   = SyarikatModel::sijilSah($r, $hariIni);
                        $roc   = trim((string) ($r['NoROCBaru'] ?: $r['NoROC']));
                    ?>
                        <tr class="group transition hover:bg-slate-50/70">
                            <td class="hidden py-3.5 pr-2 pl-5 text-right text-xs font-medium text-slate-400 tabular-nums sm:table-cell"><?= number_format($dari + $i) ?></td>
                            <td class="w-2/5 max-w-0 min-w-52 px-4 py-3.5">
                                <a href="<?= esc($lihat, 'attr') ?>" class="block truncate font-semibold text-slate-900 uppercase group-hover:text-sky-700" title="<?= esc((string) $r['NamaSyarikat'], 'attr') ?>"><?= esc((string) $r['NamaSyarikat']) ?></a>
                                <p class="truncate font-mono text-xs text-slate-500"><?= esc($roc ?: '—') ?> · <?= esc((string) $r['NoRujukan'] ?: '—') ?></p>
                                <p class="truncate font-mono text-xs text-slate-400 md:hidden"><?= esc((string) $r['NoSijil']) ?></p>
                                <div class="mt-1.5 sm:hidden"><?= $lencana($r) ?></div>
                            </td>
                            <td class="hidden px-4 py-3.5 font-mono text-xs whitespace-nowrap text-slate-700 md:table-cell"><?= esc((string) $r['NoSijil']) ?></td>
                            <td class="hidden px-4 py-3.5 text-slate-600 xl:table-cell"><?= esc((string) ($r['nama_kategori'] ?? '') ?: '—') ?></td>
                            <td class="hidden px-4 py-3.5 text-xs whitespace-nowrap lg:table-cell">
                                <span class="block text-slate-500"><?= esc($tarikh($r['TarikhMula'])) ?></span>
                                <span class="block font-semibold <?= $sah ? 'text-emerald-600' : 'text-rose-600' ?>">hingga <?= esc($tarikh($r['TarikhTamat'])) ?></span>
                            </td>
                            <td class="hidden px-4 py-3.5 sm:table-cell">
                                <?= $lencana($r) ?>
                                <?php if ((string) $r['Lock'] !== '1'): ?><p class="mt-1 text-[11px] font-medium text-amber-700">Akses dibuka</p><?php endif ?>
                            </td>
                            <td class="w-px py-3.5 pr-5 pl-2 text-right whitespace-nowrap">
                                <a href="<?= esc($lihat, 'attr') ?>" class="btn-lembut px-3! py-1.5! text-xs!" aria-label="<?= esc('Lihat ' . $r['NamaSyarikat'], 'attr') ?>">Lihat</a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <!-- Halaman -->
        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row">
            <p class="text-xs text-slate-500">Memaparkan <strong class="font-semibold text-slate-700"><?= number_format($dari) ?>–<?= number_format($hingga) ?></strong> daripada <strong class="font-semibold text-slate-700"><?= number_format($jumlah) ?></strong> syarikat</p>
            <?php if ($jumlahMuka > 1): ?>
                <nav class="flex items-center gap-1" aria-label="Halaman">
                    <?php
                    $muka = array_unique(array_filter([1, $halaman - 1, $halaman, $halaman + 1, $jumlahMuka], static fn ($p) => $p >= 1 && $p <= $jumlahMuka));
                    sort($muka);
                    $butang = 'grid h-8 min-w-8 place-items-center rounded-lg px-2 text-xs font-semibold tabular-nums transition';
                    ?>
                    <?php if ($halaman > 1): ?>
                        <a href="<?= esc($url(['halaman' => $halaman - 1]), 'attr') ?>" class="<?= $butang ?> text-slate-500 hover:bg-slate-100" aria-label="Halaman sebelum">‹</a>
                    <?php endif ?>
                    <?php $lepas = 0; foreach ($muka as $p): ?>
                        <?php if ($p - $lepas > 1): ?><span class="px-1 text-xs text-slate-400">…</span><?php endif ?>
                        <a href="<?= esc($url(['halaman' => $p]), 'attr') ?>" <?= $p === $halaman ? 'aria-current="page"' : '' ?>
                           class="<?= $butang ?> <?= $p === $halaman ? 'bg-slate-950 text-white' : 'text-slate-600 hover:bg-slate-100' ?>"><?= number_format($p) ?></a>
                    <?php $lepas = $p; endforeach ?>
                    <?php if ($halaman < $jumlahMuka): ?>
                        <a href="<?= esc($url(['halaman' => $halaman + 1]), 'attr') ?>" class="<?= $butang ?> text-slate-500 hover:bg-slate-100" aria-label="Halaman seterusnya">›</a>
                    <?php endif ?>
                </nav>
            <?php endif ?>
        </div>
    <?php endif ?>
    </div>
</section>

<?= $this->endSection() ?>
