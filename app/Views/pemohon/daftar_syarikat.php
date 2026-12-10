<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/** @var string|null $noRoc No. syarikat yang telah lulus semakan */
/** @var list<array> $kategori */
/** @var list<array> $jenis */
$errors     = session('errors') ?? [];
$semakRalat = session('semak_ralat');
$semakWujud = session('semak_wujud');
$langkah    = $noRoc === null ? 1 : 2;
$titisan    = 'M12 2.5c-.3 0-.6.1-.8.4C9.6 5 5 11 5 14.6 5 18.7 8.1 21.5 12 21.5s7-2.8 7-6.9C19 11 14.4 5 12.8 2.9c-.2-.3-.5-.4-.8-.4Z';
$kelasInput = 'block w-full rounded-xl border-0 bg-white px-4 py-3 text-sm text-brand-950 shadow-sm ring-1 placeholder:text-slate-400 focus:ring-2 focus:outline-none';
$cincin     = static fn (string $medan): string => isset($errors[$medan]) ? 'ring-red-300 focus:ring-red-500' : 'ring-slate-200 focus:ring-brand-500';
$ralatMedan = static fn (string $medan): string => isset($errors[$medan])
    ? '<p id="ralat-' . $medan . '" class="mt-1.5 text-xs font-medium text-red-600">' . esc($errors[$medan]) . '</p>'
    : '';
?>

<a href="<?= url_to('pemohon.dashboard') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.6l4.2 4.2a.75.75 0 1 1-1.06 1.06l-5.5-5.5a.75.75 0 0 1 0-1.06l5.5-5.5a.75.75 0 1 1 1.06 1.06L5.6 9.25h10.65A.75.75 0 0 1 17 10Z" clip-rule="evenodd"/></svg>
    Papan Pemuka
</a>

<!-- ============ Pengepala ============ -->
<section class="relative isolate mt-4 overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-950 via-brand-900 to-sky-800 px-6 py-8 shadow-xl shadow-brand-950/15 sm:px-10">
    <svg class="pointer-events-none absolute -top-8 right-6 -z-10 h-56 text-white/[.06]" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="<?= $titisan ?>"/></svg>
    <svg class="pointer-events-none absolute inset-x-0 -bottom-1 -z-10 h-12 w-full text-sky-300/15" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 30c240-25 480-25 720 0s480 25 720 0V60H0Z"/></svg>

    <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">Daftar Syarikat</h1>
            <p class="mt-2 max-w-xl text-sky-100/80">Semak No. syarikat terlebih dahulu sebelum mengisi maklumat syarikat.</p>
        </div>

        <!-- Langkah -->
        <ol class="flex items-center gap-3" aria-label="Langkah pendaftaran">
            <?php foreach ([1 => 'Semak No. Syarikat', 2 => 'Maklumat Syarikat'] as $n => $nama): ?>
                <?php if ($n > 1): ?>
                    <li aria-hidden="true" class="h-0.5 w-8 rounded-full <?= $langkah >= $n ? 'bg-sky-300' : 'bg-white/20' ?>"></li>
                <?php endif ?>
                <li class="flex items-center gap-2" <?= $langkah === $n ? 'aria-current="step"' : '' ?>>
                    <span class="grid size-8 place-items-center rounded-full text-sm font-bold <?= $langkah > $n ? 'bg-sky-400 text-white' : ($langkah === $n ? 'bg-white text-brand-800 ring-4 ring-white/20' : 'bg-white/10 text-white/60') ?>">
                        <?php if ($langkah > $n): ?>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                        <?php else: ?>
                            <?= $n ?>
                        <?php endif ?>
                    </span>
                    <span class="text-sm font-semibold <?= $langkah >= $n ? 'text-white' : 'text-white/60' ?>"><?= esc($nama) ?></span>
                </li>
            <?php endforeach ?>
        </ol>
    </div>
</section>

