<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php /** @var array $bil */ ?>
<section class="kad dash-masuk mx-auto mt-8 max-w-lg overflow-hidden">
    <p class="bg-amber-50 px-6 py-3.5 text-sm font-semibold text-amber-900 sm:px-8" role="status">SIMULASI FPX — tiada wang sebenar dipotong</p>
    <div class="px-6 py-6 text-center sm:px-8">
        <p class="text-sm text-slate-500"><?= esc((string) $bil['NamaSyarikat']) ?> · <?= esc((string) $bil['NoRujukan']) ?></p>
        <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums">RM <?= number_format((float) $bil['Caj'], 2) ?></p>
        <p class="mt-4 text-sm text-slate-500">Pilih keputusan pembayaran untuk tujuan ujian.</p>
        <form method="post" action="<?= url_to('pemohon.bayaran.simulasi.hasil', (int) $bil['bid']) ?>" class="mt-6 flex flex-wrap justify-center gap-3">
            <?= csrf_field() ?>
            <button type="submit" name="hasil" value="gagal" class="btn-lembut">Bayaran gagal</button>
            <button type="submit" name="hasil" value="berjaya" class="btn-gelap">Bayaran berjaya</button>
        </form>
    </div>
</section>
<?= $this->endSection() ?>
