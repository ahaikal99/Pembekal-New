<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\PapanPemukaPegawaiModel;

/**
 * @var array       $pengguna
 * @var list<array> $syarikat
 * @var array|null  $riwayat  tindakan status terkini (log_sistem)
 * @var string      $kembali
 * @var string|null $buka     dialog dibuka automatik (pintasan dari senarai)
 */
$kad     = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan   = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$masa    = static fn ($ts, bool $jam = false): string => (int) $ts > 946684800 ? date('j', (int) $ts) . ' ' . $bulan[(int) date('n', (int) $ts)] . ' ' . date('Y', (int) $ts) . ($jam ? ', ' . date('g:i a', (int) $ts) : '') : '—';
$tarikh  = static fn (?string $t): string => $t && $t >= '1971-01-01' && $t < '9999-01-01' ? $masa(strtotime($t)) : '—';
$kata    = array_slice(preg_split('/\s+/u', trim((string) $pengguna['first_name'])) ?: [], 0, 2);
$inisial = mb_strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), $kata))) ?: '?';
$aktif   = (int) $pengguna['status'] === 1;
$errors  = session('errors') ?? [];

// Warna status permohonan (sama seperti papan pemuka)
$warnaStatus = [0 => '#94a3b8', 1 => '#257de0', 2 => '#f47230', 3 => '#00b894', 5 => '#f2a600', 6 => '#ee7fac', 8 => '#008a17', 9 => '#6a4ce2', 4 => '#ec4647'];
$labelStatus = [0 => 'Draf'] + PapanPemukaPegawaiModel::STATUS;
?>
<?php
$autoDialog = session('buka_dialog') ?: ($buka ?? null);
if ($autoDialog === 'dialog-nyahaktif' && (int) $pengguna['status'] !== 1) {
    $autoDialog = null; // akaun sudah tidak aktif
}
?>
<?php if ($autoDialog): ?><div hidden data-buka-dialog-auto="<?= esc($autoDialog, 'attr') ?>"></div><?php endif ?>

<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-900">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 5.2a.75.75 0 0 1 0 1.06L9.06 10l3.74 3.74a.75.75 0 1 1-1.06 1.06l-4.27-4.27a.75.75 0 0 1 0-1.06l4.27-4.27a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
        Senarai pengguna
    </a>
</div>

<?php if (! $aktif): ?>
    <div class="dash-masuk mt-4 flex gap-3 rounded-2xl bg-rose-50 p-4 ring-1 ring-rose-200" role="status" style="--d:30ms">
        <svg class="mt-0.5 size-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg>
        <div class="min-w-0 text-sm">
            <p class="font-semibold text-rose-900">Akaun ini tidak aktif</p>
            <p class="mt-0.5 text-rose-800">
                Pengguna tidak boleh log masuk ke portal pemohon.
                <?php if ($riwayat && $riwayat['tindakan'] === 'nyahaktif'): ?>
                    Dinyahaktifkan <?= esc($masa(strtotime($riwayat['masa']), true)) ?><?= $riwayat['oleh'] !== '' ? ' oleh ' . esc($riwayat['oleh']) : '' ?>.
                <?php endif ?>
            </p>
            <?php if ($riwayat && $riwayat['tindakan'] === 'nyahaktif' && $riwayat['sebab'] !== ''): ?>
                <p class="mt-2 rounded-xl bg-white/70 px-3 py-2 text-rose-900 ring-1 ring-rose-100"><span class="font-semibold">Sebab:</span> <?= esc($riwayat['sebab']) ?></p>
            <?php endif ?>
        </div>
    </div>
<?php endif ?>

