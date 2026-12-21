<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b1b3f">
    <title><?= esc($title ?? 'Portal Pemohon') ?> | Sistem Pendaftaran Pembekal PAIP</title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">
    <link rel="preload" href="<?= base_url('assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</head>
<body class="flex min-h-screen flex-col bg-slate-50">
    <?= $this->include('partials/flash') ?>
    <?php
    $pemohon     = session('pemohon');
    $namaPenuh   = (string) ($pemohon['nama'] ?? '');
    $namaRingkas = implode(' ', array_slice(preg_split('/\s+/u', trim($namaPenuh)) ?: [], 0, 2));
    $inisial     = mb_strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(explode(' ', $namaRingkas), 0, 2))));
    ?>

    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/85 backdrop-blur-lg">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-2 px-5 sm:gap-3 sm:px-8">
            <a href="<?= url_to('pemohon.dashboard') ?>" class="flex items-center gap-3">
                <?= $this->include('partials/logo') ?>
                <span class="hidden leading-tight sm:block">
                    <span class="block text-[15px] font-bold text-brand-950">Sistem Pendaftaran Pembekal</span>
                    <span class="block text-xs text-slate-500">Portal Pemohon</span>
                </span>
            </a>

            <!-- Bantuan -->
            <div class="relative ml-auto" data-dropdown>
                <button type="button" data-dropdown-toggle aria-expanded="false" aria-haspopup="menu" aria-controls="menu-bantuan"
                        class="inline-flex items-center gap-2 rounded-full px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-sky-50 hover:text-brand-700 aria-expanded:bg-sky-50 aria-expanded:text-brand-700 sm:px-4 cursor-pointer">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/></svg>
                    <span class="hidden sm:inline">Bantuan</span>
                    <span class="sr-only sm:hidden">Bantuan</span>
                </button>
                <div id="menu-bantuan" data-dropdown-menu hidden role="menu"
                     class="absolute right-0 mt-3 w-72 overflow-hidden rounded-2xl bg-white p-2 shadow-2xl shadow-slate-900/10 ring-1 ring-slate-200">
                    <?php foreach ([
                        [url_to('pemohon.aduan.baru') . '?dari=' . rawurlencode(service('request')->getUri()->getPath()), 'Hantar Aduan', 'Laporkan ralat atau masalah', 'M12 5v14M5 12h14', 'from-sky-500 to-sky-500 text-white'],
                        [url_to('pemohon.aduan'), 'Aduan Saya', 'Semak status aduan anda', 'M9 12h6M9 16h6M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z', 'from-slate-100 to-slate-100 text-slate-500'],
                        [url_to('landing') . '#soalan', 'Soalan Lazim', 'Jawapan kepada soalan biasa', 'M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01', 'from-slate-100 to-slate-100 text-slate-500'],
                    ] as [$href, $label, $huraian, $ikon, $warna]): ?>
                        <a href="<?= esc($href, 'attr') ?>" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-slate-50">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br <?= $warna ?>">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikon ?>"/></svg>
                            </span>
                            <span class="leading-tight">
                                <span class="block text-sm font-semibold text-brand-950"><?= esc($label) ?></span>
                                <span class="block text-xs text-slate-500"><?= esc($huraian) ?></span>
                            </span>
                        </a>
                    <?php endforeach ?>
                </div>
            </div>

            <!-- Menu pengguna -->
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle aria-expanded="false" aria-haspopup="menu" aria-controls="menu-pengguna"
                        class="group flex items-center gap-3 rounded-full py-1 pr-1 pl-4 ring-1 ring-slate-200 transition hover:bg-slate-50 hover:ring-brand-200 aria-expanded:bg-brand-50 aria-expanded:ring-brand-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer">
                    <span class="block text-right leading-tight">
                        <span class="block max-w-32 truncate text-sm font-semibold text-brand-950 sm:max-w-48" title="<?= esc($namaPenuh, 'attr') ?>"><?= esc($namaRingkas) ?></span>
                        <span class="block text-[11px] text-slate-500">Pemohon</span>
                    </span>
                    <span class="relative">
                        <span class="grid size-9 place-items-center rounded-full bg-sky-500 text-xs font-bold tracking-wide text-white ring-2 ring-white">
                            <?= esc($inisial !== '' ? $inisial : '?') ?>
                        </span>
                        <span class="absolute -right-0.5 -bottom-0.5 size-3 rounded-full bg-emerald-500 ring-2 ring-white" aria-hidden="true"></span>
                    </span>
                    <svg class="mr-1.5 size-4 text-slate-400 transition group-aria-expanded:rotate-180 group-aria-expanded:text-brand-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.7a.75.75 0 0 1 1.06 0L10 11.44l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.76a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                    <span class="sr-only">Buka menu pengguna <?= esc($namaPenuh) ?></span>
                </button>

                <div id="menu-pengguna" data-dropdown-menu hidden role="menu"
                     class="absolute right-0 mt-3 w-72 origin-top-right overflow-hidden rounded-2xl bg-white shadow-2xl shadow-slate-900/10 ring-1 ring-slate-200">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 p-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-sky-500 text-sm font-bold text-white">
                            <?= esc($inisial !== '' ? $inisial : '?') ?>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-brand-950"><?= esc($pemohon['nama'] ?? '') ?></p>
                            <p class="truncate text-xs text-slate-500"><?= esc($pemohon['email'] ?? '') ?></p>
                        </div>
                    </div>
                    <div class="p-2">
                        <a href="<?= url_to('pemohon.profil') ?>" role="menuitem" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-brand-950">
                            <svg class="size-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                            Profil
                        </a>
                        <a href="<?= url_to('pemohon.bayaran.sejarah') ?>" role="menuitem" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-brand-950">
                            <svg class="size-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h18v11H3zM3 11h18M7 15h3"/></svg>
                            Sejarah Pembayaran
                        </a>
                        <a href="<?= url_to('pemohon.tetapan') ?>" role="menuitem" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-brand-950">
                            <svg class="size-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 4.3a1.7 1.7 0 0 1 3.4 0 1.7 1.7 0 0 0 2.6 1.1 1.7 1.7 0 0 1 2.4 2.4 1.7 1.7 0 0 0 1 2.6 1.7 1.7 0 0 1 0 3.4 1.7 1.7 0 0 0-1 2.6 1.7 1.7 0 0 1-2.4 2.4 1.7 1.7 0 0 0-2.6 1 1.7 1.7 0 0 1-3.4 0 1.7 1.7 0 0 0-2.6-1 1.7 1.7 0 0 1-2.4-2.4 1.7 1.7 0 0 0-1-2.6 1.7 1.7 0 0 1 0-3.4 1.7 1.7 0 0 0 1-2.6 1.7 1.7 0 0 1 2.4-2.4 1.7 1.7 0 0 0 2.6-1.1Z"/><circle cx="12" cy="12" r="3"/></svg>
                            Tetapan
                        </a>
                    </div>
                    <form action="<?= url_to('pemohon.logout') ?>" method="post" class="border-t border-slate-100 p-2">
                        <?= csrf_field() ?>
                        <button type="submit" role="menuitem" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50 cursor-pointer">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                            Log Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-5 py-8 sm:px-8 lg:py-10">
        <?= $this->renderSection('content') ?>
    </main>

    <footer class="relative mt-12 overflow-hidden border-t border-sky-100 bg-gradient-to-b from-white to-sky-50/80">
        <!-- ombak -->
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-14 overflow-hidden" aria-hidden="true">
            <svg class="gelombang-perlahan absolute bottom-0 h-12 text-sky-100" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 60c240 40 480 40 720 0s480-40 720 0 480 40 720 0 480-40 720 0v60H0Z"/></svg>
            <svg class="gelombang absolute bottom-0 h-8 text-sky-200/50" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 70c240-34 480-34 720 0s480 34 720 0 480-34 720 0 480 34 720 0V120H0Z"/></svg>
        </div>
        <div class="relative mx-auto max-w-7xl px-5 pt-8 pb-16 text-center sm:px-8">
            <p class="flex items-center justify-center gap-2 text-sm font-semibold text-slate-700">
                <svg class="size-4 text-sky-500" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.5c-.3 0-.6.1-.8.4C9.6 5 5 11 5 14.6 5 18.7 8.1 21.5 12 21.5s7-2.8 7-6.9C19 11 14.4 5 12.8 2.9c-.2-.3-.5-.4-.8-.4Z"/></svg>
                Sistem Pendaftaran Pembekal &middot; Pengurusan Air Pahang Berhad
            </p>
            <p class="mt-1.5 text-xs text-slate-500">&copy; <?= date('Y') ?> Pengurusan Air Pahang Berhad. Hak cipta terpelihara.</p>
        </div>
    </footer>
</body>
</html>
