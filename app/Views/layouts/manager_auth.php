<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#020617">
    <title><?= esc($title ?? 'Portal Pegawai') ?> | Sistem Pendaftaran Pembekal PAIP</title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">
    <link rel="preload" href="<?= base_url('assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</head>
<body class="relative isolate flex min-h-screen flex-col overflow-x-hidden bg-slate-950 text-slate-300">
    <?= $this->include('partials/flash') ?>

    <!-- Latar: grid halus & cahaya aksen -->
    <div class="latar-grid-pegawai pointer-events-none absolute inset-0 -z-10" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-48 left-1/2 -z-10 h-96 w-[56rem] -translate-x-1/2 rounded-full bg-sky-500/20 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-40 -left-24 -z-10 size-96 rounded-full bg-cyan-400/10 blur-3xl" aria-hidden="true"></div>

    <header class="mx-auto flex w-full max-w-6xl items-center justify-between px-5 py-6 sm:px-8">
        <div class="flex min-w-0 items-center gap-3">
            <?= $this->include('partials/logo') ?>
            <span class="min-w-0 leading-tight">
                <span class="block text-sm font-bold text-white sm:text-[15px]">Sistem Pendaftaran Pembekal</span>
                <span class="block text-xs text-slate-400">Pengurusan Air Pahang Berhad</span>
            </span>
        </div>
        <span class="hidden items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-slate-300 sm:inline-flex">
            <span class="size-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
            Portal Pegawai
        </span>
    </header>

    <main class="flex flex-1 items-center justify-center px-5 py-10 sm:px-8">
        <?= $this->renderSection('content') ?>
    </main>

    <footer class="px-5 pb-8 text-center text-xs text-slate-500 sm:px-8">
        &copy; <?= date('Y') ?> Pengurusan Air Pahang Berhad &middot; Sistem Pendaftaran Pembekal
    </footer>
</body>
</html>
