<?php
/**
 * Bahagian 4: Maklumat pendaftaran (KKM, CIDB, SPAN, Suruhanjaya Tenaga).
 *
 * @var int   $vid
 * @var array $pd            maklumat_pendaftaran
 * @var list<array> $kkm, $cidb, $span
 * @var array $rujukanKkm    kod => keterangan
 * @var array $gredCidb      id => gred
 * @var array $kategoriCidb  id => [kod, nama]
 * @var array $pengkhususan  id => [kod, nama, kategori]
 * @var list<string> $kelasSpan
 */
$bulanP = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static fn ($t): string => ($t && $t !== '0000-00-00' && $ts = strtotime((string) $t)) ? date('j', $ts) . ' ' . $bulanP[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';

$kepala = static function (string $id, string $tajuk, string $ket, int $bil, bool $bolehUbah, string $ikon, string $butang): string {
    return '<header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 sm:px-8">'
        . '<div class="flex items-center gap-3"><span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $ikon . '"/></svg></span>'
        . '<div><h3 class="flex items-center gap-2 text-base font-semibold text-slate-900">' . esc($tajuk)
        . '<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">' . $bil . '</span></h3>'
        . '<p class="text-xs text-slate-500">' . esc($ket) . '</p></div></div>'
        . ($bolehUbah ? '<button type="button" data-buka-dialog="' . $id . '" class="btn-lembut !px-3 !py-2"><svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>' . esc($butang) . '</button>' : '')
        . '</header>';
};
$kosong = static fn (string $teks): string => '<p class="px-6 py-7 text-center text-sm text-slate-400">' . esc($teks) . '</p>';
?>
<!-- ============ KKM ============ -->
<section id="pendaftaran-kkm" class="kad scroll-mt-24 overflow-hidden">
    <?= $kepala('dialog-kkm', 'Kementerian Kewangan Malaysia (KKM)', 'Kod bidang yang didaftarkan dengan KKM. Pilihan.', count($kkm), $bolehUbah, 'M3 21h18M5 21V10M19 21V10M9 21V10M15 21V10M12 3l9 5H3l9-5Z', 'Tambah kod') ?>
    <?php if ($kkm === []): ?>
        <?= $kosong('Tiada kod bidang KKM.') ?>
    <?php else: ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($kkm as $r): ?>
                <li class="flex items-center gap-4 px-6 py-3 sm:px-8">
                    <span class="shrink-0 rounded-lg bg-sky-50 px-2.5 py-1 font-mono text-xs font-bold text-sky-700"><?= esc($r['Kod']) ?></span>
                    <p class="min-w-0 flex-1 text-sm text-slate-700"><?= esc(trim((string) $r['Bidang'])) ?></p>
                    <?php if ($bolehUbah): ?><?= butang_padam(url_to('pemohon.permohonan.pendaftaran.padam', $vid, 'kkm', $r['vrpdid']), 'Kod ' . $r['Kod']) ?><?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>

<!-- ============ CIDB ============ -->
<section id="pendaftaran-cidb" class="kad mt-6 scroll-mt-24 overflow-hidden">
    <?= $kepala('dialog-cidb', 'Lembaga Pembangunan Industri Pembinaan (CIDB)', 'Gred, kategori dan pengkhususan CIDB. Pilihan.', count($cidb), $bolehUbah, 'M2 20h20M4 20V9l8-5 8 5v11M9 20v-5h6v5', 'Tambah') ?>
    <?php if ($cidb === []): ?>
        <?= $kosong('Tiada rekod CIDB.') ?>
    <?php else: ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($cidb as $r): ?>
                <li class="flex items-center gap-4 px-6 py-3 sm:px-8">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-xs font-bold text-amber-700"><?= esc($r['Gred_text']) ?></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900"><?= esc($r['Kategori_text']) ?></p>
                        <p class="truncate text-xs text-slate-500"><?= esc($r['Pengkhususan_text']) ?></p>
                    </div>
                    <?php if ($bolehUbah): ?><?= butang_padam(url_to('pemohon.permohonan.pendaftaran.padam', $vid, 'cidb', $r['vrkid']), 'Rekod CIDB ' . $r['Gred_text']) ?><?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>

<!-- ============ SPAN ============ -->
<section id="pendaftaran-span" class="kad mt-6 scroll-mt-24 overflow-hidden">
    <?= $kepala('dialog-span', 'Suruhanjaya Perkhidmatan Air Negara (SPAN)', 'Permit SPAN yang dimiliki. Pilihan.', count($span), $bolehUbah, 'M12 2.5C9.6 5 5 11 5 14.6 5 18.7 8.1 21.5 12 21.5s7-2.8 7-6.9C19 11 14.4 5 12 2.5Z', 'Tambah permit') ?>
    <?php if ($span === []): ?>
        <?= $kosong('Tiada permit SPAN.') ?>
    <?php else: ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($span as $r): ?>
                <?php $luput = $r['SahSehingga'] && $r['SahSehingga'] < date('Y-m-d'); ?>
                <li class="flex items-center gap-4 px-6 py-3 sm:px-8">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-cyan-50 text-xs font-bold text-cyan-700"><?= esc($r['Kelas']) ?></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-mono text-sm font-semibold text-slate-900"><?= esc($r['NoPermit']) ?></p>
                        <p class="text-xs <?= $luput ? 'font-semibold text-rose-600' : 'text-slate-500' ?>"><?= $luput ? 'Tamat tempoh pada ' : 'Sah hingga ' ?><?= esc($tarikh($r['SahSehingga'])) ?></p>
                    </div>
                    <?php if ($bolehUbah): ?><?= butang_padam(url_to('pemohon.permohonan.pendaftaran.padam', $vid, 'span', $r['vrpid']), 'Permit ' . $r['NoPermit']) ?><?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>

<!-- ============ Suruhanjaya Tenaga ============ -->
<form id="borang-bahagian" method="post" action="<?= url_to('pemohon.permohonan.pendaftaran', $vid, 'st') ?>" novalidate data-pantau-ubah>
    <?= csrf_field() ?>
    <section id="pendaftaran-st" class="kad mt-6 scroll-mt-24">
        <header class="flex items-center gap-3 border-b border-slate-100 px-6 py-4 sm:px-8">
            <span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"/></svg></span>
            <div><h3 class="text-base font-semibold text-slate-900">Lesen Suruhanjaya Tenaga (ST)</h3><p class="text-xs text-slate-500">Wajib dijawab.</p></div>
        </header>
        <div class="grid gap-5 p-6 sm:grid-cols-2 sm:px-8">
            <?= medan_radio('ST', 'Mempunyai lesen Suruhanjaya Tenaga?', ['1' => 'Ya', '0' => 'Tidak'], $pd['ST'] ?? '', ['wajib' => true, 'lebar' => 'sm:col-span-2']) ?>
            <div class="grid gap-5 rounded-2xl bg-slate-50/80 p-5 ring-1 ring-slate-100 sm:col-span-2 sm:grid-cols-2" data-tunjuk-jika="ST=1">
                <?= medan('text', 'NoLesenST', 'No. lesen ST', $pd['NoLesenST'] ?? '', ['wajib' => true, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
                <?= medan('date', 'SahTempohHinggaTNB', 'Tarikh tamat lesen', ($pd['SahTempohHinggaTNB'] ?? '') === '0000-00-00' ? '' : ($pd['SahTempohHinggaTNB'] ?? ''), ['wajib' => true]) ?>
                <?= medan_radio('KelasTNB', 'Kelas', ['A' => 'Kelas A', 'B' => 'Kelas B', 'C' => 'Kelas C', 'D' => 'Kelas D'], $pd['KelasTNB'] ?? '', ['wajib' => true, 'lebar' => 'sm:col-span-2']) ?>
            </div>
        </div>
    </section>
</form>

<?= view('pemohon/permohonan/_tindakan', ['vid' => $vid, 'slug' => $slug, 'bahagian' => $bahagian, 'bolehUbah' => $bolehUbah, 'borang' => 'borang-bahagian'], ['saveData' => false]) ?>

<?php if ($bolehUbah): ?>
    <!-- ============ Dialog ============ -->
    <?= dialog_buka('dialog-kkm', 'Tambah kod bidang KKM', 'Tambah kod bidang KKM', url_to('pemohon.permohonan.pendaftaran', $vid, 'kkm'), 'Taip kod atau nama bidang, kemudian pilih daripada senarai.') ?>
        <?= medan('text', 'kkm_kod', 'Kod bidang', '', [
            'wajib' => true, 'lebar' => 'sm:col-span-2', 'pemegang' => 'Contoh: 221401 atau "kumbahan"',
            'attrs' => ['list' => 'senarai-kkm', 'autocomplete' => 'off', 'data-tanpa-huruf-besar' => true],
        ]) ?>
        <datalist id="senarai-kkm">
            <?php foreach ($rujukanKkm as $kod => $ket): ?>
                <option value="<?= esc($kod . ' — ' . $ket, 'attr') ?>"></option>
            <?php endforeach ?>
        </datalist>
    <?= dialog_tutup('Tambah') ?>

    <?= dialog_buka('dialog-cidb', 'Tambah rekod CIDB', 'Tambah rekod CIDB', url_to('pemohon.permohonan.pendaftaran', $vid, 'cidb')) ?>
        <?= medan('pilih', 'cidb_gred', 'Gred', '', ['wajib' => true, 'pilihan' => $gredCidb]) ?>
        <?= medan('pilih', 'cidb_kategori', 'Kategori', '', [
            'wajib' => true, 'attrs' => ['data-tapis-sasaran' => 'f-cidb_pengkhususan'],
            'pilihan' => array_map(static fn (array $k): string => $k['kod'] . ' — ' . $k['nama'], $kategoriCidb),
        ]) ?>
        <?= medan('pilih', 'cidb_pengkhususan', 'Pengkhususan', '', [
            'wajib' => true, 'lebar' => 'sm:col-span-2', 'pemegang' => '— Pilih kategori dahulu —',
            'pilihan' => array_map(static fn (array $p): array => ['label' => $p['kod'] . ' — ' . $p['nama'], 'attrs' => ['data-induk' => $p['kategori']]], $pengkhususan),
        ]) ?>
    <?= dialog_tutup('Tambah') ?>

    <?= dialog_buka('dialog-span', 'Tambah permit SPAN', 'Tambah permit SPAN', url_to('pemohon.permohonan.pendaftaran', $vid, 'span')) ?>
        <?= medan('pilih', 'span_kelas', 'Kelas permit', '', ['wajib' => true, 'pilihan' => array_combine($kelasSpan, $kelasSpan)]) ?>
        <?= medan('date', 'span_tarikh', 'Sah hingga', '', ['wajib' => true]) ?>
        <?= medan('text', 'span_permit', 'No. permit', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pemegang' => 'Contoh: SPAN/C3(A)/2025/006687', 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
    <?= dialog_tutup('Tambah') ?>
<?php endif ?>
