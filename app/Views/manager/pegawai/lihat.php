<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
/**
 * @var array       $sasaran           akaun pegawai yang dilihat
 * @var bool        $diriSendiri
 * @var bool        $bolehUrus         false: akaun Super Admin & pegawai semasa bukan Super Admin
 * @var array{khas:bool, bil:int} $akses
 * @var bool        $bolehTetapanMenu, $bolehLog
 * @var list<array> $aktiviti
 * @var array<int, string> $pilihanPeranan, $bahagian, $jawatan
 * @var string      $kembali
 * @var string|null $buka
 */
$kad     = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan   = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$masa    = static fn ($ts, bool $jam = false): string => (int) $ts > 946684800 ? date('j', (int) $ts) . ' ' . $bulan[(int) date('n', (int) $ts)] . ' ' . date('Y', (int) $ts) . ($jam ? ', ' . date('g:i a', (int) $ts) : '') : '—';
$nama    = trim((string) $sasaran['first_name']);
$kata    = array_slice(preg_split('/\s+/u', $nama) ?: [], 0, 2);
$inisial = mb_strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), $kata))) ?: '?';
$aktif   = (int) $sasaran['status'] === 1;
$errors  = session('errors') ?? [];
$id      = (int) $sasaran['id'];

$autoDialog = session('buka_dialog') ?: ($buka ?? null);
if (! $bolehUrus || ($autoDialog === 'dialog-nyahaktif' && (! $aktif || $diriSendiri))) {
    $autoDialog = null;
}
?>
<?php if ($autoDialog): ?><div hidden data-buka-dialog-auto="<?= esc($autoDialog, 'attr') ?>"></div><?php endif ?>

<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-900">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 5.2a.75.75 0 0 1 0 1.06L9.06 10l3.74 3.74a.75.75 0 1 1-1.06 1.06l-4.27-4.27a.75.75 0 0 1 0-1.06l4.27-4.27a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
        Senarai pegawai
    </a>
</div>

<?php if (! $aktif): ?>
    <div class="dash-masuk mt-4 flex gap-3 rounded-2xl bg-rose-50 p-4 ring-1 ring-rose-200" role="status" style="--d:30ms">
        <svg class="mt-0.5 size-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg>
        <div class="text-sm">
            <p class="font-semibold text-rose-900">Akaun ini tidak aktif</p>
            <p class="mt-0.5 text-rose-800">Pegawai ini tidak boleh log masuk ke portal pegawai.</p>
        </div>
    </div>
<?php endif ?>
<?php if (! $bolehUrus): ?>
    <div class="dash-masuk mt-4 flex gap-3 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200" role="status" style="--d:30ms">
        <svg class="mt-0.5 size-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        <p class="text-sm text-amber-900"><span class="font-semibold">Baca sahaja.</span> Hanya Super Admin boleh mengubah akaun Super Admin.</p>
    </div>
<?php endif ?>

