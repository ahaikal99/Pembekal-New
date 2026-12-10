<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="relative isolate overflow-hidden bg-brand-950 pt-40 pb-32 text-center">
    <div class="pointer-events-none absolute -top-40 -right-32 -z-10 size-[32rem] rounded-full bg-brand-600/40 blur-3xl" aria-hidden="true"></div>
    <div class="mx-auto max-w-xl px-5">
        <span class="inline-flex rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-brand-100 ring-1 ring-white/15"><?= esc($portal) ?></span>
        <h1 class="mt-6 text-4xl font-extrabold tracking-tight text-white">Dalam pembangunan</h1>
        <p class="mt-4 text-lg text-brand-100/80">Halaman ini sedang dibangunkan dan akan tersedia tidak lama lagi.</p>
        <a href="<?= url_to('landing') ?>" class="btn-accent mt-9">Kembali ke laman utama</a>
    </div>
</section>
<?= $this->endSection() ?>
