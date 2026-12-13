<?php
/**
 * Bahagian 2: Maklumat perniagaan.
 *
 * @var int   $vid
 * @var array $lb
 * @var array $pn          maklumat_perniagaan
 * @var array $bank        id => nama
 * @var array $jenisKerja  id => nama
 * @var array $senarai     jenis => list<array>
 */
$bulanP = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static fn ($t): string => ($t && $t !== '0000-00-00' && $ts = strtotime((string) $t)) ? date('j', $ts) . ' ' . $bulanP[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
$rm     = static fn ($v): string => is_numeric($v) ? 'RM ' . number_format((float) $v, 2) : (trim((string) $v) !== '' ? (string) $v : '—');
$wajibPengarah = in_array((string) $lb['JenisOrganisasi'], \App\Models\PermohonanModel::ORG_BERPENGARAH, true);

$ikonSenarai = [
    'pemilik-saham' => 'M21 12a9 9 0 1 1-9-9v9h9Zm-5-9.5A9 9 0 0 1 21.5 8H16V2.5Z',
    'pengarah'      => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 10v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
    'projek'        => 'M2 20h20M5 20V8l7-5 7 5v12M9 20v-6h6v6',
    'pelanggan'     => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
];

/**
 * Kepala kad senarai.
 * Senarai wajib: tajuk bertanda *, dan amaran merah dipaparkan selagi senarai masih kosong.
 */
$kepalaSenarai = static function (string $jenis, string $tajuk, string $ket, bool $wajib, bool $kosong, bool $bolehUbah, string $ikon): string {
    $nota = $wajib && $kosong
        ? '<span class="font-medium text-rose-500">Wajib sekurang-kurangnya satu.</span>'
        : esc($ket);

    return '<header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 sm:px-8">'
        . '<div class="flex items-center gap-3"><span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $ikon . '"/></svg></span>'
        . '<div><h3 class="text-base font-semibold text-slate-900">' . esc($tajuk)
        . ($wajib ? ' <span class="text-rose-500" aria-hidden="true">*</span><span class="sr-only">(wajib)</span>' : '') . '</h3>'
        . '<p class="text-xs text-slate-500">' . $nota . '</p></div></div>'
        . ($bolehUbah ? '<button type="button" data-buka-dialog="dialog-' . $jenis . '" class="btn-lembut !px-3 !py-2"><svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>Tambah</button>' : '')
        . '</header>';
};
$kosong = static fn (string $teks): string => '<p class="flex items-center justify-center gap-2 px-6 py-8 text-center text-sm text-slate-400"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/></svg>' . esc($teks) . '</p>';
?>
<!-- ============ Kewangan ============ -->
<form id="borang-bahagian" method="post" action="<?= url_to('pemohon.permohonan.perniagaan', $vid) ?>" novalidate data-pantau-ubah data-simpan="Simpan maklumat kewangan?">
    <?= csrf_field() ?>
    <section class="kad">
        <header class="flex items-center gap-3 border-b border-slate-100 px-6 py-4 sm:px-8">
            <span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 7h20v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7Zm0 0 1-3h18l1 3M16 14h2"/></svg></span>
            <div><h3 class="text-base font-semibold text-slate-900">Kewangan syarikat</h3><p class="text-xs text-slate-500">Maklumat kewangan dan akaun bank utama</p></div>
        </header>
        <div class="grid gap-5 p-6 sm:grid-cols-2 sm:px-8">
            <?= medan('wang', 'DaganganTahunanSyarikat', 'Dagangan tahunan', $pn['DaganganTahunanSyarikat'] ?? '', ['wajib' => true, 'pemegang' => '0.00']) ?>
            <?= medan('wang', 'ModalBerbayar', 'Modal berbayar', $pn['ModalBerbayar'] ?? '', ['wajib' => true, 'pemegang' => '0.00']) ?>
            <?= medan('pilih', 'BankUtama', 'Bank utama', $pn['BankUtama'] ?? '', ['wajib' => true, 'pilihan' => $bank]) ?>
            <?= medan('text', 'cawanganBank', 'Cawangan bank', $pn['cawanganBank'] ?? '', ['wajib' => true, 'pemegang' => 'Contoh: Kuantan', 'attrs' => ['maxlength' => 100]]) ?>
            <?= medan('text', 'NoAkaun', 'No. akaun bank', $pn['NoAkaun'] ?? '', ['wajib' => true, 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 30, 'autocomplete' => 'off']]) ?>
            <?= medan('peratus', 'PeratusanMilikBumiputra', 'Peratusan milik Bumiputera', $pn['PeratusanMilikBumiputra'] ?? '', ['wajib' => true, 'pemegang' => '0 - 100']) ?>
            <?= medan_radio('KemudahanKredit', 'Kemudahan kredit', ['Ya' => 'Ya', 'Tidak' => 'Tidak'], $pn['KemudahanKredit'] ?? '', ['wajib' => true]) ?>
            <?= medan_radio('TarafBumiputra', 'Taraf Bumiputera', ['Ya' => 'Ya', 'Tidak' => 'Tidak'], $pn['TarafBumiputra'] ?? '', ['wajib' => true]) ?>
        </div>
    </section>
