<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/** @var list<array> $jabatan */
/** @var list<array> $syarikat */
/** @var array<string,string> $jenis */
/** @var string $halaman */
$errors     = session('errors') ?? [];
$kelasInput = 'block w-full rounded-xl border-0 bg-white px-4 py-3 text-sm text-brand-950 shadow-sm ring-1 placeholder:text-slate-400 focus:ring-2 focus:outline-none';
$cincin     = static fn (string $m): string => isset($errors[$m]) ? 'ring-red-300 focus:ring-red-500' : 'ring-slate-200 focus:ring-brand-500';
$ralat      = static fn (string $m): string => isset($errors[$m]) ? '<p id="ralat-' . $m . '" class="mt-1.5 text-xs font-medium text-red-600">' . esc($errors[$m]) . '</p>' : '';
$ikonJenis  = [
    'ralat'    => 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
    'akaun'    => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0',
    'syarikat' => 'M4 21V7l8-4 8 4v14M9 21v-5h6v5',
    'dokumen'  => 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5',
    'bayaran'  => 'M2 7h20v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7Zm0 0 1-3h18l1 3M6 15h4',
    'lain'     => 'M5 12h.01M12 12h.01M19 12h.01',
];
?>
<?= view('partials/pengepala_halaman', ['tajuk' => 'Hantar Aduan', 'keterangan' => 'Laporkan ralat atau masalah yang dihadapi. Sertakan screenshot untuk membantu pegawai kami.'], ['saveData' => false]) ?>

