<?= $this->extend('layouts/manager_auth') ?>

<?= $this->section('content') ?>
<?php
$errors = session('errors') ?? [];
$medan  = static fn (string $n): string => isset($errors[$n])
    ? 'ring-rose-300 focus:ring-rose-500'
    : 'ring-slate-200 focus:ring-sky-500';
?>
<div class="dash-masuk w-full max-w-[26rem]">
    <div class="rounded-3xl bg-white p-8 shadow-2xl shadow-black/40 ring-1 ring-white/10 sm:p-10">
        <span class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold tracking-wide text-sky-700 ring-1 ring-sky-100">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z"/></svg>
            PORTAL PEGAWAI
        </span>
        <h1 class="mt-5 text-2xl font-bold tracking-tight text-slate-900">Log masuk pegawai</h1>
        <p class="mt-1.5 text-sm text-slate-500">Gunakan ID Pekerja atau e-mel rasmi anda.</p>

        <?= view('partials/penutupan', ['nota' => 'Hanya Super Admin boleh log masuk semasa portal ditutup.', 'ditutup' => $ditutup ?? null], ['saveData' => false]) ?>
        <form action="<?= url_to('manager.login.proses') ?>" method="post" novalidate class="mt-8 space-y-5">
            <?= csrf_field() ?>

            <div>
                <label for="f-identiti" class="mb-1.5 block text-sm font-medium text-slate-700">ID Pekerja atau e-mel</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-slate-400">
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6.5 16c.6-1.3 1.5-2 2.5-2s1.9.7 2.5 2M14 10h4M14 13h3"/></svg>
                    </span>
                    <input id="f-identiti" name="identiti" type="text" value="<?= esc(old('identiti'), 'attr') ?>" required autocomplete="username" autofocus
                           placeholder="Contoh: K00123" maxlength="255" data-tanpa-huruf-besar
                           <?= isset($errors['identiti']) ? 'aria-invalid="true"' : '' ?>
                           class="medan py-3 pl-11! <?= $medan('identiti') ?>">
                </div>
            </div>

            <div>
                <label for="f-password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata laluan</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-slate-400">
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </span>
                    <input id="f-password" name="password" type="password" required autocomplete="current-password" maxlength="255"
                           <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
                           class="medan py-3 pr-12! pl-11! <?= $medan('password') ?>">
                    <button type="button" data-toggle-password="f-password" aria-label="Tunjuk kata laluan"
                            class="absolute inset-y-0 right-0 grid w-12 cursor-pointer place-items-center text-slate-400 hover:text-sky-600">
                        <svg data-eye class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg data-eye-off class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17.6 17.6 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="group flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-600/25 transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
                Log Masuk
                <svg class="size-4 transition group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-4.22a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-500">Lupa kata laluan? Sila hubungi pentadbir sistem.</p>
    </div>

    <p class="mt-6 flex items-start justify-center gap-2 text-center text-xs text-slate-400">
        <svg class="mt-px size-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z"/></svg>
        Akses terhad kepada pegawai Pengurusan Air Pahang Berhad yang diberi kebenaran sahaja.
    </p>
</div>
<?= $this->endSection() ?>
