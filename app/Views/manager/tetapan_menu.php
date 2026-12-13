<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
/**
 * @var string $skop     'peranan' | 'pegawai'
 * @var array  $katalog  MenuPegawaiModel::katalog()
 * @var list<int> $akses, $dikunci
 * Peranan : $peranan (senarai), $dipilih
 * Pegawai : $carian, $hasil, $sasaran, $khas, $aksesPeranan
 */
$kad     = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$inisial = static function (string $nama): string {
    $kata = array_slice(preg_split('/\s+/u', trim($nama)) ?: [], 0, 2);

    return mb_strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), $kata))) ?: '?';
};
$jumlahMenu = count(\App\Models\MenuPegawaiModel::idSah());
$adaSasaran = $skop === 'peranan' || ! empty($sasaran);
$terkunci   = $skop === 'pegawai' && ! empty($sasaran) && ! $khas; // ikut peranan: paparan sahaja sehingga tetapan khas dihidupkan
$q          = $carian ?? '';

/** Suis bagi satu menu. */
$suis = static function (array $i, bool $sub) use ($akses, $dikunci): string {
    $id     = (int) $i['id'];
    $kunci  = in_array($id, $dikunci, true);
    $dipilih = $kunci || in_array($id, $akses, true);

    return '<label class="group/suis flex cursor-pointer items-center gap-4 px-5 py-3.5 transition hover:bg-slate-50 has-disabled:cursor-default has-disabled:hover:bg-transparent ' . ($sub ? 'pl-14' : '') . '">'
        . '<span class="min-w-0 flex-1">'
        . '<span class="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-800">' . esc($i['label'])
        . ($kunci ? '<span class="inline-flex items-center gap-1 rounded-md bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700"><svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Sentiasa</span>' : '')
        . '</span>'
        . (isset($i['nota']) ? '<span class="mt-0.5 block text-xs text-slate-500">' . esc($i['nota']) . '</span>' : '')
        . '</span>'
        . '<input type="checkbox" name="menu[]" value="' . $id . '" class="peer sr-only" data-menu-id="' . $id . '"'
        . ($dipilih ? ' checked' : '') . ($kunci ? ' disabled data-dikunci' : '') . '>'
        . '<span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition peer-checked:bg-sky-500 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-sky-600 peer-disabled:opacity-60 '
        . 'after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow-sm after:transition peer-checked:after:translate-x-5" aria-hidden="true"></span>'
        . '</label>';
};
?>
<div class="dash-masuk flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tetapan Menu</h1>
        <p class="mt-1 text-sm text-slate-500">Tentukan menu yang dipaparkan kepada setiap peranan atau pegawai tertentu.</p>
    </div>
    <nav class="inline-flex self-start rounded-xl bg-slate-200/70 p-1 text-sm font-semibold sm:self-auto" aria-label="Skop tetapan">
        <?php foreach (['peranan' => ['Ikut peranan', url_to('manager.tetapanmenu')], 'pegawai' => ['Ikut pegawai', url_to('manager.tetapanmenu.pegawai')]] as $k => [$label, $url]): ?>
            <a href="<?= $url ?>" <?= $skop === $k ? 'aria-current="page"' : '' ?>
               class="rounded-lg px-4 py-2 transition <?= $skop === $k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>"><?= $label ?></a>
        <?php endforeach ?>
    </nav>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)] lg:items-start">
    <!-- ============ Pilih sasaran ============ -->
    <aside class="dash-masuk <?= $kad ?> lg:sticky lg:top-24" style="--d:80ms">
        <?php if ($skop === 'peranan'): ?>
            <header class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Peranan</h2>
                <p class="text-xs text-slate-500">Pilih peranan untuk mengubah aksesnya.</p>
            </header>
            <ul class="space-y-1 p-2" role="list">
                <?php foreach ($peranan as $r): $aktif = $r['id'] === $dipilih['id']; ?>
                    <li>
                        <a href="<?= url_to('manager.tetapanmenu.peranan', $r['id']) ?>" <?= $aktif ? 'aria-current="true"' : '' ?>
                           class="flex items-center gap-3 rounded-2xl px-3 py-2.5 transition <?= $aktif ? 'bg-slate-950 text-white' : 'hover:bg-slate-50' ?>">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl text-xs font-bold <?= $aktif ? 'bg-sky-500 text-white' : 'bg-slate-100 text-slate-600' ?>"><?= $inisial($r['nama']) ?></span>
                            <span class="min-w-0 flex-1 leading-tight">
                                <span class="block truncate text-sm font-semibold <?= $aktif ? 'text-white' : 'text-slate-800' ?>"><?= esc($r['nama']) ?></span>
                                <span class="block truncate text-xs <?= $aktif ? 'text-slate-400' : 'text-slate-500' ?>"><?= number_format($r['pegawai']) ?> pegawai aktif</span>
                            </span>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums <?= $aktif ? 'bg-white/10 text-sky-300' : 'bg-slate-100 text-slate-600' ?>" title="Bilangan menu"><?= $r['menu'] ?>/<?= $jumlahMenu ?></span>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php else: ?>
            <header class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Cari pegawai</h2>
                <p class="text-xs text-slate-500">Nama, ID Pekerja atau e-mel.</p>
            </header>
            <div class="p-4">
                <form method="get" action="<?= url_to('manager.tetapanmenu.pegawai') ?>" role="search">
                    <label class="relative block">
                        <span class="sr-only">Cari pegawai</span>
                        <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <input type="search" name="q" value="<?= esc($q, 'attr') ?>" minlength="2" maxlength="100" placeholder="cth. K00033" autocomplete="off" data-tanpa-huruf-besar
                               class="medan pl-10!">
                    </label>
                </form>
                <p class="mt-4 mb-2 px-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                    <?= mb_strlen($q) >= 2 ? 'Hasil carian' : 'Pegawai dengan tetapan khas' ?>
                </p>
                <?php if ($hasil === []): ?>
                    <p class="rounded-2xl bg-slate-50 px-4 py-6 text-center text-xs text-slate-500">
                        <?= mb_strlen($q) >= 2 ? 'Tiada pegawai sepadan dengan carian.' : 'Belum ada pegawai dengan tetapan khas. Cari pegawai untuk bermula.' ?>
                    </p>
                <?php else: ?>
                    <ul class="max-h-[26rem] space-y-1 overflow-y-auto" role="list">
                        <?php foreach ($hasil as $u): $aktif = ! empty($sasaran) && (int) $sasaran['id'] === (int) $u['id']; ?>
                            <li>
                                <a href="<?= url_to('manager.tetapanmenu.pegawai.pilih', (int) $u['id']) . ($q !== '' ? '?q=' . rawurlencode($q) : '') ?>" <?= $aktif ? 'aria-current="true"' : '' ?>
                                   class="flex items-center gap-3 rounded-2xl px-3 py-2.5 transition <?= $aktif ? 'bg-slate-950' : 'hover:bg-slate-50' ?>">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-bold <?= $aktif ? 'bg-sky-500 text-white' : 'bg-slate-100 text-slate-600' ?>"><?= esc($inisial((string) $u['first_name'])) ?></span>
                                    <span class="min-w-0 flex-1 leading-tight">
                                        <span class="block truncate text-sm font-semibold <?= $aktif ? 'text-white' : 'text-slate-800' ?>"><?= esc($u['first_name']) ?></span>
                                        <span class="block truncate text-xs <?= $aktif ? 'text-slate-400' : 'text-slate-500' ?>"><?= esc($u['username'] ?: '—') ?> · <?= esc($u['nama_peranan'] ?? '—') ?></span>
                                    </span>
                                    <?php if ((int) $u['ada_khas']): ?><span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Khas</span><?php endif ?>
                                    <?php if ((int) $u['status'] !== 1): ?><span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">Tidak aktif</span><?php endif ?>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
            </div>
        <?php endif ?>
    </aside>

    <!-- ============ Akses menu ============ -->
    <?php if (! $adaSasaran): ?>
        <section class="dash-masuk <?= $kad ?> grid place-items-center px-6 py-20 text-center" style="--d:140ms">
            <div>
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                </span>
                <h2 class="mt-4 text-base font-semibold text-slate-900">Pilih pegawai</h2>
                <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">Tetapan khas menggantikan akses peranan bagi pegawai tersebut sahaja. Gunakan untuk pengecualian, bukan sebagai ganti tetapan peranan.</p>
            </div>
        </section>
    <?php else: ?>
        <form action="<?= url_to('manager.tetapanmenu.simpan') ?>" method="post" novalidate data-pantau-ubah data-akses-menu
              data-simpan="Simpan tetapan menu?"
              data-sahkan-teks="<?= $skop === 'peranan' ? 'Perubahan akan berkuat kuasa kepada semua pegawai ' . esc($dipilih['nama'], 'attr') . ' (kecuali yang mempunyai tetapan khas).' : 'Perubahan akan berkuat kuasa kepada ' . esc($sasaran['first_name'], 'attr') . ' pada halaman seterusnya.' ?>"
              class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:140ms">
            <?= csrf_field() ?>
            <input type="hidden" name="skop" value="<?= $skop ?>">
            <input type="hidden" name="sasaran" value="<?= $skop === 'peranan' ? $dipilih['id'] : (int) $sasaran['id'] ?>">
            <?php if ($skop === 'pegawai'): ?><input type="hidden" name="q" value="<?= esc($q, 'attr') ?>"><?php endif ?>

            <header class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500"><?= $skop === 'peranan' ? 'Akses menu peranan' : 'Akses menu pegawai' ?></p>
                    <h2 class="truncate text-lg font-bold text-slate-900">
                        <?= esc($skop === 'peranan' ? $dipilih['nama'] : $sasaran['first_name']) ?>
                    </h2>
                    <?php if ($skop === 'pegawai'): ?>
                        <p class="truncate text-xs text-slate-500"><?= esc($sasaran['username'] ?: '—') ?> · <?= esc($sasaran['nama_peranan'] ?? '—') ?></p>
                    <?php endif ?>
                </div>
                <div class="flex items-center gap-2">
                    <span class="mr-1 text-sm text-slate-500"><strong class="font-semibold text-slate-900 tabular-nums" data-bilangan-menu><?= count(array_unique(array_merge($akses, $dikunci))) ?></strong> / <?= $jumlahMenu ?> menu</span>
                    <button type="button" data-pilih-semua="1" class="btn-lembut px-3! py-1.5! text-xs!">Pilih semua</button>
                    <button type="button" data-pilih-semua="0" class="btn-lembut px-3! py-1.5! text-xs!">Kosongkan</button>
                </div>
            </header>

            <?php if ($skop === 'pegawai'): ?>
                <label class="flex cursor-pointer items-start gap-4 border-b border-slate-100 bg-amber-50/60 px-5 py-4">
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-slate-900">Gunakan tetapan khas</span>
                        <span class="mt-0.5 block text-xs text-slate-600">
                            Jika dimatikan, pegawai ini mengikut akses peranan <strong class="font-semibold"><?= esc($sasaran['nama_peranan'] ?? '') ?></strong> (dipaparkan di bawah).
                        </span>
                    </span>
                    <input type="hidden" name="khas" value="0">
                    <input type="checkbox" name="khas" value="1" class="peer sr-only" data-suis-khas <?= $khas ? 'checked' : '' ?>
                           data-akses-peranan="<?= esc(json_encode($aksesPeranan), 'attr') ?>">
                    <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-amber-500 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-amber-600 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow-sm after:transition peer-checked:after:translate-x-5" aria-hidden="true"></span>
                </label>
            <?php endif ?>

            <div class="divide-y divide-slate-100 <?= $terkunci ? 'opacity-60' : '' ?>" data-senarai-menu>
                <?php foreach ($katalog as $tajuk => $senarai): ?>
                    <section aria-label="<?= esc($tajuk, 'attr') ?>">
                        <h3 class="bg-slate-50/80 px-5 py-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase"><?= esc($tajuk) ?></h3>
                        <div class="divide-y divide-slate-100">
                            <?php foreach ($senarai as $i): ?>
                                <?php if (! isset($i['item'])): ?>
                                    <?= $suis($i, false) ?>
                                <?php else: ?>
                                    <div data-kumpulan-akses>
                                        <label class="flex cursor-pointer items-center gap-4 px-5 py-3.5 transition hover:bg-slate-50">
                                            <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-500">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $i['ikon'] ?>"/></svg>
                                            </span>
                                            <span class="flex-1 text-sm font-semibold text-slate-900"><?= esc($i['kumpulan']) ?></span>
                                            <span class="text-xs text-slate-500 tabular-nums" data-kiraan-kumpulan></span>
                                            <input type="checkbox" class="size-4 cursor-pointer rounded border-slate-300 accent-sky-600" data-induk aria-label="Pilih semua menu <?= esc($i['kumpulan'], 'attr') ?>">
                                        </label>
                                        <div class="divide-y divide-slate-100 bg-slate-50/40">
                                            <?php foreach ($i['item'] as $s): ?><?= $suis($s, true) ?><?php endforeach ?>
                                        </div>
                                    </div>
                                <?php endif ?>
                            <?php endforeach ?>
                        </div>
                    </section>
                <?php endforeach ?>
            </div>

            <footer class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">Menu bertanda <span class="font-semibold text-sky-700">Sentiasa</span> tidak boleh dibuang.</p>
                <button type="submit" class="btn-gelap">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                    Simpan Tetapan
                </button>
            </footer>
        </form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
