<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/** @var array $user */
$errors = session('errors') ?? [];
$bulan  = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$dikemaskini = $user['updated_at'] ? date('j', (int) $user['updated_at']) . ' ' . $bulan[(int) date('n', (int) $user['updated_at'])] . ' ' . date('Y', (int) $user['updated_at']) : null;
?>
<?= view('partials/pengepala_halaman', ['tajuk' => 'Tetapan', 'keterangan' => 'Urus keselamatan akaun anda.'], ['saveData' => false]) ?>
<?php if (! empty($wajibTukar)): ?>
    <div class="dash-masuk mt-6 flex gap-3 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200" role="alert">
        <svg class="mt-0.5 size-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        <div class="text-sm">
            <p class="font-semibold text-amber-900">Kata laluan perlu ditukar</p>
            <p class="mt-0.5 text-amber-800">Atas arahan pentadbir atau kerana kata laluan telah tamat tempoh, sila tukar kata laluan anda sebelum menggunakan halaman lain.</p>
        </div>
    </div>
<?php endif ?>

<div class="dash-masuk mt-8 grid gap-8 lg:grid-cols-[16rem_1fr] lg:items-start" style="--d:120ms">
    <!-- Navigasi tetapan -->
    <nav class="kad p-3 lg:sticky lg:top-24" aria-label="Bahagian tetapan">
        <p class="px-3 pt-2 pb-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Akaun</p>
        <a href="#kata-laluan" aria-current="true" class="flex items-center gap-3 rounded-xl bg-sky-50 px-3 py-2.5 text-sm font-semibold text-sky-700">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            Kata laluan
        </a>
        <a href="<?= url_to('pemohon.profil') ?>" class="mt-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900">
            <svg class="size-5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            Profil
        </a>
    </nav>

    <!-- Tukar kata laluan -->
    <section id="kata-laluan" class="scroll-mt-24 overflow-hidden kad" aria-labelledby="tajuk-kata-laluan">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-6 sm:px-8">
            <div class="flex items-center gap-3">
                <span class="ikon-lembut size-10">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z"/><path d="M12 11v3"/><circle cx="12" cy="9.5" r="1"/></svg>
                </span>
                <div>
                    <h2 id="tajuk-kata-laluan" class="text-lg font-bold text-slate-900">Tukar kata laluan</h2>
                    <p class="text-sm text-slate-500">Gunakan kata laluan yang kukuh dan tidak digunakan di laman lain.</p>
                </div>
            </div>
            <?php if ($dikemaskini): ?>
                <span class="text-xs text-slate-400">Akaun dikemas kini: <?= esc($dikemaskini) ?></span>
            <?php endif ?>
        </div>

        <form action="<?= url_to('pemohon.tetapan.katalaluan') ?>" method="post" novalidate data-simpan="Tukar kata laluan?" data-sahkan-teks="Anda perlu menggunakan kata laluan baharu untuk log masuk seterusnya." data-sahkan-butang="Ya, tukar" data-memuat="Sedang mengemas kini…">
            <?= csrf_field() ?>
            <div class="grid gap-6 p-6 sm:px-8 md:grid-cols-2">
                <div class="md:col-span-2 md:max-w-[calc(50%-0.75rem)]">
                    <?= view('partials/input', ['name' => 'kata_laluan_semasa', 'label' => 'Kata laluan semasa', 'type' => 'password', 'autocomplete' => 'current-password', 'errors' => $errors,
                        'attrs' => ['required' => 'required', 'maxlength' => '255']], ['saveData' => false]) ?>
                </div>
                <div>
                    <?= view('partials/input', ['name' => 'password', 'label' => 'Kata laluan baharu', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors,
                        'attrs' => ['required' => 'required', 'minlength' => '8', 'maxlength' => '72', 'data-password-strength' => 'syarat-kata-laluan']], ['saveData' => false]) ?>
                </div>
                <div>
                    <?= view('partials/input', ['name' => 'password_pengesahan', 'label' => 'Sahkan kata laluan baharu', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors,
                        'attrs' => ['required' => 'required', 'maxlength' => '72']], ['saveData' => false]) ?>
                </div>

                <div class="rounded-2xl bg-slate-50 p-4 md:col-span-2">
                    <p class="text-xs font-semibold text-slate-600">Kata laluan baharu mesti mempunyai:</p>
                    <ul id="syarat-kata-laluan" class="mt-3 grid gap-x-4 gap-y-2 text-xs text-slate-500 sm:grid-cols-2 lg:grid-cols-4">
                        <li data-rule="length" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span>Sekurang-kurangnya 8 aksara</li>
                        <li data-rule="upper" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span>Huruf besar (A-Z)</li>
                        <li data-rule="lower" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span>Huruf kecil (a-z)</li>
                        <li data-rule="digit" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span>Nombor (0-9)</li>
                    </ul>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 p-6 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                <p class="text-xs text-slate-500">Selepas ditukar, gunakan kata laluan baharu untuk log masuk seterusnya.</p>
                <button type="submit" class="btn-gelap !px-6">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    Tukar Kata Laluan
                </button>
            </div>
        </form>
    </section>
</div>
<?= $this->endSection() ?>