<div class="mt-4 grid gap-6 lg:grid-cols-3 lg:items-start">
    <!-- ============ Profil ============ -->
    <aside class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:60ms">
        <div class="p-6 text-center">
            <span class="relative mx-auto grid size-20 place-items-center rounded-full bg-slate-900 text-2xl font-bold text-white">
                <?= esc($inisial) ?>
                <span class="absolute right-0.5 bottom-0.5 size-4 rounded-full ring-[3px] ring-white <?= $aktif ? 'bg-emerald-500' : 'bg-rose-500' ?>" aria-hidden="true"></span>
            </span>
            <h1 class="mt-4 text-lg font-bold break-words text-slate-900"><?= esc($nama ?: '—') ?></h1>
            <p class="text-sm break-all text-slate-500"><?= esc($sasaran['email_address'] ?: '—') ?></p>
            <div class="mt-3 flex flex-wrap justify-center gap-2">
                <span class="inline-flex items-center rounded-full bg-slate-900 px-3 py-1 text-xs font-semibold text-white"><?= esc($sasaran['nama_peranan'] ?: 'Peranan ' . $sasaran['role']) ?></span>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold <?= $aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>">
                    <span class="size-1.5 rounded-full <?= $aktif ? 'bg-emerald-500' : 'bg-rose-500' ?>" aria-hidden="true"></span>
                    <?= $aktif ? 'Aktif' : 'Tidak aktif' ?>
                </span>
                <?php if ($diriSendiri): ?><span class="inline-flex items-center rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-700">Akaun anda</span><?php endif ?>
            </div>
        </div>
        <dl class="space-y-3 border-t border-slate-100 p-6 text-sm">
            <?php foreach ([
                ['ID Pekerja', $sasaran['username'] ?: '—'],
                ['No. telefon', $sasaran['phone'] ?: '—'],
                ['Log masuk terakhir', (int) $sasaran['last_login'] > 946684800 ? $masa($sasaran['last_login'], true) : 'Belum direkod'],
                ['Dikemas kini', $masa($sasaran['updated_at'])],
            ] as [$label, $nilai]): ?>
                <div class="flex items-center justify-between gap-3">
                    <dt class="shrink-0 whitespace-nowrap text-slate-500"><?= esc($label) ?></dt>
                    <dd class="text-right font-semibold break-all text-slate-800"><?= esc($nilai) ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
        <?php if ($bolehUrus): ?>
            <div class="grid gap-2 border-t border-slate-100 p-4">
                <button type="button" data-buka-dialog="dialog-kemaskini" class="btn-gelap w-full">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    Kemas Kini Maklumat
                </button>
                <?php if ($diriSendiri): ?>
                    <a href="<?= url_to('manager.tetapan') ?>" class="btn-lembut w-full">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        Tukar Kata Laluan di Tetapan
                    </a>
                <?php else: ?>
                    <button type="button" data-buka-dialog="dialog-kata-laluan" class="btn-lembut w-full">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        Set Semula Kata Laluan
                    </button>
                    <?php if ($aktif): ?>
                        <button type="button" data-buka-dialog="dialog-nyahaktif" class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-rose-600 ring-1 ring-rose-200 transition ring-inset hover:bg-rose-50">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg>
                            Nyahaktifkan Akaun
                        </button>
                    <?php else: ?>
                        <form method="post" action="<?= url_to('manager.pegawai.status', $id) ?>"
                              data-simpan="Aktifkan semula akaun ini?" data-sahkan-teks="<?= esc($nama, 'attr') ?> akan boleh log masuk ke portal pegawai semula." data-sahkan-butang="Ya, aktifkan">
                            <?= csrf_field() ?>
                            <input type="hidden" name="tindakan" value="aktif">
                            <button type="submit" class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                                Aktifkan Semula Akaun
                            </button>
                        </form>
                    <?php endif ?>
                <?php endif ?>
            </div>
        <?php endif ?>
    </aside>

    <div class="grid gap-6 lg:col-span-2">
        <!-- ============ Perkhidmatan & akses ============ -->
        <section class="dash-masuk <?= $kad ?>" style="--d:120ms" aria-labelledby="tajuk-perkhidmatan">
            <header class="border-b border-slate-100 px-6 py-4">
                <h2 id="tajuk-perkhidmatan" class="text-base font-semibold text-slate-900">Perkhidmatan &amp; akses</h2>
                <p class="text-xs text-slate-500">Maklumat jawatan dan menu yang boleh dibuka oleh pegawai ini.</p>
            </header>
            <dl class="grid gap-x-6 gap-y-4 p-6 text-sm sm:grid-cols-2">
                <?php foreach ([
                    ['Peranan', $sasaran['nama_peranan'] ?: '—'],
                    ['Bahagian', $sasaran['nama_bahagian'] ?: '—'],
                    ['Jawatan', $sasaran['nama_jawatan'] ?: '—'],
                    ['Gred jawatan', $sasaran['GredJawatan'] ?: '—'],
                ] as [$label, $nilai]): ?>
                    <div>
                        <dt class="text-xs font-medium text-slate-500"><?= esc($label) ?></dt>
                        <dd class="mt-0.5 font-semibold text-slate-800"><?= esc($nilai) ?></dd>
                    </div>
                <?php endforeach ?>
            </dl>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-slate-600">
                    <strong class="font-semibold text-slate-900 tabular-nums"><?= (int) $akses['bil'] ?></strong> menu boleh diakses ·
                    <?= $akses['khas'] ? '<span class="font-semibold text-amber-700">Tetapan khas pegawai</span>' : 'Mengikut peranan' ?>
                </p>
                <?php if ($bolehTetapanMenu): ?>
                    <a href="<?= url_to('manager.tetapanmenu.pegawai.pilih', $id) ?>" class="btn-lembut self-start sm:self-auto">Urus akses menu</a>
                <?php endif ?>
            </div>
        </section>

        <!-- ============ Aktiviti terkini ============ -->
        <section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:180ms" aria-labelledby="tajuk-aktiviti">
            <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 id="tajuk-aktiviti" class="text-base font-semibold text-slate-900">Aktiviti terkini</h2>
                    <p class="text-xs text-slate-500">Daripada Log Sistem.</p>
                </div>
                <?php if ($bolehLog && $aktiviti !== []): ?>
                    <a href="<?= esc(url_to('manager.logsistem') . '?' . http_build_query(['q' => (string) $id]), 'attr') ?>" class="text-sm font-semibold text-sky-700 hover:text-sky-800">Lihat semua</a>
                <?php endif ?>
            </header>
            <?php if ($aktiviti === []): ?>
                <p class="px-6 py-12 text-center text-sm text-slate-500">Tiada aktiviti direkodkan untuk pegawai ini.</p>
            <?php else: ?>
                <ul class="divide-y divide-slate-100" role="list">
                    <?php foreach ($aktiviti as $a): $ts = strtotime((string) $a['created_at']); ?>
                        <li class="flex items-center gap-3 px-6 py-3">
                            <div class="min-w-0 flex-1">
                                <?php if ($bolehLog): ?>
                                    <a href="<?= url_to('manager.logsistem.lihat', (int) $a['lid']) ?>" class="block truncate text-sm font-medium text-slate-800 hover:text-sky-700"><?= esc(trim((string) $a['activity']) ?: '—') ?></a>
                                <?php else: ?>
                                    <p class="truncate text-sm font-medium text-slate-800"><?= esc(trim((string) $a['activity']) ?: '—') ?></p>
                                <?php endif ?>
                                <p class="text-xs text-slate-500"><?= esc($a['module']) ?></p>
                            </div>
                            <time class="shrink-0 text-xs text-slate-500 tabular-nums" datetime="<?= $ts ? date('c', $ts) : '' ?>"><?= $ts ? $masa($ts, true) : '—' ?></time>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    </div>