<?php if ($langkah === 1): ?>
    <!-- ============ Langkah 1: Semak No. syarikat ============ -->
    <section class="mx-auto mt-8 max-w-2xl rounded-3xl bg-white p-6 shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5 sm:p-10">
        <div class="text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-sky-400 via-brand-500 to-brand-700 text-white shadow-lg shadow-brand-600/30">
                <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm10 2-4.35-4.35"/></svg>
            </span>
            <h2 class="mt-5 text-xl font-bold text-brand-950">Semak No. Syarikat</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                Masukkan No. pendaftaran syarikat (contoh: No. SSM <span class="font-semibold text-slate-700">123456-A</span>) untuk memastikan syarikat belum didaftarkan.
            </p>
        </div>

        <?php if (is_string($semakWujud)): ?>
            <div role="alert" class="mt-8 flex gap-3 rounded-2xl bg-red-50 p-4 ring-1 ring-red-200">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-red-600 shadow-sm ring-1 ring-red-100">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6m0-6 6 6"/></svg>
                </span>
                <div class="text-sm">
                    <p class="font-bold text-red-800">Syarikat telah didaftarkan</p>
                    <p class="mt-0.5 text-red-700">
                        No. syarikat <span class="font-semibold"><?= esc($semakWujud) ?></span> telah wujud dalam sistem.
                        Setiap syarikat hanya dibenarkan membuat <strong>satu (1) pendaftaran sahaja</strong>.
                    </p>
                </div>
            </div>
        <?php endif ?>

        <form action="<?= url_to('pemohon.syarikat.semak') ?>" method="post" novalidate class="mt-8">
            <?= csrf_field() ?>
            <label for="no_roc" class="mb-2 block text-sm font-semibold text-brand-950">No. syarikat</label>
            <div class="flex flex-col gap-3 sm:flex-row">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-12 place-items-center text-slate-400">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V7l8-4 8 4v14M9 21v-5h6v5"/></svg>
                    </span>
                    <input id="no_roc" name="no_roc" type="text" value="<?= esc(old('no_roc'), 'attr') ?>" required maxlength="50" autocomplete="off" autofocus
                           placeholder="Contoh: 123456-A" data-huruf-besar
                           <?= is_string($semakRalat) ? 'aria-invalid="true" aria-describedby="ralat-semak"' : '' ?>
                           class="<?= $kelasInput ?> py-3.5 pl-12 text-base font-semibold tracking-wide uppercase placeholder:font-normal placeholder:normal-case <?= is_string($semakRalat) ? 'ring-red-300 focus:ring-red-500' : 'ring-slate-200 focus:ring-brand-500' ?>">
                </div>
                <button type="submit" class="btn-primary !px-7 !py-3.5 !text-base">
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                    Semak
                </button>
            </div>
            <?php if (is_string($semakRalat)): ?>
                <p id="ralat-semak" class="mt-2 text-xs font-medium text-red-600"><?= esc($semakRalat) ?></p>
            <?php endif ?>
        </form>

        <div role="note" class="mt-8 flex items-start gap-3 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200">
            <svg class="mt-0.5 size-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0ZM12 9v4M12 17h.01"/></svg>
            <p class="text-sm text-amber-900"><span class="font-semibold">Peringatan:</span> Setiap syarikat hanya dibenarkan membuat <strong>satu (1) pendaftaran sahaja</strong>.</p>
        </div>
    </section>

