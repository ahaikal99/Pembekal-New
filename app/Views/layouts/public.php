<!doctype html>
<html lang="ms" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= esc($description ?? 'Sistem pendaftaran pembekal dan kontraktor Pengurusan Air Pahang Berhad') ?>">
    <meta name="theme-color" content="#0b1b3f">
    <title><?= esc($title ?? 'Sistem Pendaftaran Pembekal') ?> | Pengurusan Air Pahang Berhad</title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">
    <link rel="preload" href="<?= base_url('assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</head>
<body class="min-h-screen flex flex-col">
    <a href="#kandungan" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-brand-950 focus:px-4 focus:py-2 focus:text-white">Langkau ke kandungan</a>

    <?= $this->include('partials/flash') ?>

    <?= $this->include('partials/public_header') ?>

    <main id="kandungan" class="flex-1">
        <?= $this->renderSection('content') ?>
    </main>

    <?= $this->include('partials/public_footer') ?>
</body>
</html>
