<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\TetapanSistemModel;

/**
 * @var array<string, array{nilai:string, dikemaskini:?string, oleh:?string}> $tetapan
 * @var array{bil:int, amaun:float} $bayaran
 */
$kad   = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$masa  = static function (?string $t) use ($bulan): string {
    $ts = $t ? strtotime($t) : false;

    return $ts ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, g:i a', $ts) : '';
};

$yuran = [
    'baharu' => [TetapanSistemModel::BAYARAN_BAHARU, 'Yuran pendaftaran baharu', 'Dikenakan kepada pemohon yang mendaftar syarikat buat kali pertama.',
        'M12 5v14M5 12h14', 'bg-sky-50 text-sky-600'],
    'pembaharuan' => [TetapanSistemModel::BAYARAN_PEMBAHARUAN, 'Yuran pembaharuan', 'Dikenakan semasa pembaharuan pendaftaran syarikat yang sedia ada.',
        'M21 12a9 9 0 1 1-2.64-6.36M21 3v6h-6', 'bg-violet-50 text-violet-600'],
];
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tetapan Bayaran</h1>
    <p class="mt-1 text-sm text-slate-500">Amaun yuran yang perlu dibayar oleh pemohon melalui portal.</p>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <!-- ============ Amaun yuran ============ -->
    <form action="<?= url_to('manager.tetapanbayaran.simpan') ?>" method="post" novalidate data-pantau-ubah
          data-simpan="Simpan amaun bayaran?" data-sahkan-teks="Amaun baharu berkuat kuasa serta-merta untuk semua pembayaran selepas ini."
          class="dash-masuk <?= $kad ?> overflow-hidden lg:col-span-2" style="--d:80ms">
        <?= csrf_field() ?>
        <header class="flex flex-col gap-3 border-b border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Kadar yuran semasa</h2>
                <p class="text-xs text-slate-500">Dalam Ringgit Malaysia (RM), antara RM0.01 hingga RM999,999.99.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>Berkuat kuasa serta-merta
            </span>
        </header>

        <div class="grid gap-4 p-6 md:grid-cols-2">
            <?php foreach ($yuran as $nama => [$kunci, $label, $keterangan, $ikon, $warna]): $t = $tetapan[$kunci]; ?>
                <div class="rounded-2xl bg-slate-50/70 p-5 ring-1 ring-slate-200/70">
                    <div class="flex items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl <?= $warna ?>">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikon ?>"/></svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900"><?= esc($label) ?></p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500"><?= esc($keterangan) ?></p>
                        </div>
                    </div>
                    <div class="mt-5 [&_input]:bg-white [&_input]:text-lg [&_input]:font-bold [&_input]:tabular-nums">
                        <?= medan('wang', $nama, 'Amaun', number_format((float) $t['nilai'], 2, '.', ''), ['wajib' => true, 'attrs' => ['maxlength' => 12, 'autocomplete' => 'off']]) ?>
                    </div>
                    <p class="mt-3 text-[11px] text-slate-400">
                        <?= $t['dikemaskini'] ? 'Dikemas kini ' . esc($masa($t['dikemaskini'])) . ($t['oleh'] ? ' oleh ' . esc($t['oleh']) : '') : 'Nilai lalai sistem (belum pernah diubah)' ?>
                    </p>
                </div>
            <?php endforeach ?>
        </div>

        <footer class="flex flex-col gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">Bayaran yang telah dibuat sebelum ini tidak terjejas.</p>
            <button type="submit" class="btn-gelap">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                Simpan Tetapan
            </button>
        </footer>
    </form>

    <!-- ============ Ringkasan ============ -->
    <aside class="dash-masuk space-y-6" style="--d:140ms">
        <section class="relative isolate overflow-hidden rounded-3xl bg-slate-950 p-6 text-white" aria-labelledby="tajuk-kutipan">
            <div class="latar-grid-pegawai pointer-events-none absolute inset-0 -z-10 opacity-70" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -top-16 -right-10 -z-10 size-48 rounded-full bg-sky-500/25 blur-3xl" aria-hidden="true"></div>
            <h2 id="tajuk-kutipan" class="text-sm text-slate-400">Kutipan bulan ini</h2>
            <p class="mt-2 text-3xl font-bold tracking-tight tabular-nums">RM <?= number_format($bayaran['amaun'], 2) ?></p>
            <p class="mt-1 text-xs text-slate-400"><?= number_format($bayaran['bil']) ?> transaksi berjaya · <?= $bulan[(int) date('n')] ?> <?= date('Y') ?></p>
        </section>
        <section class="<?= $kad ?> p-6" aria-labelledby="tajuk-nota">
            <h2 id="tajuk-nota" class="text-sm font-semibold text-slate-900">Perlu diketahui</h2>
            <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-slate-600">
                <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-sky-500" aria-hidden="true"></span>Amaun dipaparkan kepada pemohon di halaman bayaran dan dihantar ke gerbang pembayaran.</li>
                <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-sky-500" aria-hidden="true"></span>Tetapan ini dikongsi dengan sistem lama, jadi perubahan berkuat kuasa di kedua-dua sistem.</li>
                <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-sky-500" aria-hidden="true"></span>Setiap perubahan direkodkan dalam log sistem.</li>
            </ul>
        </section>
    </aside>
</div>
<?= $this->endSection() ?>
