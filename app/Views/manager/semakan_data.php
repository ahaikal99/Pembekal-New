<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\SemakanDataModel;

/**
 * Semakan Data (menu 26).
 *
 * @var string      $carian
 * @var list<array> $senarai
 * @var array<int, array{label:string}> $pilihanStatus status_permohonan mengikut kod
 * @var int         $jumlah, $halaman, $jumlahMuka, $perHalaman
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$tarikh = static fn (?string $t): string => (string) $t > '1000-01-01' ? date('d/m/Y', (int) strtotime((string) $t)) : '—';
$url    = static function (array $ubah) use ($carian, $perHalaman): string {
    $q = array_merge(['q' => $carian, 'per' => $perHalaman === SemakanDataModel::PER_HALAMAN[0] ? '' : $perHalaman], $ubah);
    $q = array_filter($q, static fn ($v) => $v !== '' && $v !== 1);

    return url_to('manager.semakandata') . ($q !== [] ? '?' . http_build_query($q) : '');
};
$dari   = $jumlah === 0 ? 0 : ($halaman - 1) * $perHalaman + 1;
$hingga = min($jumlah, $halaman * $perHalaman);
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Semakan Data</h1>
    <p class="mt-1 text-sm text-slate-500">Semua rekod dalam data master pembekal.</p>
</div>

<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:60ms" aria-labelledby="tajuk-senarai">
    <h2 id="tajuk-senarai" class="sr-only">Senarai rekod master</h2>
    <form method="get" action="<?= url_to('manager.semakandata') ?>" role="search" data-carian-langsung class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:p-5 md:flex-row">
        <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="Cari nama, No. ROC, No. Sijil atau No. Rujukan" aria-label="Cari rekod" autocomplete="off" aria-controls="hasil-semakan" class="medan ring-slate-200 md:flex-1">
        <select name="per" class="medan ring-slate-200 md:w-36" aria-label="Bilangan rekod setiap halaman" aria-controls="hasil-semakan">
            <?php foreach (SemakanDataModel::PER_HALAMAN as $p): ?><option value="<?= $p ?>" <?= $perHalaman === $p ? 'selected' : '' ?>><?= $p ?> / halaman</option><?php endforeach ?>
        </select>
        <noscript><button type="submit" class="btn-gelap">Cari</button></noscript>
    </form>

    <div id="hasil-semakan" data-kemas-langsung aria-live="polite" class="transition-opacity aria-busy:opacity-50">
    <?php if ($senarai === []): ?>
        <div class="px-6 py-16 text-center">
            <p class="text-sm font-semibold text-slate-900">Tiada rekod ditemui</p>
            <?php if ($carian !== ''): ?><a href="<?= esc($url(['q' => '']), 'attr') ?>" class="btn-lembut mt-4">Kosongkan carian</a><?php endif ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="hidden w-14 py-3 pr-2 pl-5 text-right sm:table-cell">No.</th>
                        <th scope="col" class="px-4 py-3">Syarikat</th>
                        <th scope="col" class="px-4 py-3">No. ROC</th>
                        <th scope="col" class="px-4 py-3">No. Rujukan</th>
                        <th scope="col" class="px-4 py-3">No. Sijil</th>
                        <th scope="col" class="px-4 py-3">Tempoh Sah</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="w-px py-3 pr-5 pl-2 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($senarai as $i => $r): $roc = array_values(array_unique(array_filter([trim((string) $r['NoROCBaru']), trim((string) $r['NoROC'])]))); ?>
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="hidden py-3.5 pr-2 pl-5 text-right text-xs font-medium text-slate-500 tabular-nums sm:table-cell"><?= number_format($dari + $i) ?></td>
                            <td class="min-w-52 px-4 py-3.5 font-semibold text-slate-900 uppercase"><?= esc(trim((string) $r['NamaSyarikat']) ?: '—') ?></td>
                            <td class="px-4 py-3.5 font-mono text-xs whitespace-nowrap text-slate-600">
                                <span class="block"><?= esc($roc[0] ?? '—') ?></span>
                                <?php if (isset($roc[1])): ?><span class="block text-slate-500"><?= esc($roc[1]) ?></span><?php endif ?>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs whitespace-nowrap text-slate-600"><?= esc(trim((string) $r['NoRujukan']) ?: '—') ?></td>
                            <td class="px-4 py-3.5 font-mono text-xs whitespace-nowrap text-slate-700"><?= esc(trim((string) $r['NoSijil']) ?: '—') ?></td>
                            <td class="px-4 py-3.5 text-xs whitespace-nowrap text-slate-600">
                                <span class="block"><?= esc($tarikh($r['TarikhMula'])) ?></span>
                                <span class="block">hingga <?= esc($tarikh($r['TarikhTamat'])) ?></span>
                            </td>
                            <td class="px-4 py-3.5 text-xs whitespace-nowrap text-slate-700"><?= esc($r['status'] === null ? '—' : ($pilihanStatus[(int) $r['status']]['label'] ?? 'Status ' . $r['status'])) ?></td>
                            <td class="w-px py-3.5 pr-5 pl-2 text-right whitespace-nowrap"><a href="<?= url_to('manager.semakandata.semak', (int) $r['id']) ?>" class="btn-lembut px-3! py-1.5! text-xs!" aria-label="<?= esc('Semak ' . $r['NamaSyarikat'], 'attr') ?>">Semak</a></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row">
            <p class="text-xs text-slate-500">Memaparkan <strong class="font-semibold text-slate-700"><?= number_format($dari) ?>–<?= number_format($hingga) ?></strong> daripada <strong class="font-semibold text-slate-700"><?= number_format($jumlah) ?></strong> rekod</p>
            <?php if ($jumlahMuka > 1): ?>
                <nav class="flex items-center gap-1" aria-label="Halaman">
                    <?php
                    $muka = array_unique(array_filter([1, $halaman - 1, $halaman, $halaman + 1, $jumlahMuka], static fn ($p) => $p >= 1 && $p <= $jumlahMuka));
                    sort($muka);
                    $butang = 'grid h-8 min-w-8 place-items-center rounded-lg px-2 text-xs font-semibold tabular-nums transition';
                    ?>
                    <?php if ($halaman > 1): ?><a href="<?= esc($url(['halaman' => $halaman - 1]), 'attr') ?>" class="<?= $butang ?> text-slate-500 hover:bg-slate-100" aria-label="Halaman sebelum">‹</a><?php endif ?>
                    <?php $lepas = 0; foreach ($muka as $p): ?>
                        <?php if ($p - $lepas > 1): ?><span class="px-1 text-xs text-slate-400">…</span><?php endif ?>
                        <a href="<?= esc($url(['halaman' => $p]), 'attr') ?>" <?= $p === $halaman ? 'aria-current="page"' : '' ?> class="<?= $butang ?> <?= $p === $halaman ? 'bg-slate-950 text-white' : 'text-slate-600 hover:bg-slate-100' ?>"><?= number_format($p) ?></a>
                    <?php $lepas = $p; endforeach ?>
                    <?php if ($halaman < $jumlahMuka): ?><a href="<?= esc($url(['halaman' => $halaman + 1]), 'attr') ?>" class="<?= $butang ?> text-slate-500 hover:bg-slate-100" aria-label="Halaman seterusnya">›</a><?php endif ?>
                </nav>
            <?php endif ?>
        </div>
    <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
