<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\TetapanSistemModel;

/**
 * @var array<string,string> $tetapan   nilai semasa (kunci system_settings)
 * @var array<string, array{tutup:bool, mesej:string, dijadual:bool}> $keadaan
 * @var array<string, array{nilai:string, dikemaskini:?string, oleh:?string}> $butiran
 * @var bool $adaLajurKataLaluan
 * @var list<array> $luput    syarikat aktif yang melepasi TarikhTamat (had paparan)
 * @var int         $bilLuput jumlah sebenar
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$masa   = static fn ($t): string => ($ts = is_numeric($t) ? (int) $t : (($t ?? '') !== '' ? strtotime((string) $t) : false)) ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, g:i a', $ts) : '';
$semula = old('public_mesej', null, false) !== null;
$tanda  = static fn (string $nama, bool $asal): string => ($semula ? old($nama) !== null : $asal) ? 'checked' : '';
$input  = static fn (string $k): string => ($t = $tetapan[$k] ?? '') !== '' && ($ts = strtotime($t)) ? date('Y-m-d\TH:i', $ts) : '';
$info   = [
    'public'  => ['Log masuk & pendaftaran pemohon di portal awam.', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z'],
    'manager' => ['Log masuk pegawai. Super Admin sentiasa boleh log masuk.', 'M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Z'],
    'payment' => ['Pembayaran yuran (dikuatkuasakan oleh modul pembayaran).', 'M3 7h18v12H3zM3 11h18M7 15h3'],
];
$lencana = static function (array $k, string $suis): array {
    return match (true) {
        $suis !== '1' => ['bg-rose-50 text-rose-700 ring-rose-200', 'Ditutup'],
        $k['tutup']   => ['bg-amber-50 text-amber-800 ring-amber-200', 'Ditutup ikut jadual'],
        $k['dijadual'] => ['bg-sky-50 text-sky-700 ring-sky-200', 'Dijadual tutup'],
        default       => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'Dibuka'],
    };
};
$suisKunci = static fn (string $s): string => $s === 'payment' ? 'payment_enabled' : $s . '_login_enabled';
$kotak  = 'size-4 shrink-0 accent-emerald-600';
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tetapan Sistem</h1>
    <p class="mt-1 text-sm text-slate-500">Buka atau tutup portal, jadual penyelenggaraan, tamat tempoh pendaftaran, sesi pengguna dan polisi kata laluan.</p>
</div>

<!-- ============ Status semasa ============ -->
<dl class="dash-masuk mt-6 grid gap-4 sm:grid-cols-3" style="--d:40ms">
    <?php foreach (TetapanSistemModel::SASARAN as $s => $label): [$warna, $teks] = $lencana($keadaan[$s], (string) $tetapan[$suisKunci($s)]); ?>
        <div class="<?= $kad ?> flex items-center gap-4 p-5">
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-slate-100 text-slate-600">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $info[$s][1] ?>"/></svg>
            </span>
            <div class="min-w-0">
                <dt class="text-xs font-medium text-slate-500"><?= esc($label) ?></dt>
                <dd class="mt-1"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $warna ?>"><?= esc($teks) ?></span></dd>
            </div>
        </div>
    <?php endforeach ?>
</dl>

<!-- ============ Tamat tempoh pendaftaran ============ -->
<section id="tamat-tempoh" class="dash-masuk <?= $kad ?> mt-6 scroll-mt-24 overflow-hidden" style="--d:60ms" aria-labelledby="tajuk-tamat">
    <div class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 id="tajuk-tamat" class="text-base font-semibold text-slate-900">Tamat tempoh pendaftaran</h2>
            <p class="mt-0.5 text-sm <?= $bilLuput > 0 ? 'font-semibold text-red-700' : 'text-slate-500' ?>"><?= $bilLuput > 0 ? number_format($bilLuput) . ' permohonan telah melepasi tarikh tamat tetapi masih berstatus Aktif.' : 'Semua permohonan aktif masih dalam tempoh sah.' ?></p>
        </div>
        <div class="flex shrink-0 flex-wrap gap-2">
            <a href="<?= url_to('manager.tetapansistem') ?>?semak=<?= time() ?>#tamat-tempoh" class="btn-lembut">Semak semula</a>
            <?php if ($bilLuput > 0): ?>
                <form method="post" action="<?= url_to('manager.tetapansistem.tamat') ?>"
                      data-sahkan="Kemas kini <?= number_format($bilLuput) ?> permohonan?" data-sahkan-teks="Status ditukar kepada Telah Tamat Tempoh (status 99, StatusSyarikat 0, Lock 1). Pemohon perlu membayar pembaharuan untuk aktif semula." data-sahkan-butang="Ya, kemas kini">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-gelap">Kemas kini status</button>
                </form>
            <?php endif ?>
        </div>
    </div>
    <?php if ($bilLuput > 0): ?>
        <details class="border-t border-slate-100">
            <summary class="cursor-pointer px-6 py-3 text-sm font-medium text-slate-600 hover:text-slate-900">Lihat senarai</summary>
            <div class="max-h-80 overflow-auto border-t border-slate-100" tabindex="0" role="region" aria-label="Permohonan yang melepasi tarikh tamat">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-500"><tr><th scope="col" class="py-2.5 pr-3 pl-6">Syarikat</th><th scope="col" class="px-3 py-2.5">No. sijil</th><th scope="col" class="py-2.5 pr-6 pl-3">Tarikh tamat</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($luput as $r): ?>
                            <tr><td class="py-2.5 pr-3 pl-6 font-medium text-slate-900"><?= esc((string) $r['NamaSyarikat']) ?></td><td class="px-3 py-2.5 whitespace-nowrap text-slate-600 tabular-nums"><?= esc(trim((string) $r['NoSijil']) ?: '—') ?></td><td class="py-2.5 pr-6 pl-3 whitespace-nowrap text-slate-600 tabular-nums"><?= ($ts = strtotime((string) $r['TarikhTamat'])) ? date('d/m/Y', $ts) : '—' ?></td></tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php if ($bilLuput > count($luput)): ?><p class="border-t border-slate-100 px-6 py-3 text-xs text-slate-500">Memaparkan <?= count($luput) ?> daripada <?= number_format($bilLuput) ?>. Semua akan dikemas kini.</p><?php endif ?>
        </details>
    <?php endif ?>
</section>

<div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <!-- ============ Akses & kata laluan ============ -->
    <form action="<?= url_to('manager.tetapansistem.simpan') ?>" method="post" novalidate data-pantau-ubah
          data-simpan="Simpan tetapan sistem?" data-sahkan-teks="Perubahan berkuat kuasa serta-merta kepada semua pengguna."
          class="dash-masuk space-y-6 lg:col-span-2" style="--d:80ms">
        <?= csrf_field() ?>

        <?php foreach (TetapanSistemModel::SASARAN as $s => $label): ?>
            <section class="<?= $kad ?> overflow-hidden" aria-labelledby="tajuk-<?= $s ?>">
                <header class="flex flex-col gap-3 border-b border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 id="tajuk-<?= $s ?>" class="text-base font-semibold text-slate-900"><?= esc($label) ?></h2>
                        <p class="text-xs text-slate-500"><?= esc($info[$s][0]) ?></p>
                    </div>
                    <label class="flex shrink-0 cursor-pointer items-center gap-2.5 rounded-xl px-3.5 py-2 text-sm font-medium text-slate-700 ring-1 ring-slate-200 has-[:checked]:bg-emerald-50 has-[:checked]:text-emerald-800 has-[:checked]:ring-emerald-300">
                        <input type="checkbox" name="<?= $s ?>_buka" value="1" <?= $tanda($s . '_buka', $tetapan[$suisKunci($s)] === '1') ?> class="<?= $kotak ?>">
                        Dibuka
                    </label>
                </header>
                <div class="grid gap-5 p-6 sm:grid-cols-2">
                    <p class="text-xs text-slate-500 sm:col-span-2">Jadual penutupan (pilihan): ditutup secara automatik dalam tempoh ini walaupun suis dibuka. Kosongkan tarikh tamat untuk tutup tanpa had.</p>
                    <?= medan('datetime-local', $s . '_mula', 'Tutup mulai', $input($s . '_close_start')) ?>
                    <?= medan('datetime-local', $s . '_tamat', 'Hingga', $input($s . '_close_end')) ?>
                    <?= medan('textarea', $s . '_mesej', 'Mesej semasa ditutup', $tetapan[$s . '_close_message'], ['lebar' => 'sm:col-span-2', 'baris' => 2, 'attrs' => ['maxlength' => 500], 'petunjuk' => 'Dipaparkan kepada pengguna semasa ditutup.']) ?>
                </div>
            </section>
        <?php endforeach ?>

        <section class="<?= $kad ?> overflow-hidden" aria-labelledby="tajuk-luput">
            <header class="border-b border-slate-100 px-6 py-4">
                <h2 id="tajuk-luput" class="text-base font-semibold text-slate-900">Tempoh luput kata laluan</h2>
                <p class="text-xs text-slate-500">Pengguna diwajibkan menukar kata laluan selepas tempoh ini. 0 = tiada had.</p>
            </header>
            <?php if (! $adaLajurKataLaluan): ?>
                <p class="mx-6 mt-5 rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-900 ring-1 ring-amber-200">Belum boleh digunakan: lajur <span class="font-mono">users.password_changed_at</span> tiada dalam pangkalan data. Jalankan <span class="font-mono">db_change.txt [10]</span> dahulu.</p>
            <?php endif ?>
            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <?php foreach (TetapanSistemModel::JENIS as $j => $label): ?>
                    <?= medan('number', 'luput_' . $j, $label, $tetapan['password_expiry_months_' . $j], ['akhiran' => 'bulan', 'attrs' => ['min' => 0, 'max' => TetapanSistemModel::BULAN_LUPUT_MAKS, 'inputmode' => 'numeric', 'disabled' => ! $adaLajurKataLaluan]]) ?>
                <?php endforeach ?>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
                <p class="text-xs text-slate-500"><?= ($d = $butiran['public_login_enabled']['dikemaskini']) ? 'Dikemas kini ' . esc($masa($d)) . (($o = $butiran['public_login_enabled']['oleh']) ? ' oleh ' . esc($o) : '') : '' ?></p>
                <div class="flex gap-2">
                    <a href="<?= url_to('manager.tetapansistem') ?>" class="btn-lembut">Batal</a>
                    <button type="submit" class="btn-gelap">Simpan tetapan</button>
                </div>
            </div>
        </section>
    </form>

    <!-- ============ Tindakan keselamatan ============ -->
    <div class="dash-masuk space-y-6" style="--d:120ms">
        <section class="<?= $kad ?> overflow-hidden" aria-labelledby="tajuk-sesi">
            <header class="border-b border-slate-100 px-6 py-4">
                <h2 id="tajuk-sesi" class="text-base font-semibold text-slate-900">Tamatkan sesi</h2>
                <p class="text-xs text-slate-500">Semua pengguna dalam kumpulan ini dilog keluar dan perlu log masuk semula.</p>
            </header>
            <div class="space-y-3 p-6">
                <?php foreach (['public' => ['Tamatkan semua sesi pemohon', 'Semua pemohon yang sedang log masuk akan dilog keluar serta-merta.'],
                    'manager' => ['Tamatkan sesi pegawai lain', 'Semua pegawai lain akan dilog keluar. Sesi anda dikekalkan.']] as $j => [$butang, $soalan]): ?>
                    <form method="post" action="<?= url_to('manager.tetapansistem.sesi') ?>"
                          data-sahkan="<?= esc($butang, 'attr') ?>?" data-sahkan-teks="<?= esc($soalan, 'attr') ?>" data-sahkan-butang="Ya, tamatkan">
                        <?= csrf_field() ?>
                        <input type="hidden" name="jenis" value="<?= $j ?>">
                        <button type="submit" class="btn-lembut w-full justify-center text-rose-700!"><?= esc($butang) ?></button>
                    </form>
                <?php endforeach ?>
            </div>
        </section>

        <section class="<?= $kad ?> overflow-hidden" aria-labelledby="tajuk-paksa">
            <header class="border-b border-slate-100 px-6 py-4">
                <h2 id="tajuk-paksa" class="text-base font-semibold text-slate-900">Wajibkan tukar kata laluan</h2>
                <p class="text-xs text-slate-500">Pengguna perlu menukar kata laluan sebelum boleh menggunakan portal.</p>
            </header>
            <?php if ($adaLajurKataLaluan): ?>
                <form method="post" action="<?= url_to('manager.tetapansistem.katalaluan') ?>" novalidate class="space-y-4 p-6"
                      data-sahkan="Wajibkan tukar kata laluan?" data-sahkan-teks="Semua pengguna dalam kumpulan dipilih perlu menukar kata laluan. Jika pegawai dipilih, anda juga perlu menukarnya." data-sahkan-butang="Ya, wajibkan">
                    <?= csrf_field() ?>
                    <?= medan('pilih', 'sasaran', 'Kumpulan', '', ['wajib' => true, 'pilihan' => ['public' => 'Semua pemohon', 'manager' => 'Semua pegawai', 'semua' => 'Pemohon & pegawai']]) ?>
                    <dl class="space-y-1 text-xs text-slate-500">
                        <?php foreach (TetapanSistemModel::JENIS as $j => $label): $t = (int) $butiran['force_' . $j . '_password_at']['nilai']; ?>
                            <div class="flex justify-between gap-2"><dt><?= esc($label) ?>, arahan terakhir</dt><dd class="text-right font-medium text-slate-700"><?= $t > 0 ? esc($masa($t)) : 'Tiada' ?></dd></div>
                        <?php endforeach ?>
                    </dl>
                    <button type="submit" class="btn-gelap w-full justify-center">Wajibkan sekarang</button>
                </form>
            <?php else: ?>
                <p class="m-6 rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-900 ring-1 ring-amber-200">Memerlukan lajur <span class="font-mono">users.password_changed_at</span> (db_change.txt [10]).</p>
            <?php endif ?>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