</form>

<!-- ============ Pemilik saham ============ -->
<?php $rows = $senarai['pemilik-saham']; $jumlahSaham = array_sum(array_map(static fn (array $r): float => (float) $r['Pegangan'], $rows)); ?>
<section id="senarai-pemilik-saham" class="kad mt-6 scroll-mt-24 overflow-hidden">
    <?= $kepalaSenarai('pemilik-saham', 'Pemilik saham', 'Individu atau syarikat yang memegang saham.', true, $rows === [], $bolehUbah, $ikonSenarai['pemilik-saham']) ?>
    <?php if ($rows === []): ?>
        <?= $kosong('Belum ada pemilik saham.') ?>
    <?php else: ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($rows as $r): ?>
                <li class="flex items-center gap-4 px-6 py-3.5 sm:px-8">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900"><?= esc($r['Nama']) ?></p>
                        <p class="truncate text-xs text-slate-500"><?= esc($r['ICNo']) ?> · <?= esc($r['Jawatan']) ?></p>
                    </div>
                    <span class="shrink-0 rounded-lg bg-sky-50 px-2.5 py-1 text-sm font-bold text-sky-700 tabular-nums"><?= esc(rtrim(rtrim(number_format((float) $r['Pegangan'], 2), '0'), '.')) ?>%</span>
                    <?php if ($bolehUbah): ?>
                        <div class="flex shrink-0 items-center">
                            <?= butang_ubah('dialog-pemilik-saham', ['id' => $r['vbsid'], 'ps_nama' => $r['Nama'], 'ps_ic' => $r['ICNo'], 'ps_jawatan' => $r['Jawatan'], 'ps_pegangan' => $r['Pegangan']], $r['Nama']) ?>
                            <?= butang_padam(url_to('pemohon.permohonan.senarai.padam', $vid, 'pemilik-saham', $r['vbsid']), $r['Nama']) ?>
                        </div>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
        <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/70 px-6 py-3 text-sm sm:px-8">
            <span class="text-slate-500">Jumlah pegangan</span>
            <span class="font-bold tabular-nums <?= $jumlahSaham > 100 ? 'text-rose-600' : 'text-slate-900' ?>">
                <?= esc(rtrim(rtrim(number_format($jumlahSaham, 2), '0'), '.')) ?>%<?= $jumlahSaham > 100 ? ' — melebihi 100%' : '' ?>
            </span>
        </div>
    <?php endif ?>
</section>

