<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
/**
 * @var array      $pegawai  sesi pegawai
 * @var array|null $akaun    maklumat pegawai (users + peranan, bahagian, jawatan)
 */
$a       = $akaun ?? [];
$bulan   = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$masa    = static fn ($ts, bool $jam = false): string => (int) $ts > 946684800 ? /* abaikan nilai lama yang tidak sah (sebelum tahun 2000) */ date('j', (int) $ts) . ' ' . $bulan[(int) date('n', (int) $ts)] . ' ' . date('Y', (int) $ts) . ($jam ? ', ' . date('g:i a', (int) $ts) : '') : '—';
$kata    = array_slice(preg_split('/\s+/u', trim((string) ($a['first_name'] ?? ''))) ?: [], 0, 2);
$inisial = mb_strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), $kata))) ?: '?';
$kad     = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';

/** Medan paparan sahaja dengan ikon kunci. */
$terkunci = static fn (string $label, ?string $nilai, string $petunjuk = ''): string => '<div>'
    . '<span class="mb-1.5 block text-sm font-medium text-slate-700">' . esc($label) . '</span>'
    . '<div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-700 ring-1 ring-slate-200 ring-inset">'
    . '<span class="truncate">' . esc(trim((string) $nilai) !== '' ? (string) $nilai : '—') . '</span>'
    . '<svg class="size-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>'
    . '</div>' . ($petunjuk !== '' ? '<p class="mt-1.5 text-xs text-slate-500">' . esc($petunjuk) . '</p>' : '') . '</div>';
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Profil</h1>
    <p class="mt-1 text-sm text-slate-500">Maklumat akaun dan penempatan anda.</p>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <!-- ============ Kad identiti ============ -->
    <aside class="dash-masuk <?= $kad ?> overflow-hidden lg:sticky lg:top-24" style="--d:80ms">
        <div class="relative isolate h-24 overflow-hidden bg-slate-950">
            <div class="latar-grid-pegawai pointer-events-none absolute inset-0 -z-10" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -top-16 -left-10 -z-10 size-56 rounded-full bg-sky-500/30 blur-3xl" aria-hidden="true"></div>
        </div>
        <div class="-mt-10 px-6 pb-6 text-center">
            <span class="relative mx-auto grid size-20 place-items-center rounded-full bg-sky-500 text-2xl font-bold text-white ring-4 ring-white">
                <?= esc($inisial) ?>
                <span class="absolute right-0.5 bottom-0.5 size-4 rounded-full ring-[3px] ring-white <?= (int) ($a['status'] ?? 0) === 1 ? 'bg-emerald-500' : 'bg-slate-400' ?>" aria-hidden="true"></span>
            </span>
            <h2 class="mt-4 text-lg font-bold text-slate-900"><?= esc($a['first_name'] ?? '') ?></h2>
            <p class="text-sm text-slate-500"><?= esc($a['username'] ?? '') ?></p>
            <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700 ring-1 ring-sky-100">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z"/></svg>
                <?= esc($a['nama_peranan'] ?? 'Pegawai') ?>
            </span>

            <dl class="mt-6 space-y-3 text-left text-sm">
                <?php foreach ([
                    ['Log masuk terakhir', $masa($a['last_login'] ?? 0, true)],
                    ['Ahli sejak', $masa($a['registered_at'] ?? 0)],
                    ['Akaun dikemas kini', $masa($a['updated_at'] ?? 0)],
                ] as [$label, $nilai]): ?>
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5">
                        <dt class="text-xs text-slate-500"><?= esc($label) ?></dt>
                        <dd class="text-right text-xs font-semibold text-slate-800"><?= esc($nilai) ?></dd>
                    </div>
                <?php endforeach ?>
            </dl>
        </div>
    </aside>

    <div class="space-y-6 lg:col-span-2">
        <!-- ============ Maklumat peribadi & hubungan ============ -->
        <form action="<?= url_to('manager.profil.simpan') ?>" method="post" novalidate data-pantau-ubah
              data-simpan="Simpan no. telefon?" data-sahkan-teks="No. telefon bimbit anda akan dikemas kini."
              class="dash-masuk <?= $kad ?>" style="--d:140ms">
            <?= csrf_field() ?>
            <header class="flex items-center gap-3 border-b border-slate-100 px-6 py-4">
                <span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
                <div><h2 class="text-base font-semibold text-slate-900">Maklumat peribadi &amp; hubungan</h2><p class="text-xs text-slate-500">Hanya no. telefon boleh dikemas kini di sini.</p></div>
            </header>
            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <div class="sm:col-span-2"><?= $terkunci('Nama penuh', $a['first_name'] ?? '', 'Nama rasmi dikemas kini oleh pentadbir sistem.') ?></div>
                <?= $terkunci('ID Pekerja', $a['username'] ?? '') ?>
                <?= $terkunci('E-mel rasmi', $a['email_address'] ?? '', 'Digunakan untuk log masuk.') ?>
                <?= medan('tel', 'telefon', 'No. telefon bimbit', $a['phone'] ?? '', ['wajib' => true, 'pemegang' => '0123456789', 'attrs' => ['maxlength' => 15, 'inputmode' => 'tel', 'autocomplete' => 'tel']]) ?>
            </div>
            <div class="flex justify-end border-t border-slate-100 px-6 py-4">
                <button type="submit" class="btn-gelap">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>

        <!-- ============ Penempatan ============ -->
        <section class="dash-masuk <?= $kad ?>" style="--d:200ms" aria-labelledby="tajuk-penempatan">
            <header class="flex items-center gap-3 border-b border-slate-100 px-6 py-4">
                <span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V7l8-4 8 4v14M9 21v-5h6v5"/></svg></span>
                <div><h2 id="tajuk-penempatan" class="text-base font-semibold text-slate-900">Penempatan</h2><p class="text-xs text-slate-500">Ditetapkan oleh pentadbir sistem.</p></div>
            </header>
            <dl class="grid gap-x-8 gap-y-5 p-6 text-sm sm:grid-cols-2">
                <?php foreach ([
                    ['Bahagian', $a['nama_bahagian'] ?? ''],
                    ['Jawatan', $a['nama_jawatan'] ?? ''],
                    ['Gred jawatan', $a['GredJawatan'] ?? ''],
                    ['Peranan sistem', $a['nama_peranan'] ?? ''],
                ] as [$label, $nilai]): ?>
                    <div>
                        <dt class="text-xs text-slate-400"><?= esc($label) ?></dt>
                        <dd class="mt-1 font-semibold text-slate-800"><?= esc(trim((string) $nilai) !== '' ? $nilai : '—') ?></dd>
                    </div>
                <?php endforeach ?>
            </dl>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
