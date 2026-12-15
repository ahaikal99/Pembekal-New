<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
/**
 * @var array      $statistik
 * @var list<array> $pengguna
 * @var int        $jumlah, $halaman, $jumlahMuka, $perHalaman
 * @var string     $carian, $status
 */
$kad     = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan   = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh  = static fn ($ts): string => (int) $ts > 946684800 ? date('j', (int) $ts) . ' ' . $bulan[(int) date('n', (int) $ts)] . ' ' . date('Y', (int) $ts) : '—';
$inisial = static function (string $nama): string {
    $kata = array_slice(preg_split('/\s+/u', trim($nama)) ?: [], 0, 2);

    return mb_strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), $kata))) ?: '?';
};
$url = static function (array $ubah) use ($carian, $status): string {
    $q = array_filter(array_merge(['q' => $carian, 'status' => $status === 'semua' ? '' : $status], $ubah), static fn ($v) => $v !== '' && $v !== null && $v !== 1);

    return url_to('manager.pengguna') . ($q !== [] ? '?' . http_build_query($q) : '');
};
$dari  = $jumlah === 0 ? 0 : ($halaman - 1) * $perHalaman + 1;

/** Butang ikon dengan tooltip. $pautan null = butang hantar borang. */
$ikonTindakan = static function (?string $pautan, string $label, string $d, string $warna, ?string $nama): string {
    $attr = 'class="group/ikon relative inline-grid size-8 cursor-pointer place-items-center rounded-lg transition focus-visible:outline-2 focus-visible:outline-sky-600 ' . $warna . '" '
        . 'aria-label="' . esc($label . ' ' . ($nama ?? ''), 'attr') . '"';
    $isi = '<svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>'
        . '<span role="tooltip" class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1.5 -translate-x-1/2 rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium whitespace-nowrap text-white opacity-0 shadow-lg transition group-hover/ikon:opacity-100 group-focus-visible/ikon:opacity-100">' . esc($label) . '</span>';

    return $pautan !== null
        ? '<a href="' . esc($pautan, 'attr') . '" ' . $attr . '>' . $isi . '</a>'
        : '<button type="submit" ' . $attr . '>' . $isi . '</button>';
};
$hingga = min($jumlah, $halaman * $perHalaman);
?>
<?php if (session('buka_dialog')): ?><div hidden data-buka-dialog-auto="<?= esc(session('buka_dialog'), 'attr') ?>"></div><?php endif ?>

<div class="dash-masuk flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Pengguna</h1>
        <p class="mt-1 text-sm text-slate-500">Akaun pemohon yang berdaftar di portal pemohon.</p>
    </div>
    <button type="button" data-buka-dialog="dialog-tambah" class="btn-gelap self-start sm:self-auto">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Tambah Pengguna
    </button>
</div>

<!-- ============ Statistik ============ -->
<dl class="dash-masuk mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4" style="--d:60ms">
    <?php foreach ([
        ['Jumlah pengguna', $statistik['jumlah'], 'Semua akaun pemohon', 'text-slate-900'],
        ['Akaun aktif', $statistik['aktif'], number_format($statistik['tidak_aktif']) . ' tidak aktif', 'text-emerald-600'],
        ['Ada syarikat', $statistik['ada_syarikat'], 'Pernah mendaftar syarikat', 'text-sky-600'],
        ['Baharu bulan ini', $statistik['baharu_bulan_ini'], 'Sejak 1 hb', 'text-amber-600'],
    ] as [$label, $nilai, $nota, $warna]): ?>
        <div class="<?= $kad ?> p-5">
            <dt class="text-xs font-medium text-slate-500"><?= esc($label) ?></dt>
            <dd class="mt-2 text-2xl font-bold tracking-tight tabular-nums <?= $warna ?>"><?= number_format($nilai) ?></dd>
            <dd class="mt-0.5 text-xs text-slate-400"><?= esc($nota) ?></dd>
        </div>
    <?php endforeach ?>
</dl>

