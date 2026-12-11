<?php
/**
 * Pengepala halaman pemohon (tema air, selari dengan papan pemuka).
 * @var string      $tajuk
 * @var string|null $keterangan
 * @var string|null $kembali     URL butang kembali (lalai: Dashboard)
 * @var string|null $kembaliLabel
 * @var string|null $tambahan    HTML tambahan di sebelah kanan (cth. langkah)
 */
$kembali      ??= null;
$kembaliLabel ??= null;
$tambahan     ??= '';
?>
<?= view('partials/butang_kembali', array_filter(['href' => $kembali, 'label' => $kembaliLabel]), ['saveData' => false]) ?>
<section class="dash-masuk relative mt-5 overflow-hidden rounded-3xl border border-sky-100 bg-gradient-to-br from-sky-50 via-white to-cyan-50/60 px-6 pt-7 pb-16 sm:px-10 sm:pt-8">
    <?php if ($tambahan === ''): ?>
    <!-- titisan air -->
    <svg class="dash-apung pointer-events-none absolute top-4 right-8 hidden h-28 sm:block lg:right-16" viewBox="0 0 120 120" fill="none" aria-hidden="true">
        <circle cx="60" cy="62" r="50" fill="#e0f2fe" opacity=".7"/>
        <path d="M60 18c-5 7-26 34-26 52a26 26 0 0 0 52 0c0-18-21-45-26-52Z" fill="#fff" stroke="#7dd3fc" stroke-width="2.5"/>
        <clipPath id="klip-titis-kecil"><path d="M60 18c-5 7-26 34-26 52a26 26 0 0 0 52 0c0-18-21-45-26-52Z"/></clipPath>
        <g clip-path="url(#klip-titis-kecil)">
            <path class="dash-ombak" d="M-12 74c12-5 24-5 36 0s24 5 36 0c12-5 24-5 36 0s24 5 36 0c12-5 24-5 36 0s24 5 36 0V120H-12Z" fill="#38bdf8"/>
        </g>
        <path d="M48 56c1-5 4-10 7-13" stroke="#bae6fd" stroke-width="3.5" stroke-linecap="round"/>
    </svg>
    <?php endif ?>

    <div class="relative z-10 flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
        <div class="max-w-2xl">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"><?= esc($tajuk) ?></h1>
            <?php if (! empty($keterangan)): ?>
                <p class="mt-2 text-[15px] leading-relaxed text-slate-600"><?= esc($keterangan) ?></p>
            <?php endif ?>
        </div>
        <?= $tambahan ?>
    </div>

    <!-- ombak -->
    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 overflow-hidden" aria-hidden="true">
        <svg class="gelombang-perlahan absolute bottom-2 h-12 text-sky-200/60" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 60c240 40 480 40 720 0s480-40 720 0 480 40 720 0 480-40 720 0v60H0Z"/></svg>
        <svg class="gelombang absolute bottom-0 h-10 text-sky-300/50" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 70c240-34 480-34 720 0s480 34 720 0 480-34 720 0 480 34 720 0V120H0Z"/></svg>
        <svg class="gelombang absolute bottom-0 h-6 text-white [animation-duration:9s]" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 70c240 30 480 30 720 0s480-30 720 0 480 30 720 0 480-30 720 0V120H0Z"/></svg>
    </div>
</section>
