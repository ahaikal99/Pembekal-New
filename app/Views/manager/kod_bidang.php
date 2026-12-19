<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Controllers\Manager\TetapanKodBidang;
use App\Models\KodBidangModel;

/**
 * Tetapan Kod Bidang (menu 14): KKM, CIDB, SPAN.
 *
 * @var string               $jenis
 * @var array<string,int>    $statistik
 * @var array<string,string> $kumpulan   KKM: bidang, CIDB: kategori
 * @var list<array>          $senarai
 * @var int    $jumlah, $halaman, $jumlahMuka, $perHalaman
 * @var string $carian, $tapis
 */
$kad   = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$label = KodBidangModel::JENIS[$jenis][0];
$url   = static function (array $ubah) use ($jenis, $carian, $tapis, $perHalaman): string {
    $q = array_merge(['q' => $carian, 'kumpulan' => $tapis, 'per' => $perHalaman === 25 ? '' : $perHalaman], $ubah);
    $q = array_filter($q, static fn ($v) => $v !== '' && $v !== 1);

    return url_to('manager.kodbidang.jenis', $jenis) . ($q !== [] ? '?' . http_build_query($q) : '');
};
$labelKumpulan = ['kkm' => 'Bidang', 'cidb' => 'Kategori'][$jenis] ?? '';
$bertapis      = $carian !== '' || $tapis !== '';
?>
<div class="dash-masuk flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tetapan Kod Bidang</h1>
        <p class="mt-1 text-sm text-slate-500">Kod bidang yang dipilih oleh pemohon dalam bahagian Pendaftaran borang permohonan.</p>
    </div>
    <button type="button" data-buka-dialog="dialog-kod" class="btn-gelap self-start sm:self-auto">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Tambah Kod <?= esc($label) ?>
    </button>
</div>

<!-- ============ Jenis ============ -->
<nav class="dash-masuk mt-6 grid grid-cols-3 gap-3" style="--d:60ms" aria-label="Jenis kod bidang">
    <?php foreach (KodBidangModel::JENIS as $k => [$nama, , , $ket]): ?>
        <a href="<?= url_to('manager.kodbidang.jenis', $k) ?>" <?= $jenis === $k ? 'aria-current="page"' : '' ?>
           class="<?= $kad ?> block p-4 transition hover:ring-slate-300 <?= $jenis === $k ? 'ring-2 ring-sky-500! hover:ring-sky-500' : '' ?>">
            <span class="block text-xs font-semibold text-slate-700"><?= esc($nama) ?></span>
            <span class="mt-2 block text-2xl font-bold tracking-tight text-slate-900 tabular-nums"><?= number_format($statistik[$k] ?? 0) ?></span>
            <span class="mt-0.5 hidden text-[11px] text-slate-400 sm:block"><?= esc($ket) ?></span>
        </a>
    <?php endforeach ?>
</nav>

