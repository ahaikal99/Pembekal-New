<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Controllers\Manager\TetapanLokasi;

/**
 * Tetapan Negeri & Bandar (menu 25).
 *
 * @var string               $jenis    negeri | bandar
 * @var array<string,int>    $statistik
 * @var array<string,string> $pilihanNegeri  Kod_Negeri => nama
 * @var list<array>          $senarai
 * @var int    $jumlah, $halaman, $jumlahMuka, $perHalaman
 * @var string $carian, $negeri
 */
$kad   = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$label = TetapanLokasi::JENIS[$jenis];
$url   = static function (array $ubah) use ($jenis, $carian, $negeri, $perHalaman): string {
    $q = array_merge(['q' => $carian, 'negeri' => $negeri, 'per' => $perHalaman === 25 ? '' : $perHalaman], $ubah);
    $q = array_filter($q, static fn ($v) => $v !== '' && $v !== 0 && $v !== 1);

    return url_to('manager.lokasi.jenis', $jenis) . ($q !== [] ? '?' . http_build_query($q) : '');
};
$bertapis = $carian !== '' || $negeri !== '';
$ikonPadam = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>';
$padam = static fn (string $kunci, string $nama, string $teks): string => '<form method="post" action="' . esc(url_to('manager.lokasi.padam', $jenis, $kunci), 'attr') . '" data-sahkan="Padam ' . esc(strtolower($label), 'attr') . ' ini?" data-sahkan-teks="' . esc($teks, 'attr') . '" data-sahkan-butang="Ya, padam" data-memuat="Sedang memadam…">'
    . csrf_field()
    . '<button type="submit" class="grid size-8 cursor-pointer place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" aria-label="Padam ' . esc($nama, 'attr') . '" title="Padam">' . $ikonPadam . '</button></form>';
?>
<div class="dash-masuk flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tetapan Negeri &amp; Bandar</h1>
        <p class="mt-1 text-sm text-slate-500">Senarai negeri dan bandar yang dipilih pemohon dalam borang alamat syarikat.</p>
    </div>
    <button type="button" data-buka-dialog="dialog-<?= $jenis ?>" class="btn-gelap self-start sm:self-auto">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Tambah <?= esc($label) ?>
    </button>
</div>

<!-- ============ Jenis ============ -->
<nav class="dash-masuk mt-6 grid grid-cols-2 gap-3 sm:max-w-md" style="--d:60ms" aria-label="Jenis lokasi">
    <?php foreach (TetapanLokasi::JENIS as $k => $nama): ?>
        <a href="<?= url_to('manager.lokasi.jenis', $k) ?>" <?= $jenis === $k ? 'aria-current="page"' : '' ?>
           class="<?= $kad ?> block p-4 transition hover:ring-slate-300 <?= $jenis === $k ? 'ring-2 ring-sky-500! hover:ring-sky-500' : '' ?>">
            <span class="block text-xs font-semibold text-slate-700"><?= esc($nama) ?></span>
            <span class="mt-2 block text-2xl font-bold tracking-tight text-slate-900 tabular-nums"><?= number_format($statistik[$k] ?? 0) ?></span>
        </a>
    <?php endforeach ?>
</nav>

