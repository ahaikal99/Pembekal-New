<?= $this->extend('layouts/auth') ?>

<?= $this->section('panel_tajuk') ?>Daftar akaun pemohon<?= $this->endSection() ?>
<?= $this->section('panel_teks') ?>Wujudkan akaun untuk memulakan pendaftaran syarikat sebagai pembekal atau kontraktor Pengurusan Air Pahang Berhad.<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>
<h1 class="text-3xl font-bold tracking-tight text-brand-950">Daftar Akaun</h1>
<p class="mt-2 text-slate-500">Lengkapkan maklumat di bawah untuk mewujudkan akaun.</p>

<?php if (is_string($e = session('error'))): ?>
    <div role="alert" class="mt-8 rounded-xl bg-red-50 p-4 text-sm text-red-700 ring-1 ring-red-200"><?= esc($e) ?></div>
<?php endif ?>

<?= view('partials/penutupan', ['ditutup' => $ditutup ?? null], ['saveData' => false]) ?>
<form action="<?= url_to('pemohon.daftar.proses') ?>" method="post" novalidate class="mt-8 space-y-5">
    <?= csrf_field() ?>
    <?= view('partials/input', ['name' => 'nama', 'label' => 'Nama penuh', 'placeholder' => 'Seperti dalam kad pengenalan', 'autocomplete' => 'name', 'errors' => $errors, 'attrs' => ['required' => 'required', 'maxlength' => '150', 'autofocus' => 'autofocus']], ['saveData' => false]) ?>
    <?= view('partials/input', ['name' => 'email', 'label' => 'E-mel', 'type' => 'email', 'placeholder' => 'nama@syarikat.com.my', 'autocomplete' => 'email', 'hint' => 'E-mel ini akan digunakan untuk log masuk dan menerima makluman.', 'errors' => $errors, 'attrs' => ['required' => 'required', 'maxlength' => '255']], ['saveData' => false]) ?>
    <?= view('partials/input', ['name' => 'telefon', 'label' => 'No. telefon', 'type' => 'tel', 'placeholder' => '0123456789', 'autocomplete' => 'tel', 'errors' => $errors, 'attrs' => ['required' => 'required', 'maxlength' => '15', 'inputmode' => 'tel']], ['saveData' => false]) ?>

    <div>
        <?= view('partials/input', ['name' => 'password', 'label' => 'Kata laluan', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors, 'attrs' => ['required' => 'required', 'minlength' => '8', 'maxlength' => '72', 'data-password-strength' => 'syarat-kata-laluan']], ['saveData' => false]) ?>
        <ul id="syarat-kata-laluan" class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs text-slate-500">
            <li data-rule="length" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span>Sekurang-kurangnya 8 aksara</li>
            <li data-rule="upper" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span>Huruf besar (A-Z)</li>
            <li data-rule="lower" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span>Huruf kecil (a-z)</li>
            <li data-rule="digit" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span>Nombor (0-9)</li>
        </ul>
    </div>
    <?= view('partials/input', ['name' => 'password_pengesahan', 'label' => 'Sahkan kata laluan', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors, 'attrs' => ['required' => 'required', 'maxlength' => '72']], ['saveData' => false]) ?>

    <button type="submit" class="btn-primary w-full !py-3.5 !text-base">Daftar Akaun</button>
</form>

<p class="mt-8 text-center text-sm text-slate-500">
    Sudah mempunyai akaun?
    <a href="<?= url_to('pemohon.login') ?>" class="font-semibold text-brand-700 hover:text-brand-900">Log masuk</a>
</p>
<?= $this->endSection() ?>
