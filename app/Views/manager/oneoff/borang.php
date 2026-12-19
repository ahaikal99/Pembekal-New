<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
/**
 * @var array|null         $rekod     null = permohonan baharu
 * @var array<int,string>  $bahagian
 * @var array<string,string> $bank
 */
$kad = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$r   = $rekod ?? [];
$v   = static fn (string $k): string => (string) ($r[$k] ?? '');
$kembali = $rekod === null ? url_to('manager.oneoff') : url_to('manager.oneoff.lihat', (int) $rekod['pooid']);
?>
<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-900">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 5.2a.75.75 0 0 1 0 1.06L9.06 10l3.74 3.74a.75.75 0 1 1-1.06 1.06l-4.27-4.27a.75.75 0 0 1 0-1.06l4.27-4.27a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
        <?= $rekod === null ? 'Senarai permohonan' : 'Maklumat permohonan' ?>
    </a>
    <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"><?= $rekod === null ? 'Tambah permohonan One-Off' : 'Kemas kini permohonan One-Off' ?></h1>
    <p class="mt-1 text-sm text-slate-500">Permohonan akan dihantar kepada pegawai kelulusan untuk diluluskan atau ditolak.</p>
</div>

<form method="post" novalidate data-pantau-ubah data-simpan="<?= $rekod === null ? 'Hantar permohonan ini?' : 'Simpan perubahan?' ?>"
      action="<?= $rekod === null ? url_to('manager.oneoff.simpan') : url_to('manager.oneoff.kemaskini', (int) $rekod['pooid']) ?>"
      class="mt-6 space-y-6">
    <?= csrf_field() ?>

    <section class="dash-masuk <?= $kad ?>" style="--d:60ms" aria-labelledby="tajuk-permohonan">
        <h2 id="tajuk-permohonan" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Maklumat permohonan</h2>
        <div class="grid gap-5 p-6 sm:grid-cols-2">
            <?= medan('pilih', 'bahagian', 'Permohonan bagi bahagian', $v('Bahagian'), ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pilihan' => $bahagian]) ?>
            <?= medan('text', 'nama', 'Nama syarikat / individu', $v('SyarikatIndividu'), ['wajib' => true, 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off']]) ?>
            <?= medan('text', 'no_pendaftaran', 'No. pendaftaran (MyKad / ROC / ROB)', $v('NoPendaftaran'), ['wajib' => true, 'petunjuk' => 'Tanpa ruang. Contoh: 202001012345 atau 900101065001.', 'attrs' => ['maxlength' => 50, 'autocomplete' => 'off', 'spellcheck' => 'false']]) ?>
            <?= medan('textarea', 'tujuan', 'Sebab / tujuan pendaftaran', $v('SebabPendaftaran'), ['wajib' => true, 'lebar' => 'sm:col-span-2', 'baris' => 3, 'attrs' => ['maxlength' => 2000]]) ?>
        </div>
    </section>

    <section class="dash-masuk <?= $kad ?>" style="--d:100ms" aria-labelledby="tajuk-hubungan">
        <h2 id="tajuk-hubungan" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Maklumat perhubungan</h2>
        <div class="grid gap-5 p-6 sm:grid-cols-2">
            <?= medan('tel', 'telefon', 'No. telefon', $v('NoTel'), ['wajib' => true, 'pemegang' => '0123456789', 'attrs' => ['maxlength' => 15, 'inputmode' => 'tel', 'autocomplete' => 'off']]) ?>
            <?= medan('email', 'emel', 'E-mel', $v('Email'), ['wajib' => true, 'attrs' => ['maxlength' => 50, 'autocomplete' => 'off', 'spellcheck' => 'false']]) ?>
            <?= medan('textarea', 'alamat', 'Alamat', $v('Alamat'), ['wajib' => true, 'lebar' => 'sm:col-span-2', 'baris' => 3, 'attrs' => ['maxlength' => 1000]]) ?>
        </div>
    </section>

    <section class="dash-masuk <?= $kad ?>" style="--d:140ms" aria-labelledby="tajuk-bank">
        <h2 id="tajuk-bank" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Maklumat bank</h2>
        <div class="grid gap-5 p-6 sm:grid-cols-2">
            <?= medan('pilih', 'bank', 'Bank', $v('JenisBank'), ['wajib' => true, 'pilihan' => $bank]) ?>
            <?= medan('text', 'no_akaun', 'No. akaun bank', $v('NoAkaunBank'), ['wajib' => true, 'petunjuk' => 'Nombor sahaja, tanpa sengkang.', 'attrs' => ['maxlength' => 25, 'inputmode' => 'numeric', 'autocomplete' => 'off']]) ?>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
            <a href="<?= esc($kembali, 'attr') ?>" class="btn-lembut">Batal</a>
            <button type="submit" class="btn-gelap"><?= $rekod === null ? 'Hantar permohonan' : 'Simpan perubahan' ?></button>
        </div>
    </section>
</form>
<?= $this->endSection() ?>