<div class="mt-8 grid gap-8 lg:grid-cols-[1fr_20rem] lg:items-start">
    <form action="<?= url_to('pemohon.aduan.simpan') ?>" method="post" enctype="multipart/form-data" novalidate
          class="rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5">
        <?= csrf_field() ?>
        <input type="hidden" name="halaman" value="<?= esc(old('halaman', $halaman), 'attr') ?>">

        <div class="space-y-7 p-6 sm:p-8">
            <!-- Jenis aduan -->
            <fieldset <?= isset($errors['jenis']) ? 'aria-describedby="ralat-jenis"' : '' ?>>
                <legend class="mb-3 text-sm font-semibold text-brand-950">Jenis aduan <span class="text-red-500">*</span></legend>
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                    <?php foreach ($jenis as $kunci => $label): ?>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl bg-white px-3 py-2.5 ring-1 transition hover:ring-sky-300 has-[:checked]:bg-sky-50/70 has-[:checked]:ring-2 has-[:checked]:ring-brand-500 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500 <?= isset($errors['jenis']) ? 'ring-red-300' : 'ring-slate-200' ?>">
                            <input type="radio" name="jenis" value="<?= $kunci ?>" class="peer sr-only" required <?= old('jenis') === $kunci ? 'checked' : '' ?>>
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-500 transition peer-checked:bg-gradient-to-br peer-checked:from-sky-400 peer-checked:to-brand-600 peer-checked:text-white">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikonJenis[$kunci] ?>"/></svg>
                            </span>
                            <span class="text-sm font-medium text-slate-700 peer-checked:font-semibold peer-checked:text-brand-900"><?= esc($label) ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
                <?= $ralat('jenis') ?>
            </fieldset>

            <div class="grid gap-6 sm:grid-cols-2">
                <?php if (count($jabatan) > 1): ?>
                    <div>
                        <label for="jabatan" class="mb-2 block text-sm font-semibold text-brand-950">Bahagian <span class="text-red-500">*</span></label>
                        <select id="jabatan" name="jabatan" class="<?= $kelasInput ?> <?= $cincin('jabatan') ?>">
                            <option value="">— Pilih bahagian —</option>
                            <?php foreach ($jabatan as $j): ?>
                                <option value="<?= $j['id'] ?>" <?= (string) old('jabatan') === (string) $j['id'] ? 'selected' : '' ?>><?= esc($j['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                        <?= $ralat('jabatan') ?>
                    </div>
                <?php endif ?>

                <?php if ($syarikat !== []): ?>
                    <div class="<?= count($jabatan) > 1 ? '' : 'sm:col-span-2' ?>">
                        <label for="syarikat" class="mb-2 block text-sm font-semibold text-brand-950">Syarikat berkaitan <span class="font-normal text-slate-400">(pilihan)</span></label>
                        <div class="relative">
                            <select id="syarikat" name="syarikat" class="<?= $kelasInput ?> appearance-none pr-10 <?= $cincin('syarikat') ?>">
                                <option value="">— Tiada / tidak berkaitan —</option>
                                <?php foreach ($syarikat as $s): ?>
                                    <option value="<?= $s['vid'] ?>" <?= (string) old('syarikat') === (string) $s['vid'] ? 'selected' : '' ?>><?= esc($s['nama_syarikat']) ?><?= $s['no_rujukan'] ? ' (' . esc($s['no_rujukan']) . ')' : '' ?></option>
                                <?php endforeach ?>
                            </select>
                            <svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.7a.75.75 0 0 1 1.06 0L10 11.44l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.76a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                        </div>
                        <?= $ralat('syarikat') ?>
                    </div>
                <?php endif ?>
            </div>

            <!-- Tajuk -->
            <div>
                <div class="mb-2 flex items-end justify-between">
                    <label for="tajuk" class="text-sm font-semibold text-brand-950">Tajuk <span class="text-red-500">*</span></label>
                    <span class="text-xs text-slate-400" data-kiraan-untuk="tajuk"></span>
                </div>
                <input id="tajuk" name="tajuk" type="text" maxlength="90" required value="<?= esc(old('tajuk'), 'attr') ?>"
                       placeholder="Contoh: Tidak dapat memuat naik sijil SSM"
                       <?= isset($errors['tajuk']) ? 'aria-invalid="true" aria-describedby="ralat-tajuk"' : '' ?>
                       class="<?= $kelasInput ?> <?= $cincin('tajuk') ?>">
                <?= $ralat('tajuk') ?>
            </div>

            <!-- Keterangan -->
            <div>
                <div class="mb-2 flex items-end justify-between">
                    <label for="keterangan" class="text-sm font-semibold text-brand-950">Keterangan masalah <span class="text-red-500">*</span></label>
                    <span class="text-xs text-slate-400" data-kiraan-untuk="keterangan"></span>
                </div>
                <textarea id="keterangan" name="keterangan" rows="6" maxlength="3000" required
                          placeholder="Terangkan apa yang berlaku, langkah yang anda lakukan dan mesej ralat yang dipaparkan (jika ada)."
                          <?= isset($errors['keterangan']) ? 'aria-invalid="true" aria-describedby="ralat-keterangan"' : '' ?>
                          class="<?= $kelasInput ?> resize-y leading-relaxed <?= $cincin('keterangan') ?>"><?= esc(old('keterangan')) ?></textarea>
                <?= $ralat('keterangan') ?>
            </div>

            <!-- Lampiran -->
            <div data-zon-lampiran data-maks-fail="3" data-maks-saiz="5242880">
                <p class="mb-2 text-sm font-semibold text-brand-950">Lampiran <span class="font-normal text-slate-400">(pilihan, maksimum 3 fail)</span></p>
                <label for="lampiran" data-zon-lepas
                       class="group flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-6 py-8 text-center transition hover:border-sky-400 hover:bg-sky-50/50 data-[seret]:border-brand-500 data-[seret]:bg-sky-50 <?= isset($errors['lampiran']) ? 'border-red-300 bg-red-50/30' : 'border-slate-200 bg-slate-50/50' ?>">
                    <span class="grid size-12 place-items-center rounded-2xl bg-white text-sky-500 shadow-sm ring-1 ring-slate-100 transition group-hover:scale-105">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                    </span>
                    <span class="mt-3 text-sm font-semibold text-brand-950">Seret fail ke sini atau <span class="text-brand-600 underline underline-offset-2">pilih fail</span></span>
                    <span class="mt-1 text-xs text-slate-500">
                        Anda juga boleh <kbd class="rounded-md bg-white px-1.5 py-0.5 font-sans text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200">Ctrl</kbd> + <kbd class="rounded-md bg-white px-1.5 py-0.5 font-sans text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200">V</kbd> untuk tampal screenshot
                    </span>
                    <span class="mt-2 text-[11px] text-slate-400">PNG, JPG atau PDF · maksimum 5MB setiap fail</span>
                </label>
                <input id="lampiran" name="lampiran[]" type="file" multiple accept="image/png,image/jpeg,application/pdf" class="sr-only"
                       <?= isset($errors['lampiran']) ? 'aria-describedby="ralat-lampiran"' : '' ?>>
                <ul data-senarai-lampiran class="mt-3 grid grid-cols-2 gap-3 empty:hidden sm:grid-cols-3" aria-live="polite"></ul>
                <?= $ralat('lampiran') ?>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 p-6 sm:flex-row sm:items-center sm:justify-end sm:px-8">
            <a href="<?= url_to('pemohon.aduan') ?>" class="btn-outline">Batal</a>
            <button type="submit" class="btn-primary !px-6">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"/></svg>
                Hantar Aduan
            </button>
        </div>
    </form>

    <!-- Panduan -->
    <aside class="space-y-5 lg:sticky lg:top-24">
        <div class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-sky-500 via-brand-600 to-brand-800 p-6 text-white shadow-lg shadow-brand-700/20">
            <svg class="pointer-events-none absolute -right-6 -bottom-8 -z-10 h-36 text-white/10" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.5c-.3 0-.6.1-.8.4C9.6 5 5 11 5 14.6 5 18.7 8.1 21.5 12 21.5s7-2.8 7-6.9C19 11 14.4 5 12.8 2.9c-.2-.3-.5-.4-.8-.4Z"/></svg>
            <h2 class="font-bold">Tips aduan yang baik</h2>
            <ul class="mt-4 space-y-3 text-sm text-sky-50/90">
                <?php foreach ([
                    'Sertakan screenshot yang menunjukkan mesej ralat.',
                    'Nyatakan langkah sebelum ralat berlaku.',
                    'Pilih syarikat berkaitan jika masalah melibatkan permohonan tertentu.',
                    'Jangan sertakan kata laluan dalam aduan.',
                ] as $tip): ?>
                    <li class="flex gap-2.5">
                        <svg class="mt-0.5 size-4 shrink-0 text-sky-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                        <?= esc($tip) ?>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
        <a href="<?= url_to('pemohon.aduan') ?>" class="flex items-center justify-between rounded-2xl bg-white p-4 text-sm font-semibold text-brand-950 ring-1 ring-slate-200 transition hover:ring-sky-300">
            Lihat aduan saya
            <svg class="size-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
        </a>
    </aside>
</div>
<?= $this->endSection() ?>
