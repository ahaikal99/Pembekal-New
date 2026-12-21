<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/**
 * Rangka halaman permohonan: pengepala + kemajuan, navigasi 5 bahagian, kandungan bahagian semasa.
 *
 * @var int                 $vid
 * @var string              $slug
 * @var array               $lb
 * @var array               $bahagian  slug => [tajuk, keterangan, fail]
 * @var array<string,bool>  $status
 * @var bool                $bolehUbah
 * @var array|null          $dipulangkan ulasan Penyemak / Pelulus (jenis, ulasan, tarikhmasa) jika permohonan dipulangkan
 * @var bool                $perluBaharui pendaftaran tamat tempoh, menunggu bayaran pembaharuan
 * @var string              $kandungan  HTML bahagian semasa (dijana oleh pengawal)
 */
$dipulangkan ??= null;
$perluBaharui ??= false;
$slugs     = array_keys($bahagian);
$kedudukan = (int) array_search($slug, $slugs, true);
$lengkap   = count(array_filter($status));
$jumlah    = count($bahagian);
$peratus   = (int) round($lengkap / $jumlah * 100);
$ikon      = [
    'pembaharuan'    => 'M4 4v6h6M20 20v-6h-6M5.6 15a7 7 0 0 0 12.7 2M18.4 9A7 7 0 0 0 5.7 7',
    'latar-belakang' => 'M4 21V7l8-4 8 4v14M9 21v-5h6v5M9 10h.01M15 10h.01',
    'perniagaan'     => 'M3 3v18h18M7 15l4-4 3 3 5-6',
    'dokumen'        => 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M12 18v-6m0 0-2.5 2.5M12 12l2.5 2.5',
    'pendaftaran'    => 'M9 12l2 2 4-4M7.8 4.7a3.4 3.4 0 0 0 1.9-.8 3.4 3.4 0 0 1 4.6 0c.5.5 1.2.8 1.9.8a3.4 3.4 0 0 1 3.1 3.1c.1.7.3 1.4.8 1.9a3.4 3.4 0 0 1 0 4.6 3.4 3.4 0 0 0-.8 1.9 3.4 3.4 0 0 1-3.1 3.1 3.4 3.4 0 0 0-1.9.8 3.4 3.4 0 0 1-4.6 0 3.4 3.4 0 0 0-1.9-.8 3.4 3.4 0 0 1-3.1-3.1 3.4 3.4 0 0 0-.8-1.9 3.4 3.4 0 0 1 0-4.6c.5-.5.8-1.2.8-1.9a3.4 3.4 0 0 1 3.1-3.1Z',
    'senarai-semak'  => 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11',
    'akuan'          => 'M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z',
];

ob_start();
?>
<div class="w-full shrink-0 rounded-2xl bg-white/85 p-4 shadow-xs ring-1 ring-slate-200/70 backdrop-blur md:w-64">
    <div class="flex items-baseline justify-between">
        <span class="text-xs font-semibold text-slate-500">Kemajuan permohonan</span>
        <span class="text-sm font-bold text-slate-900"><?= $lengkap ?><span class="font-medium text-slate-400">/<?= $jumlah ?></span></span>
    </div>
    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $peratus ?>" aria-label="Kemajuan permohonan">
        <div class="dash-isi h-full rounded-full <?= $lengkap === $jumlah ? 'bg-emerald-500' : 'bg-sky-500' ?>" style="width: <?= $peratus ?>%; --d: 300ms"></div>
    </div>
    <p class="mt-2.5 flex items-center gap-1.5 text-xs text-slate-500">
        <span class="size-1.5 rounded-full <?= $perluBaharui ? 'bg-red-500' : ($dipulangkan !== null ? 'bg-amber-400' : ($bolehUbah ? 'bg-violet-400' : 'bg-sky-500')) ?>" aria-hidden="true"></span>
        <?= esc($perluBaharui ? 'Telah Tamat Tempoh' : ($dipulangkan !== null ? 'Perlu Kemaskini' : \App\Models\MaklumatLatarBelakangModel::labelStatus($lb['status'] ?? null, $lb['nama_status'] ?? 'Belum Hantar'))) ?>
    </p>
    <a href="<?= url_to('pemohon.permohonan.cetak', $vid) ?>" target="_blank" rel="noopener"
       class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-700">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>
        Cetak Permohonan<span class="sr-only"> (tab baharu)</span>
    </a>
