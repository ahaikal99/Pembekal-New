<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/** @var array $user */
/** @var int $jumlahSyarikat */
$errors  = session('errors') ?? [];
$bulan   = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$tarikh  = static fn (?int $ts): string => $ts ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '—';
$kata    = array_slice(preg_split('/\s+/u', trim($user['first_name'])) ?: [], 0, 2);
$inisial = mb_strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), $kata)));
$titisan = 'M12 2.5c-.3 0-.6.1-.8.4C9.6 5 5 11 5 14.6 5 18.7 8.1 21.5 12 21.5s7-2.8 7-6.9C19 11 14.4 5 12.8 2.9c-.2-.3-.5-.4-.8-.4Z';
?>
<?= view('partials/pengepala_halaman', ['tajuk' => 'Profil', 'keterangan' => 'Maklumat akaun pemohon anda.'], ['saveData' => false]) ?>

<div class="mt-8 grid gap-8 lg:grid-cols-3 lg:items-start">
    <!-- Kad identiti -->
    <aside class="overflow-hidden rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5 lg:sticky lg:top-24">
        <div class="relative isolate h-28 overflow-hidden bg-gradient-to-br from-sky-400 via-brand-500 to-brand-700">
            <svg class="pointer-events-none absolute -top-4 -right-4 -z-10 h-32 text-white/15" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="<?= $titisan ?>"/></svg>
            <svg class="absolute inset-x-0 -bottom-px h-8 w-full text-white" viewBox="0 0 400 32" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 18c50-14 100-14 150 0s100 14 150 0 75-10 100-6V32H0Z"/></svg>
        </div>
        <div class="-mt-12 px-6 pb-6 text-center">
            <span class="relative mx-auto grid size-24 place-items-center rounded-full bg-gradient-to-br from-sky-400 via-brand-500 to-brand-700 text-3xl font-bold text-white shadow-xl ring-4 ring-white">
                <?= esc($inisial ?: '?') ?>
                <span class="absolute right-1 bottom-1 size-5 rounded-full bg-emerald-500 ring-4 ring-white" aria-hidden="true"></span>
            </span>
            <h2 class="mt-4 text-lg font-bold text-brand-950"><?= esc($user['first_name']) ?></h2>
            <p class="text-sm text-slate-500"><?= esc($user['email_address']) ?></p>
            <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                <span class="size-1.5 rounded-full bg-emerald-500"></span>Akaun aktif
            </span>

            <dl class="mt-6 grid grid-cols-2 gap-3 text-left text-sm">
                <div class="rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-100">
                    <dt class="text-xs text-slate-500">Syarikat didaftarkan</dt>
                    <dd class="mt-1 text-2xl font-extrabold text-brand-950"><?= $jumlahSyarikat ?></dd>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-100">
                    <dt class="text-xs text-slate-500">Ahli sejak</dt>
                    <dd class="mt-1 font-semibold text-brand-950"><?= esc($tarikh($user['registered_at'] ? (int) $user['registered_at'] : null)) ?></dd>
                </div>
                <div class="col-span-2 rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-100">
                    <dt class="text-xs text-slate-500">Log masuk terakhir</dt>
                    <dd class="mt-1 font-semibold text-brand-950">
                        <?= $user['last_login'] ? esc($tarikh((int) $user['last_login']) . ', ' . date('g:i a', (int) $user['last_login'])) : '—' ?>
                    </dd>
                </div>
            </dl>
        </div>
    </aside>

    <!-- Borang maklumat akaun -->
    <form action="<?= url_to('pemohon.profil.simpan') ?>" method="post" novalidate
          class="rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5 lg:col-span-2">
        <?= csrf_field() ?>
        <div class="flex items-center gap-3 border-b border-slate-100 p-6 sm:px-8">
            <span class="grid size-10 place-items-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            </span>
            <div>
                <h2 class="text-lg font-bold text-brand-950">Maklumat akaun</h2>
                <p class="text-sm text-slate-500">Kemas kini nama dan no. telefon anda.</p>
            </div>
        </div>

        <div class="grid gap-6 p-6 sm:grid-cols-2 sm:px-8">
            <div class="sm:col-span-2">
                <?= view('partials/input', ['name' => 'nama', 'label' => 'Nama penuh', 'autocomplete' => 'name', 'errors' => $errors,
                    'value' => $user['first_name'], 'attrs' => ['required' => 'required', 'maxlength' => '150']], ['saveData' => false]) ?>
            </div>
            <div>
                <label for="f-email" class="mb-2 block text-sm font-semibold text-brand-950">E-mel</label>
                <div class="relative">
                    <input id="f-email" type="email" value="<?= esc($user['email_address'], 'attr') ?>" readonly aria-describedby="f-email-hint"
                           class="block w-full cursor-not-allowed rounded-xl border-0 bg-slate-50 px-4 py-3 pr-10 text-sm text-slate-600 ring-1 ring-slate-200">
                    <svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                </div>
                <p id="f-email-hint" class="mt-1.5 text-xs text-slate-500">E-mel digunakan untuk log masuk dan tidak boleh diubah.</p>
            </div>
            <div>
                <?= view('partials/input', ['name' => 'telefon', 'label' => 'No. telefon', 'type' => 'tel', 'autocomplete' => 'tel', 'placeholder' => '0123456789', 'errors' => $errors,
                    'value' => $user['phone'] ?? '', 'attrs' => ['required' => 'required', 'maxlength' => '15', 'inputmode' => 'tel']], ['saveData' => false]) ?>
            </div>
        </div>

        <div class="flex justify-end border-t border-slate-100 p-6 sm:px-8">
            <button type="submit" class="btn-primary !px-6">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
