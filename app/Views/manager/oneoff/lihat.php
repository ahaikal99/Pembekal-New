<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\OneOffModel;

/**
 * @var array  $rekod
 * @var bool   $kelulusan   dibuka dari menu Kelulusan
 * @var bool   $bolehPutus  boleh lulus / tolak (menu 24 & masih menunggu)
 * @var bool   $bolehUbah   boleh kemas kini (menu 10 & masih menunggu)
 * @var string $kembali
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$masa   = static function (?string $t, bool $jam = true) use ($bulan): string {
    $ts = $t !== null && $t !== '' ? strtotime($t) : false;
    if ($ts === false || $ts <= 0) {
        return '—';
    }

    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ($jam && date('H:i:s', $ts) !== '00:00:00' ? ', ' . date('g:i a', $ts) : '');
};
$teks   = static fn ($v): string => trim((string) $v) !== '' ? esc(trim((string) $v)) : '<span class="text-slate-400">—</span>';
$status = trim((string) $rekod['Status']);
$id     = (int) $rekod['pooid'];
$gaya   = [
    OneOffModel::MENUNGGU => ['bg-amber-50 text-amber-800 ring-amber-200', 'Menunggu kelulusan'],
    OneOffModel::LULUS    => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'Lulus'],
    OneOffModel::TOLAK    => ['bg-rose-50 text-rose-700 ring-rose-200', 'Tolak'],
][$status] ?? ['bg-slate-100 text-slate-600 ring-slate-200', $status ?: '—'];
$pegawaiNama = static fn (?string $nama, string $id): string => trim((string) $nama) !== ''
    ? esc(trim((string) $nama)) . ($id !== '' ? ' <span class="text-slate-400">(' . esc($id) . ')</span>' : '')
    : ($id !== '' ? esc($id) : '<span class="text-slate-400">—</span>');
$baris = static fn (string $label, string $nilai, string $lebar = ''): string => '<div class="' . $lebar . '"><dt class="text-xs font-medium text-slate-500">' . esc($label) . '</dt><dd class="mt-1 text-sm break-words whitespace-pre-line text-slate-900">' . $nilai . '</dd></div>';
?>
<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-900">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 5.2a.75.75 0 0 1 0 1.06L9.06 10l3.74 3.74a.75.75 0 1 1-1.06 1.06l-4.27-4.27a.75.75 0 0 1 0-1.06l4.27-4.27a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
        <?= $kelulusan ? 'Senarai kelulusan' : 'Senarai permohonan' ?>
    </a>
    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Permohonan One-Off #<?= $id ?></p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight break-words text-slate-900 sm:text-3xl"><?= esc((string) $rekod['SyarikatIndividu']) ?></h1>
            <p class="mt-1 font-mono text-sm text-slate-500"><?= esc((string) $rekod['NoPendaftaran']) ?></p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset <?= $gaya[0] ?>"><?= esc($gaya[1]) ?></span>
            <?php if ($bolehUbah): ?>
                <a href="<?= url_to('manager.oneoff.ubah', $id) ?>" class="btn-lembut">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    Kemas kini
                </a>
            <?php endif ?>
        </div>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <div class="space-y-6 lg:col-span-2">
        <section class="dash-masuk <?= $kad ?>" style="--d:60ms" aria-labelledby="tajuk-permohonan">
            <h2 id="tajuk-permohonan" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Maklumat permohonan</h2>
            <dl class="grid gap-5 p-6 sm:grid-cols-2">
                <?= $baris('Bahagian', $teks($rekod['nama_bahagian'] ?? '')) ?>
                <?= $baris('Tarikh permohonan', esc($masa($rekod['Created'] ?: $rekod['Tarikh']))) ?>
                <?= $baris('Sebab / tujuan pendaftaran', $teks($rekod['SebabPendaftaran']), 'sm:col-span-2') ?>
            </dl>
        </section>

        <section class="dash-masuk <?= $kad ?>" style="--d:100ms" aria-labelledby="tajuk-hubungan">
            <h2 id="tajuk-hubungan" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Maklumat perhubungan</h2>
            <dl class="grid gap-5 p-6 sm:grid-cols-2">
                <?= $baris('No. telefon', $teks($rekod['NoTel'])) ?>
                <?= $baris('E-mel', $teks($rekod['Email'])) ?>
                <?= $baris('Alamat', $teks($rekod['Alamat']), 'sm:col-span-2') ?>
            </dl>
        </section>

        <section class="dash-masuk <?= $kad ?>" style="--d:140ms" aria-labelledby="tajuk-bank">
            <h2 id="tajuk-bank" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Maklumat bank</h2>
            <dl class="grid gap-5 p-6 sm:grid-cols-2">
                <?= $baris('Bank', $teks($rekod['nama_bank'] ?? '')) ?>
                <?= $baris('No. akaun bank', '<span class="font-mono">' . $teks($rekod['NoAkaunBank']) . '</span>') ?>
            </dl>
        </section>
    </div>

    <div class="space-y-6">
        <?php if ($bolehPutus): ?>
            <section class="dash-masuk <?= $kad ?> ring-2! ring-sky-200!" style="--d:80ms" aria-labelledby="tajuk-keputusan">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 id="tajuk-keputusan" class="text-sm font-bold text-slate-900">Keputusan</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Semak maklumat permohonan sebelum membuat keputusan.</p>
                </div>
                <form method="post" action="<?= url_to('manager.oneoff.keputusan', $id) ?>" novalidate
                      data-sahkan="Sahkan keputusan ini?" data-sahkan-teks="Keputusan tidak boleh diubah selepas disimpan." data-sahkan-butang="Ya, sahkan" data-memuat="Sedang menyimpan keputusan…">
                    <?= csrf_field() ?>
                    <div class="space-y-5 p-6">
                        <?= medan_radio('keputusan', 'Keputusan', [OneOffModel::LULUS => 'Lulus', OneOffModel::TOLAK => 'Tolak'], '', ['wajib' => true]) ?>
                        <?= medan('textarea', 'catatan', 'Ulasan / catatan', '', ['baris' => 4, 'petunjuk' => 'Wajib jika permohonan ditolak.', 'pemegang' => 'Nyatakan ulasan atau sebab permohonan ditolak', 'attrs' => ['maxlength' => 2000, 'data-wajib-jika' => 'keputusan=' . OneOffModel::TOLAK]]) ?>
                    </div>
                    <div class="flex justify-end border-t border-slate-100 px-6 py-4">
                        <button type="submit" class="btn-gelap">Simpan keputusan</button>
                    </div>
                </form>
            </section>
        <?php endif ?>

        <section class="dash-masuk <?= $kad ?>" style="--d:120ms" aria-labelledby="tajuk-rekod">
            <h2 id="tajuk-rekod" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Rekod tindakan</h2>
            <ol class="space-y-5 p-6" role="list">
                <li class="flex gap-3">
                    <span class="mt-1 size-2.5 shrink-0 rounded-full bg-sky-500" aria-hidden="true"></span>
                    <div class="min-w-0 text-sm">
                        <p class="font-semibold text-slate-900">Permohonan dimasukkan</p>
                        <p class="mt-0.5 text-slate-600"><?= $pegawaiNama($rekod['nama_pemasuk'] ?? null, trim((string) $rekod['DimasukkanOleh'])) ?></p>
                        <p class="text-xs text-slate-400"><?= esc($masa($rekod['Created'] ?: $rekod['Tarikh'])) ?></p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <?php if ($status === OneOffModel::MENUNGGU): ?>
                        <span class="mt-1 size-2.5 shrink-0 rounded-full bg-amber-400 ring-4 ring-amber-100" aria-hidden="true"></span>
                        <div class="text-sm">
                            <p class="font-semibold text-slate-900">Menunggu kelulusan</p>
                            <p class="mt-0.5 text-xs text-slate-500">Belum diputuskan oleh pegawai kelulusan.</p>
                        </div>
                    <?php else: ?>
                        <span class="mt-1 size-2.5 shrink-0 rounded-full <?= $status === OneOffModel::LULUS ? 'bg-emerald-500' : 'bg-rose-500' ?>" aria-hidden="true"></span>
                        <div class="min-w-0 text-sm">
                            <p class="font-semibold text-slate-900"><?= $status === OneOffModel::LULUS ? 'Diluluskan' : ($status === OneOffModel::TOLAK ? 'Ditolak' : esc($status)) ?></p>
                            <p class="mt-0.5 text-slate-600"><?= $pegawaiNama($rekod['nama_pelulus'] ?? null, trim((string) $rekod['DiluluskanOleh'])) ?></p>
                            <?php if (! empty($rekod['TarikhKelulusan'])): ?><p class="text-xs text-slate-400"><?= esc($masa($rekod['TarikhKelulusan'])) ?></p><?php endif ?>
                            <?php if (trim((string) ($rekod['CatatanKelulusan'] ?? '')) !== ''): ?>
                                <p class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-[13px] break-words whitespace-pre-line text-slate-700 ring-1 ring-slate-100"><?= esc(trim((string) $rekod['CatatanKelulusan'])) ?></p>
                            <?php endif ?>
                        </div>
                    <?php endif ?>
                </li>
            </ol>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
