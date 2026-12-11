<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/** @var array $syarikat */
$bulanP = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static fn (?string $ymd): string => ($ymd && $ymd !== '0000-00-00' && $ts = strtotime($ymd)) ? date('j', $ts) . ' ' . $bulanP[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
?>
<?= view('partials/pengepala_halaman', [
    'tajuk'      => 'Permohonan',
    'keterangan' => 'No. rujukan ' . $syarikat['NoRujukan'] . ' · ' . $syarikat['NamaSyarikat'],
], ['saveData' => false]) ?>

<section class="dash-masuk kad mt-8 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-ringkasan">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-6 sm:px-8">
        <div class="flex items-center gap-4">
            <span class="grid size-12 place-items-center rounded-2xl bg-slate-100 text-lg font-bold text-slate-600"><?= esc($syarikat['kod_kategori'] ?: '—') ?></span>
            <div>
                <h2 id="tajuk-ringkasan" class="text-lg font-bold text-slate-900"><?= esc($syarikat['NamaSyarikat']) ?></h2>
                <p class="text-sm text-slate-500"><?= esc($syarikat['nama_kategori'] ?? '') ?></p>
            </div>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
            <span class="size-1.5 rounded-full bg-slate-400" aria-hidden="true"></span><?= esc($syarikat['nama_status'] ?? 'Belum Hantar') ?>
        </span>
    </div>
    <dl class="grid gap-x-8 gap-y-5 p-6 text-sm sm:grid-cols-3 sm:px-8">
        <?php foreach ([
            ['No. rujukan', $syarikat['NoRujukan']],
            ['No. syarikat', $syarikat['NoROC']],
            ['No. syarikat format baru', $syarikat['NoROCBaru']],
            ['No. TIN', $syarikat['NoTIN']],
            ['Jenis pendaftaran', $syarikat['nama_jenis'] ?? ''],
            ['Tarikh daftar', $tarikh($syarikat['TarikhPendaftaran'])],
        ] as [$label, $nilai]): ?>
            <div class="min-w-0">
                <dt class="text-xs text-slate-400"><?= esc($label) ?></dt>
                <dd class="mt-1 truncate font-medium text-slate-800"><?= esc((string) ($nilai ?: '—')) ?></dd>
            </div>
        <?php endforeach ?>
    </dl>
</section>

<div class="dash-masuk mt-6 rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center" style="--d:200ms">
    <span class="ikon-lembut mx-auto size-12 !rounded-2xl">
        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h4"/></svg>
    </span>
    <h3 class="mt-4 text-base font-semibold text-slate-900">Borang permohonan</h3>
    <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Bahagian borang permohonan sedang dibangunkan.</p>
</div>
<?= $this->endSection() ?>
