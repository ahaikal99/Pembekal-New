<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#020617">
    <title><?= esc($title ?? 'Portal Pegawai') ?> | Portal Pegawai · Sistem Pendaftaran Pembekal PAIP</title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">
    <link rel="preload" href="<?= base_url('assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
</head>
<body class="min-h-screen bg-slate-100/70 text-slate-700">
    <?= $this->include('partials/flash') ?>
    <?php
    /** @var array $pegawai */
    $pegawai ??= session('pegawai') ?? [];
    $menuAktif = $menu ?? '';
    $kata      = array_slice(preg_split('/\s+/u', trim((string) ($pegawai['nama'] ?? ''))) ?: [], 0, 2);
    $inisial   = mb_strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), $kata))) ?: '?';

    // Menu sidebar daripada katalog Tetapan Menu, ditapis mengikut akses pegawai
    $aksesMenu = model(\App\Models\MenuPegawaiModel::class)->berkesan((int) ($pegawai['role'] ?? 0), (int) ($pegawai['id'] ?? 0));
    $katalog   = \App\Models\MenuPegawaiModel::katalog();

    // Bil pada menu (cth. tiket menunggu tindakan), hanya bagi menu yang boleh diakses
    $bilMenu = [];
    if (in_array(\App\Controllers\Manager\TiketBantuan::MENU, $aksesMenu, true)) {
        $bilMenu[\App\Controllers\Manager\TiketBantuan::MENU] = model(\App\Models\TiketModel::class)->bilMenungguPegawai();
    }
    if (in_array(\App\Controllers\Manager\Kaunter::MENU_TINDAKAN, $aksesMenu, true)) {
        $bilMenu[\App\Controllers\Manager\Kaunter::MENU_TINDAKAN] = model(\App\Models\KaunterModel::class)->bilMenunggu();
    }
    if (in_array(\App\Controllers\Manager\Penyemak::MENU_TINDAKAN, $aksesMenu, true)) {
        $bilMenu[\App\Controllers\Manager\Penyemak::MENU_TINDAKAN] = model(\App\Models\PenyemakModel::class)->bilMenunggu();
    }
    if (in_array(\App\Controllers\Manager\Pelulus::MENU_TINDAKAN, $aksesMenu, true)) {
        $bilMenu[\App\Controllers\Manager\Pelulus::MENU_TINDAKAN] = model(\App\Models\PelulusModel::class)->bilMenunggu();
    }

    $ikonSvg = static fn (string $d, string $kelas): string => '<svg class="size-[18px] shrink-0 ' . $kelas . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';

    $pautanMenu = static function (array $i, bool $sub) use ($menuAktif, $ikonSvg, $bilMenu): string {
        $dibina = isset($i['laluan']);
        $aktif  = $dibina && ($i['kunci'] ?? '') === $menuAktif;
        $attr   = $dibina
            ? 'href="' . esc(url_to($i['laluan']), 'attr') . '"' . ($aktif ? ' aria-current="page"' : '')
            : 'href="#" data-swal="coming-soon" data-feature="' . esc($i['label'], 'attr') . '" title="Akan datang"';
        $warna = $aktif ? 'bg-white/10 text-white ring-1 ring-white/10' : ($dibina ? 'text-slate-400 hover:bg-white/5 hover:text-white' : 'text-slate-500 hover:bg-white/5 hover:text-slate-300');
        $depan = $sub
            ? '<span class="ml-[7px] h-full w-px shrink-0 ' . ($aktif ? 'bg-sky-400' : 'bg-white/10') . '" aria-hidden="true"></span>'
            : $ikonSvg($i['ikon'], $aktif ? 'text-sky-400' : 'text-slate-500 group-hover:text-slate-300');

        return '<li><a ' . $attr . ' class="group flex items-center gap-3 rounded-xl px-3 ' . ($sub ? 'py-1.5 text-[13px]' : 'py-2 text-sm') . ' font-medium transition ' . $warna . '">'
            . $depan . '<span class="flex-1 truncate">' . esc($i['label']) . '</span>'
            . (($bil = $bilMenu[$i['id']] ?? 0) > 0
                ? '<span class="ml-auto min-w-5 rounded-full bg-rose-500 px-1.5 py-0.5 text-center text-[11px] leading-4 font-semibold text-white tabular-nums">' . ($bil > 99 ? '99+' : $bil) . '</span><span class="sr-only">(' . $bil . ' menunggu tindakan)</span>'
                : '')
            . ($dibina ? '' : '<span class="sr-only">(akan datang)</span>') . '</a></li>';
    };

    $navigasi = static function (string $awalan) use ($katalog, $aksesMenu, $menuAktif, $pautanMenu, $ikonSvg): string {
        $html = '';
        foreach ($katalog as $tajuk => $senarai) {
            $isi = '';
            foreach ($senarai as $n => $i) {
                if (! isset($i['item'])) {
                    $isi .= in_array($i['id'], $aksesMenu, true) ? $pautanMenu($i, false) : '';
                    continue;
                }
                $anak = array_values(array_filter($i['item'], static fn (array $s): bool => in_array($s['id'], $aksesMenu, true)));
                if ($anak === []) {
                    continue;
                }
                $buka = in_array($menuAktif, array_column($anak, 'kunci'), true);
                $id   = $awalan . '-' . md5($tajuk . $n);
                $isi .= '<li data-kumpulan-menu><button type="button" aria-expanded="' . ($buka ? 'true' : 'false') . '" aria-controls="' . $id . '" '
                    . 'class="group flex w-full cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-400 transition hover:bg-white/5 hover:text-white">'
                    . $ikonSvg($i['ikon'], 'text-slate-500 group-hover:text-slate-300')
                    . '<span class="flex-1 truncate text-left">' . esc($i['kumpulan']) . '</span>'
                    . '<svg class="size-4 text-slate-600 transition group-aria-expanded:rotate-90" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>'
                    . '</button><ul id="' . $id . '" class="mt-0.5 ml-[18px] space-y-0.5 border-l border-white/10 pl-2"' . ($buka ? '' : ' hidden') . ' role="list">'
                    . implode('', array_map(static fn (array $s): string => $pautanMenu($s, true), $anak)) . '</ul></li>';
            }
            if ($isi !== '') {
                $html .= '<p class="mt-6 mb-2 px-3 text-[11px] font-semibold tracking-wider text-slate-500 uppercase first:mt-0">' . esc($tajuk) . '</p><ul class="space-y-0.5" role="list">' . $isi . '</ul>';
            }
        }

        return $html;
    };

    ?>

    <!-- ============ Sidebar (desktop) ============ -->
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col overflow-hidden bg-slate-950 lg:flex">
        <div class="latar-grid-pegawai pointer-events-none absolute inset-0 opacity-60" aria-hidden="true"></div>
        <div class="relative flex items-center gap-3 px-5 pt-6 pb-5">
            <?= $this->include('partials/logo') ?>
            <span class="leading-tight">
                <span class="block text-sm leading-snug font-bold text-white">Sistem Pendaftaran Pembekal</span>
                <span class="block text-xs text-sky-300/80">Portal Pegawai</span>
            </span>
        </div>
        <nav class="relative flex-1 overflow-y-auto px-3 pt-3 pb-6" aria-label="Menu utama"><?= $navigasi('menu-d') ?></nav>
    </aside>

    <!-- ============ Header ============ -->
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/85 backdrop-blur-lg lg:pl-64">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-10">
            <button type="button" data-menu-toggle aria-expanded="false" aria-controls="menu-pegawai" class="-ml-1 grid size-10 cursor-pointer place-items-center rounded-xl text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="flex min-w-0 items-center gap-3 lg:hidden">
                <?= $this->include('partials/logo') ?>
            </div>

            <!-- Menu pengguna -->
            <div class="relative ml-auto" data-dropdown>
                <button type="button" data-dropdown-toggle aria-expanded="false" aria-haspopup="menu" aria-controls="menu-pengguna-pegawai"
                        class="group flex cursor-pointer items-center gap-3 rounded-xl py-1.5 pr-2 pl-1.5 transition hover:bg-slate-100 aria-expanded:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600 sm:pr-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-sky-500 text-xs font-bold tracking-wide text-white"><?= esc($inisial) ?></span>
                    <span class="hidden text-left leading-tight sm:block">
                        <span class="block max-w-48 truncate text-sm font-semibold text-slate-900" title="<?= esc($pegawai['nama'] ?? '', 'attr') ?>"><?= esc($pegawai['nama'] ?? '') ?></span>
                        <span class="block text-xs text-slate-500"><?= esc($pegawai['username'] ?? '') ?></span>
                    </span>
                    <svg class="size-4 text-slate-400 transition group-aria-expanded:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.7a.75.75 0 0 1 1.06 0L10 11.44l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.76a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                    <span class="sr-only">Buka menu pengguna <?= esc($pegawai['nama'] ?? '') ?></span>
                </button>

                <div id="menu-pengguna-pegawai" data-dropdown-menu hidden role="menu"
                     class="absolute right-0 mt-2 w-72 overflow-hidden rounded-2xl bg-white shadow-2xl shadow-slate-900/10 ring-1 ring-slate-200">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 p-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-sky-500 text-sm font-bold text-white"><?= esc($inisial) ?></span>
                        <div class="min-w-0 leading-tight">
                            <p class="truncate text-sm font-semibold text-slate-900"><?= esc($pegawai['nama'] ?? '') ?></p>
                            <p class="truncate text-xs text-slate-500"><?= esc($pegawai['email'] ?? '') ?></p>
                            <p class="mt-1 inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700"><?= esc($pegawai['peranan'] ?: 'Pegawai') ?></p>
                        </div>
                    </div>
                    <div class="p-2">
                        <a href="<?= url_to('manager.profil') ?>" role="menuitem" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900">
                            <svg class="size-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                            Profil
                        </a>
                        <a href="<?= url_to('manager.tetapan') ?>" role="menuitem" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900">
                            <svg class="size-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 4.3a1.7 1.7 0 0 1 3.4 0 1.7 1.7 0 0 0 2.6 1.1 1.7 1.7 0 0 1 2.4 2.4 1.7 1.7 0 0 0 1 2.6 1.7 1.7 0 0 1 0 3.4 1.7 1.7 0 0 0-1 2.6 1.7 1.7 0 0 1-2.4 2.4 1.7 1.7 0 0 0-2.6 1 1.7 1.7 0 0 1-3.4 0 1.7 1.7 0 0 0-2.6-1 1.7 1.7 0 0 1-2.4-2.4 1.7 1.7 0 0 0-1-2.6 1.7 1.7 0 0 1 0-3.4 1.7 1.7 0 0 0 1-2.6 1.7 1.7 0 0 1 2.4-2.4 1.7 1.7 0 0 0 2.6-1.1Z"/><circle cx="12" cy="12" r="3"/></svg>
                            Tetapan
                        </a>
                    </div>
                    <form action="<?= url_to('manager.logout') ?>" method="post" class="border-t border-slate-100 p-2">
                        <?= csrf_field() ?>
                        <button type="submit" role="menuitem" class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-rose-600 hover:bg-rose-50">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                            Log Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>
    <div id="menu-pegawai" data-menu hidden class="fixed inset-x-0 top-16 bottom-0 z-40 overflow-y-auto bg-slate-950 px-3 pt-4 pb-6 lg:hidden">
        <nav aria-label="Menu utama (mudah alih)"><?= $navigasi('menu-m') ?></nav>
    </div>

    <!-- ============ Kandungan ============ -->
    <div class="lg:pl-64">
        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-10 lg:py-8">
            <?= $this->renderSection('content') ?>
        </main>
    </div>
</body>
</html>
