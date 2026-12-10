<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/** @var list<array> $aduan */
include __DIR__ . '/_tarikh.php';
?>
<?= view('partials/pengepala_halaman', ['tajuk' => 'Aduan Saya', 'keterangan' => 'Senarai aduan yang telah dihantar dan status terkini.'], ['saveData' => false]) ?>

<section class="mt-8 overflow-hidden rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5" aria-labelledby="tajuk-aduan">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-6">
        <div>
            <h2 id="tajuk-aduan" class="text-lg font-bold text-brand-950">Aduan</h2>
            <p class="mt-0.5 text-sm text-slate-500"><?= count($aduan) ?> aduan</p>
        </div>
        <a href="<?= url_to('pemohon.aduan.baru') ?>" class="btn-primary !py-2.5">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
            Hantar Aduan
        </a>
    </div>

    <?php if ($aduan === []): ?>
        <div class="flex flex-col items-center px-6 py-16 text-center">
            <span class="grid size-16 place-items-center rounded-2xl bg-sky-50 text-sky-500 ring-1 ring-sky-100">
                <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </span>
            <h3 class="mt-5 font-bold text-brand-950">Tiada aduan</h3>
            <p class="mt-1 max-w-sm text-sm text-slate-500">Jika anda menghadapi ralat atau masalah, hantar aduan berserta screenshot kepada kami.</p>
            <a href="<?= url_to('pemohon.aduan.baru') ?>" class="btn-outline mt-6">Hantar aduan pertama</a>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($aduan as $a): ?>
                <?php
                $terbuka = (int) $a['status'] === \App\Models\TiketModel::STATUS_TERBUKA;
                // "Dibalas" = balasan terakhir datang daripada pegawai (bukan pemohon)
                $dibalas = $terbuka && $a['pembalas_terakhir'] !== null && (int) $a['pembalas_terakhir'] !== (int) session('pemohon.id');
                [$label, $cip, $titik] = match (true) {
                    ! $terbuka => ['Selesai', 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'bg-emerald-500'],
                    $dibalas   => ['Pegawai telah membalas', 'bg-amber-50 text-amber-800 ring-amber-200', 'bg-amber-500'],
                    default    => ['Dalam tindakan', 'bg-sky-50 text-sky-700 ring-sky-200', 'bg-sky-500'],
                };
                ?>
                <li>
                    <a href="<?= url_to('pemohon.aduan.lihat', $a['id']) ?>" class="group flex items-center gap-4 px-6 py-5 transition hover:bg-sky-50/40">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl <?= $terbuka ? 'bg-gradient-to-br from-sky-400 to-brand-600 text-white shadow-md shadow-brand-600/20' : 'bg-slate-100 text-slate-400' ?>">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="text-xs font-semibold text-slate-400">#<?= (int) $a['id'] ?></span>
                                <p class="truncate font-semibold text-brand-950"><?= esc($a['subject']) ?></p>
                            </div>
                            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                <span><?= esc($tarikhAduan((int) $a['created_at'])) ?></span>
                                <?php if ((int) $a['bil_lampiran'] > 0): ?>
                                    <span class="inline-flex items-center gap-1"><svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 12-8.5 8.5a5 5 0 0 1-7-7L14 5a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.3-2.3L16 8"/></svg><?= (int) $a['bil_lampiran'] ?> lampiran</span>
                                <?php endif ?>
                                <?php if ((int) $a['bil_balasan'] > 0): ?>
                                    <span class="inline-flex items-center gap-1"><svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><?= (int) $a['bil_balasan'] ?> balasan</span>
                                <?php endif ?>
                            </p>
                        </div>
                        <span class="hidden shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 sm:inline-flex <?= $cip ?>">
                            <span class="size-1.5 rounded-full <?= $titik ?>"></span><?= $label ?>
                        </span>
                        <svg class="size-5 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-brand-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
