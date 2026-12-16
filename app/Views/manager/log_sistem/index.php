<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\LogSistemModel;
use App\Models\UserModel;

/**
 * @var array        $statistik
 * @var list<string> $senaraiModul
 * @var list<array>  $log
 * @var array{q:string, modul:string, jenis:string, dari:string, hingga:string} $tapis
 * @var int          $jumlah, $halaman, $jumlahMuka, $perHalaman
 */
$kad   = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$url   = static function (array $ubah) use ($tapis): string {
    $q = array_filter(array_merge($tapis, ['jenis' => $tapis['jenis'] === 'semua' ? '' : $tapis['jenis']], $ubah), static fn ($v) => $v !== '' && $v !== null && $v !== 1);

    return url_to('manager.logsistem') . ($q !== [] ? '?' . http_build_query($q) : '');
};
$dari    = $jumlah === 0 ? 0 : ($halaman - 1) * $perHalaman + 1;
$hingga  = min($jumlah, $halaman * $perHalaman);
$bertapis = $tapis['q'] !== '' || $tapis['modul'] !== '' || $tapis['jenis'] !== 'semua' || $tapis['dari'] !== '' || $tapis['hingga'] !== '';

// Warna lencana modul (modul lain: kelabu)
$warnaModul = [
    'Log Masuk'  => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
    'Log Keluar' => 'bg-slate-100 text-slate-600 ring-slate-500/15',
    'Permohonan' => 'bg-sky-50 text-sky-700 ring-sky-600/15',
    'Carian'     => 'bg-violet-50 text-violet-700 ring-violet-600/15',
    'Pegawai'    => 'bg-amber-50 text-amber-700 ring-amber-600/15',
    'Pengguna'   => 'bg-rose-50 text-rose-700 ring-rose-600/15',
];
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Log Sistem</h1>
    <p class="mt-1 text-sm text-slate-500">Jejak audit aktiviti pemohon dan pegawai. Rekod log tidak boleh diubah atau dipadam.</p>
</div>