<!-- ============ Senarai ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-senarai">
    <h2 id="tajuk-senarai" class="sr-only">Senarai <?= esc(strtolower($label)) ?></h2>
    <form method="get" action="<?= url_to('manager.lokasi.jenis', $jenis) ?>" role="search" data-carian-langsung class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:p-5 md:flex-row">
        <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="<?= $jenis === 'negeri' ? 'Cari nama atau kod negeri' : 'Cari nama bandar' ?>" aria-label="Cari <?= esc(strtolower($label)) ?>" aria-controls="hasil-lokasi" autocomplete="off" data-tanpa-huruf-besar class="medan ring-slate-200 md:flex-1">
        <?php if ($jenis === 'bandar'): ?>
            <select name="negeri" class="medan ring-slate-200 md:w-64" aria-label="Tapis negeri" aria-controls="hasil-lokasi">
                <option value="">Semua negeri</option>
                <?php foreach ($pilihanNegeri as $k => $nama): ?><option value="<?= esc((string) $k, 'attr') ?>" <?= $negeri === (string) $k ? 'selected' : '' ?>><?= esc($nama) ?></option><?php endforeach ?>
            </select>
            <select name="per" class="medan ring-slate-200 md:w-36" aria-label="Bilangan rekod setiap halaman" aria-controls="hasil-lokasi">
                <?php foreach (TetapanLokasi::PER_HALAMAN as $p): ?><option value="<?= $p ?>" <?= $perHalaman === $p ? 'selected' : '' ?>><?= $p ?> / halaman</option><?php endforeach ?>
            </select>
        <?php endif ?>
        <noscript><button type="submit" class="btn-gelap">Cari</button></noscript>
    </form>

    <div id="hasil-lokasi" data-kemas-langsung aria-live="polite" class="transition-opacity aria-busy:opacity-50">
        <?php if ($senarai === []): ?>
            <div class="px-6 py-16 text-center">
                <p class="text-sm font-semibold text-slate-900"><?= $bertapis ? 'Tiada ' . esc(strtolower($label)) . ' ditemui' : 'Belum ada ' . esc(strtolower($label)) ?></p>
                <p class="mt-1 text-xs text-slate-500"><?= $bertapis ? 'Cuba perkataan carian lain atau buang tapisan.' : 'Tambah ' . esc(strtolower($label)) . ' pertama.' ?></p>
            </div>
        <?php elseif ($jenis === 'negeri'): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-20 py-3 pr-2 pl-5">Kod</th>
                            <th scope="col" class="px-4 py-3">Negeri</th>
                            <th scope="col" class="hidden w-28 px-4 py-3 text-right sm:table-cell">Susunan</th>
                            <th scope="col" class="w-28 px-4 py-3 text-right">Bandar</th>
                            <th scope="col" class="w-px py-3 pr-5 pl-2 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($senarai as $r): $bil = (int) $r['bil_bandar']; ?>
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="py-3 pr-2 pl-5 font-mono text-xs font-semibold text-slate-900"><?= esc((string) $r['Kod_Negeri']) ?></td>
                                <td class="px-4 py-3 font-medium text-slate-900"><?= esc((string) $r['Negeri']) ?></td>
                                <td class="hidden px-4 py-3 text-right text-slate-500 tabular-nums sm:table-cell"><?= (int) $r['Sortid'] ?></td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    <?php if ($bil > 0): ?>
                                        <a href="<?= esc(url_to('manager.lokasi.jenis', 'bandar') . '?negeri=' . rawurlencode((string) $r['Kod_Negeri']), 'attr') ?>" class="font-semibold text-sky-700 hover:underline"><?= number_format($bil) ?></a>
                                    <?php else: ?><span class="text-slate-400">0</span><?php endif ?>
                                </td>
                                <td class="w-px py-2 pr-5 pl-2">
                                    <div class="flex justify-end gap-1">
                                        <?= butang_ubah('dialog-negeri', ['id' => $r['Kod_Negeri'], 'Kod_Negeri' => $r['Kod_Negeri'], 'Negeri' => $r['Negeri'], 'Sortid' => (int) $r['Sortid']], (string) $r['Negeri']) ?>
                                        <?= $padam((string) $r['Kod_Negeri'], (string) $r['Negeri'], 'Negeri ' . $r['Negeri'] . ' akan dipadam. Negeri yang masih mempunyai bandar atau digunakan oleh rekod syarikat tidak boleh dipadam.') ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <p class="border-t border-slate-100 px-5 py-4 text-xs text-slate-500"><?= number_format($jumlah) ?> negeri. Susunan menentukan urutan dalam senarai pilihan borang.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Bandar</th>
                            <th scope="col" class="px-4 py-3">Negeri</th>
                            <th scope="col" class="w-px py-3 pr-5 pl-2 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($senarai as $r): ?>
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-medium text-slate-900"><?= esc((string) $r['Daerah']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= esc((string) ($r['Negeri'] ?? '') ?: '—') ?></td>
                                <td class="w-px py-2 pr-5 pl-2">
                                    <div class="flex justify-end gap-1">
                                        <?= butang_ubah('dialog-bandar', ['id' => (int) $r['did'], 'Daerah' => $r['Daerah'], 'nid' => $r['nid']], (string) $r['Daerah']) ?>
                                        <?= $padam((string) $r['did'], (string) $r['Daerah'], 'Bandar ' . $r['Daerah'] . ' akan dipadam. Bandar yang digunakan oleh rekod syarikat tidak boleh dipadam.') ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?= view('partials/halaman_pegawai', ['url' => $url, 'halaman' => $halaman, 'jumlahMuka' => $jumlahMuka, 'jumlah' => $jumlah, 'perHalaman' => $perHalaman, 'unit' => 'bandar'], ['saveData' => false]) ?>
        <?php endif ?>
    </div>
</section>

<?php if (session('buka_dialog')): ?><div hidden data-buka-dialog-auto="<?= esc(session('buka_dialog'), 'attr') ?>"></div><?php endif ?>

<!-- ============ Dialog: tambah / kemas kini ============ -->
<?php if ($jenis === 'negeri'): ?>
    <?= dialog_buka('dialog-negeri', 'Tambah negeri', 'Kemas kini negeri', url_to('manager.lokasi.simpan', 'negeri'), 'Kod negeri tidak boleh diubah selepas ditambah.') ?>
        <?= medan('text', 'Kod_Negeri', 'Kod negeri', '', ['wajib' => true, 'pemegang' => '17', 'petunjuk' => '2 digit nombor', 'attrs' => ['maxlength' => '2', 'inputmode' => 'numeric', 'pattern' => '\d{2}', 'data-kunci-kemaskini' => true]]) ?>
        <?= medan('text', 'Sortid', 'Susunan', '', ['pemegang' => '0', 'petunjuk' => '0 – 999, kecil dahulu', 'attrs' => ['maxlength' => '3', 'inputmode' => 'numeric']]) ?>
        <?= medan('text', 'Negeri', 'Nama negeri', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => '50', 'data-tanpa-huruf-besar' => true]]) ?>
    <?= dialog_tutup('Simpan') ?>
<?php else: ?>
    <?= dialog_buka('dialog-bandar', 'Tambah bandar', 'Kemas kini bandar', url_to('manager.lokasi.simpan', 'bandar')) ?>
        <?= medan('pilih', 'nid', 'Negeri', $negeri, ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pilihan' => $pilihanNegeri]) ?>
        <?= medan('text', 'Daerah', 'Nama bandar', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => '50', 'data-tanpa-huruf-besar' => true]]) ?>
    <?= dialog_tutup('Simpan') ?>
<?php endif ?>
<?= $this->endSection() ?>
