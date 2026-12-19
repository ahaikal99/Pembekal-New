<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\KaunterModel;

/**
 * Kaunter (menu 2 & 3): tab Tindakan Kaunter / Telah Diterima / Belum Dihantar.
 *
 * @var string            $tab
 * @var list<string>      $tabBoleh    tab yang boleh diakses pegawai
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
    $q = array_merge(['q' => $carian, 'kategori' => $kategori ?: '', 'per' => $perHalaman === KaunterModel::PER_HALAMAN[0] ? '' : $perHalaman], $ubah);
    $t = $q['tab'] ?? $tab;
    unset($q['tab']);
    $q = array_filter($q, static fn ($v) => $v !== '' && $v !== 1);

    return $laluanTab($t) . ($q !== [] ? '?' . http_build_query($q) : '');
};
$bertapis = $carian !== '' || $kategori > 0;
$warnaTab = ['tindakan' => 'text-sky-600', 'diterima' => 'text-emerald-600', 'belum' => 'text-amber-600'];
$keterangan = [
    'tindakan' => 'Permohonan yang telah dihantar oleh pemohon dan menunggu penerimaan dokumen di kaunter. Paling lama menunggu dipaparkan dahulu.',
    'diterima' => 'Permohonan yang dokumennya telah disahkan terima oleh kaunter dan diserahkan untuk semakan.',
    'belum'    => 'Permohonan yang masih draf dan belum dihantar oleh pemohon.',
];
$jenis = static fn (array $r): string => trim((string) $r['NoSijil']) !== '' ? 'Pembaharuan' : 'Permohonan Baru';
$hariMenunggu = static function (?string $t): ?int {
    $ts = $t !== null && $t > '1000-01-01' ? strtotime(substr($t, 0, 10)) : false;

    return $ts !== false ? max(0, (int) floor((strtotime(date('Y-m-d')) - $ts) / 86400)) : null;
};
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"><?= esc(KaunterModel::TAB[$tab][0]) ?></h1>
    <p class="mt-1 text-sm text-slate-500"><?= esc($keterangan[$tab]) ?></p>
</div>

<!-- ============ Tab ============ -->
<nav id="tab-kaunter" data-kemas-langsung class="dash-masuk mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3" style="--d:60ms" aria-label="Kaunter">
    <?php foreach ($tabBoleh as $k): [$label, $sub] = KaunterModel::TAB[$k]; ?>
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
    <h2 id="tajuk-senarai" class="sr-only"><?= esc(KaunterModel::TAB[$tab][0]) ?></h2>
    <form method="get" action="<?= esc($laluanTab($tab), 'attr') ?>" role="search" data-carian-langsung class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:p-5 md:flex-row">
        <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="Cari nama syarikat, No. Pendaftaran, No. Sijil atau No. Rujukan" aria-label="Cari permohonan" autocomplete="off" aria-controls="hasil-kaunter" data-tanpa-huruf-besar class="medan ring-slate-200 md:flex-1">
        <select name="kategori" class="medan ring-slate-200 md:w-56" aria-label="Tapis kategori" aria-controls="hasil-kaunter">
            <option value="">Semua kategori</option>
            <?php foreach ($pilihanKategori as $k => $label): ?><option value="<?= (int) $k ?>" <?= $kategori === (int) $k ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
        </select>
        <select name="per" class="medan ring-slate-200 md:w-36" aria-label="Bilangan rekod setiap halaman" aria-controls="hasil-kaunter">
            <?php foreach (KaunterModel::PER_HALAMAN as $p): ?><option value="<?= $p ?>" <?= $perHalaman === $p ? 'selected' : '' ?>><?= $p ?> / halaman</option><?php endforeach ?>
        </select>
        <noscript><button type="submit" class="btn-gelap">Cari</button></noscript>
    </form>

    <div id="hasil-kaunter" data-kemas-langsung aria-live="polite" class="transition-opacity aria-busy:opacity-50">
    <?php if ($senarai === []): ?>
        <div class="px-6 py-16 text-center">
            <p class="text-sm font-semibold text-slate-900"><?= $bertapis ? 'Tiada permohonan ditemui' : ($tab === 'tindakan' ? 'Tiada permohonan menunggu tindakan kaunter' : 'Tiada permohonan dalam senarai ini') ?></p>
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
                        <?php if ($tab === 'belum'): ?>
                            <th scope="col" class="hidden px-4 py-3 lg:table-cell">Pegawai Dihubungi</th>
                            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Didaftarkan</th>
                        <?php elseif ($tab === 'diterima'): ?>
                            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Diterima</th>
                        <?php else: ?>
                            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Dihantar</th>
                        <?php endif ?>
                        <?php if ($tab !== 'belum'): ?><th scope="col" class="w-px py-3 pr-5 pl-2 text-right"><span class="sr-only">Tindakan</span></th><?php endif ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($senarai as $r):
                        $roc   = trim((string) ($r['NoROCBaru'] ?: $r['NoROC']));
                        $semak = url_to('manager.kaunter.semak', (int) $r['vid']);
                    ?>
                        <tr class="group transition hover:bg-slate-50/70">
                            <td class="w-2/5 max-w-0 min-w-52 px-5 py-3.5">
                                <?php if ($tab !== 'belum'): ?>
                                    <a href="<?= esc($semak, 'attr') ?>" class="block truncate font-semibold text-slate-900 uppercase group-hover:text-sky-700" title="<?= esc((string) $r['NamaSyarikat'], 'attr') ?>"><?= esc((string) $r['NamaSyarikat'] ?: '(Tiada nama)') ?></a>
                                <?php else: ?>
                                    <p class="truncate font-semibold text-slate-900 uppercase" title="<?= esc((string) $r['NamaSyarikat'], 'attr') ?>"><?= esc((string) $r['NamaSyarikat'] ?: '(Belum diisi)') ?></p>
                                <?php endif ?>
                                <p class="truncate font-mono text-xs text-slate-500"><?= esc($roc ?: '—') ?> · <?= esc((string) $r['NoRujukan'] ?: '—') ?></p>
                                <p class="truncate text-xs text-slate-400 md:hidden"><?= esc($jenis($r)) ?></p>
                            </td>
                            <td class="hidden px-4 py-3.5 md:table-cell">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap <?= $jenis($r) === 'Pembaharuan' ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' ?>"><?= esc($jenis($r)) ?></span>
                            </td>
                            <td class="hidden px-4 py-3.5 text-slate-600 xl:table-cell"><?= esc((string) ($r['nama_kategori'] ?? '') ?: '—') ?></td>
                            <?php if ($tab === 'belum'): ?>
                                <td class="hidden max-w-0 px-4 py-3.5 text-xs lg:table-cell">
                                    <p class="truncate font-medium text-slate-700"><?= esc((string) $r['NamaPegawai'] ?: '—') ?></p>
                                    <p class="truncate text-slate-500">
                                        <?php if (trim((string) $r['NoTelBimbit']) !== ''): ?><a href="tel:<?= esc(preg_replace('/[^\d+]/', '', (string) $r['NoTelBimbit']), 'attr') ?>" class="hover:text-sky-700"><?= esc((string) $r['NoTelBimbit']) ?></a><?php endif ?>
                                        <?php if (trim((string) $r['Email']) !== ''): ?> · <a href="mailto:<?= esc((string) $r['Email'], 'attr') ?>" class="hover:text-sky-700"><?= esc((string) $r['Email']) ?></a><?php endif ?>
                                    </p>
                                </td>
                                <td class="hidden px-4 py-3.5 text-xs whitespace-nowrap text-slate-600 sm:table-cell"><?= esc($tarikh($r['TarikhPendaftaran'])) ?></td>
                            <?php elseif ($tab === 'diterima'): ?>
                                <td class="hidden px-4 py-3.5 text-xs whitespace-nowrap sm:table-cell">
                                    <span class="block text-slate-700"><?= esc($tarikh($r['tarikh_terima'] ?? null, true)) ?></span>
                                    <span class="block text-slate-400"><?= esc(($r['nama_penerima'] ?? '') !== '' && $r['nama_penerima'] !== null ? 'oleh ' . $r['nama_penerima'] : 'Tiada rekod penerima') ?></span>
                                </td>
                            <?php else: $hari = $hariMenunggu($r['Hantar']); ?>
                                <td class="hidden px-4 py-3.5 text-xs whitespace-nowrap sm:table-cell">
                                    <span class="block text-slate-700"><?= esc($tarikh($r['Hantar'], true)) ?></span>
                                    <?php if ($hari !== null): ?><span class="block font-medium <?= $hari >= 7 ? 'text-rose-600' : 'text-slate-400' ?>"><?= $hari === 0 ? 'Hari ini' : $hari . ' hari menunggu' ?></span><?php endif ?>
                                </td>
                            <?php endif ?>
                            <?php if ($tab !== 'belum'): ?>
                                <td class="w-px py-3.5 pr-5 pl-2 text-right whitespace-nowrap">
                                    <a href="<?= esc($semak, 'attr') ?>" class="<?= $tab === 'tindakan' ? 'btn-gelap' : 'btn-lembut' ?> px-3! py-1.5! text-xs!" aria-label="<?= esc(($tab === 'tindakan' ? 'Semak ' : 'Lihat ') . $r['NamaSyarikat'], 'attr') ?>"><?= $tab === 'tindakan' ? 'Semak' : 'Lihat' ?></a>
                                </td>
                            <?php endif ?>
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