<?php else: ?>
    <!-- ============ Langkah 2: Maklumat syarikat ============ -->
    <div class="mx-auto mt-8 max-w-4xl space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl bg-gradient-to-r from-emerald-50 to-teal-50/50 p-4 ring-1 ring-emerald-200 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-600/25">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                </span>
                <div class="text-sm">
                    <p class="font-bold text-emerald-900">No. syarikat <?= esc($noRoc) ?> belum didaftarkan</p>
                    <p class="text-emerald-800">Sila lengkapkan maklumat syarikat di bawah.</p>
                </div>
            </div>
            <form action="<?= url_to('pemohon.syarikat.tukar') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-emerald-800 ring-1 ring-emerald-200 hover:bg-emerald-100 cursor-pointer">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4v6h6M20 20v-6h-6M5.6 15a7 7 0 0 0 12.7 2M18.4 9A7 7 0 0 0 5.7 7"/></svg>
                    Tukar No. Syarikat
                </button>
            </form>
        </div>

        <form action="<?= url_to('pemohon.syarikat.simpan') ?>" method="post" novalidate
              class="rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5">
            <?= csrf_field() ?>

            <div class="border-b border-slate-100 p-6 sm:px-8">
                <h2 class="text-lg font-bold text-brand-950">Maklumat Syarikat</h2>
                <p class="mt-0.5 text-sm text-slate-500">Medan bertanda <span class="text-red-500">*</span> adalah wajib.</p>
            </div>

            <div class="grid gap-6 p-6 sm:grid-cols-2 sm:px-8">
                <!-- Jenis pendaftaran -->
                <div class="sm:col-span-2">
                    <label for="jenis" class="mb-2 block text-sm font-semibold text-brand-950">Jenis pendaftaran <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <select id="jenis" name="jenis" required data-petunjuk-sasaran="petunjuk-jenis"
                                <?= isset($errors['jenis']) ? 'aria-invalid="true" aria-describedby="ralat-jenis"' : 'aria-describedby="petunjuk-jenis"' ?>
                                class="<?= $kelasInput ?> appearance-none pr-10 <?= $cincin('jenis') ?>">
                            <option value="">— Pilih jenis pendaftaran —</option>
                            <?php foreach ($jenis as $j): ?>
                                <option value="<?= $j['id'] ?>" data-petunjuk="<?= esc($j['mesej'], 'attr') ?>" <?= (string) old('jenis') === (string) $j['id'] ? 'selected' : '' ?>><?= esc($j['nama']) ?></option>
                            <?php endforeach ?>
                        </select>
                        <svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.7a.75.75 0 0 1 1.06 0L10 11.44l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.76a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                    </div>
                    <?= $ralatMedan('jenis') ?>
                    <p id="petunjuk-jenis" class="mt-1.5 text-xs text-slate-500 <?= isset($errors['jenis']) ? 'hidden' : '' ?>"></p>
                </div>

                <!-- No. syarikat (telah disemak) -->
                <div>
                    <label for="no_roc_papar" class="mb-2 block text-sm font-semibold text-brand-950">No. syarikat</label>
                    <div class="relative">
                        <input id="no_roc_papar" type="text" value="<?= esc($noRoc, 'attr') ?>" readonly
                               class="<?= $kelasInput ?> cursor-not-allowed bg-slate-50 pr-10 font-semibold text-slate-600 ring-slate-200">
                        <svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                    </div>
                    <p class="mt-1.5 text-xs text-slate-500">Telah disemak. Tekan "Tukar No. Syarikat" untuk mengubah.</p>
                </div>

                <!-- No. syarikat format baru -->
                <div>
                    <label for="no_roc_baru" class="mb-2 block text-sm font-semibold text-brand-950">No. syarikat format baru</label>
                    <input id="no_roc_baru" name="no_roc_baru" type="text" inputmode="numeric" maxlength="14" autocomplete="off"
                           value="<?= esc(old('no_roc_baru'), 'attr') ?>" placeholder="Contoh: 202301045678"
                           <?= isset($errors['no_roc_baru']) ? 'aria-invalid="true" aria-describedby="ralat-no_roc_baru"' : 'aria-describedby="petunjuk-roc-baru"' ?>
                           class="<?= $kelasInput ?> <?= $cincin('no_roc_baru') ?>">
                    <?= $ralatMedan('no_roc_baru') ?: '<p id="petunjuk-roc-baru" class="mt-1.5 text-xs text-slate-500">12 digit. Wajib bagi pendaftaran SSM.</p>' ?>
                </div>

                <!-- No. TIN -->
                <div>
                    <label for="no_tin" class="mb-2 block text-sm font-semibold text-brand-950">No. TIN <span class="text-red-500">*</span></label>
                    <input id="no_tin" name="no_tin" type="text" maxlength="20" autocomplete="off" required data-huruf-besar
                           value="<?= esc(old('no_tin'), 'attr') ?>" placeholder="Contoh: C12345678090"
                           <?= isset($errors['no_tin']) ? 'aria-invalid="true" aria-describedby="ralat-no_tin"' : 'aria-describedby="petunjuk-tin"' ?>
                           class="<?= $kelasInput ?> uppercase placeholder:normal-case <?= $cincin('no_tin') ?>">
                    <?= $ralatMedan('no_tin') ?: '<p id="petunjuk-tin" class="mt-1.5 text-xs text-slate-500">Nombor Pengenalan Cukai (LHDN).</p>' ?>
                </div>

                <!-- Nama syarikat -->
                <div>
                    <label for="nama" class="mb-2 block text-sm font-semibold text-brand-950">Nama syarikat <span class="text-red-500">*</span></label>
                    <input id="nama" name="nama" type="text" maxlength="255" autocomplete="organization" required data-huruf-besar
                           value="<?= esc(old('nama'), 'attr') ?>" placeholder="Seperti dalam sijil pendaftaran"
                           <?= isset($errors['nama']) ? 'aria-invalid="true" aria-describedby="ralat-nama"' : '' ?>
                           class="<?= $kelasInput ?> uppercase placeholder:normal-case <?= $cincin('nama') ?>">
                    <?= $ralatMedan('nama') ?>
                </div>

                <!-- Kategori -->
                <fieldset class="sm:col-span-2" <?= isset($errors['kategori']) ? 'aria-describedby="ralat-kategori"' : '' ?>>
                    <legend class="mb-3 block text-sm font-semibold text-brand-950">Kategori <span class="text-red-500">*</span></legend>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <?php foreach ($kategori as $k): ?>
                            <label class="group relative flex cursor-pointer items-center gap-3 rounded-2xl bg-white p-4 ring-1 transition hover:ring-sky-300 has-[:checked]:bg-sky-50/70 has-[:checked]:ring-2 has-[:checked]:ring-brand-500 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500 <?= isset($errors['kategori']) ? 'ring-red-300' : 'ring-slate-200' ?>">
                                <input type="radio" name="kategori" value="<?= $k['id'] ?>" class="peer sr-only" required <?= (string) old('kategori') === (string) $k['id'] ? 'checked' : '' ?>>
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-sm font-bold text-slate-500 transition peer-checked:bg-gradient-to-br peer-checked:from-sky-400 peer-checked:to-brand-600 peer-checked:text-white"><?= esc($k['kod']) ?></span>
                                <span class="text-sm font-semibold text-slate-700 peer-checked:text-brand-900"><?= esc($k['nama']) ?></span>
                                <svg class="absolute top-3 right-3 hidden size-5 text-brand-600 peer-checked:block" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.86-9.8a.75.75 0 0 0-1.22-.88l-3.24 4.5-1.6-1.6a.75.75 0 1 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.09l3.73-5.24Z" clip-rule="evenodd"/></svg>
                            </label>
                        <?php endforeach ?>
                    </div>
                    <?= $ralatMedan('kategori') ?>
                </fieldset>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 p-6 sm:flex-row sm:items-center sm:justify-end sm:px-8">
                <a href="<?= url_to('pemohon.dashboard') ?>" class="btn-outline">Batal</a>
                <button type="submit" class="btn-primary !px-6">
                    Simpan &amp; Teruskan
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-4.22a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                </button>
            </div>
        </form>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
