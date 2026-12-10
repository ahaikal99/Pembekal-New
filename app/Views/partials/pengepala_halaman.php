<?php
/**
 * Pengepala halaman pemohon (tema air).
 * @var string      $tajuk
 * @var string|null $keterangan
 */
?>
<a href="<?= url_to('pemohon.dashboard') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.6l4.2 4.2a.75.75 0 1 1-1.06 1.06l-5.5-5.5a.75.75 0 0 1 0-1.06l5.5-5.5a.75.75 0 1 1 1.06 1.06L5.6 9.25h10.65A.75.75 0 0 1 17 10Z" clip-rule="evenodd"/></svg>
    Papan Pemuka
</a>
<section class="relative isolate mt-4 overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-950 via-brand-900 to-sky-800 px-6 py-8 shadow-xl shadow-brand-950/15 sm:px-10">
    <svg class="pointer-events-none absolute -top-8 right-6 -z-10 h-56 text-white/[.06]" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.5c-.3 0-.6.1-.8.4C9.6 5 5 11 5 14.6 5 18.7 8.1 21.5 12 21.5s7-2.8 7-6.9C19 11 14.4 5 12.8 2.9c-.2-.3-.5-.4-.8-.4Z"/></svg>
    <svg class="pointer-events-none absolute inset-x-0 -bottom-1 -z-10 h-12 w-full text-sky-300/15" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 30c240-25 480-25 720 0s480 25 720 0V60H0Z"/></svg>
    <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl"><?= esc($tajuk) ?></h1>
    <?php if (! empty($keterangan)): ?>
        <p class="mt-2 max-w-xl text-sky-100/80"><?= esc($keterangan) ?></p>
    <?php endif ?>
</section>
