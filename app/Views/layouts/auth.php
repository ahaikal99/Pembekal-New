<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b1b3f">
    <title><?= esc($title ?? 'Akaun') ?> | Sistem Pendaftaran Pembekal PAIP</title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">
    <link rel="preload" href="<?= base_url('assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</head>
<body class="min-h-screen bg-white">
    <?= $this->include('partials/flash') ?>

    <div class="grid min-h-screen lg:grid-cols-[1fr_1.05fr]">
        <!-- Panel imej (desktop) -->
        <aside class="relative isolate hidden overflow-hidden bg-brand-950 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <img src="<?= base_url('assets/img/hero-bg.jpg') ?>" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-40">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-950/95 via-brand-950/80 to-brand-800/70" aria-hidden="true"></div>
            <div class="absolute -right-32 -bottom-32 -z-10 size-[30rem] rounded-full bg-brand-500/30 blur-3xl" aria-hidden="true"></div>

            <a href="<?= url_to('landing') ?>" class="flex items-center gap-3">
                <?= $this->include('partials/logo') ?>
                <span class="leading-tight">
                    <span class="block text-sm font-bold text-white sm:text-[15px]">Sistem Pendaftaran Pembekal</span>
                    <span class="block text-xs text-brand-200">Pengurusan Air Pahang Berhad</span>
                </span>
            </a>

            <div class="max-w-md">
                <h2 class="text-3xl font-bold leading-tight text-white xl:text-4xl"><?= $this->renderSection('panel_tajuk') ?></h2>
                <p class="mt-4 text-brand-100/80"><?= $this->renderSection('panel_teks') ?></p>
                <img src="<?= base_url('assets/img/hero-workspace.jpg') ?>" alt="Pelan bangunan dan peralatan kejuruteraan di atas meja kerja"
                     class="mt-10 aspect-[16/9] w-full rounded-2xl object-cover shadow-2xl ring-1 ring-white/10">
            </div>

            <p class="text-xs text-brand-100/60">&copy; <?= date('Y') ?> Pengurusan Air Pahang Berhad</p>
        </aside>

        <!-- Borang -->
        <main class="flex flex-col px-5 py-8 sm:px-10 lg:px-16">
            <div class="flex items-center justify-between">
                <a href="<?= url_to('landing') ?>" class="flex min-w-0 items-center gap-3 lg:hidden">
                    <?= $this->include('partials/logo') ?>
                    <span class="text-sm font-bold text-brand-950 sm:text-[15px]">Sistem Pendaftaran Pembekal</span>
                </a>
                <a href="<?= url_to('landing') ?>" class="ml-auto inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.6l4.2 4.2a.75.75 0 1 1-1.06 1.06l-5.5-5.5a.75.75 0 0 1 0-1.06l5.5-5.5a.75.75 0 1 1 1.06 1.06L5.6 9.25h10.65A.75.75 0 0 1 17 10Z" clip-rule="evenodd"/></svg>
                    Laman utama
                </a>
            </div>

            <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-12">
                <?= $this->renderSection('content') ?>
            </div>
        </main>
    </div>
</body>
</html>