</div>
<?php $kemajuan = ob_get_clean() ?>

<?= view('partials/pengepala_halaman', [
    'tajuk'      => trim((string) $lb['NamaSyarikat']) !== '' ? $lb['NamaSyarikat'] : 'Permohonan',
    'keterangan' => 'No. rujukan ' . $lb['NoRujukan'] . (! empty($lb['nama_kategori']) ? ' · ' . $lb['nama_kategori'] : ''),
    'tambahan'   => $kemajuan,
], ['saveData' => false]) ?>

<?php if ($perluBaharui && $slug !== 'pembaharuan'): ?>
    <div class="dash-masuk mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-red-50 px-5 py-4 ring-1 ring-red-200" style="--d:80ms" role="alert">
        <p class="text-sm text-red-900"><span class="font-semibold">Pendaftaran telah tamat tempoh.</span> Maklumat boleh dikemas kini selepas bayaran pembaharuan dibuat.</p>
        <a href="<?= url_to('pemohon.bayaran', $vid) ?>" class="inline-flex items-center rounded-xl bg-red-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-red-700">Bayar Pembaharuan</a>
    </div>
<?php elseif (! $perluBaharui && ! $bolehUbah && $slug !== 'akuan'): ?>
    <div class="dash-masuk mt-6 flex items-start gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-5 py-4" style="--d:80ms" role="status">
        <svg class="mt-0.5 size-5 shrink-0 text-sky-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        <p class="text-sm text-sky-900"><span class="font-semibold">Mod paparan sahaja.</span> Permohonan ini telah dihantar dan maklumat tidak boleh diubah.</p>
    </div>
<?php endif ?>

<?php if (\App\Models\BayaranModel::perluBayar($lb)): ?>
    <div class="dash-masuk mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-indigo-50 px-5 py-4 ring-1 ring-indigo-200" style="--d:80ms" role="status">
        <p class="text-sm text-indigo-900"><span class="font-semibold">Permohonan telah diluluskan.</span> Buat bayaran yuran untuk mengaktifkan pendaftaran.</p>
        <a href="<?= url_to('pemohon.bayaran', $vid) ?>" class="inline-flex items-center rounded-xl bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-indigo-700">Buat Bayaran</a>
    </div>
<?php endif ?>

<?php if ($dipulangkan !== null): ?>
    <!-- Dipulangkan oleh Penyemak / Pelulus -->
    <?php $masaPulang = strtotime((string) $dipulangkan['tarikhmasa']) ?>
    <div class="dash-masuk mt-6 rounded-2xl bg-amber-50 px-4 py-3.5 ring-1 ring-amber-200/70" style="--d:80ms" role="status">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
            <p class="flex items-center gap-2 text-sm font-semibold text-amber-900">
                <svg class="size-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                Permohonan perlu dikemas kini — ulasan <?= ($dipulangkan['jenis'] ?? '') === 'TOLAK' ? 'pelulus' : 'penyemak' ?>
            </p>
            <?php if ($masaPulang): ?>
                <span class="text-xs text-amber-700/70"><?= date('d/m/Y', $masaPulang) ?></span>
            <?php endif ?>
        </div>
        <p class="mt-1.5 text-sm leading-relaxed text-amber-900/85"><?= nl2br(esc(trim((string) $dipulangkan['ulasan']) ?: 'Sila semak dan lengkapkan maklumat permohonan.')) ?></p>
        <p class="mt-1.5 text-xs text-amber-700/70">Selepas membuat pembetulan, hantar semula permohonan melalui bahagian Akuan &amp; Hantar.</p>
    </div>
<?php endif ?>

