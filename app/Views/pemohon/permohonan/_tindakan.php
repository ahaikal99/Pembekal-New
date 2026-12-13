<?php
/**
 * Bar tindakan terapung di bawah setiap bahagian.
 *
 * @var int         $vid
 * @var string      $slug
 * @var array       $bahagian
 * @var bool        $bolehUbah
 * @var string|null $borang  id borang utama bahagian (null jika tiada borang untuk disimpan)
 * @var string|null $labelSimpan  label butang simpan (lalai "Simpan")
 */
$borang ??= null;
$labelSimpan ??= null;
$slugs   = array_keys($bahagian);
$i       = (int) array_search($slug, $slugs, true);
$sebelum = $slugs[$i - 1] ?? null;
$selepas = $slugs[$i + 1] ?? null;
$simpan  = $borang !== null && $bolehUbah;
$anak    = '<svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-4.22a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>';
?>
<div class="sticky bottom-4 z-30 mt-8">
    <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white/90 p-2.5 shadow-[0_12px_32px_-12px_rgba(15,23,42,.28)] backdrop-blur">
        <?php if ($sebelum !== null): ?>
            <a href="<?= url_to('pemohon.permohonan.bahagian', $vid, $sebelum) ?>" class="btn-lembut !px-3 sm:!px-4">
                <svg class="size-4 rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-4.22a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                <span class="hidden sm:inline">Sebelumnya</span><span class="sr-only sm:hidden">Sebelumnya</span>
            </a>
        <?php else: ?>
            <a href="<?= url_to('pemohon.dashboard') ?>" class="btn-lembut !px-3 sm:!px-4">Dashboard</a>
        <?php endif ?>

        <div class="flex items-center gap-2">
            <?php if ($simpan): ?>
                <button type="submit" form="<?= esc($borang, 'attr') ?>" class="<?= $selepas === null ? 'btn-gelap' : 'btn-lembut' ?>">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $labelSimpan !== null ? '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"/>' : '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8M7 3v5h8"/>' ?></svg>
                    <?= esc($labelSimpan ?? 'Simpan') ?>
                </button>
                <?php if ($selepas !== null): ?>
                    <button type="submit" form="<?= esc($borang, 'attr') ?>" name="seterusnya" value="1" class="btn-gelap">
                        <span class="hidden sm:inline">Simpan &amp; Seterusnya</span><span class="sm:hidden">Seterusnya</span>
                        <?= $anak ?>
                    </button>
                <?php endif ?>
            <?php elseif ($selepas !== null): ?>
                <a href="<?= url_to('pemohon.permohonan.bahagian', $vid, $selepas) ?>" class="btn-gelap">
                    <span class="hidden sm:inline">Seterusnya: <?= esc($bahagian[$selepas][0]) ?></span><span class="sm:hidden">Seterusnya</span>
                    <?= $anak ?>
                </a>
            <?php endif ?>
            <?php if ($selepas === null && ! $simpan): ?>
                <a href="<?= url_to('pemohon.dashboard') ?>" class="btn-gelap">Kembali ke Dashboard</a>
            <?php endif ?>
        </div>
    </div>
</div>
