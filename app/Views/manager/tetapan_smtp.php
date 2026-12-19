<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\TetapanSistemModel;

/**
 * @var array{host:string, port:int, kripto:string, pengguna:string, kata_laluan:string, emel:string, nama:string, masa:int} $smtp  (kata_laluan sentiasa kosong)
 * @var bool        $adaKataLaluan
 * @var bool        $lengkap
 * @var string|null $dikemaskini, $oleh
 * @var array       $pegawai
 */
$kad   = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$masa  = static fn (?string $t): string => ($ts = $t ? strtotime($t) : false) ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, g:i a', $ts) : '';
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tetapan SMTP</h1>
    <p class="mt-1 text-sm text-slate-500">Pelayan emel dan identiti pengirim bagi emel automatik portal (templat emel).</p>
</div>

<?php if (! $lengkap): ?>
    <div class="dash-masuk mt-4 flex gap-3 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200" role="status" style="--d:30ms">
        <svg class="mt-0.5 size-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        <p class="text-sm text-amber-900"><span class="font-semibold">Tetapan belum lengkap.</span> Emel automatik tidak akan dihantar sehingga host, username, kata laluan dan alamat pengirim diisi.</p>
    </div>
<?php endif ?>

<div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <!-- ============ Tetapan pelayan ============ -->
    <form action="<?= url_to('manager.tetapansmtp.simpan') ?>" method="post" novalidate data-tanpa-huruf-besar data-pantau-ubah
          data-simpan="Simpan tetapan SMTP?" data-sahkan-teks="Semua emel automatik selepas ini akan dihantar menggunakan tetapan baharu."
          class="dash-masuk <?= $kad ?> overflow-hidden lg:col-span-2" style="--d:60ms">
        <?= csrf_field() ?>
        <header class="border-b border-slate-100 px-6 py-4">
            <h2 class="text-base font-semibold text-slate-900">Pelayan SMTP</h2>
            <p class="text-xs text-slate-500"><?= $dikemaskini ? 'Dikemas kini ' . esc($masa($dikemaskini)) . ($oleh ? ' oleh ' . esc($oleh) : '') : 'Belum pernah ditetapkan.' ?></p>
        </header>
        <div class="grid gap-5 p-6 sm:grid-cols-6">
            <?= medan('text', 'host', 'Host SMTP', $smtp['host'], ['wajib' => true, 'lebar' => 'sm:col-span-6', 'pemegang' => 'smtp.gmail.com', 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off', 'spellcheck' => 'false']]) ?>
            <?= medan('number', 'port', 'Port', (string) $smtp['port'], ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['min' => 1, 'max' => 65535, 'inputmode' => 'numeric']]) ?>
            <?= medan('pilih', 'kripto', 'Enkripsi', $smtp['kripto'], ['lebar' => 'sm:col-span-2', 'pemegang' => TetapanSistemModel::KRIPTO[''], 'pilihan' => array_diff_key(TetapanSistemModel::KRIPTO, ['' => 1])]) ?>
            <?= medan('number', 'masa', 'Had masa (saat)', (string) $smtp['masa'], ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['min' => 5, 'max' => 60, 'inputmode' => 'numeric']]) ?>
            <p class="-mt-2 text-xs text-slate-500 sm:col-span-6">Lazimnya port 587 dengan TLS, atau port 465 dengan SSL.</p>
            <?= medan('text', 'pengguna', 'Username SMTP', $smtp['pengguna'], ['wajib' => true, 'lebar' => 'sm:col-span-3', 'petunjuk' => 'Biasanya alamat emel penuh.', 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off', 'spellcheck' => 'false']]) ?>
            <?= medan('password', 'kata_laluan', 'Kata laluan SMTP', '', [
                'wajib'    => ! $adaKataLaluan,
                'lebar'    => 'sm:col-span-3',
                'pemegang' => $adaKataLaluan ? '•••••••• (tersimpan)' : '',
                'petunjuk' => $adaKataLaluan ? 'Kosongkan untuk mengekalkan kata laluan sedia ada.' : 'Untuk Gmail, gunakan Google App Password 16 aksara.',
                'attrs'    => ['maxlength' => 255, 'autocomplete' => 'new-password', 'value' => ''],
            ]) ?>
        </div>
        <div class="grid gap-5 border-t border-slate-100 p-6 sm:grid-cols-2">
            <?= medan('email', 'emel', 'Alamat emel pengirim', $smtp['emel'], ['wajib' => true, 'petunjuk' => 'Sesetengah pelayan (cth. Gmail) memerlukan alamat yang sama dengan username.', 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off', 'spellcheck' => 'false']]) ?>
            <?= medan('text', 'nama', 'Nama pengirim', $smtp['nama'], ['wajib' => true, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <a href="<?= url_to('manager.tetapansmtp') ?>" class="btn-lembut">Batal</a>
            <button type="submit" class="btn-gelap">Simpan tetapan</button>
        </div>
    </form>

    <div class="space-y-6">
        <!-- ============ Emel ujian ============ -->
        <form action="<?= url_to('manager.tetapansmtp.uji') ?>" method="post" novalidate data-tanpa-huruf-besar
              data-sahkan="Hantar emel ujian?" data-sahkan-teks="Emel ujian dihantar menggunakan tetapan yang TELAH DISIMPAN." data-sahkan-butang="Ya, hantar" data-memuat="Sedang menghantar emel…"
              class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:100ms">
            <?= csrf_field() ?>
            <header class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-semibold text-slate-900">Emel ujian</h2>
                <p class="text-xs text-slate-500">Pastikan tetapan berfungsi. Simpan perubahan dahulu sebelum menguji.</p>
            </header>
            <div class="p-6">
                <?= medan('email', 'penerima', 'Hantar ke', (string) ($pegawai['email'] ?? ''), ['wajib' => true, 'attrs' => ['maxlength' => 255, 'autocomplete' => 'email', 'spellcheck' => 'false']]) ?>
            </div>
            <div class="flex justify-end border-t border-slate-100 px-6 py-4">
                <button type="submit" class="btn-gelap" <?= $lengkap ? '' : 'disabled aria-disabled="true" title="Lengkapkan tetapan SMTP dahulu"' ?>>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"/></svg>
                    Hantar emel ujian
                </button>
            </div>
        </form>

        <!-- ============ Panduan ============ -->
        <section class="dash-masuk rounded-3xl bg-sky-50/70 p-6 text-sm text-sky-950 ring-1 ring-sky-100" style="--d:140ms" aria-labelledby="tajuk-panduan">
            <h2 id="tajuk-panduan" class="font-semibold">Panduan Gmail / Google Workspace</h2>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-[13px] leading-relaxed text-sky-900">
                <li>Host <span class="font-mono">smtp.gmail.com</span>, port 587, enkripsi TLS.</li>
                <li>Username: alamat Gmail penuh.</li>
                <li>Aktifkan Pengesahan 2 Langkah, kemudian jana <span class="font-semibold">App Password</span> di tetapan akaun Google.</li>
                <li>Masukkan App Password 16 aksara sebagai kata laluan SMTP.</li>
            </ol>
            <p class="mt-3 text-xs text-sky-800">Kata laluan SMTP tidak dipaparkan semula dan tidak direkodkan dalam log sistem.</p>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
