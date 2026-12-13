<?php
/**
 * Bahagian 3: Dokumen (sijil-sijil syarikat) — senarai menegak, satu sijil satu baris.
 * Borang muat naik / ganti dibuka di bawah baris berkenaan apabila butang diklik.
 *
 * @var int   $vid
 * @var array $pd   maklumat_pendaftaran
 */
use App\Models\PermohonanModel;

$bulanP = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static fn (string $t): string => ($ts = strtotime($t)) ? date('j', $ts) . ' ' . $bulanP[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
$bil    = count(array_filter(PermohonanModel::DOKUMEN, static fn (array $d): bool => trim((string) ($pd[$d[2]] ?? '')) !== ''));

/** Borang muat naik / ganti fail bagi satu jenis sijil (susunan mendatar). */
$borangMuatNaik = static function (int $vid, string $jenis, bool $ganti): string {
    $rFail   = borang_ralat('fail_' . $jenis);
    $rTarikh = borang_ralat('tarikh_' . $jenis);
    $singkat = PermohonanModel::DOKUMEN[$jenis][1];
    ob_start(); ?>
    <form method="post" enctype="multipart/form-data" action="<?= url_to('pemohon.permohonan.dokumen', $vid, $jenis) ?>" novalidate
          data-simpan="<?= esc(($ganti ? 'Ganti sijil ' : 'Muat naik sijil ') . $singkat . '?', 'attr') ?>" data-sahkan-butang="Ya, muat naik" data-memuat="Sedang memuat naik…"
          class="grid items-end gap-4 md:grid-cols-[minmax(0,1fr)_13rem_auto]">
        <?= csrf_field() ?>
        <div class="min-w-0">
            <span class="mb-1 block text-xs font-medium text-slate-600">Fail sijil <span class="text-rose-500" aria-hidden="true">*</span></span>
            <label class="group flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed bg-white px-3.5 py-2 transition hover:border-sky-400 hover:bg-sky-50/40 has-[:focus-visible]:border-sky-500 <?= $rFail ? 'border-rose-300' : 'border-slate-200' ?>">
                <svg class="size-5 shrink-0 text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                <span class="min-w-0 flex-1 leading-tight">
                    <span data-nama-fail class="block truncate text-sm font-medium text-slate-700">Pilih fail sijil</span>
                    <span class="text-xs text-slate-400">PDF, JPG atau PNG · maksimum 10MB</span>
                </span>
                <input type="file" name="fail" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="sr-only" required data-pilih-fail
                       <?= $rFail ? 'aria-invalid="true"' : '' ?>>
            </label>
        </div>
        <div>
            <label for="tarikh-<?= $jenis ?>" class="mb-1 block text-xs font-medium text-slate-600">Tarikh tamat tempoh</label>
            <input id="tarikh-<?= $jenis ?>" type="date" name="tarikh_tamat" class="medan py-2 <?= $rTarikh ? 'ring-rose-300 focus:ring-rose-500' : 'ring-slate-200 focus:ring-sky-500' ?>"
                   <?= $rTarikh ? 'aria-invalid="true"' : '' ?>>
            <label class="mt-1.5 inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="tiada_tarikh" value="1" class="size-3.5 accent-sky-600" data-tiada-tarikh="tarikh-<?= $jenis ?>">
                Tiada tarikh tamat
            </label>
        </div>
        <button type="submit" class="btn-gelap !py-2.5 md:mb-6"><?= $ganti ? 'Ganti sijil' : 'Muat naik' ?></button>
    </form>
    <?php return (string) ob_get_clean();
};
?>
<section class="kad overflow-hidden">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 sm:px-8">
        <div class="flex items-center gap-3">
            <span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5"/></svg></span>
            <div>
                <h3 class="text-base font-semibold text-slate-900">Sijil-sijil syarikat <span class="text-rose-500" aria-hidden="true">*</span></h3>
                <p class="text-xs text-slate-500">
                    <?php if ($bil === 0): ?>
                        <span class="font-medium text-rose-500">Muat naik sekurang-kurangnya satu sijil.</span>
                    <?php else: ?>
                        Muat naik sijil yang dimiliki sahaja · <?= $bil ?> daripada <?= count(PermohonanModel::DOKUMEN) ?> dimuat naik
                    <?php endif ?>
                </p>
            </div>
        </div>
    </header>

    <ul class="divide-y divide-slate-100" role="list">
        <?php foreach (PermohonanModel::DOKUMEN as $jenis => [$nama, $singkat, $medanFail, $medanTarikh]): ?>
            <?php
            $fail   = trim((string) ($pd[$medanFail] ?? ''));
            $ada    = $fail !== '';
            $tTamat = substr((string) ($pd[$medanTarikh] ?? ''), 0, 10);
            $tiada  = $tTamat === PermohonanModel::TIADA_TARIKH_TAMAT;
            $adaTkh = $tTamat !== '' && $tTamat !== '0000-00-00' && ! $tiada;
            $luput  = $adaTkh && $tTamat < date('Y-m-d');
            $ralat  = borang_ralat('fail_' . $jenis) !== null || borang_ralat('tarikh_' . $jenis) !== null;
            $pdf    = str_ends_with(strtolower($fail), '.pdf');
            ?>
            <li id="dokumen-<?= $jenis ?>" class="scroll-mt-24" data-dokumen>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-3 px-6 py-4 sm:px-8">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl text-[11px] font-bold tracking-wide <?= $ada ? ($luput ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700') : 'bg-slate-100 text-slate-500' ?>"><?= esc($singkat) ?></span>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-slate-900"><?= esc($nama) ?></p>
                        <?php if ($ada): ?>
                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs">
                                <span class="inline-flex items-center gap-1 font-semibold <?= $luput ? 'text-rose-600' : 'text-emerald-600' ?>">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $luput ? 'M12 8v4M12 16h.01' : 'm5 12 5 5L20 7' ?>"/></svg>
                                    <?= $luput ? 'Telah tamat tempoh' : 'Dimuat naik' ?>
                                </span>
                                <span class="text-slate-500"><?= $tiada ? 'Tiada tarikh tamat' : ($adaTkh ? ($luput ? 'pada ' : 'Sah hingga ') . esc($tarikh($tTamat)) : 'Tarikh tamat tidak dinyatakan') ?></span>
                            </p>
                        <?php else: ?>
                            <p class="mt-0.5 text-xs text-slate-400">Belum dimuat naik</p>
                        <?php endif ?>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        <?php if ($ada): ?>
                            <a href="<?= url_to('pemohon.permohonan.dokumen.lihat', $vid, $jenis) ?>" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:text-sky-700 hover:ring-sky-300">
                                <svg class="size-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $pdf ? 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5' : 'M4 5h16v14H4zM4 15l4-4 4 4 3-3 5 5' ?>"/></svg>
                                Lihat
                            </a>
                        <?php endif ?>
                        <?php if ($bolehUbah): ?>
                            <details class="group/buka" data-ganti <?= $ralat ? 'open' : '' ?>>
                                <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-semibold transition [&::-webkit-details-marker]:hidden
                                    <?= $ada ? 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' : 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 hover:bg-sky-100 group-open/buka:bg-sky-100' ?>">
                                    <?php if (! $ada): ?>
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                                    <?php endif ?>
                                    <?= $ada ? 'Ganti' : 'Muat naik' ?>
                                    <svg class="size-4 transition group-open/buka:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.7a.75.75 0 0 1 1.06 0L10 11.44l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.76a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                                </summary>
                            </details>
                            <?php if ($ada): ?>
                                <?= butang_padam(url_to('pemohon.permohonan.dokumen.padam', $vid, $jenis), 'Sijil ' . $singkat) ?>
                            <?php endif ?>
                        <?php endif ?>
                    </div>
                </div>

                <?php if ($bolehUbah): ?>
                    <div class="border-t border-dashed border-slate-200 bg-slate-50/70 px-6 py-5 sm:px-8" data-panel-ganti <?= $ralat ? '' : 'hidden' ?>>
                        <?= $borangMuatNaik($vid, $jenis, $ada) ?>
                    </div>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
</section>

<?= view('pemohon/permohonan/_tindakan', ['vid' => $vid, 'slug' => $slug, 'bahagian' => $bahagian, 'bolehUbah' => $bolehUbah, 'borang' => null], ['saveData' => false]) ?>
