<?php
/**
 * Halaman tidak dijumpai (404) — landing, portal pemohon & portal pegawai.
 * Dipanggil oleh pengendali ralat: elakkan pangkalan data, sesi dan named route di sini.
 *
 * @var string $message butiran pengecualian (dipaparkan semasa pembangunan sahaja)
 */
$laluan = '/' . ltrim(service('request')->getUri()->getPath(), '/');
[$utama, $labelUtama] = match (true) {
    preg_match('#/manager(/|$)#', $laluan) === 1 => [site_url('manager/dashboard'), 'Ke Dashboard'],
    preg_match('#/public(/|$)#', $laluan) === 1  => [site_url('public'), 'Ke Dashboard'],
    default                                      => [site_url('/'), 'Ke Laman Utama'],
};
?>
<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#ffffff">
    <title>Halaman tidak dijumpai | Sistem Pendaftaran Pembekal PAIP</title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="flex min-h-screen flex-col overflow-x-hidden bg-white">
    <header class="px-5 py-5 sm:px-10">
        <a href="<?= esc($utama, 'attr') ?>" class="inline-flex items-center gap-3">
            <?= view('partials/logo', [], ['saveData' => false, 'debug' => false]) ?>
            <span class="leading-tight">
                <span class="block text-[15px] font-bold text-brand-950">Sistem Pendaftaran Pembekal</span>
                <span class="block text-xs text-slate-500">Pengurusan Air Pahang Berhad</span>
            </span>
        </a>
    </header>

    <main class="relative z-10 flex flex-1 flex-col items-center justify-center px-5 pt-6 pb-48 text-center">
        <!-- 404: angka sifar ialah titisan air yang tinggal separuh -->
        <div class="flex items-end justify-center gap-1 text-[8rem] leading-none font-extrabold tracking-tighter text-brand-950 sm:gap-3 sm:text-[13rem]" role="img" aria-label="404">
            <span aria-hidden="true">4</span>
            <svg class="dash-apung mb-[.1em] h-[.92em] w-auto" viewBox="0 0 120 150" fill="none" aria-hidden="true">
                <clipPath id="klip-404"><path d="M60 6C48 24 10 72 10 100a50 46 0 0 0 100 0C110 72 72 24 60 6Z"/></clipPath>
                <path d="M60 6C48 24 10 72 10 100a50 46 0 0 0 100 0C110 72 72 24 60 6Z" fill="#f0f9ff"/>
                <g clip-path="url(#klip-404)">
                    <path class="dash-ombak-perlahan" d="M-72 96c12-6 24-6 36 0s24 6 36 0c12-6 24-6 36 0s24 6 36 0c12-6 24-6 36 0s24 6 36 0c12-6 24-6 36 0s24 6 36 0V160H-72Z" fill="#7dd3fc"/>
                    <path class="dash-ombak" d="M-12 106c12-5 24-5 36 0s24 5 36 0c12-5 24-5 36 0s24 5 36 0c12-5 24-5 36 0s24 5 36 0V160H-12Z" fill="#0ea5e9"/>
                </g>
                <path d="M60 6C48 24 10 72 10 100a50 46 0 0 0 100 0C110 72 72 24 60 6Z" stroke="#0284c7" stroke-width="6" stroke-linejoin="round"/>
            </svg>
            <span aria-hidden="true">4</span>
        </div>

        <h1 class="mt-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Halaman tidak dijumpai</h1>
        <p class="mt-3 max-w-md text-[15px] leading-relaxed text-slate-600">Alamat ini mungkin salah, atau halamannya telah dipindahkan. Semak semula alamat, atau mula semula dari halaman di bawah.</p>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <button type="button" id="butang-kembali" class="btn-lembut cursor-pointer" hidden>Kembali</button>
            <a href="<?= esc($utama, 'attr') ?>" class="btn-gelap"><?= esc($labelUtama) ?></a>
        </div>

        <?php if (ENVIRONMENT !== 'production' && trim((string) ($message ?? '')) !== ''): ?>
            <p class="mt-8 max-w-xl rounded-xl bg-slate-100 px-4 py-2.5 text-xs break-words text-slate-600">Pembangunan: <?= esc((string) $message) ?></p>
        <?php endif ?>
    </main>

    <div class="pointer-events-none fixed inset-x-0 bottom-0 h-40 overflow-hidden" aria-hidden="true">
        <svg class="gelombang-perlahan absolute bottom-0 h-36 text-sky-100" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 60c240 40 480 40 720 0s480-40 720 0 480 40 720 0 480-40 720 0v60H0Z"/></svg>
        <svg class="gelombang absolute bottom-0 h-24 text-sky-200" viewBox="0 0 2880 120" preserveAspectRatio="none"><path fill="currentColor" d="M0 70c240-34 480-34 720 0s480 34 720 0 480-34 720 0 480 34 720 0V120H0Z"/></svg>
    </div>

    <script>
        // Butang Kembali hanya berguna jika ada halaman sebelumnya
        if (history.length > 1) {
            const b = document.getElementById('butang-kembali');
            b.hidden = false;
            b.addEventListener('click', () => history.back());
        }
    </script>
</body>
</html>
