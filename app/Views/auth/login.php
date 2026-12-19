<?= $this->extend('layouts/auth') ?>

<?= $this->section('panel_tajuk') ?>Selamat kembali<?= $this->endSection() ?>
<?= $this->section('panel_teks') ?>Log masuk untuk menguruskan pendaftaran syarikat, mengemas kini maklumat dan menyemak status pendaftaran.<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>
<h1 class="text-3xl font-bold tracking-tight text-brand-950">Log Masuk</h1>
<p class="mt-2 text-slate-500">Masukkan e-mel dan kata laluan akaun anda.</p>

<?php if (is_string($e = session('error'))): ?>
    <div role="alert" class="mt-8 flex gap-3 rounded-xl bg-red-50 p-4 text-sm text-red-700 ring-1 ring-red-200">
        <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
        <p><?= esc($e) ?></p>
    </div>
<?php endif ?>

<?= view('partials/penutupan', ['ditutup' => $ditutup ?? null], ['saveData' => false]) ?>
<form action="<?= url_to('pemohon.login.proses') ?>" method="post" novalidate class="mt-8 space-y-5">
    <?= csrf_field() ?>
    <?= view('partials/input', ['name' => 'email', 'label' => 'E-mel', 'type' => 'email', 'placeholder' => 'nama@syarikat.com.my', 'autocomplete' => 'username', 'errors' => $errors, 'attrs' => ['required' => 'required', 'maxlength' => '255', 'autofocus' => 'autofocus']], ['saveData' => false]) ?>
    <?= view('partials/input', ['name' => 'password', 'label' => 'Kata laluan', 'type' => 'password', 'autocomplete' => 'current-password', 'errors' => $errors, 'attrs' => ['required' => 'required', 'maxlength' => '255']], ['saveData' => false]) ?>

    <div class="flex justify-end">
        <a href="#" data-swal="coming-soon" data-feature="Tetapan semula kata laluan" class="text-sm font-semibold text-brand-700 hover:text-brand-900">Lupa kata laluan?</a>
    </div>

    <button type="submit" class="btn-primary w-full !py-3.5 !text-base">Log Masuk</button>
</form>

<p class="mt-8 text-center text-sm text-slate-500">
    Belum mempunyai akaun?
    <a href="<?= url_to('pemohon.daftar') ?>" class="font-semibold text-brand-700 hover:text-brand-900">Daftar sekarang</a>
</p>
<?= $this->endSection() ?>
