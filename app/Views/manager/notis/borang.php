<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\NotisModel;

/** @var array|null $notis  null = notis baharu */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$n      = $notis ?? [];
$v      = static fn (string $k, string $lalai = ''): string => (string) ($n[$k] ?? $lalai);
$masa   = static fn (string $k): string => ! empty($n[$k]) ? date('Y-m-d\TH:i', strtotime($n[$k])) : '';
// Selepas ralat pengesahan, kotak yang tidak ditanda tiada dalam input lama
$semula = old('tajuk', null, false) !== null;
$tanda  = static fn (string $nama, bool $asal): string => ($semula ? old($nama) !== null : $asal) ? 'checked' : '';
$lokasi = $semula ? (array) old('lokasi', [], false) : ($n['lokasi'] ?? []);
$ralatLokasi = borang_ralat('lokasi');
$kotak  = 'size-4 shrink-0 accent-sky-600';
?>
<div class="dash-masuk">
    <a href="<?= url_to('manager.notis') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-900">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 5.2a.75.75 0 0 1 0 1.06L9.06 10l3.74 3.74a.75.75 0 1 1-1.06 1.06l-4.27-4.27a.75.75 0 0 1 0-1.06l4.27-4.27a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
        Senarai notis
    </a>
    <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"><?= $notis === null ? 'Cipta notis' : 'Kemas kini notis' ?></h1>
</div>

