<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\OneOffModel;

/**
 * Senarai Permohonan One-Off (menu 10) atau Kelulusan One-Off (menu 24).
 *
 * @var bool              $kelulusan    true = menu Kelulusan
 * @var bool              $bolehTambah
 * @var array<string,int> $statistik
 * @var list<array>       $senarai
 * @var int    $jumlah, $halaman, $jumlahMuka, $perHalaman, $bahagian
 * @var string $carian, $status
 * @var array<int,string> $pilihanBahagian
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static function (array $r) use ($bulan): string {
    $ts = strtotime((string) ($r['Tarikh'] ?: $r['Created']));

    return $ts !== false && $ts > 0 ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
};
$laluan = $kelulusan ? 'manager.oneoff.kelulusan' : 'manager.oneoff';
$url    = static function (array $ubah) use ($laluan, $carian, $status, $bahagian, $kelulusan): string {
    $q = array_merge(['q' => $carian, 'status' => $status, 'bahagian' => $bahagian ?: ''], $ubah);
    // Kelulusan: status kosong ("semua") mesti dihantar, jika tidak lalai "Menunggu" digunakan
    $q = array_filter($q, static fn ($v, $k) => ($v !== '' || ($k === 'status' && $kelulusan)) && $v !== 1, ARRAY_FILTER_USE_BOTH);

    return url_to($laluan) . ($q !== [] ? '?' . http_build_query($q) : '');
};
$dari     = $jumlah === 0 ? 0 : ($halaman - 1) * $perHalaman + 1;
$hingga   = min($jumlah, $halaman * $perHalaman);
$lalai    = $kelulusan ? OneOffModel::MENUNGGU : '';
$bertapis = $carian !== '' || $status !== $lalai || $bahagian > 0;
$warna    = [OneOffModel::MENUNGGU => 'bg-amber-50 text-amber-800', OneOffModel::LULUS => 'bg-emerald-50 text-emerald-700', OneOffModel::TOLAK => 'bg-rose-50 text-rose-700'];
$lencana  = static function (string $s) use ($warna): string {
    $s = trim($s);

    return '<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap ' . ($warna[$s] ?? 'bg-slate-100 text-slate-600') . '">'
        . esc($s === OneOffModel::MENUNGGU ? 'Menunggu' : ($s ?: '—')) . '</span>';
};
?>
<div class="dash-masuk flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"><?= $kelulusan ? 'Kelulusan One-Off' : 'Permohonan One-Off' ?></h1>
        <p class="mt-1 text-sm text-slate-500"><?= $kelulusan
            ? 'Semak dan luluskan atau tolak permohonan pendaftaran One-Off.'
            : 'Pendaftaran sekali (One-Off) bagi syarikat atau individu untuk bayaran tanpa pendaftaran pembekal penuh.' ?></p>
    </div>
    <?php if (! $kelulusan && $bolehTambah): ?>
        <a href="<?= url_to('manager.oneoff.baru') ?>" class="btn-gelap self-start sm:self-auto">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Permohonan
        </a>
    <?php endif ?>
</div>

<!-- ============ Statistik ============ -->
<dl class="dash-masuk mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4" style="--d:60ms">
    <?php foreach ([
        ['Jumlah permohonan', $statistik['jumlah'], 'text-slate-900', ''],
        ['Menunggu kelulusan', $statistik[OneOffModel::MENUNGGU], 'text-amber-600', OneOffModel::MENUNGGU],
        ['Lulus', $statistik[OneOffModel::LULUS], 'text-emerald-600', OneOffModel::LULUS],
        ['Tolak', $statistik[OneOffModel::TOLAK], 'text-rose-600', OneOffModel::TOLAK],
    ] as [$label, $nilai, $warnaNilai, $s]): ?>
        <div class="<?= $kad ?> relative p-5 transition hover:ring-slate-300 <?= $status === $s ? 'ring-2 ring-sky-500! hover:ring-sky-500' : '' ?>">
            <dt class="text-xs font-medium text-slate-500">
                <a href="<?= esc($url(['status' => $s, 'halaman' => 1]), 'attr') ?>" class="after:absolute after:inset-0 after:rounded-3xl" <?= $status === $s ? 'aria-current="true"' : '' ?>><?= esc($label) ?></a>
            </dt>
            <dd class="mt-2 text-2xl font-bold tracking-tight tabular-nums <?= $warnaNilai ?>"><?= number_format($nilai) ?></dd>
        </div>
    <?php endforeach ?>
</dl>

<!-- ============ Senarai ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-senarai">
    <h2 id="tajuk-senarai" class="sr-only">Senarai permohonan One-Off</h2>
    <form method="get" action="<?= url_to($laluan) ?>" role="search" class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:p-5 md:flex-row">
        <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="Cari nama, no. pendaftaran atau no. akaun" aria-label="Cari permohonan" autocomplete="off" data-tanpa-huruf-besar class="medan ring-slate-200 md:flex-1">
        <select name="bahagian" class="medan ring-slate-200 md:w-56" aria-label="Tapis bahagian">
            <option value="">Semua bahagian</option>
            <?php foreach ($pilihanBahagian as $k => $label): ?><option value="<?= (int) $k ?>" <?= $bahagian === (int) $k ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
        </select>
        <select name="status" class="medan ring-slate-200 md:w-52" aria-label="Tapis status">
            <option value="">Semua status</option>
            <?php foreach (OneOffModel::STATUS as $k => $label): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= esc($label) ?> (<?= number_format($statistik[$k]) ?>)</option><?php endforeach ?>
        </select>
        <button type="submit" class="btn-gelap">Cari</button>
    </form>

    <?php if ($senarai === []): ?>
        <div class="px-6 py-16 text-center">
            <?php if ($kelulusan && ! $bertapis): ?>
                <p class="text-sm font-semibold text-slate-900">Tiada permohonan menunggu kelulusan</p>
                <p class="mt-1 text-xs text-slate-500">Semua permohonan One-Off telah diputuskan.</p>
                <a href="<?= esc($url(['status' => '']), 'attr') ?>" class="btn-lembut mt-4">Lihat semua permohonan</a>
            <?php else: ?>
                <p class="text-sm font-semibold text-slate-900"><?= $bertapis ? 'Tiada permohonan ditemui' : 'Belum ada permohonan' ?></p>
                <p class="mt-1 text-xs text-slate-500"><?= $bertapis ? 'Cuba perkataan carian lain atau buang tapisan.' : 'Tambah permohonan One-Off pertama.' ?></p>
                <?php if ($bertapis): ?><a href="<?= url_to($laluan) ?>" class="btn-lembut mt-4">Kosongkan carian</a><?php endif ?>
            <?php endif ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="hidden w-14 py-3 pr-2 pl-5 text-right sm:table-cell">No.</th>
                        <th scope="col" class="px-4 py-3">Syarikat / Individu</th>
                        <th scope="col" class="hidden px-4 py-3 lg:table-cell">Bahagian</th>
                        <th scope="col" class="hidden px-4 py-3 md:table-cell">Tarikh</th>
                        <th scope="col" class="hidden px-4 py-3 sm:table-cell">Status</th>
                        <th scope="col" class="w-px py-3 pr-5 pl-2 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($senarai as $i => $r):
                        $lihat    = url_to('manager.oneoff.lihat', (int) $r['pooid']) . ($kelulusan ? '?dari=kelulusan' : '');
                        $menunggu = trim((string) $r['Status']) === OneOffModel::MENUNGGU;
                        $semak    = $kelulusan && $menunggu;
                    ?>
                        <tr class="group transition hover:bg-slate-50/70">
                            <td class="hidden py-3.5 pr-2 pl-5 text-right text-xs font-medium text-slate-400 tabular-nums sm:table-cell"><?= number_format($dari + $i) ?></td>
                            <td class="w-2/5 max-w-0 min-w-44 px-4 py-3.5">
                                <a href="<?= esc($lihat, 'attr') ?>" class="block truncate font-semibold text-slate-900 group-hover:text-sky-700"><?= esc((string) $r['SyarikatIndividu']) ?></a>
                                <p class="truncate font-mono text-xs text-slate-500"><?= esc((string) $r['NoPendaftaran'] ?: '—') ?></p>
                                <p class="truncate text-xs text-slate-400 md:hidden"><?= esc($tarikh($r)) ?></p>
                                <div class="mt-1.5 sm:hidden"><?= $lencana((string) $r['Status']) ?></div>
                            </td>
                            <td class="hidden px-4 py-3.5 text-slate-600 lg:table-cell"><?= esc((string) ($r['nama_bahagian'] ?? '') ?: '—') ?></td>
                            <td class="hidden px-4 py-3.5 whitespace-nowrap text-slate-600 md:table-cell">
                                <?= esc($tarikh($r)) ?>
                                <?php if (! empty($r['nama_pemasuk']) || ! empty($r['DimasukkanOleh'])): ?>
                                    <p class="max-w-48 truncate text-xs text-slate-400">oleh <?= esc((string) ($r['nama_pemasuk'] ?: $r['DimasukkanOleh'])) ?></p>
                                <?php endif ?>
                            </td>
                            <td class="hidden px-4 py-3.5 sm:table-cell"><?= $lencana((string) $r['Status']) ?></td>
                            <td class="w-px py-3.5 pr-5 pl-2 text-right whitespace-nowrap">
                                <a href="<?= esc($lihat, 'attr') ?>" class="<?= $semak ? 'btn-gelap' : 'btn-lembut' ?> px-3! py-1.5! text-xs!" aria-label="<?= esc(($semak ? 'Semak ' : 'Lihat ') . $r['SyarikatIndividu'], 'attr') ?>"><?= $semak ? 'Semak' : 'Lihat' ?></a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <!-- Halaman -->
        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row">
            <p class="text-xs text-slate-500">Memaparkan <strong class="font-semibold text-slate-700"><?= number_format($dari) ?>–<?= number_format($hingga) ?></strong> daripada <strong class="font-semibold text-slate-700"><?= number_format($jumlah) ?></strong> permohonan</p>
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
