<?php
/**
 * Bahagian 5: Senarai semak dokumen sokongan.
 *
 * @var int   $vid
 * @var array $semak   maklumat_semak
 * @var array<string,bool> $status
 */
use App\Models\PermohonanModel;

$semuaLengkap = ! in_array(false, $status, true);
// Dokumen yang borangnya disediakan oleh sistem (dicetak, ditandatangani & diserahkan ke kaunter)
// PerakuanPendaftaran: dicetak dengan maklumat syarikat; IkrarRasuah: templat rasmi PDF untuk dimuat turun & diisi
$borangCetak = ['PerakuanPendaftaran' => 'perakuan'];
$borangMuatTurun = ['IkrarRasuah' => 'assets/dokumen/ikrar-bebas-rasuah.pdf'];
$ikonMuatTurun = 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Zm10 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z';
$ikonCetak   = 'M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z';
?>
<?php if ($semuaLengkap): ?>
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4" role="status">
        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-emerald-500 text-white">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
        </span>
        <div class="text-sm">
            <p class="font-semibold text-emerald-900">Semua bahagian telah dilengkapkan</p>
            <p class="mt-0.5 text-emerald-800">Terima kasih. Sila pastikan semua maklumat adalah tepat.</p>
        </div>
    </div>
<?php else: ?>
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-sky-100 bg-sky-50/60 px-5 py-4 text-sm text-sky-900">
        <svg class="mt-0.5 size-4 shrink-0 text-sky-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></svg>
        <p>Nyatakan sama ada setiap dokumen akan diserahkan secara fizikal ke kaunter PAIP. Pilih <strong>Ya</strong> atau <strong>Tidak</strong> bagi setiap dokumen.</p>
    </div>
<?php endif ?>

<div class="mb-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 sm:flex-row sm:items-center">
    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-slate-900 text-white">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikonCetak ?>"/></svg>
    </span>
    <p class="flex-1 text-sm text-slate-600"><span class="font-semibold text-slate-900">Borang disediakan.</span> <em>Perakuan Pendaftaran</em> boleh dicetak dan <em>Ikrar Bebas Rasuah</em> boleh dipapar dan dimuat turun daripada senarai di bawah. Isi, tandatangan dan cop borang tersebut sebelum diserahkan ke kaunter PAIP.</p>
</div>

<form id="borang-bahagian" method="post" action="<?= url_to('pemohon.permohonan.semak', $vid) ?>" novalidate data-pantau-ubah data-simpan="Simpan senarai semak?" class="space-y-6">
    <?= csrf_field() ?>
    <?php foreach (PermohonanModel::SEMAK as $kod => [$tajuk, $ket, $medan]): ?>
        <?php $dijawab = count(array_filter(array_keys($medan), static fn (string $m): bool => in_array((string) ($semak[$m] ?? ''), ['0', '1'], true))); ?>
        <section class="kad overflow-hidden" data-kumpulan-semak>
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 sm:px-8">
                <div>
                    <h3 class="text-base font-semibold text-slate-900"><?= esc($tajuk) ?></h3>
                    <p class="text-xs text-slate-500"><?= esc($ket) ?></p>
                </div>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $dijawab === count($medan) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>" data-kiraan-semak data-jumlah="<?= count($medan) ?>">
                    <?= $dijawab ?>/<?= count($medan) ?> dijawab
                </span>
            </header>
            <ol class="divide-y divide-slate-100" role="list">
                <?php $n = 0; foreach ($medan as $m => $label): $n++; ?>
                    <?php $nilai = borang_nilai($m, $semak[$m] ?? ''); ?>
                    <li class="flex flex-col gap-3 px-6 py-3.5 sm:flex-row sm:items-center sm:px-8">
                        <span class="hidden size-7 shrink-0 place-items-center rounded-lg bg-slate-100 text-xs font-bold text-slate-500 sm:grid"><?= $n ?></span>
                        <div class="min-w-0 flex-1">
                            <p id="label-<?= $m ?>" class="text-sm text-slate-700"><?= esc($label) ?></p>
                            <?php if (isset($borangCetak[$m])): ?>
                                <a href="<?= url_to('pemohon.permohonan.cetak.borang', $vid, $borangCetak[$m]) ?>" target="_blank" rel="noopener"
                                   class="mt-1.5 inline-flex items-center gap-1.5 rounded-lg bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 ring-1 ring-sky-200 transition hover:bg-sky-100">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikonCetak ?>"/></svg>
                                    Cetak borang<span class="sr-only"> <?= esc($label) ?> (tab baharu)</span>
                                </a>
                            <?php elseif (isset($borangMuatTurun[$m])): ?>
                                <a href="<?= base_url($borangMuatTurun[$m]) ?>" target="_blank" rel="noopener" title="Papar borang dahulu, kemudian muat turun atau cetak daripada paparan PDF"
                                   class="mt-1.5 inline-flex items-center gap-1.5 rounded-lg bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 ring-1 ring-sky-200 transition hover:bg-sky-100">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikonMuatTurun ?>"/></svg>
                                    Papar borang (PDF)<span class="sr-only"> <?= esc($label) ?> (tab baharu)</span>
                                </a>
                            <?php endif ?>
                        </div>
                        <div class="flex shrink-0 gap-2" role="radiogroup" aria-labelledby="label-<?= $m ?>">
                            <?php foreach (['1' => 'Ya', '0' => 'Tidak'] as $v => $p): ?>
                                <label class="pilihan-butang !py-1.5 !text-xs">
                                    <input type="radio" name="<?= $m ?>" value="<?= $v ?>" class="sr-only" <?= $nilai === (string) $v ? 'checked' : '' ?> <?= $bolehUbah ? '' : 'disabled' ?>>
                                    <span class="size-3 shrink-0 rounded-full border-2 border-slate-300 bg-white" aria-hidden="true"></span><?= $p ?>
                                </label>
                            <?php endforeach ?>
                        </div>
                    </li>
                <?php endforeach ?>
            </ol>
        </section>
    <?php endforeach ?>
</form>

<?= view('pemohon/permohonan/_tindakan', ['vid' => $vid, 'slug' => $slug, 'bahagian' => $bahagian, 'bolehUbah' => $bolehUbah, 'borang' => 'borang-bahagian'], ['saveData' => false]) ?>