<!-- ============ Pengarah ============ -->
<?php $rows = $senarai['pengarah'] ?>
<section id="senarai-pengarah" class="kad mt-6 scroll-mt-24 overflow-hidden">
    <?= $kepalaSenarai('pengarah', 'Pengarah', $wajibPengarah ? 'Ahli lembaga pengarah syarikat.' : 'Ahli lembaga pengarah syarikat. Pilihan.', $wajibPengarah, $rows === [], $bolehUbah, $ikonSenarai['pengarah']) ?>
    <?php if ($rows === []): ?>
        <?= $kosong('Belum ada pengarah.') ?>
    <?php else: ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($rows as $r): ?>
                <li class="flex items-center gap-4 px-6 py-3.5 sm:px-8">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900"><?= esc($r['Nama']) ?></p>
                        <p class="truncate text-xs text-slate-500"><?= esc($r['ICNo']) ?> · <?= esc($r['Jawatan']) ?></p>
                    </div>
                    <?php if ($bolehUbah): ?>
                        <div class="flex shrink-0 items-center">
                            <?= butang_ubah('dialog-pengarah', ['id' => $r['vbpid'], 'pg_nama' => $r['Nama'], 'pg_ic' => $r['ICNo'], 'pg_jawatan' => $r['Jawatan']], $r['Nama']) ?>
                            <?= butang_padam(url_to('pemohon.permohonan.senarai.padam', $vid, 'pengarah', $r['vbpid']), $r['Nama']) ?>
                        </div>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>

<!-- ============ Projek utama ============ -->
<?php $rows = $senarai['projek'] ?>
<section id="senarai-projek" class="kad mt-6 scroll-mt-24 overflow-hidden">
    <?= $kepalaSenarai('projek', 'Projek utama', 'Projek yang pernah atau sedang dilaksanakan. Pilihan.', false, $rows === [], $bolehUbah, $ikonSenarai['projek']) ?>
    <?php if ($rows === []): ?>
        <?= $kosong('Belum ada projek.') ?>
    <?php else: ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($rows as $r): ?>
                <li class="flex items-start gap-4 px-6 py-4 sm:px-8">
                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-2 text-sm font-semibold text-slate-900"><?= esc($r['JenisProjek']) ?></p>
                        <p class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500">
                            <span><?= esc($jenisKerja[$r['JenisKerja']] ?? $r['JenisKerja']) ?></span>
                            <span><?= esc($r['Pemaju']) ?></span>
                            <span class="font-semibold text-slate-700 tabular-nums"><?= esc($rm($r['NilaiRM'])) ?></span>
                            <span><?= esc($tarikh($r['Mula'])) ?> – <?= esc($tarikh($r['Siap'])) ?></span>
                        </p>
                    </div>
                    <?php if ($bolehUbah): ?>
                        <div class="flex shrink-0 items-center">
                            <?= butang_ubah('dialog-projek', ['id' => $r['vbpjid'], 'pj_jenis' => $r['JenisProjek'], 'pj_kerja' => $r['JenisKerja'], 'pj_pemaju' => $r['Pemaju'], 'pj_nilai' => $r['NilaiRM'], 'pj_mula' => $r['Mula'], 'pj_siap' => $r['Siap']], 'projek') ?>
                            <?= butang_padam(url_to('pemohon.permohonan.senarai.padam', $vid, 'projek', $r['vbpjid']), 'Projek ini') ?>
                        </div>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>

<!-- ============ Pelanggan utama ============ -->
<?php $rows = $senarai['pelanggan'] ?>
<section id="senarai-pelanggan" class="kad mt-6 scroll-mt-24 overflow-hidden">
    <?= $kepalaSenarai('pelanggan', 'Pelanggan utama', 'Pelanggan atau syarikat yang pernah berurusan. Pilihan.', false, $rows === [], $bolehUbah, $ikonSenarai['pelanggan']) ?>
    <?php if ($rows === []): ?>
        <?= $kosong('Belum ada pelanggan.') ?>
    <?php else: ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($rows as $r): ?>
                <li class="flex items-center gap-4 px-6 py-3.5 sm:px-8">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900"><?= esc($r['Nama']) ?></p>
                        <p class="line-clamp-2 text-xs text-slate-500"><?= esc($r['Projek']) ?></p>
                    </div>
                    <?php if ($bolehUbah): ?>
                        <div class="flex shrink-0 items-center">
                            <?= butang_ubah('dialog-pelanggan', ['id' => $r['vbpgid'], 'pl_nama' => $r['Nama'], 'pl_projek' => $r['Projek']], $r['Nama']) ?>
                            <?= butang_padam(url_to('pemohon.permohonan.senarai.padam', $vid, 'pelanggan', $r['vbpgid']), $r['Nama']) ?>
                        </div>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>

