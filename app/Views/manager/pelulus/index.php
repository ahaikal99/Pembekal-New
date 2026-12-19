<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\PelulusModel;

/**
 * Pelulus (menu 6 & 7): tab Tindakan Pelulus / Telah Diluluskan / Dibuka Kemas Kini / Semakan Kemas Kini.
 *
 * @var string            $tab
 * @var list<string>      $tabBoleh
 * @var callable(string):string $laluanTab
 * @var array<string,int> $statistik
 * @var list<array>       $senarai
 * @var int    $jumlah, $halaman, $jumlahMuka, $perHalaman, $kategori
 * @var string $carian
 * @var array<int,string> $pilihanKategori
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static function (?string $t, bool $masa = false) use ($bulan): string {
    $ts = $t !== null && $t > '1000-01-01' ? strtotime($t) : false;

    return $ts !== false ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ($masa ? ', ' . date('g:i a', $ts) : '') : '—';
};
$url = static function (array $ubah) use ($tab, $carian, $kategori, $perHalaman, $laluanTab): string {
    $q = array_merge(['q' => $carian, 'kategori' => $kategori ?: '', 'per' => $perHalaman === PelulusModel::PER_HALAMAN[0] ? '' : $perHalaman], $ubah);
    $t = $q['tab'] ?? $tab;
    unset($q['tab']);
    $q = array_filter($q, static fn ($v) => $v !== '' && $v !== 1);

    return $laluanTab($t) . ($q !== [] ? '?' . http_build_query($q) : '');
};
$bertapis = $carian !== '' || $kategori > 0;
$warnaTab = ['tindakan' => 'text-sky-600', 'diluluskan' => 'text-emerald-600', 'kemaskini' => 'text-amber-600', 'semakan' => 'text-indigo-600'];
$keterangan = [
    'tindakan'   => 'Permohonan yang disahkan lengkap oleh penyemak dan menunggu keputusan pelulus. Paling lama menunggu dipaparkan dahulu.',
    'diluluskan' => 'Permohonan yang telah diluluskan dan menunggu bayaran yuran oleh pemohon.',
    'kemaskini' => 'Syarikat berdaftar yang dibuka akses untuk mengemas kini maklumat.',
    'semakan'   => 'Kemas kini maklumat syarikat yang telah dihantar dan menunggu keputusan anda. Paling lama dipaparkan dahulu.',
];
$lajurTarikh = ['tindakan' => 'Disemak', 'diluluskan' => 'Diluluskan', 'kemaskini' => 'Kemas Kini Terakhir', 'semakan' => 'Kemas Kini Terakhir'][$tab];
$jenis = static fn (array $r): string => trim((string) $r['NoSijil']) !== '' ? 'Pembaharuan' : 'Permohonan Baru';
$hariMenunggu = static function (?string $t): ?int {
    $ts = $t !== null && $t > '1000-01-01' ? strtotime(substr($t, 0, 10)) : false;

    return $ts !== false ? max(0, (int) floor((strtotime(date('Y-m-d')) - $ts) / 86400)) : null;
};
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"><?= esc(PelulusModel::TAB[$tab][0]) ?></h1>
    <p class="mt-1 text-sm text-slate-500"><?= esc($keterangan[$tab]) ?></p>
</div>

<!-- ============ Tab ============ -->
<nav id="tab-pelulus" data-kemas-langsung class="dash-masuk mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4" style="--d:60ms" aria-label="Pelulus">
    <?php foreach ($tabBoleh as $k): [$label, $sub] = PelulusModel::TAB[$k]; ?>
        <a href="<?= esc($url(['tab' => $k, 'halaman' => 1]), 'attr') ?>" <?= $tab === $k ? 'aria-current="page"' : '' ?>
           class="<?= $kad ?> block p-4 transition hover:ring-slate-300 <?= $tab === $k ? 'ring-2 ring-sky-500! hover:ring-sky-500' : '' ?>">
            <span class="block text-xs font-semibold text-slate-700"><?= esc($label) ?></span>
            <span class="mt-2 block text-2xl font-bold tracking-tight tabular-nums <?= $warnaTab[$k] ?>"><?= number_format($statistik[$k] ?? 0) ?></span>
            <span class="mt-0.5 block text-[11px] text-slate-400"><?= esc($sub) ?></span>
        </a>
    <?php endforeach ?>
</nav>

<!-- ============ Senarai ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-senarai">
    <h2 id="tajuk-senarai" class="sr-only"><?= esc(PelulusModel::TAB[$tab][0]) ?></h2>
    <form method="get" action="<?= esc($laluanTab($tab), 'attr') ?>" role="search" data-carian-langsung class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:p-5 md:flex-row">
        <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="Cari nama syarikat, No. Pendaftaran, No. Sijil atau No. Rujukan" aria-label="Cari permohonan" autocomplete="off" aria-controls="hasil-pelulus" data-tanpa-huruf-besar class="medan ring-slate-200 md:flex-1">
        <select name="kategori" class="medan ring-slate-200 md:w-56" aria-label="Tapis kategori" aria-controls="hasil-pelulus">
            <option value="">Semua kategori</option>
            <?php foreach ($pilihanKategori as $k => $label): ?><option value="<?= (int) $k ?>" <?= $kategori === (int) $k ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
        </select>
        <select name="per" class="medan ring-slate-200 md:w-36" aria-label="Bilangan rekod setiap halaman" aria-controls="hasil-pelulus">
            <?php foreach (PelulusModel::PER_HALAMAN as $p): ?><option value="<?= $p ?>" <?= $perHalaman === $p ? 'selected' : '' ?>><?= $p ?> / halaman</option><?php endforeach ?>
        </select>
        <noscript><button type="submit" class="btn-gelap">Cari</button></noscript>
    </form>

    <div id="hasil-pelulus" data-kemas-langsung aria-live="polite" class="transition-opacity aria-busy:opacity-50">
    <?php if ($senarai === []): ?>
        <div class="px-6 py-16 text-center">
            <p class="text-sm font-semibold text-slate-900"><?= $bertapis ? 'Tiada permohonan ditemui' : ($tab === 'tindakan' ? 'Tiada permohonan menunggu keputusan' : 'Tiada permohonan dalam senarai ini') ?></p>
            <p class="mt-1 text-xs text-slate-500"><?= $bertapis ? 'Cuba perkataan carian lain atau buang tapisan.' : 'Senarai akan dikemas kini apabila ada permohonan baharu.' ?></p>
            <?php if ($bertapis): ?><a href="<?= esc($laluanTab($tab), 'attr') ?>" class="btn-lembut mt-4">Kosongkan carian</a><?php endif ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3">Syarikat</th>
                        <th scope="col" class="hidden px-4 py-3 md:table-cell">Jenis</th>
                        <th scope="col" class="hidden px-4 py-3 xl:table-cell">Kategori</th>
                        <th scope="col" class="hidden px-4 py-3 sm:table-cell"><?= esc($lajurTarikh) ?></th>
                        <th scope="col" class="w-px py-3 pr-5 pl-2 text-right"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($senarai as $r):
                        $roc   = trim((string) ($r['NoROCBaru'] ?: $r['NoROC']));
                        $lihat = url_to('manager.pelulus.lihat', (int) $r['vid']);
                        $bilTarikh = in_array($tab, ['tindakan', 'diluluskan'], true) ? ($r['tarikh_rekod'] ?? null) : $r['TarikhKemaskini'];
                    ?>
                        <tr class="group transition hover:bg-slate-50/70">
                            <td class="w-2/5 max-w-0 min-w-52 px-5 py-3.5">
                                <a href="<?= esc($lihat, 'attr') ?>" class="block truncate font-semibold text-slate-900 uppercase group-hover:text-sky-700" title="<?= esc((string) $r['NamaSyarikat'], 'attr') ?>"><?= esc((string) $r['NamaSyarikat'] ?: '(Tiada nama)') ?></a>
                                <p class="truncate font-mono text-xs text-slate-500"><?= esc($roc ?: '—') ?> · <?= esc((string) $r['NoRujukan'] ?: '—') ?></p>
                                <p class="truncate text-xs text-slate-400 md:hidden"><?= esc($jenis($r)) ?></p>
                            </td>
                            <td class="hidden px-4 py-3.5 md:table-cell">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap <?= $jenis($r) === 'Pembaharuan' ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' ?>"><?= esc($jenis($r)) ?></span>
                            </td>
                            <td class="hidden px-4 py-3.5 text-slate-600 xl:table-cell"><?= esc((string) ($r['nama_kategori'] ?? '') ?: '—') ?></td>
                            <td class="hidden px-4 py-3.5 text-xs whitespace-nowrap sm:table-cell">
                                <span class="block text-slate-700"><?= esc($tarikh($bilTarikh, $tab !== 'kemaskini' && $tab !== 'semakan')) ?></span>
                                <?php if (($tab === 'tindakan' || $tab === 'semakan') && ($hari = $hariMenunggu($bilTarikh)) !== null): ?>
                                    <span class="block font-medium <?= $hari >= 7 ? 'text-rose-600' : 'text-slate-400' ?>"><?= $hari === 0 ? 'Hari ini' : $hari . ' hari menunggu' ?></span>
                                <?php elseif ($tab === 'diluluskan' && ($r['nama_pegawai_rekod'] ?? '') !== ''): ?>
                                    <span class="block text-slate-400">oleh <?= esc((string) $r['nama_pegawai_rekod']) ?></span>
                                <?php endif ?>
                            </td>
                            <td class="w-px py-3.5 pr-5 pl-2 text-right whitespace-nowrap">
                                <a href="<?= esc($lihat, 'attr') ?>" class="<?= in_array($tab, ['tindakan', 'semakan'], true) ? 'btn-gelap' : 'btn-lembut' ?> px-3! py-1.5! text-xs!" aria-label="<?= esc((in_array($tab, ['tindakan', 'semakan'], true) ? 'Teliti ' : 'Lihat ') . $r['NamaSyarikat'], 'attr') ?>"><?= in_array($tab, ['tindakan', 'semakan'], true) ? 'Teliti' : 'Lihat' ?></a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= view('partials/halaman_pegawai', ['url' => $url, 'halaman' => $halaman, 'jumlahMuka' => $jumlahMuka, 'jumlah' => $jumlah, 'perHalaman' => $perHalaman, 'unit' => 'permohonan'], ['saveData' => false]) ?>
    <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