</div>

<?php if ($bolehUrus): ?>
<!-- ============ Dialog: kemas kini maklumat ============ -->
<?= dialog_buka('dialog-kemaskini', 'Kemas kini maklumat pegawai', 'Kemas kini maklumat pegawai', url_to('manager.pegawai.kemaskini', $id), 'ID Pekerja dan e-mel digunakan untuk log masuk.') ?>
    <?= view('manager/pegawai/_medan', [
        'nilai' => [
            'nama' => $nama, 'id_pekerja' => (string) $sasaran['username'], 'emel' => (string) $sasaran['email_address'], 'telefon' => (string) $sasaran['phone'],
            'peranan' => (string) $sasaran['role'], 'bahagian' => (string) $sasaran['BahagianID'], 'jawatan' => (string) $sasaran['JawatanID'], 'gred' => (string) $sasaran['GredJawatan'],
        ],
        'pilihanPeranan' => $pilihanPeranan, 'bahagian' => $bahagian, 'jawatan' => $jawatan,
        'kunciPeranan'   => $diriSendiri, 'namaPeranan' => $sasaran['nama_peranan'],
    ], ['saveData' => false]) ?>
<?= dialog_tutup('Simpan Perubahan') ?>

<?php if (! $diriSendiri): ?>
<!-- ============ Dialog: set semula kata laluan ============ -->
<dialog id="dialog-kata-laluan" class="dialog-borang" aria-labelledby="dialog-kata-laluan-tajuk">
    <form method="post" action="<?= url_to('manager.pegawai.katalaluan', $id) ?>" novalidate
          data-simpan="Set semula kata laluan?" data-sahkan-teks="Kata laluan semasa pegawai ini akan diganti serta-merta." data-sahkan-butang="Ya, set semula">
        <?= csrf_field() ?>
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
            <div>
                <h2 id="dialog-kata-laluan-tajuk" class="text-base font-bold text-slate-900">Set semula kata laluan</h2>
                <p class="mt-0.5 text-xs text-slate-500">Maklumkan kata laluan baharu kepada pegawai melalui saluran yang selamat.</p>
            </div>
            <button type="button" data-tutup-dialog class="-mt-1 -mr-2 grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
            </button>
        </div>
        <div class="grid gap-4 p-6">
            <?= view('partials/input', ['name' => 'password', 'label' => 'Kata laluan baharu', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors,
                'attrs' => ['required' => 'required', 'minlength' => '8', 'maxlength' => '72', 'data-password-strength' => 'syarat-kl-pegawai']], ['saveData' => false]) ?>
            <?= view('partials/input', ['name' => 'password_pengesahan', 'label' => 'Sahkan kata laluan baharu', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors,
                'attrs' => ['required' => 'required', 'maxlength' => '72']], ['saveData' => false]) ?>
            <ul id="syarat-kl-pegawai" class="grid grid-cols-2 gap-x-4 gap-y-1.5 rounded-2xl bg-slate-50 p-4 text-xs text-slate-500">
                <?php foreach (['length' => '8 hingga 72 aksara', 'upper' => 'Huruf besar (A-Z)', 'lower' => 'Huruf kecil (a-z)', 'digit' => 'Nombor (0-9)', 'simbol' => 'Simbol (!@#…)'] as $rule => $teks): ?>
                    <li data-rule="<?= $rule ?>" class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-slate-300"></span><?= esc($teks) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <button type="button" data-tutup-dialog class="btn-lembut">Batal</button>
            <button type="submit" class="btn-gelap">Set Semula</button>
        </div>
    </form>