<div class="mt-4 grid gap-6 lg:grid-cols-3 lg:items-start">
    <!-- ============ Profil pengguna ============ -->
    <aside class="dash-masuk <?= $kad ?> overflow-hidden lg:sticky lg:top-24" style="--d:60ms">
        <div class="p-6 text-center">
            <span class="relative mx-auto grid size-20 place-items-center rounded-full bg-slate-900 text-2xl font-bold text-white">
                <?= esc($inisial) ?>
                <span class="absolute right-0.5 bottom-0.5 size-4 rounded-full ring-[3px] ring-white <?= $aktif ? 'bg-emerald-500' : 'bg-rose-500' ?>" aria-hidden="true"></span>
            </span>
            <h1 class="mt-4 text-lg font-bold break-words text-slate-900"><?= esc($pengguna['first_name'] ?: '—') ?></h1>
            <p class="text-sm break-all text-slate-500"><?= esc($pengguna['email_address']) ?></p>
            <span class="mt-3 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold <?= $aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>">
                <span class="size-1.5 rounded-full <?= $aktif ? 'bg-emerald-500' : 'bg-rose-500' ?>" aria-hidden="true"></span>
                <?= $aktif ? 'Akaun aktif' : 'Akaun tidak aktif' ?>
            </span>
        </div>
        <dl class="space-y-3 border-t border-slate-100 p-6 text-sm">
            <?php foreach ([
                ['No. telefon', $pengguna['phone'] ?: '—'],
                ['Didaftar', $masa($pengguna['registered_at'])],
                ['Log masuk terakhir', (int) $pengguna['last_login'] > 946684800 ? $masa($pengguna['last_login'], true) : 'Belum direkod'],
                ['Dikemas kini', $masa($pengguna['updated_at'])],
            ] as [$label, $nilai]): ?>
                <div class="flex items-center justify-between gap-3">
                    <dt class="shrink-0 whitespace-nowrap text-slate-500"><?= esc($label) ?></dt>
                    <dd class="text-right font-semibold text-slate-800"><?= esc($nilai) ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
        <div class="grid gap-2 border-t border-slate-100 p-4">
            <button type="button" data-buka-dialog="dialog-kemaskini" class="btn-gelap w-full">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4Z"/></svg>
                Kemas Kini Maklumat
            </button>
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
                <form method="post" action="<?= url_to('manager.pengguna.status', (int) $pengguna['id']) ?>"
                      data-simpan="Aktifkan semula akaun ini?" data-sahkan-teks="<?= esc($pengguna['first_name'], 'attr') ?> akan boleh log masuk ke portal pemohon semula." data-sahkan-butang="Ya, aktifkan">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tindakan" value="aktif">
                    <button type="submit" class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                        Aktifkan Semula Akaun
                    </button>
                </form>
            <?php endif ?>
        </div>
    </aside>

    <!-- ============ Syarikat ============ -->
    <section class="dash-masuk <?= $kad ?> overflow-hidden lg:col-span-2" style="--d:120ms" aria-labelledby="tajuk-syarikat">
        <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
            <div>
                <h2 id="tajuk-syarikat" class="text-base font-semibold text-slate-900">Syarikat didaftarkan</h2>
                <p class="text-xs text-slate-500">Syarikat dan permohonan di bawah akaun ini.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 tabular-nums"><?= count($syarikat) ?></span>
        </header>
        <?php if ($syarikat === []): ?>
            <p class="px-6 py-14 text-center text-sm text-slate-500">Pengguna ini belum mendaftarkan sebarang syarikat.</p>
        <?php else: ?>
            <ul class="divide-y divide-slate-100" role="list">
                <?php foreach ($syarikat as $s):
                    $kod   = (int) $s['status'];
                    $sah   = (int) $s['StatusSyarikat'] === 1 && $s['TarikhTamat'] >= date('Y-m-d') && $s['TarikhTamat'] < '9999-01-01';
                    ?>
                    <li class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-slate-900"><?= esc($s['NamaSyarikat'] ?: '—') ?></p>
                            <p class="mt-0.5 truncate text-xs text-slate-500">
                                <?= esc($s['NoRujukan'] ?: 'Tiada no. rujukan') ?>
                                <?php if ($s['kategori']): ?> · <?= esc($s['kategori']) ?><?php endif ?>
                                <?php if ($s['NoSijil']): ?> · Sijil <?= esc($s['NoSijil']) ?><?php endif ?>
                            </p>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center gap-2 sm:flex-col sm:items-end">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                                <span class="size-2 rounded-full" style="background:<?= $warnaStatus[$kod] ?? '#94a3b8' ?>" aria-hidden="true"></span>
                                <?= esc($labelStatus[$kod] ?? 'Status ' . $kod) ?>
                            </span>
                            <span class="text-xs <?= $sah ? 'text-emerald-700' : 'text-slate-400' ?>">
                                <?= $sah ? 'Sah hingga ' . $tarikh($s['TarikhTamat']) : ($s['TarikhTamat'] && $s['TarikhTamat'] < date('Y-m-d') && $s['TarikhTamat'] >= '1971-01-01' ? 'Tamat ' . $tarikh($s['TarikhTamat']) : 'Belum berdaftar') ?>
                            </span>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>
</div>