<form method="post" enctype="multipart/form-data" novalidate data-tanpa-huruf-besar data-pantau-ubah data-simpan="Simpan notis ini?"
      action="<?= $notis === null ? url_to('manager.notis.simpan') : url_to('manager.notis.kemaskini', (int) $notis['id']) ?>"
      class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <?= csrf_field() ?>

    <div class="space-y-6 lg:col-span-2">
        <section class="<?= $kad ?>" aria-labelledby="tajuk-kandungan">
            <h2 id="tajuk-kandungan" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Kandungan</h2>
            <div class="space-y-5 p-6">
                <?= medan('text', 'tajuk', 'Tajuk', $v('title'), ['wajib' => true, 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off']]) ?>
                <?= medan('textarea', 'ringkasan', 'Ringkasan', $v('summary'), ['baris' => 2, 'petunjuk' => 'Maksimum 500 aksara.', 'attrs' => ['maxlength' => 500]]) ?>
                <?= medan('textarea', 'kandungan', 'Mesej penuh', $v('content'), ['baris' => 7, 'attrs' => ['maxlength' => 10000]]) ?>
                <?= medan_radio('jenis', 'Jenis notis', NotisModel::JENIS, $v('content_type', 'MESSAGE'), ['wajib' => true]) ?>
                <?= medan_radio('tahap', 'Tahap kepentingan', NotisModel::TAHAP, $v('severity', 'INFO'), ['wajib' => true, 'petunjuk' => 'Menentukan warna dan ikon notis.']) ?>
            </div>
        </section>

        <section class="<?= $kad ?>" aria-labelledby="tajuk-poster">
            <h2 id="tajuk-poster" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Poster</h2>
            <div class="space-y-5 p-6">
                <?php if (! empty($n['ada_poster'])): ?>
                    <div>
                        <img src="<?= esc(url_to('notis.poster', (int) $n['id']) . '?v=' . (int) strtotime((string) $n['updated_at']), 'attr') ?>" alt="Poster semasa" class="max-h-64 max-w-full rounded-xl ring-1 ring-slate-200">
                        <label class="mt-3 flex cursor-pointer items-center gap-2.5 text-sm text-slate-700"><input type="checkbox" name="buang_poster" value="1" <?= $tanda('buang_poster', false) ?> class="<?= $kotak ?>">Buang poster ini</label>
                    </div>
                <?php endif ?>
                <?= medan('file', 'poster', ! empty($n['ada_poster']) ? 'Ganti poster' : 'Fail poster', '', ['petunjuk' => 'PNG atau JPG, maksimum 5MB. Wajib bagi jenis Poster.', 'attrs' => ['accept' => 'image/png,image/jpeg']]) ?>
                <?= medan('text', 'poster_alt', 'Keterangan poster', $v('poster_alt'), ['petunjuk' => 'Dibaca oleh pembaca skrin kepada pengguna yang tidak dapat melihat poster.', 'attrs' => ['maxlength' => 255]]) ?>
            </div>
        </section>

        <section class="<?= $kad ?>" aria-labelledby="tajuk-pautan">
            <h2 id="tajuk-pautan" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Butang pautan (pilihan)</h2>
            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <?= medan('text', 'label_butang', 'Label butang', $v('action_label'), ['pemegang' => 'Contoh: Baca lagi', 'attrs' => ['maxlength' => 100]]) ?>
                <?= medan('text', 'pautan', 'Pautan', $v('action_url'), ['pemegang' => 'https://', 'attrs' => ['maxlength' => 500, 'inputmode' => 'url', 'spellcheck' => 'false']]) ?>
                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-700 sm:col-span-2"><input type="checkbox" name="tab_baharu" value="1" <?= $tanda('tab_baharu', $v('open_new_tab') === '1') ?> class="<?= $kotak ?>">Buka pautan dalam tab baharu</label>
            </div>
        </section>
    </div>

    <div class="space-y-6">
        <section class="<?= $kad ?>" aria-labelledby="tajuk-paparan">
            <h2 id="tajuk-paparan" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Paparan</h2>
            <div class="space-y-5 p-6">
                <fieldset data-wajib-pilih="Lokasi paparan" <?= $ralatLokasi !== null ? 'aria-describedby="f-lokasi-ralat"' : '' ?>>
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">Lokasi paparan <span class="text-rose-500" aria-hidden="true">*</span></legend>
                    <div class="space-y-2">
                        <?php foreach (NotisModel::LOKASI as $k => $label): ?>
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 ring-1 ring-slate-200 transition hover:ring-sky-300 has-[:checked]:bg-sky-50 has-[:checked]:ring-sky-500">
                                <input type="checkbox" name="lokasi[]" value="<?= $k ?>" <?= in_array($k, $lokasi, true) ? 'checked' : '' ?> class="<?= $kotak ?>"><?= esc($label) ?>
                            </label>
                        <?php endforeach ?>
                    </div>
                    <?= borang_bawah('f-lokasi', $ralatLokasi, null) ?>
                </fieldset>
                <?= medan_radio('bentuk', 'Bentuk', NotisModel::BENTUK, $v('display_type', 'BANNER') === 'MODAL' ? 'MODAL' : 'BANNER', ['wajib' => true]) ?>
                <div>
                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-700"><input type="checkbox" name="boleh_tutup" value="1" <?= $tanda('boleh_tutup', $v('is_dismissible', '1') === '1') ?> class="<?= $kotak ?>">Pengguna boleh menutup notis</label>
                    <p class="mt-1.5 text-xs text-slate-500">Jika tidak ditanda, notis dalam halaman tiada butang tutup dan popup muncul setiap kali halaman dibuka.</p>
                </div>
                <?= medan('number', 'keutamaan', 'Keutamaan', $v('priority', '0'), ['petunjuk' => '0 hingga 999. Nombor lebih besar dipaparkan dahulu.', 'attrs' => ['min' => 0, 'max' => 999, 'inputmode' => 'numeric']]) ?>
            </div>
        </section>

        <section class="<?= $kad ?>" aria-labelledby="tajuk-siaran">
            <h2 id="tajuk-siaran" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Siaran</h2>
            <div class="space-y-5 p-6">
                <?= medan_radio('status', 'Status', NotisModel::STATUS, $v('status', 'DRAFT'), ['wajib' => true]) ?>
                <?= medan('datetime-local', 'mula', 'Tarikh mula', $masa('starts_at'), ['petunjuk' => 'Kosongkan untuk siaran serta-merta.']) ?>
                <?= medan('datetime-local', 'tamat', 'Tarikh tamat', $masa('ends_at'), ['petunjuk' => 'Kosongkan jika tiada tarikh tamat.']) ?>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                <a href="<?= url_to('manager.notis') ?>" class="btn-lembut">Batal</a>
                <button type="submit" class="btn-gelap">Simpan notis</button>
            </div>
        </section>
    </div>
</form>
<?= $this->endSection() ?>