<!-- ============ Statistik ============ -->
<dl class="dash-masuk mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4" style="--d:60ms">
    <?php foreach ([
        ['Jumlah rekod', $statistik['jumlah'], 'Semua log tersimpan', 'text-slate-900'],
        ['Hari ini', $statistik['hari_ini'], 'Sejak 12:00 tengah malam', 'text-sky-600'],
        ['7 hari lepas', $statistik['tujuh_hari'], 'Termasuk hari ini', 'text-emerald-600'],
        ['Pengguna aktif hari ini', $statistik['pengguna_hari_ini'], 'Akaun berbeza', 'text-amber-600'],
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
    <h2 id="tajuk-senarai" class="sr-only">Senarai log</h2>
    <form method="get" action="<?= url_to('manager.logsistem') ?>" role="search" class="grid gap-3 border-b border-slate-100 p-4 sm:p-5 md:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
        <?php if ($tapis['jenis'] !== 'semua'): ?><input type="hidden" name="jenis" value="<?= esc($tapis['jenis'], 'attr') ?>"><?php endif ?>
        <label class="relative md:col-span-2 xl:col-span-1">
            <span class="sr-only">Cari log</span>
            <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" value="<?= esc($tapis['q'], 'attr') ?>" maxlength="100" placeholder="Cari aktiviti, nama, e-mel atau ID pengguna" autocomplete="off" data-tanpa-huruf-besar class="medan pl-10!">
        </label>
        <label>
            <span class="sr-only">Modul</span>
            <select name="modul" class="medan" aria-label="Tapis modul">
                <option value="">Semua modul</option>
                <?php foreach ($senaraiModul as $m): ?>
                    <option value="<?= esc($m, 'attr') ?>" <?= $tapis['modul'] === $m ? 'selected' : '' ?>><?= esc($m) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>
            <span class="sr-only">Dari tarikh</span>
            <input type="date" name="dari" value="<?= esc($tapis['dari'], 'attr') ?>" max="<?= date('Y-m-d') ?>" class="medan" aria-label="Dari tarikh" title="Dari tarikh">
        </label>
        <label>
            <span class="sr-only">Hingga tarikh</span>
            <input type="date" name="hingga" value="<?= esc($tapis['hingga'], 'attr') ?>" max="<?= date('Y-m-d') ?>" class="medan" aria-label="Hingga tarikh" title="Hingga tarikh">
        </label>
        <div class="flex gap-2">
            <button type="submit" class="btn-gelap flex-1 xl:flex-none">Tapis</button>
            <?php if ($bertapis): ?><a href="<?= url_to('manager.logsistem') ?>" class="btn-lembut">Kosongkan</a><?php endif ?>
        </div>
    </form>
    <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
        <nav class="inline-flex self-start rounded-xl bg-slate-100 p-1 text-sm font-semibold" aria-label="Tapis jenis pengguna">
            <?php foreach (['semua' => 'Semua', 'pegawai' => 'Pegawai', 'pemohon' => 'Pemohon'] as $k => $label): ?>
                <a href="<?= esc($url(['jenis' => $k === 'semua' ? '' : $k, 'halaman' => null]), 'attr') ?>" <?= $tapis['jenis'] === $k ? 'aria-current="true"' : '' ?>
                   class="rounded-lg px-3.5 py-1.5 transition <?= $tapis['jenis'] === $k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>"><?= $label ?></a>
            <?php endforeach ?>
        </nav>
        <p class="text-xs text-slate-500"><strong class="font-semibold text-slate-700 tabular-nums"><?= number_format($jumlah) ?></strong> rekod<?= $bertapis ? ' sepadan' : '' ?></p>
    </div>

    <?php if ($log === []): ?>
        <div class="px-6 py-16 text-center">
            <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6v4H9zM7 5H5v16h14V5h-2M9 12h6M9 16h4"/></svg>
            </span>
            <p class="mt-3 text-sm font-semibold text-slate-900">Tiada rekod log ditemui</p>
            <p class="mt-1 text-xs text-slate-500"><?= $bertapis ? 'Cuba ubah carian atau julat tarikh.' : 'Belum ada aktiviti direkodkan.' ?></p>
            <?php if ($bertapis): ?><a href="<?= url_to('manager.logsistem') ?>" class="btn-lembut mt-4">Kosongkan tapisan</a><?php endif ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-14 py-3 pr-2 pl-5 text-right">No.</th>
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">Masa</th>
                        <th scope="col" class="px-4 py-3">Pengguna</th>
                        <th scope="col" class="hidden px-4 py-3 md:table-cell">Modul</th>
                        <th scope="col" class="px-4 py-3">Aktiviti</th>
                        <th scope="col" class="w-px py-3 pr-5 pl-2 text-right"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($log as $n => $r):
                        $ts      = strtotime((string) $r['created_at']);
                        $lihat   = url_to('manager.logsistem.lihat', (int) $r['lid']);
                        $pemohon = (int) $r['role'] === UserModel::ROLE_PEMOHON;
                        $ringkas = LogSistemModel::ringkasan($r['activity_detail']);
                        $lencana = $warnaModul[$r['module']] ?? 'bg-slate-50 text-slate-600 ring-slate-500/15';
                    ?>
                        <tr class="group transition hover:bg-slate-50/70">
                            <td class="py-3.5 pr-2 pl-5 text-right align-top text-xs font-medium text-slate-400 tabular-nums"><?= number_format($dari + $n) ?></td>
                            <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                <span class="block font-medium text-slate-800 tabular-nums"><?= $ts ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—' ?></span>
                                <span class="block text-xs text-slate-500 tabular-nums"><?= $ts ? date('g:i:s a', $ts) : '' ?></span>
                            </td>
                            <td class="max-w-0 min-w-44 px-4 py-3.5 align-top">
                                <?php if ($r['user_id'] !== null): ?>
                                    <span class="block truncate font-semibold text-slate-900"><?= esc($r['first_name'] ?: '—') ?></span>
                                    <span class="mt-0.5 flex min-w-0 items-center gap-1.5 text-xs">
                                        <span class="shrink-0 rounded px-1.5 py-px text-[10px] font-semibold <?= $pemohon ? 'bg-sky-50 text-sky-700' : 'bg-slate-900 text-white' ?>"><?= $pemohon ? 'Pemohon' : esc($r['nama_peranan'] ?: 'Pegawai') ?></span>
                                        <span class="truncate text-slate-500"><?= esc($r['email_address'] ?: '') ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="block font-medium text-slate-500">Akaun tidak ditemui</span>
                                    <span class="block text-xs text-slate-400 tabular-nums">ID <?= esc($r['fk_pegawai']) ?></span>
                                <?php endif ?>
                            </td>
                            <td class="hidden px-4 py-3.5 align-top whitespace-nowrap md:table-cell">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $lencana ?>"><?= esc($r['module'] ?: '—') ?></span>
                            </td>
                            <td class="w-1/2 max-w-0 min-w-56 px-4 py-3.5 align-top">
                                <a href="<?= $lihat ?>" class="block truncate font-medium text-slate-800 group-hover:text-sky-700"><?= esc(trim((string) $r['activity']) ?: '—') ?></a>
                                <span class="block truncate text-xs text-slate-500 md:hidden"><?= esc($r['module']) ?></span>
                                <?php if ($ringkas !== ''): ?><span class="mt-0.5 block truncate font-mono text-[11px] text-slate-400"><?= esc($ringkas) ?></span><?php endif ?>
                            </td>
                            <td class="w-px py-3.5 pr-5 pl-2 text-right align-top">
                                <a href="<?= $lihat ?>" class="group/ikon relative inline-grid size-8 place-items-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700 focus-visible:outline-2 focus-visible:outline-sky-600" aria-label="Lihat butiran log #<?= (int) $r['lid'] ?>">
                                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Zm10 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/></svg>
                                    <span role="tooltip" class="pointer-events-none absolute right-0 bottom-full z-10 mb-1.5 rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium whitespace-nowrap text-white opacity-0 shadow-lg transition group-hover/ikon:opacity-100 group-focus-visible/ikon:opacity-100">Lihat butiran</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <!-- Halaman -->
        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row">
            <p class="text-xs text-slate-500">Memaparkan <strong class="font-semibold text-slate-700"><?= number_format($dari) ?>–<?= number_format($hingga) ?></strong> daripada <strong class="font-semibold text-slate-700"><?= number_format($jumlah) ?></strong> rekod</p>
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
<?= $this->endSection() ?>