<!-- ============ Dialog: kemas kini maklumat ============ -->
<?= dialog_buka('dialog-kemaskini', 'Kemas kini maklumat pengguna', 'Kemas kini maklumat pengguna', url_to('manager.pengguna.kemaskini', (int) $pengguna['id']), 'E-mel juga digunakan sebagai ID log masuk pengguna.') ?>
    <div class="sm:col-span-2"><?= medan('text', 'nama', 'Nama penuh', $pengguna['first_name'], ['wajib' => true, 'attrs' => ['maxlength' => 150, 'autocomplete' => 'off']]) ?></div>
    <div class="sm:col-span-2"><?= medan('email', 'emel', 'E-mel', $pengguna['email_address'], ['wajib' => true, 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off']]) ?></div>
    <?= medan('tel', 'telefon', 'No. telefon', $pengguna['phone'] ?? '', ['pemegang' => '0123456789', 'attrs' => ['maxlength' => 15, 'inputmode' => 'tel']]) ?>
<?= dialog_tutup('Simpan Perubahan') ?>

<!-- ============ Dialog: set semula kata laluan ============ -->
<dialog id="dialog-kata-laluan" class="dialog-borang" aria-labelledby="dialog-kata-laluan-tajuk">
    <form method="post" action="<?= url_to('manager.pengguna.katalaluan', (int) $pengguna['id']) ?>" novalidate
          data-simpan="Set semula kata laluan?" data-sahkan-teks="Kata laluan semasa pengguna ini akan diganti serta-merta." data-sahkan-butang="Ya, set semula">
        <?= csrf_field() ?>
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
            <div>
                <h2 id="dialog-kata-laluan-tajuk" class="text-base font-bold text-slate-900">Set semula kata laluan</h2>
                <p class="mt-0.5 text-xs text-slate-500">Maklumkan kata laluan baharu kepada pengguna melalui saluran yang selamat.</p>
            </div>
            <button type="button" data-tutup-dialog class="-mt-1 -mr-2 grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
            </button>
        </div>
        <div class="grid gap-4 p-6">
            <?= view('partials/input', ['name' => 'password', 'label' => 'Kata laluan baharu', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors,
                'attrs' => ['required' => 'required', 'minlength' => '8', 'maxlength' => '72', 'data-password-strength' => 'syarat-kl-pengguna']], ['saveData' => false]) ?>
            <?= view('partials/input', ['name' => 'password_pengesahan', 'label' => 'Sahkan kata laluan baharu', 'type' => 'password', 'autocomplete' => 'new-password', 'errors' => $errors,
                'attrs' => ['required' => 'required', 'maxlength' => '72']], ['saveData' => false]) ?>
            <ul id="syarat-kl-pengguna" class="grid grid-cols-2 gap-x-4 gap-y-1.5 rounded-2xl bg-slate-50 p-4 text-xs text-slate-500">
                <?php foreach (['length' => '8 hingga 72 aksara', 'upper' => 'Huruf besar (A-Z)', 'lower' => 'Huruf kecil (a-z)', 'digit' => 'Nombor (0-9)'] as $rule => $teks): ?>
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
    <form method="post" action="<?= url_to('manager.pengguna.status', (int) $pengguna['id']) ?>" novalidate
          data-simpan="Nyahaktifkan akaun ini?" data-sahkan-teks="<?= esc($pengguna['first_name'], 'attr') ?> akan dilog keluar serta-merta dan tidak boleh log masuk sehingga akaun diaktifkan semula."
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
                    <p class="mt-0.5 text-xs text-slate-500"><?= esc($pengguna['first_name']) ?> · <?= esc($pengguna['email_address']) ?></p>
                </div>
            </div>
            <button type="button" data-tutup-dialog class="-mt-1 -mr-2 grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
            </button>
        </div>
        <div class="space-y-4 p-6">
            <ul class="space-y-1.5 rounded-2xl bg-slate-50 p-4 text-xs leading-relaxed text-slate-600">
                <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-rose-500" aria-hidden="true"></span><span>Pengguna tidak boleh log masuk dan sesi aktifnya ditamatkan serta-merta.</span></li>
                <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-slate-400" aria-hidden="true"></span><span>Data akaun dan syarikat <strong class="font-semibold">tidak dipadam</strong>. Akaun boleh diaktifkan semula bila-bila masa.</span></li>
            </ul>
            <?= medan('textarea', 'sebab', 'Sebab dinyahaktifkan', '', ['wajib' => true, 'baris' => 3, 'pemegang' => 'Contoh: Permintaan pemilik syarikat / akaun pendua', 'petunjuk' => 'Direkodkan dalam log sistem dan dipaparkan kepada pegawai lain.', 'attrs' => ['maxlength' => 255]]) ?>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <button type="button" data-tutup-dialog class="btn-lembut">Batal</button>
            <button type="submit" class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700">Nyahaktifkan</button>
        </div>
    </form>
</dialog>
<?php endif ?>
<?= $this->endSection() ?>
