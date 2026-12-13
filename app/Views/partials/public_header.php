<?php
$navLinks = [
    '#kelebihan' => 'Kelebihan',
    '#proses'    => 'Proses',
    '#dokumen'   => 'Dokumen',
    '#soalan'    => 'Soalan Lazim',
];
?>
<header data-header class="fixed inset-x-0 top-0 z-50 transition duration-300">
    <div class="mx-auto flex h-18 max-w-7xl items-center justify-between gap-6 px-5 sm:px-8">
        <a href="<?= url_to('landing') ?>" class="flex min-w-0 items-center gap-3">
            <?= $this->include('partials/logo') ?>
            <span class="min-w-0 leading-tight">
                <span data-header-text class="block text-sm font-bold text-white sm:text-[15px] transition">Sistem Pendaftaran Pembekal</span>
                <span data-header-subtext class="block text-xs text-brand-200 transition">Pengurusan Air Pahang Berhad</span>
            </span>
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            <?php foreach ($navLinks as $href => $label): ?>
                <a href="<?= url_to('landing') . $href ?>" data-nav-link class="rounded-lg px-3 py-2 text-sm font-medium text-white/80 transition hover:bg-white/10 hover:text-white"><?= esc($label) ?></a>
            <?php endforeach ?>
        </nav>

        <div class="hidden items-center gap-2 lg:flex">
            <a href="<?= url_to('landing') ?>#semak-status" data-nav-link class="rounded-lg px-3 py-2 text-sm font-semibold text-white/90 transition hover:bg-white/10 hover:text-white">Semak Status</a>
            <?php if ($pemohon = session('pemohon')): ?>
                <a href="<?= url_to('pemohon.dashboard') ?>" class="btn-ghost !py-2.5"><?= esc(mb_strimwidth($pemohon['nama'], 0, 24, '…')) ?></a>
                <form action="<?= url_to('pemohon.logout') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-accent !py-2.5">Log Keluar</button>
                </form>
            <?php else: ?>
                <a href="<?= url_to('pemohon.daftar') ?>" data-nav-link class="rounded-lg px-3 py-2 text-sm font-semibold text-white/90 transition hover:bg-white/10 hover:text-white">Daftar</a>
                <a href="<?= url_to('pemohon.login') ?>" class="btn-accent !py-2.5">Log Masuk</a>
            <?php endif ?>
        </div>

        <button type="button" data-menu-toggle aria-expanded="false" aria-controls="menu-mobile" class="grid size-10 place-items-center rounded-lg text-white ring-1 ring-white/20 lg:hidden">
            <span class="sr-only">Buka menu</span>
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </div>

    <div id="menu-mobile" data-menu hidden class="border-t border-white/10 bg-brand-950/95 backdrop-blur lg:hidden">
        <nav class="mx-auto flex max-w-7xl flex-col gap-1 px-5 py-4" aria-label="Navigasi mudah alih">
            <?php foreach ($navLinks as $href => $label): ?>
                <a href="<?= url_to('landing') . $href ?>" class="rounded-lg px-3 py-2.5 text-sm font-medium text-white/85 hover:bg-white/10"><?= esc($label) ?></a>
            <?php endforeach ?>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <a href="<?= url_to('landing') ?>#semak-status" class="btn-ghost">Semak Status</a>
                <?php if (session('pemohon')): ?>
                    <form action="<?= url_to('pemohon.logout') ?>" method="post" class="grid">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-accent">Log Keluar</button>
                    </form>
                <?php else: ?>
                    <a href="<?= url_to('pemohon.daftar') ?>" class="btn-ghost">Daftar</a>
                    <a href="<?= url_to('pemohon.login') ?>" class="btn-accent col-span-2">Log Masuk</a>
                <?php endif ?>
            </div>
        </nav>
    </div>
</header>
