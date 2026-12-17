<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\NotisModel;

/**
 * @var array<string,int> $statistik  jumlah & bilangan setiap keadaan
 * @var list<array>       $senarai
 * @var int    $jumlah, $halaman, $jumlahMuka, $perHalaman
 * @var string $carian, $lokasi, $keadaan
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$masa   = static fn (string $t): string => date('j', $ts = strtotime($t)) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, g:i a', $ts);
$tempoh = static fn (array $n): string => match (true) {
    ! empty($n['starts_at']) && ! empty($n['ends_at']) => $masa($n['starts_at']) . ' hingga ' . $masa($n['ends_at']),
    ! empty($n['starts_at'])                           => 'Mulai ' . $masa($n['starts_at']),
    ! empty($n['ends_at'])                             => 'Sehingga ' . $masa($n['ends_at']),
    default                                            => 'Tiada had tempoh',
};
$url = static function (array $ubah) use ($carian, $lokasi, $keadaan): string {
    $q = array_filter(array_merge(['q' => $carian, 'lokasi' => $lokasi, 'keadaan' => $keadaan], $ubah), static fn ($v) => $v !== '' && $v !== null && $v !== 1);

    return url_to('manager.notis') . ($q !== [] ? '?' . http_build_query($q) : '');
};
$dari     = $jumlah === 0 ? 0 : ($halaman - 1) * $perHalaman + 1;
$hingga   = min($jumlah, $halaman * $perHalaman);
$bertapis = $carian !== '' || $lokasi !== '' || $keadaan !== '';
$warnaKeadaan = ['aktif' => 'bg-emerald-50 text-emerald-700', 'dijadual' => 'bg-sky-50 text-sky-700', 'tamat' => 'bg-rose-50 text-rose-700', 'draf' => 'bg-amber-50 text-amber-800', 'arkib' => 'bg-slate-100 text-slate-600'];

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
?>
<div class="dash-masuk flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Notis Pengumuman</h1>
        <p class="mt-1 text-sm text-slate-500">Notis untuk halaman utama, dashboard pemohon dan papan pemuka pegawai.</p>
    </div>
    <a href="<?= url_to('manager.notis.baru') ?>" class="btn-gelap self-start sm:self-auto">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Cipta Notis
    </a>
</div>

<!-- ============ Statistik ============ -->
<dl class="dash-masuk mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4" style="--d:60ms">
    <?php foreach ([
        ['Jumlah notis', $statistik['jumlah'], 'text-slate-900'],
        ['Sedang disiarkan', $statistik['aktif'], 'text-emerald-600'],
        ['Dijadualkan', $statistik['dijadual'], 'text-sky-600'],
        ['Draf', $statistik['draf'], 'text-amber-600'],
    ] as [$label, $nilai, $warna]): ?>
        <div class="<?= $kad ?> p-5">
            <dt class="text-xs font-medium text-slate-500"><?= esc($label) ?></dt>
            <dd class="mt-2 text-2xl font-bold tracking-tight tabular-nums <?= $warna ?>"><?= number_format($nilai) ?></dd>
        </div>
    <?php endforeach ?>
</dl>

<!-- ============ Senarai ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-senarai">
    <h2 id="tajuk-senarai" class="sr-only">Senarai notis</h2>
    <form method="get" action="<?= url_to('manager.notis') ?>" role="search" class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:p-5 md:flex-row">
        <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="Cari tajuk atau kandungan" aria-label="Cari notis" autocomplete="off" data-tanpa-huruf-besar class="medan ring-slate-200 md:flex-1">
        <select name="lokasi" class="medan ring-slate-200 md:w-52" aria-label="Tapis lokasi">
            <option value="">Semua lokasi</option>
            <?php foreach (NotisModel::LOKASI as $k => $label): ?><option value="<?= $k ?>" <?= $lokasi === $k ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
        </select>
        <select name="keadaan" class="medan ring-slate-200 md:w-48" aria-label="Tapis status">
            <option value="">Semua status</option>
            <?php foreach (NotisModel::KEADAAN as $k => $label): ?><option value="<?= $k ?>" <?= $keadaan === $k ? 'selected' : '' ?>><?= esc($label) ?> (<?= number_format($statistik[$k]) ?>)</option><?php endforeach ?>
        </select>
        <button type="submit" class="btn-gelap">Cari</button>
    </form>

    <?php if ($senarai === []): ?>
        <div class="px-6 py-16 text-center">
            <p class="text-sm font-semibold text-slate-900"><?= $bertapis ? 'Tiada notis ditemui' : 'Belum ada notis' ?></p>
            <p class="mt-1 text-xs text-slate-500"><?= $bertapis ? 'Cuba perkataan carian lain atau buang tapisan.' : 'Cipta notis pertama untuk memaklumkan pemohon atau pegawai.' ?></p>
            <?php if ($bertapis): ?><a href="<?= url_to('manager.notis') ?>" class="btn-lembut mt-4">Kosongkan carian</a><?php endif ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="hidden w-14 py-3 pr-2 pl-5 text-right sm:table-cell">No.</th>
                        <th scope="col" class="px-4 py-3">Notis</th>
                        <th scope="col" class="hidden px-4 py-3 lg:table-cell">Lokasi</th>
                        <th scope="col" class="hidden px-4 py-3 xl:table-cell">Tempoh siaran</th>
                        <th scope="col" class="hidden px-4 py-3 sm:table-cell">Status</th>
                        <th scope="col" class="w-px py-3 pr-5 pl-2 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($senarai as $i => $n):
                        $k       = NotisModel::keadaan($n);
                        $ubah    = url_to('manager.notis.ubah', (int) $n['id']);
                        $terbit  = $n['status'] === 'PUBLISHED';
                        $namaLok = array_map(static fn (string $l): string => NotisModel::LOKASI[$l] ?? $l, $n['lokasi']);
                    ?>
                        <tr class="group transition hover:bg-slate-50/70">
                            <td class="hidden py-3.5 pr-2 pl-5 text-right text-xs font-medium text-slate-400 tabular-nums sm:table-cell"><?= number_format($dari + $i) ?></td>
                            <td class="w-2/5 max-w-0 min-w-44 px-4 py-3.5">
                                <a href="<?= $ubah ?>" class="block truncate font-semibold text-slate-900 group-hover:text-sky-700"><?= esc($n['title']) ?></a>
                                <p class="truncate text-xs text-slate-500"><?= esc(NotisModel::JENIS[$n['content_type']] ?? '—') ?> · <?= esc(NotisModel::TAHAP[$n['severity']] ?? '—') ?> · <?= $n['display_type'] === 'MODAL' ? 'Popup' : 'Dalam halaman' ?></p>
                                <p class="truncate text-xs text-slate-400">Dikemas kini <?= esc($masa((string) $n['updated_at'])) ?><?= $n['nama_pegawai'] ? ' oleh ' . esc($n['nama_pegawai']) : '' ?></p>
                                <span class="mt-1.5 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold sm:hidden <?= $warnaKeadaan[$k] ?>"><?= esc(NotisModel::KEADAAN[$k]) ?></span>
                            </td>
                            <td class="hidden px-4 py-3.5 text-slate-600 lg:table-cell"><?= $namaLok === [] ? '—' : implode('<br>', array_map('esc', $namaLok)) ?></td>
                            <td class="hidden px-4 py-3.5 text-slate-600 xl:table-cell"><?= esc($tempoh($n)) ?></td>
                            <td class="hidden px-4 py-3.5 whitespace-nowrap sm:table-cell"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= $warnaKeadaan[$k] ?>"><?= esc(NotisModel::KEADAAN[$k]) ?></span></td>
                            <td class="w-px py-3.5 pr-5 pl-2 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-0.5">
                                    <?= $ikonTindakan($ubah, 'Kemas kini', 'M12 20h9M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4Z', 'text-slate-500 hover:bg-amber-50 hover:text-amber-700', $n['title']) ?>
                                    <form method="post" action="<?= url_to('manager.notis.status', (int) $n['id']) ?>" class="inline-flex"
                                          data-sahkan="<?= $terbit ? 'Arkibkan notis ini?' : 'Terbitkan notis ini?' ?>" data-sahkan-teks="<?= esc($n['title'] . ($terbit ? ' tidak akan disiarkan lagi.' : ' akan disiarkan mengikut tempoh yang ditetapkan.'), 'attr') ?>" data-sahkan-butang="<?= $terbit ? 'Ya, arkibkan' : 'Ya, terbitkan' ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="<?= $terbit ? 'ARCHIVED' : 'PUBLISHED' ?>">
                                        <?= $terbit
                                            ? $ikonTindakan(null, 'Arkibkan', 'M3 4h18v4H3zM5 8v12h14V8M10 12h4', 'text-slate-500 hover:bg-slate-100 hover:text-slate-900', $n['title'])
                                            : $ikonTindakan(null, 'Terbitkan', 'M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z', 'text-emerald-600 hover:bg-emerald-50 hover:text-emerald-700', $n['title']) ?>
                                    </form>
                                    <form method="post" action="<?= url_to('manager.notis.padam', (int) $n['id']) ?>" class="inline-flex"
                                          data-sahkan="Padam notis ini?" data-sahkan-teks="<?= esc($n['title'] . ' akan dibuang daripada senarai.', 'attr') ?>" data-sahkan-butang="Ya, padam" data-memuat="Sedang memadam…">
                                        <?= csrf_field() ?>
                                        <?= $ikonTindakan(null, 'Padam', 'M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14', 'text-slate-500 hover:bg-rose-50 hover:text-rose-600', $n['title']) ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <!-- Halaman -->
        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row">
            <p class="text-xs text-slate-500">Memaparkan <strong class="font-semibold text-slate-700"><?= number_format($dari) ?>–<?= number_format($hingga) ?></strong> daripada <strong class="font-semibold text-slate-700"><?= number_format($jumlah) ?></strong> notis</p>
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
