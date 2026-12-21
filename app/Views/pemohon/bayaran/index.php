<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/**
 * Bayaran yuran pendaftaran (permohonan telah diluluskan) atau pembaharuan (tamat tempoh).
 *
 * @var array       $lb
 * @var float       $amaun
 * @var string|null $tutup   sebab pembayaran ditutup
 * @var int         $tempoh  tahun
 * @var bool        $pembaharuan
 */
$pembaharuan ??= false;
?>
<?= view('partials/pengepala_halaman', [
    'tajuk'      => $pembaharuan ? 'Bayaran Pembaharuan Pendaftaran' : 'Bayaran Yuran Pendaftaran',
    'keterangan' => $pembaharuan
        ? 'Pendaftaran syarikat telah tamat tempoh. Selepas bayaran diterima, permohonan dibuka untuk dikemas kini.'
        : 'Permohonan anda telah diluluskan. Buat bayaran untuk mengaktifkan pendaftaran syarikat.',
], ['saveData' => false]) ?>

<section class="kad dash-masuk mx-auto mt-8 max-w-2xl overflow-hidden" style="--d:120ms">
    <dl class="divide-y divide-slate-100 px-6 text-sm sm:px-8">
        <?php foreach ([
            ['Syarikat', $lb['NamaSyarikat']],
            ['No. rujukan', $lb['NoRujukan']],
            ['Perkara', $pembaharuan ? 'Yuran pembaharuan pendaftaran pembekal' : 'Yuran pendaftaran pembekal'],
            ['Tempoh sah', $tempoh . ($pembaharuan ? ' tahun, selepas pembaharuan diluluskan' : ' tahun dari tarikh bayaran')],
        ] as [$label, $nilai]): ?>
            <div class="flex items-baseline justify-between gap-6 py-4">
                <dt class="shrink-0 text-slate-500"><?= esc($label) ?></dt>
                <dd class="text-right font-semibold text-slate-900"><?= esc((string) $nilai) ?></dd>
            </div>
        <?php endforeach ?>
        <div class="flex items-baseline justify-between gap-6 py-5">
            <dt class="font-semibold text-slate-900">Jumlah bayaran</dt>
            <dd class="text-2xl font-bold text-slate-900 tabular-nums">RM <?= number_format($amaun, 2) ?></dd>
        </div>
    </dl>
    <div class="border-t border-slate-100 bg-slate-50/70 px-6 py-5 sm:px-8">
        <?php if ($tutup !== null): ?>
            <p class="rounded-2xl bg-amber-50 px-4 py-3.5 text-sm text-amber-900 ring-1 ring-amber-200/70" role="status"><?= esc($tutup) ?></p>
        <?php else: ?>
            <form method="post" action="<?= url_to('pemohon.bayaran.mula', (int) $lb['vid']) ?>"
                  data-sahkan="Teruskan ke pembayaran?" data-sahkan-teks="Anda akan dibawa ke halaman FPX untuk membayar RM <?= number_format($amaun, 2) ?>."
                  data-sahkan-butang="Ya, bayar" data-memuat="Menyediakan bil…">
                <?= csrf_field() ?>
                <button type="submit" class="btn-gelap w-full justify-center">Bayar Sekarang</button>
            </form>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