<?= view('pemohon/permohonan/_tindakan', ['vid' => $vid, 'slug' => $slug, 'bahagian' => $bahagian, 'bolehUbah' => $bolehUbah, 'borang' => 'borang-bahagian'], ['saveData' => false]) ?>

<?php if ($bolehUbah): ?>
    <!-- ============ Dialog ============ -->
    <?= dialog_buka('dialog-pemilik-saham', 'Tambah pemilik saham', 'Kemas kini pemilik saham', url_to('pemohon.permohonan.senarai', $vid, 'pemilik-saham')) ?>
        <?= medan('text', 'ps_nama', 'Nama penuh', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => 255]]) ?>
        <?= medan('text', 'ps_ic', 'No. kad pengenalan / pasport', '', ['wajib' => true, 'pemegang' => '800101-06-5555', 'attrs' => ['maxlength' => 50]]) ?>
        <?= medan('peratus', 'ps_pegangan', 'Pegangan saham', '', ['wajib' => true, 'pemegang' => '0 - 100']) ?>
        <?= medan('text', 'ps_jawatan', 'Jawatan', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pemegang' => 'Contoh: Pengarah', 'attrs' => ['maxlength' => 255]]) ?>
    <?= dialog_tutup() ?>

    <?= dialog_buka('dialog-pengarah', 'Tambah pengarah', 'Kemas kini pengarah', url_to('pemohon.permohonan.senarai', $vid, 'pengarah')) ?>
        <?= medan('text', 'pg_nama', 'Nama penuh', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => 255]]) ?>
        <?= medan('text', 'pg_ic', 'No. kad pengenalan / pasport', '', ['wajib' => true, 'pemegang' => '800101-06-5555', 'attrs' => ['maxlength' => 50]]) ?>
        <?= medan('text', 'pg_jawatan', 'Jawatan', '', ['wajib' => true, 'pemegang' => 'Contoh: Pengarah Urusan', 'attrs' => ['maxlength' => 25]]) ?>
    <?= dialog_tutup() ?>

    <?= dialog_buka('dialog-projek', 'Tambah projek utama', 'Kemas kini projek utama', url_to('pemohon.permohonan.senarai', $vid, 'projek')) ?>
        <?= medan('textarea', 'pj_jenis', 'Nama / jenis projek', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'baris' => 2, 'attrs' => ['maxlength' => 255]]) ?>
        <?= medan('pilih', 'pj_kerja', 'Jenis kerja', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pilihan' => $jenisKerja]) ?>
        <?= medan('text', 'pj_pemaju', 'Pemaju / klien', '', ['wajib' => true, 'attrs' => ['maxlength' => 100]]) ?>
        <?= medan('wang', 'pj_nilai', 'Nilai projek', '', ['wajib' => true, 'pemegang' => '0.00']) ?>
        <?= medan('date', 'pj_mula', 'Tarikh mula', '', ['wajib' => true]) ?>
        <?= medan('date', 'pj_siap', 'Tarikh siap', '', ['wajib' => true]) ?>
    <?= dialog_tutup() ?>

    <?= dialog_buka('dialog-pelanggan', 'Tambah pelanggan utama', 'Kemas kini pelanggan utama', url_to('pemohon.permohonan.senarai', $vid, 'pelanggan')) ?>
        <?= medan('text', 'pl_nama', 'Nama pelanggan / syarikat', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => 255]]) ?>
        <?= medan('textarea', 'pl_projek', 'Projek / perkhidmatan yang dijalankan', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'baris' => 2, 'attrs' => ['maxlength' => 255]]) ?>
    <?= dialog_tutup() ?>
<?php endif ?>