<!-- ============ Senarai ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-senarai">
    <h2 id="tajuk-senarai" class="sr-only">Senarai kod <?= esc($label) ?></h2>
    <form method="get" action="<?= url_to('manager.kodbidang.jenis', $jenis) ?>" role="search" data-carian-langsung class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:p-5 md:flex-row">
        <input type="search" name="q" value="<?= esc($carian, 'attr') ?>" maxlength="100" placeholder="<?= $jenis === 'span' ? 'Cari kelas' : 'Cari kod atau keterangan' ?>" aria-label="Cari kod" aria-controls="hasil-kod" autocomplete="off" data-tanpa-huruf-besar class="medan ring-slate-200 md:flex-1">
        <?php if ($kumpulan !== []): ?>
            <select name="kumpulan" class="medan ring-slate-200 md:w-72" aria-label="Tapis <?= esc(strtolower($labelKumpulan)) ?>" aria-controls="hasil-kod">
                <option value="">Semua <?= esc(strtolower($labelKumpulan)) ?></option>
                <?php foreach ($kumpulan as $k => $nama): ?><option value="<?= esc((string) $k, 'attr') ?>" <?= $tapis === (string) $k ? 'selected' : '' ?>><?= esc(($jenis === 'kkm' ? $k . ' – ' : '') . $nama) ?></option><?php endforeach ?>
            </select>
        <?php endif ?>
        <select name="per" class="medan ring-slate-200 md:w-36" aria-label="Bilangan rekod setiap halaman" aria-controls="hasil-kod">
            <?php foreach (TetapanKodBidang::PER_HALAMAN as $p): ?><option value="<?= $p ?>" <?= $perHalaman === $p ? 'selected' : '' ?>><?= $p ?> / halaman</option><?php endforeach ?>
        </select>
        <noscript><button type="submit" class="btn-gelap">Cari</button></noscript>
    </form>

    <div id="hasil-kod" data-kemas-langsung aria-live="polite" class="transition-opacity aria-busy:opacity-50">
        <?php if ($senarai === []): ?>
            <div class="px-6 py-16 text-center">
                <p class="text-sm font-semibold text-slate-900"><?= $bertapis ? 'Tiada kod ditemui' : 'Belum ada kod ' . esc($label) ?></p>
                <p class="mt-1 text-xs text-slate-500"><?= $bertapis ? 'Cuba perkataan carian lain atau buang tapisan.' : 'Tambah kod pertama.' ?></p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-32 py-3 pr-2 pl-5"><?= $jenis === 'span' ? 'Kelas' : 'Kod' ?></th>
                            <?php if ($jenis !== 'span'): ?>
                                <th scope="col" class="px-4 py-3"><?= $jenis === 'kkm' ? 'Keterangan' : 'Deskripsi' ?></th>
                                <th scope="col" class="hidden px-4 py-3 lg:table-cell"><?= esc($labelKumpulan) ?></th>
                            <?php endif ?>
                            <th scope="col" class="w-px py-3 pr-5 pl-2 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($senarai as $r):
                            $isi = match ($jenis) {
                                'kkm'  => ['id' => $r['id'], 'bidang' => $r['bidang'], 'subBidang' => $r['subBidang'], 'pecahanSubBidang' => $r['pecahanSubBidang'], 'keterangan' => trim((string) $r['keterangan'])],
                                'cidb' => ['id' => $r['id'], 'pengkhususan' => $r['kod'], 'deskripsi' => trim((string) $r['keterangan']), 'kategori' => $r['kategori']],
                                default => ['id' => $r['id'], 'Kelas' => $r['kod']],
                            };
                            $nama = $label . ' ' . $r['kod'];
                        ?>
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="py-3 pr-2 pl-5 font-mono text-xs font-semibold whitespace-nowrap text-slate-900"><?= esc((string) $r['kod']) ?></td>
                                <?php if ($jenis !== 'span'): ?>
                                    <td class="max-w-0 px-4 py-3 text-slate-700">
                                        <p class="break-words"><?= esc(trim((string) $r['keterangan']) ?: '—') ?></p>
                                        <p class="truncate text-xs text-slate-400 lg:hidden"><?= esc(trim(preg_replace('/\s+/', ' ', (string) $r['kumpulan']))) ?></p>
                                    </td>
                                    <td class="hidden w-1/3 max-w-0 px-4 py-3 lg:table-cell"><p class="truncate text-xs text-slate-500" title="<?= esc(trim(preg_replace('/\s+/', ' ', (string) $r['kumpulan'])), 'attr') ?>"><?= esc(trim(preg_replace('/\s+/', ' ', (string) $r['kumpulan'])) ?: '—') ?></p></td>
                                <?php endif ?>
                                <td class="w-px py-2 pr-5 pl-2">
                                    <div class="flex justify-end gap-1">
                                        <?= butang_ubah('dialog-kod', $isi, $nama) ?>
                                        <form method="post" action="<?= url_to('manager.kodbidang.padam', $jenis, (int) $r['id']) ?>" data-sahkan="Padam kod ini?" data-sahkan-teks="<?= esc($nama, 'attr') ?> tidak lagi boleh dipilih oleh pemohon. Rekod pendaftaran sedia ada tidak terjejas." data-sahkan-butang="Ya, padam" data-memuat="Sedang memadam…">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="grid size-8 cursor-pointer place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" aria-label="Padam <?= esc($nama, 'attr') ?>" title="Padam">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?= view('partials/halaman_pegawai', ['url' => $url, 'halaman' => $halaman, 'jumlahMuka' => $jumlahMuka, 'jumlah' => $jumlah, 'perHalaman' => $perHalaman, 'unit' => 'kod'], ['saveData' => false]) ?>
        <?php endif ?>
    </div>
</section>

<?php if (session('buka_dialog')): ?><div hidden data-buka-dialog-auto="<?= esc(session('buka_dialog'), 'attr') ?>"></div><?php endif ?>

<!-- ============ Dialog: tambah / kemas kini ============ -->
<?= dialog_buka('dialog-kod', 'Tambah kod ' . $label, 'Kemas kini kod ' . $label, url_to('manager.kodbidang.simpan', $jenis), KodBidangModel::JENIS[$jenis][3]) ?>
    <?php if ($jenis === 'kkm'): ?>
        <?= medan('pilih', 'bidang', 'Bidang', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pilihan' => array_combine(array_keys($kumpulan), array_map(static fn ($k, $v) => $k . ' – ' . $v, array_keys($kumpulan), $kumpulan))]) ?>
        <?= medan('text', 'subBidang', 'Sub bidang', '', ['wajib' => true, 'pemegang' => '01', 'petunjuk' => '2 digit', 'attrs' => ['maxlength' => '2', 'inputmode' => 'numeric', 'pattern' => '\d{2}']]) ?>
        <?= medan('text', 'pecahanSubBidang', 'Pecahan sub bidang', '', ['wajib' => true, 'pemegang' => '01', 'petunjuk' => '2 digit', 'attrs' => ['maxlength' => '2', 'inputmode' => 'numeric', 'pattern' => '\d{2}']]) ?>
        <?= medan('textarea', 'keterangan', 'Keterangan', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => '255', 'data-tanpa-huruf-besar' => true]]) ?>
    <?php elseif ($jenis === 'cidb'): ?>
        <?= medan('pilih', 'kategori', 'Kategori', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pilihan' => $kumpulan]) ?>
        <?= medan('text', 'pengkhususan', 'Kod pengkhususan', '', ['wajib' => true, 'pemegang' => 'CE21', 'petunjuk' => 'Huruf / nombor, maksimum 5 aksara', 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => '5']]) ?>
        <?= medan('textarea', 'deskripsi', 'Deskripsi', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => '255', 'data-tanpa-huruf-besar' => true]]) ?>
    <?php else: ?>
        <?= medan('text', 'Kelas', 'Kelas SPAN', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => '50']]) ?>
    <?php endif ?>
<?= dialog_tutup('Simpan') ?>
<?= $this->endSection() ?>
