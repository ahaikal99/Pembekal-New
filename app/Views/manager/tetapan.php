<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
/**
 * @var array      $pegawai
 * @var array|null $akaun
 */
$a      = $akaun ?? [];
$errors = session('errors') ?? [];
$bulan  = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$masa   = static fn ($ts): string => (int) $ts > 946684800 ? /* abaikan nilai lama yang tidak sah (sebelum tahun 2000) */ date('j', (int) $ts) . ' ' . $bulan[(int) date('n', (int) $ts)] . ' ' . date('Y', (int) $ts) . ', ' . date('g:i a', (int) $ts) : '—';
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tetapan</h1>
    <p class="mt-1 text-sm text-slate-500">Urus keselamatan akaun anda.</p>
</div>
<?php if (! empty($wajibTukar)): ?>
    <div class="dash-masuk mt-6 flex gap-3 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200" role="alert">
        <svg class="mt-0.5 size-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        <div class="text-sm">
            <p class="font-semibold text-amber-900">Kata laluan perlu ditukar</p>
            <p class="mt-0.5 text-amber-800">Atas arahan pentadbir atau kerana kata laluan telah tamat tempoh, sila tukar kata laluan anda sebelum menggunakan halaman lain.</p>
        </div>
    </div>
<?php endif ?>

<div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <!-- ============ Tukar kata laluan ============ -->
    <form action="<?= url_to('manager.tetapan.katalaluan') ?>" method="post" novalidate data-pantau-ubah
          data-simpan="Tukar kata laluan?" data-sahkan-teks="Anda perlu menggunakan kata laluan baharu untuk log masuk seterusnya."
          data-sahkan-butang="Ya, tukar" data-memuat="Sedang mengemas kini…" data-tajuk-berjaya="Kata laluan ditukar" data-tajuk-gagal="Gagal ditukar"
          class="dash-masuk <?= $kad ?> lg:col-span-2" style="--d:80ms">
        <?= csrf_field() ?>
        <header class="flex items-center gap-3 border-b border-slate-100 px-6 py-4">
            <span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
            <div><h2 class="text-base font-semibold text-slate-900">Tukar kata laluan</h2><p class="text-xs text-slate-500">Gunakan kata laluan yang kukuh dan tidak digunakan di sistem lain.</p></div>
        </header>
        <div class="grid gap-5 p-6 md:grid-cols-2">
            <div class="md:col-span-2 md:max-w-[calc(50%-0.625rem)]">
                <?= view('partials/input', ['name' => 'kata_laluan_semasa', 'label' => 'Kata laluan semasa', 'type' => 'password', 'autocomplete' => 'current-password', 'errors' => $errors,
                    'attrs' => ['required' => 'required', 'maxlength' => '255']], ['saveData' => false]) ?>
            </div>
            <?= view('partials/input', ['name' => 'password', 'label' => 'Kata laluan baharu', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors,
                'attrs' => ['required' => 'required', 'minlength' => '8', 'maxlength' => '72', 'data-password-strength' => 'syarat-kata-laluan']], ['saveData' => false]) ?>
            <?= view('partials/input', ['name' => 'password_pengesahan', 'label' => 'Sahkan kata laluan baharu', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors,
                'attrs' => ['required' => 'required', 'maxlength' => '72']], ['saveData' => false]) ?>

            <div class="rounded-2xl bg-slate-50 p-4 md:col-span-2">
                <p class="text-xs font-semibold text-slate-600">Kata laluan baharu mesti mempunyai:</p>
                <ul id="syarat-kata-laluan" class="mt-3 grid gap-x-4 gap-y-2 text-xs text-slate-500 sm:grid-cols-2 lg:grid-cols-3">
                    <?php foreach (['length' => '8 hingga 72 aksara', 'upper' => 'Huruf besar (A-Z)', 'lower' => 'Huruf kecil (a-z)', 'digit' => 'Nombor (0-9)', 'simbol' => 'Simbol (cth. ! @ # $)'] as $rule => $teks): ?>
                        <li data-rule="<?= $rule ?>" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span><?= esc($teks) ?></li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
        <div class="flex justify-end border-t border-slate-100 px-6 py-4">
            <button type="submit" class="btn-gelap">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                Tukar Kata Laluan
            </button>
        </div>
    </form>

    <!-- ============ Keselamatan akaun ============ -->
    <aside class="dash-masuk space-y-6" style="--d:140ms">
        <section class="<?= $kad ?> p-6" aria-labelledby="tajuk-keselamatan">
            <h2 id="tajuk-keselamatan" class="text-base font-semibold text-slate-900">Keselamatan akaun</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-500">ID Pekerja</dt>
                    <dd class="font-semibold text-slate-800"><?= esc($a['username'] ?? '—') ?></dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-500">Log masuk terakhir</dt>
                    <dd class="text-right font-semibold text-slate-800"><?= esc($masa($a['last_login'] ?? 0)) ?></dd>
                </div>
            </dl>
        </section>
        <section class="rounded-3xl bg-slate-950 p-6 text-sm text-slate-300" aria-labelledby="tajuk-tip">
            <h2 id="tajuk-tip" class="flex items-center gap-2 font-semibold text-white">
                <svg class="size-4 text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z"/></svg>
                Tip keselamatan
            </h2>
            <ul class="mt-3 space-y-2 text-xs leading-relaxed text-slate-400">
                <li>Jangan kongsi kata laluan dengan sesiapa, termasuk rakan sekerja.</li>
                <li>Log keluar selepas menggunakan komputer awam atau dikongsi.</li>
                <li>Hubungi pentadbir sistem jika anda mengesyaki akaun anda digunakan orang lain.</li>
            </ul>
        </section>
    </aside>
</div>
<?= $this->endSection() ?>
