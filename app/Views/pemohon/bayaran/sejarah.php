<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/**
 * Sejarah pembayaran semua syarikat milik pengguna.
 *
 * @var list<array> $senarai BayaranModel::sejarah()
 */
use App\Models\BayaranModel;

$tarikh = static fn ($t): string => is_string($t) && $t > '1000-01-01' && ($ts = strtotime($t)) ? date('d/m/Y, h:i A', $ts) : '—';
?>
<?= view('partials/pengepala_halaman', [
    'tajuk'      => 'Sejarah Pembayaran',
    'keterangan' => 'Rekod bayaran yuran pendaftaran dan pembaharuan bagi semua syarikat anda.',
], ['saveData' => false]) ?>

<section class="kad dash-masuk mt-8 overflow-hidden" style="--d:120ms" aria-label="Sejarah pembayaran">
    <?php if ($senarai === []): ?>
        <div class="px-6 py-16 text-center">
            <h2 class="text-base font-semibold text-slate-900">Belum ada pembayaran</h2>
            <p class="mt-1 text-sm text-slate-500">Bayaran yang anda buat akan dipaparkan di sini bersama resitnya.</p>
            <a href="<?= url_to('pemohon.dashboard') ?>" class="btn-gelap mt-6">Kembali ke Dashboard</a>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Jadual sejarah pembayaran">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-xs font-semibold text-slate-500">
                    <tr>
                        <th scope="col" class="py-3 pr-3 pl-6">Tarikh</th>
                        <th scope="col" class="px-3 py-3">Syarikat</th>
                        <th scope="col" class="px-3 py-3">Perkara</th>
                        <th scope="col" class="px-3 py-3">No. resit</th>
                        <th scope="col" class="px-3 py-3 text-right whitespace-nowrap">Jumlah (RM)</th>
                        <th scope="col" class="px-3 py-3">Status</th>
                        <th scope="col" class="py-3 pr-6 pl-3"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($senarai as $b): ?>
                        <?php
                        $berjaya = $b['status'] === BayaranModel::STATUS_BERJAYA;
                        $noResit = trim((string) $b['NoResit']);
                        ?>
                        <tr>
                            <td class="py-4 pr-3 pl-6 whitespace-nowrap text-slate-600 tabular-nums"><?= esc($tarikh($b['masa'])) ?></td>
                            <td class="min-w-48 px-3 py-4"><span class="block font-semibold text-slate-900"><?= esc((string) $b['NamaSyarikat']) ?></span><span class="block text-xs text-slate-500"><?= esc((string) $b['NoRujukan']) ?></span></td>
                            <td class="px-3 py-4 whitespace-nowrap text-slate-600"><?= (int) $b['Jenis'] === BayaranModel::JENIS_PEMBAHARUAN ? 'Yuran pembaharuan' : 'Yuran pendaftaran' ?></td>
                            <td class="px-3 py-4 whitespace-nowrap text-slate-600 tabular-nums"><?= esc($berjaya && $noResit !== '' ? $noResit : '—') ?><?php if ($berjaya && str_starts_with($noResit, 'SIM')): ?><span class="block text-xs font-semibold text-amber-700">Simulasi</span><?php endif ?></td>
                            <td class="px-3 py-4 text-right font-semibold text-slate-900 tabular-nums"><?= number_format((float) $b['Caj'], 2) ?></td>
                            <td class="px-3 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= $berjaya ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' ?>"><?= $berjaya ? 'Berjaya' : 'Gagal' ?></span></td>
                            <td class="py-4 pr-6 pl-3 text-right">
                                <?php if ($berjaya && $noResit !== ''): ?>
                                    <a href="<?= url_to('pemohon.bayaran.resit.cetak', (int) $b['bid']) ?>" target="_blank" rel="noopener" class="btn-lembut px-3! py-1.5! text-xs!">Resit<span class="sr-only"> <?= esc($noResit) ?> (tab baharu)</span></a>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
