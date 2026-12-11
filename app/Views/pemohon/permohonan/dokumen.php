<?php
/**
 * Bahagian 3: Dokumen (sijil-sijil syarikat).
 *
 * @var int   $vid
 * @var array $pd   maklumat_pendaftaran
 */
use App\Models\PermohonanModel;

$bulanP = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static fn (string $t): string => ($ts = strtotime($t)) ? date('j', $ts) . ' ' . $bulanP[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
$bil    = count(array_filter(PermohonanModel::DOKUMEN, static fn (array $d): bool => trim((string) ($pd[$d[2]] ?? '')) !== ''));

/** Borang muat naik / ganti fail bagi satu jenis sijil. */
$borangMuatNaik = static function (int $vid, string $jenis, string $butang): string {
    $rFail   = borang_ralat('fail_' . $jenis);
    $rTarikh = borang_ralat('tarikh_' . $jenis);
    ob_start(); ?>
    <form method="post" enctype="multipart/form-data" action="<?= url_to('pemohon.permohonan.dokumen', $vid, $jenis) ?>" class="space-y-3" novalidate>
        <?= csrf_field() ?>
        <label class="group flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed bg-white px-4 py-3 transition hover:border-sky-400 hover:bg-sky-50/40 has-[:focus-visible]:border-sky-500 <?= $rFail ? 'border-rose-300' : 'border-slate-200' ?>">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-sky-50 text-sky-600 transition group-hover:scale-105">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
            </span>
            <span class="min-w-0 flex-1 leading-tight">
                <span data-nama-fail class="block truncate text-sm font-medium text-slate-700">Pilih fail sijil</span>
                <span class="text-xs text-slate-400">PDF, JPG atau PNG · maksimum 10MB</span>
            </span>
            <input type="file" name="fail" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="sr-only" required data-pilih-fail
                   <?= $rFail ? 'aria-invalid="true" aria-describedby="r-fail-' . $jenis . '"' : '' ?>>
        </label>
        <?php if ($rFail): ?><p id="r-fail-<?= $jenis ?>" class="text-xs font-medium text-rose-600"><?= esc($rFail) ?></p><?php endif ?>

        <div class="flex flex-wrap items-end gap-x-4 gap-y-2">
            <div class="min-w-40 flex-1">
                <label for="tarikh-<?= $jenis ?>" class="mb-1 block text-xs font-medium text-slate-600">Tarikh tamat tempoh</label>
                <input id="tarikh-<?= $jenis ?>" type="date" name="tarikh_tamat" class="medan py-2 <?= $rTarikh ? 'ring-rose-300 focus:ring-rose-500' : 'ring-slate-200 focus:ring-sky-500' ?>" data-tarikh-sijil>
            </div>
            <label class="inline-flex cursor-pointer items-center gap-2 pb-2 text-xs font-medium text-slate-600">
                <input type="checkbox" name="tiada_tarikh" value="1" class="size-3.5 accent-sky-600" data-tiada-tarikh="tarikh-<?= $jenis ?>">
                Tiada tarikh tamat
            </label>
        </div>
        <?php if ($rTarikh): ?><p class="text-xs font-medium text-rose-600"><?= esc($rTarikh) ?></p><?php endif ?>

        <button type="submit" class="btn-gelap w-full !py-2"><?= esc($butang) ?></button>
    </form>
    <?php return (string) ob_get_clean();
};
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-sky-100 bg-sky-50/60 px-5 py-4">
    <p class="flex items-start gap-2.5 text-sm text-sky-900">
        <svg class="mt-0.5 size-4 shrink-0 text-sky-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></svg>
        <span>Muat naik sijil yang <strong>dimiliki sahaja</strong>. Sekurang-kurangnya satu sijil diperlukan.</span>
    </p>
    <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200"><?= $bil ?> / <?= count(PermohonanModel::DOKUMEN) ?> dimuat naik</span>
</div>

<div class="grid gap-5 md:grid-cols-2">
    <?php foreach (PermohonanModel::DOKUMEN as $jenis => [$nama, $singkat, $medanFail, $medanTarikh]): ?>
        <?php
        $fail    = trim((string) ($pd[$medanFail] ?? ''));
        $ada     = $fail !== '';
        $tTamat  = substr((string) ($pd[$medanTarikh] ?? ''), 0, 10);
        $tiada   = $tTamat === PermohonanModel::TIADA_TARIKH_TAMAT;
        $adaTkh  = $tTamat !== '' && $tTamat !== '0000-00-00' && ! $tiada;
        $luput   = $adaTkh && $tTamat < date('Y-m-d');
        $ralat   = borang_ralat('fail_' . $jenis) !== null || borang_ralat('tarikh_' . $jenis) !== null;
        $pdf     = str_ends_with(strtolower($fail), '.pdf');
        ?>
        <article id="dokumen-<?= $jenis ?>" class="kad flex scroll-mt-24 flex-col overflow-hidden">
            <div class="flex items-start gap-4 p-5">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl text-xs font-bold tracking-wide <?= $ada ? ($luput ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700') : 'bg-slate-100 text-slate-500' ?>"><?= esc($singkat) ?></span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm leading-snug font-semibold text-slate-900"><?= esc($nama) ?></h3>
                    <?php if ($ada): ?>
                        <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                            <span class="inline-flex items-center gap-1 font-semibold <?= $luput ? 'text-rose-600' : 'text-emerald-600' ?>">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $luput ? 'M12 8v4M12 16h.01' : 'm5 12 5 5L20 7' ?>"/></svg>
                                <?= $luput ? 'Telah tamat tempoh' : 'Dimuat naik' ?>
                            </span>
                            <span class="text-slate-500">
                                <?= $tiada ? 'Tiada tarikh tamat' : ($adaTkh ? ($luput ? 'pada ' : 'Sah hingga ') . esc($tarikh($tTamat)) : 'Tarikh tamat tidak dinyatakan') ?>
                            </span>
                        </p>
                    <?php else: ?>
                        <p class="mt-1 text-xs text-slate-400">Belum dimuat naik</p>
                    <?php endif ?>
                </div>
            </div>

            <?php if ($ada): ?>
                <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-3">
                    <a href="<?= url_to('pemohon.permohonan.dokumen.lihat', $vid, $jenis) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:text-sky-700 hover:ring-sky-300">
                        <svg class="size-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $pdf ? 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5' : 'M4 5h16v14H4zM4 15l4-4 4 4 3-3 5 5' ?>"/></svg>
                        Lihat sijil
                    </a>
                    <?php if ($bolehUbah): ?>
                        <details class="group/ganti ml-auto" data-ganti <?= $ralat ? 'open' : '' ?>>
                            <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded-lg px-3 py-1.5 text-sm font-semibold text-slate-600 transition hover:bg-white hover:text-slate-900 [&::-webkit-details-marker]:hidden">
                                Ganti
                                <svg class="size-4 transition group-open/ganti:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.7a.75.75 0 0 1 1.06 0L10 11.44l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.76a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                            </summary>
                        </details>
                        <?= butang_padam(url_to('pemohon.permohonan.dokumen.padam', $vid, $jenis), 'Sijil ' . $singkat) ?>
                    <?php endif ?>
                </div>
                <?php if ($bolehUbah): ?>
                    <div class="border-t border-slate-100 p-5" data-panel-ganti <?= $ralat ? '' : 'hidden' ?>>
                        <?= $borangMuatNaik($vid, $jenis, 'Ganti sijil') ?>
                    </div>
                <?php endif ?>
            <?php elseif ($bolehUbah): ?>
                <div class="mt-auto border-t border-slate-100 bg-slate-50/50 p-5">
                    <?= $borangMuatNaik($vid, $jenis, 'Muat naik') ?>
                </div>
            <?php endif ?>
        </article>
    <?php endforeach ?>
</div>

<?= view('pemohon/permohonan/_tindakan', ['vid' => $vid, 'slug' => $slug, 'bahagian' => $bahagian, 'bolehUbah' => $bolehUbah, 'borang' => null], ['saveData' => false]) ?>
