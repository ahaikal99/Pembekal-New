<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\TiketModel;

/**
 * Senarai Tiket Bantuan (menu 19).
 *
 * @var array<string,int> $statistik
 * @var list<array>       $senarai
 * @var int    $jumlah, $halaman, $jumlahMuka, $perHalaman, $jabatan
 * @var string $carian, $keadaan
 * @var array<int,string> $pilihanJabatan
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$masa   = static function (int $ts) use ($bulan): string {
    if ($ts <= 0) {
        return '—';
    }
    $beza = time() - $ts;

    return match (true) {
        $beza < 60        => 'baru sahaja',
        $beza < 3600      => intdiv($beza, 60) . ' minit lalu',
        $beza < 86400     => intdiv($beza, 3600) . ' jam lalu',
        $beza < 86400 * 7 => intdiv($beza, 86400) . ' hari lalu',
        default           => date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts),
    };
};
$url = static function (array $ubah) use ($carian, $keadaan, $jabatan): string {
    $q = array_merge(['q' => $carian, 'keadaan' => $keadaan, 'jabatan' => $jabatan ?: ''], $ubah);
    // keadaan kosong ("semua") mesti dihantar, jika tidak lalai "menunggu pegawai" digunakan
    $q = array_filter($q, static fn ($v, $k) => ($v !== '' || $k === 'keadaan') && $v !== 1, ARRAY_FILTER_USE_BOTH);

    return url_to('manager.tiket') . '?' . http_build_query($q);
};
$dari     = $jumlah === 0 ? 0 : ($halaman - 1) * $perHalaman + 1;
$hingga   = min($jumlah, $halaman * $perHalaman);
$bertapis = $carian !== '' || $keadaan !== 'menunggu_pegawai' || $jabatan > 0;
$gaya     = [
    'menunggu_pegawai' => 'bg-amber-50 text-amber-800',
    'menunggu_pemohon' => 'bg-sky-50 text-sky-700',
    'ditutup'          => 'bg-slate-100 text-slate-600',
];
$lencana = static fn (string $k): string => '<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap ' . ($gaya[$k] ?? $gaya['ditutup']) . '">'
    . esc(TiketModel::KEADAAN[$k] ?? '—') . '</span>';
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tiket Bantuan</h1>
    <p class="mt-1 text-sm text-slate-500">Aduan dan pertanyaan daripada pemohon. Balasan anda dipaparkan di halaman <em>Aduan Saya</em> portal pemohon.</p>
</div>

<!-- ============ Statistik ============ -->
<dl class="dash-masuk mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4" style="--d:60ms">
    <?php foreach ([
        ['Menunggu pegawai', $statistik['menunggu_pegawai'], 'text-amber-600', 'menunggu_pegawai', $statistik['belum_dibaca'] > 0 ? number_format($statistik['belum_dibaca']) . ' belum dibaca' : ''],
        ['Menunggu pemohon', $statistik['menunggu_pemohon'], 'text-sky-600', 'menunggu_pemohon', ''],
        ['Ditutup', $statistik['ditutup'], 'text-slate-600', 'ditutup', ''],
        ['Jumlah tiket', $statistik['jumlah'], 'text-slate-900', '', ''],
    ] as [$label, $nilai, $warnaNilai, $k, $nota]): ?>
        <div class="<?= $kad ?> relative p-5 transition hover:ring-slate-300 <?= $keadaan === $k ? 'ring-2 ring-sky-500! hover:ring-sky-500' : '' ?>">
            <dt class="text-xs font-medium text-slate-500">
                <a href="<?= esc($url(['keadaan' => $k, 'halaman' => 1]), 'attr') ?>" class="after:absolute after:inset-0 after:rounded-3xl" <?= $keadaan === $k ? 'aria-current="true"' : '' ?>><?= esc($label) ?></a>
            </dt>
            <dd class="mt-2 text-2xl font-bold tracking-tight tabular-nums <?= $warnaNilai ?>"><?= number_format($nilai) ?></dd>
            <?php if ($nota !== ''): ?><dd class="mt-1 text-xs font-medium text-rose-600"><?= esc($nota) ?></dd><?php endif ?>
        </div>
    <?php endforeach ?>
</dl>

<!-- ============ Senarai ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-senarai">
    <h2 id="tajuk-senarai" class="sr-only">Senarai tiket</h2>
    <form method="get" action="<?= url_to('manager.tiket') ?>" role="search" class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:p-5 md:flex-row">
        <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="Cari no. tiket, tajuk, nama atau e-mel pemohon" aria-label="Cari tiket" autocomplete="off" data-tanpa-huruf-besar class="medan ring-slate-200 md:flex-1">
        <select name="jabatan" class="medan ring-slate-200 md:w-56" aria-label="Tapis jabatan">
            <option value="">Semua jabatan</option>
            <?php foreach ($pilihanJabatan as $k => $label): ?><option value="<?= (int) $k ?>" <?= $jabatan === (int) $k ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
        </select>
        <select name="keadaan" class="medan ring-slate-200 md:w-56" aria-label="Tapis keadaan">
            <option value="">Semua keadaan</option>
            <?php foreach (TiketModel::KEADAAN as $k => $label): ?><option value="<?= $k ?>" <?= $keadaan === $k ? 'selected' : '' ?>><?= esc($label) ?> (<?= number_format($statistik[$k]) ?>)</option><?php endforeach ?>
        </select>
        <button type="submit" class="btn-gelap">Cari</button>
    </form>

    <?php if ($senarai === []): ?>
        <div class="px-6 py-16 text-center">
            <?php if (! $bertapis): ?>
                <p class="text-sm font-semibold text-slate-900">Tiada tiket menunggu tindakan</p>
                <p class="mt-1 text-xs text-slate-500">Semua aduan pemohon telah dibalas.</p>
                <a href="<?= esc($url(['keadaan' => '']), 'attr') ?>" class="btn-lembut mt-4">Lihat semua tiket</a>
            <?php else: ?>
                <p class="text-sm font-semibold text-slate-900">Tiada tiket ditemui</p>
                <p class="mt-1 text-xs text-slate-500">Cuba perkataan carian lain atau buang tapisan.</p>
                <a href="<?= url_to('manager.tiket') ?>" class="btn-lembut mt-4">Kosongkan carian</a>
            <?php endif ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="hidden w-20 py-3 pr-2 pl-5 sm:table-cell">Tiket</th>
                        <th scope="col" class="px-4 py-3">Perkara</th>
                        <th scope="col" class="hidden px-4 py-3 lg:table-cell">Pemohon</th>
                        <th scope="col" class="hidden px-4 py-3 md:table-cell">Dikemas kini</th>
                        <th scope="col" class="hidden px-4 py-3 sm:table-cell">Keadaan</th>
                        <th scope="col" class="w-px py-3 pr-5 pl-2 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($senarai as $r):
                        $lihat   = url_to('manager.tiket.lihat', (int) $r['id']);
                        $baru    = (int) $r['is_read'] === 0 && $r['keadaan'] !== 'ditutup';
                        $tindak  = $r['keadaan'] === 'menunggu_pegawai';
                        $nama    = trim((string) ($r['nama_pemohon'] ?? '')) ?: trim((string) $r['email_address']) ?: '—';
                    ?>
                        <tr class="group transition hover:bg-slate-50/70">
                            <td class="hidden py-3.5 pr-2 pl-5 font-mono text-xs font-medium text-slate-500 tabular-nums sm:table-cell">#<?= (int) $r['id'] ?></td>
                            <td class="w-2/5 max-w-0 min-w-48 px-4 py-3.5">
                                <a href="<?= esc($lihat, 'attr') ?>" class="flex items-center gap-2 font-semibold text-slate-900 group-hover:text-sky-700">
                                    <?php if ($baru): ?><span class="size-2 shrink-0 rounded-full bg-rose-500" title="Belum dibaca"></span><span class="sr-only">Belum dibaca:</span><?php endif ?>
                                    <span class="truncate"><?= esc((string) $r['subject']) ?></span>
                                </a>
                                <p class="truncate text-xs text-slate-500"><span class="sm:hidden">#<?= (int) $r['id'] ?> · </span><?= esc((string) ($r['jabatan'] ?? '—')) ?><?= (int) $r['bil_balasan'] > 0 ? ' · ' . number_format((int) $r['bil_balasan']) . ' balasan' : '' ?></p>
                                <p class="truncate text-xs text-slate-400 lg:hidden"><?= esc($nama) ?></p>
                                <div class="mt-1.5 sm:hidden"><?= $lencana((string) $r['keadaan']) ?></div>
                            </td>
                            <td class="hidden max-w-0 px-4 py-3.5 lg:table-cell">
                                <p class="truncate text-slate-700"><?= esc($nama) ?></p>
                                <p class="truncate text-xs text-slate-400"><?= esc((string) ($r['emel_pemohon'] ?: $r['email_address']) ?: '—') ?></p>
                            </td>
                            <td class="hidden px-4 py-3.5 whitespace-nowrap text-slate-600 md:table-cell" title="<?= esc(date('d/m/Y H:i', (int) ($r['updated_at'] ?: $r['created_at'])), 'attr') ?>"><?= esc($masa((int) ($r['updated_at'] ?: $r['created_at']))) ?></td>
                            <td class="hidden px-4 py-3.5 sm:table-cell"><?= $lencana((string) $r['keadaan']) ?></td>
                            <td class="w-px py-3.5 pr-5 pl-2 text-right whitespace-nowrap">
                                <a href="<?= esc($lihat, 'attr') ?>" class="<?= $tindak ? 'btn-gelap' : 'btn-lembut' ?> px-3! py-1.5! text-xs!" aria-label="<?= esc(($tindak ? 'Balas tiket #' : 'Lihat tiket #') . $r['id'], 'attr') ?>"><?= $tindak ? 'Balas' : 'Lihat' ?></a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <!-- Halaman -->
        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row">
            <p class="text-xs text-slate-500">Memaparkan <strong class="font-semibold text-slate-700"><?= number_format($dari) ?>–<?= number_format($hingga) ?></strong> daripada <strong class="font-semibold text-slate-700"><?= number_format($jumlah) ?></strong> tiket</p>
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