</dialog>

<?php if ($aktif): ?>
<!-- ============ Dialog: nyahaktifkan akaun ============ -->
<dialog id="dialog-nyahaktif" class="dialog-borang" aria-labelledby="dialog-nyahaktif-tajuk">
    <form method="post" action="<?= url_to('manager.pegawai.status', $id) ?>" novalidate
          data-simpan="Nyahaktifkan akaun ini?" data-sahkan-teks="<?= esc($nama, 'attr') ?> akan dilog keluar serta-merta dan tidak boleh log masuk sehingga akaun diaktifkan semula."
          data-sahkan-butang="Ya, nyahaktifkan" data-tajuk-berjaya="Akaun dinyahaktifkan" data-tajuk-gagal="Gagal dinyahaktifkan">
        <?= csrf_field() ?>
        <input type="hidden" name="tindakan" value="nyahaktif">
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
            <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg>
                </span>
                <div>
                    <h2 id="dialog-nyahaktif-tajuk" class="text-base font-bold text-slate-900">Nyahaktifkan akaun</h2>
                    <p class="mt-0.5 text-xs text-slate-500"><?= esc($nama) ?> · <?= esc($sasaran['username']) ?></p>
                </div>
            </div>
            <button type="button" data-tutup-dialog class="-mt-1 -mr-2 grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
            </button>
        </div>
        <div class="p-6">
            <ul class="space-y-1.5 rounded-2xl bg-slate-50 p-4 text-xs leading-relaxed text-slate-600">
                <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-rose-500" aria-hidden="true"></span><span>Pegawai tidak boleh log masuk dan sesi aktifnya ditamatkan serta-merta.</span></li>
                <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-slate-400" aria-hidden="true"></span><span>Data akaun dan rekod tindakan <strong class="font-semibold">tidak dipadam</strong>. Akaun boleh diaktifkan semula bila-bila masa.</span></li>
            </ul>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <button type="button" data-tutup-dialog class="btn-lembut">Batal</button>
            <button type="submit" class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700">Nyahaktifkan</button>
        </div>
    </form>
</dialog>
<?php endif ?>
<?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
