<?php
/**
 * Bahagian tambahan (paling depan): notis pembaharuan pendaftaran yang tamat tempoh.
 *
 * @var int   $vid
 * @var array $lb
 * @var array $bahagian
 * @var bool  $bolehUbah
 * @var bool  $perluBaharui  false = bayaran pembaharuan telah diterima
 * @var float $amaun
 */
$tamat  = (string) ($lb['TarikhTamat'] ?? '');
$tarikh = $tamat > '1000-01-01' && ($ts = strtotime($tamat)) ? date('d/m/Y', $ts) : '—';
?>
<?php if ($perluBaharui): ?>
    <section class="kad overflow-hidden ring-1 ring-red-200">
        <div class="flex items-start gap-4 bg-red-50 px-6 py-6 sm:px-8" role="alert">
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-red-600 text-white">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
            </span>
            <div>
                <h3 class="text-lg font-bold text-red-900">Pendaftaran syarikat anda telah tamat tempoh</h3>
                <p class="mt-1 text-sm leading-relaxed text-red-900/85">Sila perbaharui pendaftaran untuk kekal sebagai pembekal berdaftar Pengurusan Air Pahang Berhad.</p>
            </div>
        </div>
        <dl class="divide-y divide-slate-100 px-6 text-sm sm:px-8">
            <?php foreach ([
                ['No. sijil', trim((string) ($lb['NoSijil'] ?? '')) ?: '—'],
                ['Tarikh tamat', $tarikh],
                ['Yuran pembaharuan', 'RM ' . number_format($amaun, 2)],
            ] as [$label, $nilai]): ?>
                <div class="flex items-baseline justify-between gap-6 py-4">
                    <dt class="text-slate-500"><?= esc($label) ?></dt>
                    <dd class="text-right font-semibold text-slate-900 tabular-nums"><?= esc($nilai) ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
        <div class="border-t border-slate-100 bg-slate-50/70 px-6 py-6 sm:px-8">
            <p class="text-sm font-semibold text-slate-900">Cara memperbaharui</p>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                <li>Buat bayaran yuran pembaharuan.</li>
                <li>Semak dan kemas kini maklumat serta dokumen syarikat.</li>
                <li>Isi semula Senarai Semak. Jawapan terdahulu dikosongkan selepas bayaran.</li>
                <li>Hantar permohonan dan serahkan dokumen fizikal ke kaunter PAIP.</li>
            </ol>
            <a href="<?= url_to('pemohon.bayaran', $vid) ?>" class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">Bayar Pembaharuan</a>
        </div>
    </section>
<?php else: ?>
    <section class="kad px-6 py-8 sm:px-8" role="status">
        <h3 class="text-lg font-bold text-emerald-800">Bayaran pembaharuan telah diterima</h3>
        <p class="mt-1 text-sm leading-relaxed text-slate-600"><?= $bolehUbah ? 'Sila semak dan kemas kini maklumat serta dokumen syarikat, lengkapkan Senarai Semak, kemudian hantar permohonan.' : 'Permohonan pembaharuan telah dihantar dan sedang diproses oleh PAIP.' ?></p>
    </section>
<?php endif ?>

<?= view('pemohon/permohonan/_tindakan', ['vid' => $vid, 'slug' => 'pembaharuan', 'bahagian' => $bahagian, 'bolehUbah' => $bolehUbah], ['saveData' => false]) ?>