<!-- ============ Senarai ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-senarai">
    <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
        <h2 id="tajuk-senarai" class="sr-only">Senarai pengguna</h2>
        <form method="get" action="<?= url_to('manager.pengguna') ?>" role="search" class="flex w-full gap-2 lg:max-w-md">
            <?php if ($status !== 'semua'): ?><input type="hidden" name="status" value="<?= esc($status, 'attr') ?>"><?php endif ?>
            <label class="relative flex-1">
                <span class="sr-only">Cari pengguna</span>
                <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="Cari nama, e-mel atau no. telefon" autocomplete="off" data-tanpa-huruf-besar class="medan pl-10!">
            </label>
            <button type="submit" class="btn-gelap">Cari</button>
        </form>
        <nav class="inline-flex self-start rounded-xl bg-slate-100 p-1 text-sm font-semibold lg:self-auto" aria-label="Tapis status akaun">
            <?php foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'tidak-aktif' => 'Tidak aktif'] as $k => $label): ?>
                <a href="<?= esc($url(['status' => $k === 'semua' ? '' : $k, 'halaman' => null]), 'attr') ?>" <?= $status === $k ? 'aria-current="true"' : '' ?>
                   class="rounded-lg px-3.5 py-1.5 transition <?= $status === $k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>"><?= $label ?></a>
            <?php endforeach ?>
        </nav>
    </div>

    <?php if ($pengguna === []): ?>
        <div class="px-6 py-16 text-center">
            <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </span>
            <p class="mt-3 text-sm font-semibold text-slate-900">Tiada pengguna ditemui</p>
            <p class="mt-1 text-xs text-slate-500"><?= $carian !== '' ? 'Cuba perkataan carian lain atau buang tapisan.' : 'Belum ada akaun dalam kategori ini.' ?></p>
            <?php if ($carian !== '' || $status !== 'semua'): ?>
                <a href="<?= url_to('manager.pengguna') ?>" class="btn-lembut mt-4">Kosongkan carian</a>
            <?php endif ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-14 py-3 pr-2 pl-5 text-right">No.</th>
                        <th scope="col" class="px-4 py-3">Pengguna</th>
                        <th scope="col" class="hidden px-4 py-3 whitespace-nowrap min-[1400px]:table-cell">No. telefon</th>
                        <th scope="col" class="px-4 py-3 text-center">Syarikat</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="hidden px-4 py-3 xl:table-cell">Didaftar</th>
                        <th scope="col" class="hidden px-4 py-3 whitespace-nowrap min-[1400px]:table-cell">Log masuk</th>
                        <th scope="col" class="w-px py-3 pr-5 pl-2 text-right whitespace-nowrap">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($pengguna as $n => $u): $aktif = (int) $u['status'] === 1; $lihat = url_to('manager.pengguna.lihat', (int) $u['id']); ?>
                        <tr class="group transition hover:bg-slate-50/70">
                            <td class="py-3.5 pr-2 pl-5 text-right text-xs font-medium text-slate-400 tabular-nums"><?= number_format($dari + $n) ?></td>
                            <td class="w-2/5 max-w-0 min-w-52 px-4 py-3.5">
                                <a href="<?= $lihat ?>" class="flex min-w-0 items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-bold text-slate-600"><?= esc($inisial((string) $u['first_name'])) ?></span>
                                    <span class="min-w-0 leading-tight">
                                        <span class="block truncate font-semibold text-slate-900 group-hover:text-sky-700"><?= esc($u['first_name'] ?: '—') ?></span>
                                        <span class="block truncate text-xs text-slate-500"><?= esc($u['email_address'] ?: '—') ?></span>
                                        <?php if ($u['phone']): ?><span class="block truncate text-xs text-slate-400 tabular-nums min-[1400px]:hidden"><?= esc($u['phone']) ?></span><?php endif ?>
                                    </span>
                                </a>
                            </td>
                            <td class="hidden px-4 py-3.5 whitespace-nowrap text-slate-600 tabular-nums min-[1400px]:table-cell"><?= esc($u['phone'] ?: '—') ?></td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-grid min-w-7 place-items-center rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums <?= (int) $u['bil_syarikat'] > 0 ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-400' ?>"><?= (int) $u['bil_syarikat'] ?></span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold <?= $aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>">
                                    <span class="size-1.5 rounded-full <?= $aktif ? 'bg-emerald-500' : 'bg-rose-500' ?>" aria-hidden="true"></span><?= $aktif ? 'Aktif' : 'Tidak aktif' ?>
                                </span>
                            </td>
                            <td class="hidden px-4 py-3.5 whitespace-nowrap text-slate-600 xl:table-cell"><?= $tarikh($u['registered_at']) ?></td>
                            <td class="hidden px-4 py-3.5 whitespace-nowrap text-slate-600 min-[1400px]:table-cell"><?= (int) $u['last_login'] > 946684800 ? $tarikh($u['last_login']) : '<span class="text-slate-400">Belum direkod</span>' ?></td>
                            <td class="w-px py-3.5 pr-5 pl-2 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-0.5">
                                    <?= $ikonTindakan($lihat, 'Lihat', 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Zm10 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z', 'text-slate-500 hover:bg-sky-50 hover:text-sky-700', $u['first_name']) ?>
                                    <?= $ikonTindakan($lihat . '?buka=kemaskini', 'Kemas kini', 'M12 20h9M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4Z', 'text-slate-500 hover:bg-amber-50 hover:text-amber-700', $u['first_name']) ?>
                                    <?php if ($aktif): ?>
                                        <?= $ikonTindakan($lihat . '?buka=nyahaktif', 'Nyahaktif', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM5.6 5.6l12.8 12.8', 'text-slate-500 hover:bg-rose-50 hover:text-rose-600', $u['first_name']) ?>
                                    <?php else: ?>
                                        <form method="post" action="<?= url_to('manager.pengguna.status', (int) $u['id']) ?>" class="inline-flex"
                                              data-simpan="Aktifkan semula akaun ini?" data-sahkan-teks="<?= esc($u['first_name'], 'attr') ?> akan boleh log masuk ke portal pemohon semula." data-sahkan-butang="Ya, aktifkan">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="tindakan" value="aktif">
                                            <?= $ikonTindakan(null, 'Aktifkan', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm-4-9 3 3 5-6', 'text-emerald-600 hover:bg-emerald-50 hover:text-emerald-700', $u['first_name']) ?>
                                        </form>
                                    <?php endif ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <!-- Halaman -->
        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row">
            <p class="text-xs text-slate-500">Memaparkan <strong class="font-semibold text-slate-700"><?= number_format($dari) ?>–<?= number_format($hingga) ?></strong> daripada <strong class="font-semibold text-slate-700"><?= number_format($jumlah) ?></strong> pengguna</p>
            <?php if ($jumlahMuka > 1): ?>
                <nav class="flex items-center gap-1" aria-label="Halaman">
                    <?php
                    $muka = array_unique(array_filter([1, $halaman - 1, $halaman, $halaman + 1, $jumlahMuka], static fn ($p) => $p >= 1 && $p <= $jumlahMuka));
                    sort($muka);
                    $butang = 'grid h-8 min-w-8 place-items-center rounded-lg px-2 text-xs font-semibold tabular-nums transition';
                    ?>
                    <?php if ($halaman > 1): ?>
                        <a href="<?= esc($url(['halaman' => $halaman - 1]), 'attr') ?>" class="<?= $butang ?> text-slate-500 hover:bg-slate-100" aria-label="Halaman sebelum">‹</a>
                    <?php endif ?>
                    <?php $lepas = 0; foreach ($muka as $p): ?>
                        <?php if ($p - $lepas > 1): ?><span class="px-1 text-xs text-slate-400">…</span><?php endif ?>
                        <a href="<?= esc($url(['halaman' => $p]), 'attr') ?>" <?= $p === $halaman ? 'aria-current="page"' : '' ?>
                           class="<?= $butang ?> <?= $p === $halaman ? 'bg-slate-950 text-white' : 'text-slate-600 hover:bg-slate-100' ?>"><?= number_format($p) ?></a>
                    <?php $lepas = $p; endforeach ?>
                    <?php if ($halaman < $jumlahMuka): ?>
                        <a href="<?= esc($url(['halaman' => $halaman + 1]), 'attr') ?>" class="<?= $butang ?> text-slate-500 hover:bg-slate-100" aria-label="Halaman seterusnya">›</a>
                    <?php endif ?>
                </nav>
            <?php endif ?>
        </div>
    <?php endif ?>
</section>

<!-- ============ Dialog: tambah pengguna ============ -->
<?= dialog_buka('dialog-tambah', 'Tambah pengguna', 'Tambah pengguna', url_to('manager.pengguna.tambah'), 'Akaun pemohon baharu akan terus aktif. E-mel digunakan untuk log masuk.') ?>
    <div class="sm:col-span-2"><?= medan('text', 'nama', 'Nama penuh', '', ['wajib' => true, 'attrs' => ['maxlength' => 150, 'autocomplete' => 'off']]) ?></div>
    <?= medan('email', 'emel', 'E-mel', '', ['wajib' => true, 'pemegang' => 'nama@syarikat.com.my', 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off']]) ?>
    <?= medan('tel', 'telefon', 'No. telefon', '', ['wajib' => true, 'pemegang' => '0123456789', 'attrs' => ['maxlength' => 15, 'inputmode' => 'tel']]) ?>
    <?= view('partials/input', ['name' => 'password', 'label' => 'Kata laluan', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => session('errors') ?? [],
        'attrs' => ['required' => 'required', 'minlength' => '8', 'maxlength' => '72', 'data-password-strength' => 'syarat-kl-tambah']], ['saveData' => false]) ?>
    <?= view('partials/input', ['name' => 'password_pengesahan', 'label' => 'Sahkan kata laluan', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => session('errors') ?? [],
        'attrs' => ['required' => 'required', 'maxlength' => '72']], ['saveData' => false]) ?>
    <ul id="syarat-kl-tambah" class="grid grid-cols-2 gap-x-4 gap-y-1.5 rounded-2xl bg-slate-50 p-4 text-xs text-slate-500 sm:col-span-2 sm:grid-cols-4">
        <?php foreach (['length' => '8–72 aksara', 'upper' => 'Huruf besar', 'lower' => 'Huruf kecil', 'digit' => 'Nombor'] as $rule => $teks): ?>
            <li data-rule="<?= $rule ?>" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span><?= esc($teks) ?></li>
        <?php endforeach ?>
    </ul>
<?= dialog_tutup('Tambah Pengguna') ?>
<?= $this->endSection() ?>
