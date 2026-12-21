<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/**
 * @var array      $bil
 * @var array|null $lb
 */
$tarikh = static fn ($t, string $f = 'd/m/Y'): string => is_string($t) && $t > '1000-01-01' && ($ts = strtotime($t)) ? date($f, $ts) : '—';
$pembaharuan = (int) ($bil['Jenis'] ?? 1) === \App\Models\BayaranModel::JENIS_PEMBAHARUAN;
$bolehKemaskini = $pembaharuan && (int) ($lb['status'] ?? 0) === \App\Libraries\StatusPermohonan::BAHARU_KEMASKINI;
?>
<section class="kad dash-masuk mx-auto mt-8 max-w-2xl overflow-hidden">
    <div class="px-6 pt-10 pb-6 text-center sm:px-8">
        <span class="mx-auto grid size-16 place-items-center rounded-full bg-emerald-500 text-white shadow-lg shadow-emerald-500/30">
            <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
        </span>
        <h1 class="mt-5 text-xl font-bold text-slate-900">Bayaran diterima</h1>
        <?php if (str_starts_with((string) $bil['NoResit'], 'SIM')): ?>
            <p class="mt-1 text-sm font-semibold text-amber-700">Resit simulasi — bukan bayaran sebenar</p>
        <?php endif ?>
    </div>
    <dl class="divide-y divide-slate-100 border-t border-slate-100 px-6 text-sm sm:px-8">
        <?php foreach ([
            ['No. resit', $bil['NoResit'] ?: '—'],
            ['Tarikh bayaran', $tarikh($bil['TarikhMasa'], 'd/m/Y, h:i A')],
            ['Syarikat', $bil['NamaSyarikat']],
            ['No. rujukan', $bil['NoRujukan']],
            ['No. sijil', ($lb['NoSijil'] ?? '') ?: '—'],
            ...($pembaharuan ? [['Perkara', 'Yuran pembaharuan']] : [['Sah sehingga', $tarikh($lb['TarikhTamat'] ?? null)]]),
            ['Jumlah', 'RM ' . number_format((float) $bil['Caj'], 2)],
        ] as [$label, $nilai]): ?>
            <div class="flex items-baseline justify-between gap-6 py-3.5">
                <dt class="shrink-0 text-slate-500"><?= esc($label) ?></dt>
                <dd class="text-right font-semibold text-slate-900"><?= esc((string) $nilai) ?></dd>
            </div>
        <?php endforeach ?>
    </dl>
    <div class="flex flex-wrap justify-center gap-3 border-t border-slate-100 bg-slate-50/70 px-6 py-5 print:hidden">
        <a href="<?= url_to('pemohon.bayaran.resit.cetak', (int) $bil['bid']) ?>" target="_blank" rel="noopener" class="btn-lembut">Cetak Resit Rasmi<span class="sr-only"> (tab baharu)</span></a>
        <a href="<?= url_to('pemohon.dashboard') ?>" class="<?= $bolehKemaskini ? 'btn-lembut' : 'btn-gelap' ?>">Kembali ke Dashboard</a>
        <?php if ($bolehKemaskini): ?>
            <a href="<?= url_to('pemohon.permohonan', (int) $bil['vid']) ?>" class="btn-gelap">Kemas Kini Permohonan</a>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