<div class="mt-8 grid gap-6 lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-8">
    <!-- ============ Navigasi bahagian ============ -->
    <aside class="dash-masuk lg:sticky lg:top-24 lg:self-start" style="--d:120ms">
        <nav aria-label="Bahagian permohonan">
            <ol class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 lg:mx-0 lg:flex-col lg:gap-1 lg:overflow-visible lg:rounded-3xl lg:border lg:border-slate-200/80 lg:bg-white lg:p-2.5 lg:shadow-[0_1px_2px_rgba(15,23,42,.04)]">
                <?php foreach ($bahagian as $s => [$tajuk]): ?>
                    <?php
                    $n     = array_search($s, $slugs, true) + 1;
                    $aktif = $s === $slug;
                    $siap  = $status[$s] ?? false;
                    ?>
                    <li class="shrink-0">
                        <a href="<?= url_to('pemohon.permohonan.bahagian', $vid, $s) ?>" <?= $aktif ? 'aria-current="step"' : '' ?>
                           class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 transition <?= $aktif ? 'bg-sky-50 ring-1 ring-sky-200' : 'bg-white ring-1 ring-slate-200 hover:bg-slate-50 lg:bg-transparent lg:ring-0' ?>">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full text-sm font-bold transition
                                <?= $siap ? 'bg-emerald-500 text-white' : ($aktif ? 'bg-white text-sky-600 ring-2 ring-sky-500' : 'bg-slate-100 text-slate-500 group-hover:bg-white group-hover:ring-1 group-hover:ring-slate-200') ?>">
                                <?php if ($siap): ?>
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                                <?php else: ?>
                                    <?= $n ?>
                                <?php endif ?>
                            </span>
                            <span class="min-w-0 leading-tight">
                                <span class="block text-sm font-semibold whitespace-nowrap <?= $aktif ? 'text-sky-900' : 'text-slate-800' ?> lg:whitespace-normal"><?= esc($tajuk) ?></span>
                                <span class="mt-0.5 block text-xs <?= $siap ? 'text-emerald-600' : ($s === 'pembaharuan' ? 'font-semibold text-red-600' : 'text-slate-400') ?>"><?= $s === 'akuan' ? ($siap ? 'Dihantar' : 'Belum dihantar') : ($s === 'pembaharuan' ? ($siap ? 'Telah dibayar' : 'Belum dibayar') : ($siap ? 'Lengkap' : 'Belum lengkap')) ?></span>
                            </span>
                        </a>
                    </li>
                <?php endforeach ?>
            </ol>
        </nav>

        <a href="<?= url_to('pemohon.aduan.baru') ?>?dari=<?= rawurlencode(service('request')->getUri()->getPath()) ?>"
           class="mt-4 hidden items-center gap-3 rounded-2xl border border-dashed border-slate-300 px-4 py-3 text-sm text-slate-600 transition hover:border-sky-300 hover:bg-white hover:text-slate-900 lg:flex">
            <svg class="size-5 shrink-0 text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/></svg>
            <span><span class="block font-semibold">Perlukan bantuan?</span><span class="text-xs text-slate-500">Hantar aduan kepada kami</span></span>
        </a>
    </aside>

    <!-- ============ Kandungan bahagian ============ -->
    <div class="min-w-0">
        <div class="dash-masuk mb-6 flex items-start gap-4" style="--d:160ms">
            <span class="ikon-lembut size-11 shrink-0 !rounded-2xl">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikon[$slug] ?>"/></svg>
            </span>
            <div>
                <p class="text-xs font-semibold tracking-wider text-sky-600 uppercase">Bahagian <?= $kedudukan + 1 ?> daripada <?= $jumlah ?></p>
                <h2 class="mt-0.5 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"><?= esc($bahagian[$slug][0]) ?></h2>
                <p class="mt-1 text-sm text-slate-500"><?= esc($bahagian[$slug][1]) ?></p>
            </div>
        </div>

        <div class="dash-masuk" style="--d:200ms">
            <?= $kandungan ?>
        </div>
    </div>
</div>

<?php if (is_string($d = session('buka_dialog'))): ?>
    <div hidden data-buka-dialog-auto="<?= esc($d, 'attr') ?>"></div>
<?php endif ?>
<?= $this->endSection() ?>
