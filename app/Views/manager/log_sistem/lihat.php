<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\UserModel;

/**
 * @var array  $log
 * @var array{jenis:string, data:array<string,string>|string} $butiran  (nilai sensitif sudah disembunyikan)
 * @var string|null $json   butiran JSON tersusun (nilai sensitif sudah disembunyikan)
 * @var string $papar  json | jadual
 * @var string $kembali
 */
$kad     = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan   = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$ts      = strtotime((string) $log['created_at']);
$masa    = $ts ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ', ' . date('g:i:s a', $ts) : '—';
$ada     = $log['user_id'] !== null;
$pemohon = $ada && (int) $log['role'] === UserModel::ROLE_PEMOHON;
?>
<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-900">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 5.2a.75.75 0 0 1 0 1.06L9.06 10l3.74 3.74a.75.75 0 1 1-1.06 1.06l-4.27-4.27a.75.75 0 0 1 0-1.06l4.27-4.27a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
        Senarai log
    </a>
    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1">
        <h1 class="text-2xl font-bold tracking-tight break-words text-slate-900"><?= esc(trim((string) $log['activity']) ?: '—') ?></h1>
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 tabular-nums">#<?= (int) $log['lid'] ?></span>
    </div>
    <p class="mt-1 text-sm text-slate-500"><?= esc($log['module'] ?: '—') ?> · <?= esc($masa) ?></p>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <!-- Ringkasan -->
    <section class="dash-masuk <?= $kad ?>" style="--d:60ms" aria-labelledby="tajuk-ringkasan">
        <h2 id="tajuk-ringkasan" class="border-b border-slate-100 px-6 py-4 text-sm font-bold text-slate-900">Ringkasan</h2>
        <dl class="space-y-3 p-6 text-sm">
            <?php foreach ([
                ['ID log', '#' . (int) $log['lid']],
                ['Modul', $log['module'] ?: '—'],
                ['Masa', $masa],
            ] as [$label, $nilai]): ?>
                <div class="flex items-start justify-between gap-3">
                    <dt class="shrink-0 whitespace-nowrap text-slate-500"><?= esc($label) ?></dt>
                    <dd class="text-right font-semibold break-words text-slate-800"><?= esc($nilai) ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
        <div class="border-t border-slate-100 p-6">
            <h3 class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Dilakukan oleh</h3>
            <?php if ($ada): ?>
                <p class="mt-2 font-semibold break-words text-slate-900"><?= esc($log['first_name'] ?: '—') ?></p>
                <p class="text-sm break-all text-slate-500"><?= esc($log['email_address'] ?: '—') ?></p>
                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded px-2 py-0.5 font-semibold <?= $pemohon ? 'bg-sky-50 text-sky-700' : 'bg-slate-900 text-white' ?>"><?= $pemohon ? 'Pemohon' : esc($log['nama_peranan'] ?: 'Pegawai') ?></span>
                    <span class="text-slate-400 tabular-nums">ID <?= (int) $log['user_id'] ?></span>
                    <?php if ((int) $log['status'] !== UserModel::STATUS_AKTIF): ?><span class="rounded bg-rose-50 px-2 py-0.5 font-semibold text-rose-700">Tidak aktif</span><?php endif ?>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="<?= esc(url_to('manager.logsistem') . '?' . http_build_query(['q' => (string) $log['user_id']]), 'attr') ?>" class="btn-lembut">Semua aktiviti pengguna ini</a>
                    <?php if ($pemohon): ?><a href="<?= url_to('manager.pengguna.lihat', (int) $log['user_id']) ?>" class="btn-lembut">Profil pemohon</a><?php endif ?>
                </div>
            <?php else: ?>
                <p class="mt-2 text-sm text-slate-500">Akaun pengguna (ID <?= esc($log['fk_pegawai']) ?>) tidak ditemui. Akaun mungkin telah dipadam.</p>
            <?php endif ?>
        </div>
    </section>

    <!-- Butiran -->
    <section class="dash-masuk <?= $kad ?> overflow-hidden lg:col-span-2" style="--d:120ms" aria-labelledby="tajuk-butiran">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-3.5">
            <div class="flex items-center gap-2">
                <h2 id="tajuk-butiran" class="text-sm font-bold text-slate-900">Butiran aktiviti</h2>
                <?php if ($butiran['jenis'] === 'senarai'): ?><span class="text-xs text-slate-400"><?= count($butiran['data']) ?> medan</span><?php endif ?>
            </div>
            <?php if ($json !== null): ?>
                <div class="flex items-center gap-2">
                    <nav class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold" aria-label="Format paparan butiran">
                        <?php foreach (['json' => 'JSON', 'jadual' => 'Jadual'] as $k => $label): ?>
                            <a href="<?= url_to('manager.logsistem.lihat', (int) $log['lid']) . ($k === 'json' ? '' : '?papar=' . $k) ?>" <?= $papar === $k ? 'aria-current="true"' : '' ?>
                               class="rounded-lg px-3 py-1 transition <?= $papar === $k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>"><?= $label ?></a>
                        <?php endforeach ?>
                    </nav>
                    <?php if ($papar === 'json'): ?>
                        <button type="button" data-salin="#json-butiran" data-salin-mesej="JSON disalin." class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-200 transition ring-inset hover:bg-slate-50">
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg>
                            Salin
                        </button>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </div>
        <?php if ($butiran['jenis'] === 'kosong'): ?>
            <p class="px-6 py-10 text-center text-sm text-slate-500">Tiada butiran tambahan direkodkan untuk aktiviti ini.</p>
        <?php elseif ($json !== null && $papar === 'json'): ?>
            <pre id="json-butiran" class="max-h-[32rem] overflow-auto bg-slate-950 p-6 font-mono text-xs leading-relaxed text-slate-300"><code><?= \App\Models\LogSistemModel::serlahJson($json) ?></code></pre>
            <p class="border-t border-slate-100 bg-slate-50/60 px-6 py-3 text-xs text-slate-500">Medan sensitif seperti kata laluan dan token disembunyikan secara automatik.</p>
        <?php elseif ($butiran['jenis'] === 'teks'): ?>
            <pre class="overflow-x-auto p-6 font-mono text-xs leading-relaxed whitespace-pre-wrap break-words text-slate-700"><?= esc($butiran['data']) ?></pre>
        <?php else: ?>
            <dl class="divide-y divide-slate-100">
                <?php foreach ($butiran['data'] as $k => $v): ?>
                    <div class="grid gap-1 px-6 py-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] sm:gap-4">
                        <dt class="font-mono text-xs break-all text-slate-500"><?= esc($k) ?></dt>
                        <dd class="text-sm break-words text-slate-800">
                            <?php if ($v === ''): ?>
                                <span class="text-slate-400">(kosong)</span>
                            <?php elseif ($v === \App\Models\LogSistemModel::DISEMBUNYIKAN): ?>
                                <span class="inline-flex items-center gap-1.5 text-slate-400" title="Disembunyikan atas sebab keselamatan">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                    Disembunyikan
                                </span>
                            <?php elseif (str_contains($v, "\n")): ?>
                                <pre class="overflow-x-auto font-mono text-xs whitespace-pre-wrap"><?= esc($v) ?></pre>
                            <?php else: ?>
                                <?= esc($v) ?>
                            <?php endif ?>
                        </dd>
                    </div>
                <?php endforeach ?>
            </dl>
            <p class="border-t border-slate-100 bg-slate-50/60 px-6 py-3 text-xs text-slate-500">Medan sensitif seperti kata laluan dan token disembunyikan secara automatik.</p>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>
