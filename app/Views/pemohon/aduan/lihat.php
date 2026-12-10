<?= $this->extend('layouts/pemohon') ?>

<?= $this->section('content') ?>
<?php
/** @var array $aduan */
/** @var list<array> $lampiran */
/** @var list<array> $balasan */
/** @var int $userId */
include __DIR__ . '/_tarikh.php';
$errors  = session('errors') ?? [];
$terbuka = (int) $aduan['status'] === \App\Models\TiketModel::STATUS_TERBUKA;
[$isi, $meta] = array_pad(explode("\n\n---\n", (string) $aduan['message'], 2), 2, '');
$titisan = 'M12 2.5c-.3 0-.6.1-.8.4C9.6 5 5 11 5 14.6 5 18.7 8.1 21.5 12 21.5s7-2.8 7-6.9C19 11 14.4 5 12.8 2.9c-.2-.3-.5-.4-.8-.4Z';

// Galeri lampiran (digunakan untuk aduan asal & setiap balasan)
$galeri = static function (array $senarai, callable $url, bool $sendiri): string {
    if ($senarai === []) {
        return '';
    }
    $html = '<ul class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-3" role="list">';
    foreach ($senarai as $l) {
        $nama = esc($l['attachment_name']);
        if (empty($l['tersedia'])) {
            $html .= '<li class="flex items-center gap-2 rounded-xl bg-white/70 px-3 py-2.5 text-xs text-slate-400 ring-1 ring-slate-200" title="Fail disimpan dalam sistem helpdesk lama">'
                . '<svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m21 12-8.5 8.5a5 5 0 0 1-7-7L14 5a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.3-2.3L16 8"/></svg>'
                . '<span class="truncate">' . $nama . '</span></li>';
            continue;
        }
        $u = $url($l);
        $imej = preg_match('/\.(png|jpe?g)$/i', $l['attachment']) === 1;
        $html .= '<li><a href="' . $u . '" target="_blank" rel="noopener" class="group block overflow-hidden rounded-xl bg-white ring-1 ring-slate-200 transition hover:shadow-md hover:ring-sky-300">';
        $html .= $imej
            ? '<img src="' . $u . '" alt="' . esc($l['attachment_name'], 'attr') . '" loading="lazy" class="aspect-[4/3] w-full bg-slate-50 object-cover transition group-hover:scale-[1.02]">'
            : '<span class="grid aspect-[4/3] w-full place-items-center bg-red-50 text-sm font-bold text-red-500">PDF</span>';
        $html .= '<span class="block truncate border-t border-slate-100 px-2.5 py-1.5 text-[11px] font-medium text-slate-600">' . $nama . '</span></a></li>';
    }

    return $html . '</ul>';
};
?>
<?= view('partials/butang_kembali', ['href' => url_to('pemohon.aduan'), 'label' => 'Aduan Saya'], ['saveData' => false]) ?>

<div class="mt-5 grid gap-8 lg:grid-cols-[1fr_18rem] lg:items-start">
    <div class="space-y-6">
        <article class="overflow-hidden rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5">
            <header class="relative isolate overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-sky-800 px-6 py-7 sm:px-8">
                <svg class="pointer-events-none absolute -top-6 right-4 -z-10 h-40 text-white/[.06]" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="<?= $titisan ?>"/></svg>
                <p class="text-sm font-semibold text-sky-300">Aduan #<?= (int) $aduan['id'] ?></p>
                <h1 class="mt-1 text-xl font-bold text-white sm:text-2xl"><?= esc($aduan['subject']) ?></h1>
                <p class="mt-2 text-sm text-sky-100/80">Dihantar pada <?= esc($tarikhAduan((int) $aduan['created_at'], true)) ?></p>
            </header>

            <!-- Perbualan -->
            <ol class="space-y-6 p-6 sm:p-8" aria-label="Perbualan aduan">
                <?php
                $mesejSemua = array_merge(
                    [['user_id' => $aduan['user_id'], 'message' => trim($isi), 'replied_at' => $aduan['created_at'], 'lampiran' => $lampiran, 'asal' => true]],
                    $balasan,
                );
                ?>
                <?php foreach ($mesejSemua as $m): ?>
                    <?php
                    $sendiri = (int) $m['user_id'] === $userId;
                    $urlLampiran = ! empty($m['asal'])
                        ? static fn (array $l): string => url_to('pemohon.aduan.lampiran', $aduan['id'], $l['id'])
                        : static fn (array $l): string => url_to('pemohon.aduan.lampiran.balasan', $aduan['id'], $m['id'], $l['id']);
                    ?>
                    <li class="flex gap-3 <?= $sendiri ? 'flex-row-reverse' : '' ?>">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full text-[11px] font-bold shadow-sm <?= $sendiri ? 'bg-slate-100 text-slate-500 ring-1 ring-slate-200' : 'bg-gradient-to-br from-sky-400 to-brand-600 text-white' ?>">
                            <?php if ($sendiri): ?>
                                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12 2.25a4.75 4.75 0 1 0 0 9.5 4.75 4.75 0 0 0 0-9.5ZM4.5 20.1c0-3.9 3.36-6.85 7.5-6.85s7.5 2.95 7.5 6.85a.9.9 0 0 1-.9.9H5.4a.9.9 0 0 1-.9-.9Z" clip-rule="evenodd"/></svg>
                            <?php else: ?>
                                <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="<?= $titisan ?>"/></svg>
                            <?php endif ?>
                        </span>
                        <div class="max-w-[85%] min-w-0 sm:max-w-[75%]">
                            <p class="mb-1.5 flex flex-wrap items-center gap-x-2 text-xs <?= $sendiri ? 'justify-end' : '' ?>">
                                <span class="font-semibold <?= $sendiri ? 'text-slate-600' : 'text-sky-700' ?>"><?= $sendiri ? 'Anda' : 'Pegawai PAIP' ?></span>
                                <span class="text-slate-400"><?= esc($tarikhAduan((int) $m['replied_at'], true)) ?></span>
                            </p>
                            <div class="rounded-2xl px-4 py-3 text-sm leading-relaxed <?= $sendiri ? 'rounded-tr-md bg-gradient-to-br from-sky-50 to-brand-50 text-brand-950 ring-1 ring-sky-100' : 'rounded-tl-md bg-white text-brand-950 shadow-sm ring-1 ring-slate-200' ?>">
                                <p class="break-words whitespace-pre-line"><?= esc(trim(strip_tags((string) $m['message']))) ?></p>
                                <?= $galeri($m['lampiran'] ?? [], $urlLampiran, $sendiri) ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach ?>
                <li id="akhir" class="scroll-mt-24" aria-hidden="true"></li>
            </ol>

            <?php if ($balasan === [] && $terbuka): ?>
                <div class="mx-6 mb-6 flex items-center gap-3 rounded-2xl bg-sky-50/60 p-4 text-sm text-sky-900 ring-1 ring-sky-100 sm:mx-8">
                    <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-sky-400 opacity-60"></span><span class="relative inline-flex size-2.5 rounded-full bg-sky-500"></span></span>
                    Aduan anda sedang menunggu tindakan pegawai.
                </div>
            <?php endif ?>
        </article>

        <!-- Borang balasan -->
        <section id="balas" class="scroll-mt-24 rounded-3xl bg-white shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5" aria-labelledby="tajuk-balas">
            <?php if (! $terbuka): ?>
                <div class="flex items-start gap-3 rounded-t-3xl border-b border-emerald-100 bg-emerald-50/70 px-6 py-4 text-sm sm:px-8">
                    <svg class="mt-0.5 size-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                    <p class="text-emerald-900"><span class="font-semibold">Aduan ini telah selesai.</span> Jika masalah masih berlaku, anda boleh membalas dan aduan akan dibuka semula.</p>
                </div>
            <?php endif ?>
            <form action="<?= url_to('pemohon.aduan.balas', $aduan['id']) ?>" method="post" enctype="multipart/form-data" novalidate class="p-6 sm:p-8">
                <?= csrf_field() ?>
                <div class="mb-2 flex items-end justify-between">
                    <h2 id="tajuk-balas" class="text-sm font-semibold text-brand-950"><label for="mesej">Balasan anda</label></h2>
                    <span class="text-xs text-slate-400" data-kiraan-untuk="mesej"></span>
                </div>
                <textarea id="mesej" name="mesej" rows="4" maxlength="3000" required placeholder="Tulis balasan atau maklumat tambahan…"
                          <?= isset($errors['mesej']) ? 'aria-invalid="true" aria-describedby="ralat-mesej"' : '' ?>
                          class="block w-full resize-y rounded-xl border-0 bg-white px-4 py-3 text-sm leading-relaxed text-brand-950 shadow-sm ring-1 placeholder:text-slate-400 focus:ring-2 focus:outline-none <?= isset($errors['mesej']) ? 'ring-red-300 focus:ring-red-500' : 'ring-slate-200 focus:ring-brand-500' ?>"><?= esc(old('mesej')) ?></textarea>
                <?php if (isset($errors['mesej'])): ?>
                    <p id="ralat-mesej" class="mt-1.5 text-xs font-medium text-red-600"><?= esc($errors['mesej']) ?></p>
                <?php endif ?>

                <div class="mt-4" data-zon-lampiran data-maks-fail="3" data-maks-saiz="5242880">
                    <label for="lampiran" data-zon-lepas
                           class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed px-4 py-3 text-sm transition hover:border-sky-400 hover:bg-sky-50/50 data-[seret]:border-brand-500 data-[seret]:bg-sky-50 <?= isset($errors['lampiran']) ? 'border-red-300 bg-red-50/30' : 'border-slate-200 bg-slate-50/50' ?>">
                        <svg class="size-5 shrink-0 text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 12-8.5 8.5a5 5 0 0 1-7-7L14 5a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.3-2.3L16 8"/></svg>
                        <span class="text-slate-600"><span class="font-semibold text-brand-700">Lampirkan fail</span>, seret ke sini, atau tampal screenshot (Ctrl+V)</span>
                        <span class="ml-auto hidden text-[11px] text-slate-400 sm:inline">PNG, JPG, PDF · 5MB · maks 3</span>
                    </label>
                    <input id="lampiran" name="lampiran[]" type="file" multiple accept="image/png,image/jpeg,application/pdf" class="sr-only"
                           <?= isset($errors['lampiran']) ? 'aria-describedby="ralat-lampiran"' : '' ?>>
                    <ul data-senarai-lampiran class="mt-3 grid grid-cols-2 gap-3 empty:hidden sm:grid-cols-4" aria-live="polite"></ul>
                    <?php if (isset($errors['lampiran'])): ?>
                        <p id="ralat-lampiran" class="mt-1.5 text-xs font-medium text-red-600"><?= esc($errors['lampiran']) ?></p>
                    <?php endif ?>
                </div>

                <div class="mt-5 flex justify-end">
                    <button type="submit" class="btn-primary !px-6">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"/></svg>
                        <?= $terbuka ? 'Hantar Balasan' : 'Balas & Buka Semula' ?>
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- Ringkasan -->
    <aside class="space-y-5 lg:sticky lg:top-24">
        <div class="rounded-3xl bg-white p-6 shadow-[0_1px_2px_rgba(15,23,42,.04),0_8px_24px_-8px_rgba(15,23,42,.08)] ring-1 ring-slate-900/5">
            <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Status</p>
            <span class="mt-2 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold ring-1 <?= $terbuka ? 'bg-sky-50 text-sky-700 ring-sky-200' : 'bg-emerald-50 text-emerald-700 ring-emerald-200' ?>">
                <span class="size-2 rounded-full <?= $terbuka ? 'bg-sky-500' : 'bg-emerald-500' ?>"></span><?= $terbuka ? 'Dalam tindakan' : 'Selesai' ?>
            </span>
            <dl class="mt-5 space-y-3 text-sm">
                <div><dt class="text-xs text-slate-500">Bahagian</dt><dd class="font-medium text-brand-950"><?= esc($aduan['jabatan'] ?? '—') ?></dd></div>
                <div><dt class="text-xs text-slate-500">Balasan</dt><dd class="font-medium text-brand-950"><?= count($balasan) ?></dd></div>
                <div><dt class="text-xs text-slate-500">Dikemas kini</dt><dd class="font-medium text-brand-950"><?= esc($tarikhAduan($aduan['updated_at'] ? (int) $aduan['updated_at'] : null, true)) ?></dd></div>
            </dl>

            <?php if ($terbuka): ?>
                <form action="<?= url_to('pemohon.aduan.tutup', $aduan['id']) ?>" method="post" class="mt-6"
                      data-sahkan="Tandakan aduan ini sebagai selesai?" data-sahkan-teks="Anda masih boleh membalas kemudian untuk membuka semula aduan." data-sahkan-butang="Ya, selesai">
                    <?= csrf_field() ?>
                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-100 cursor-pointer">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                        Tandakan Selesai
                    </button>
                </form>
            <?php endif ?>

            <?php if (trim($meta) !== ''): ?>
                <details class="mt-5 rounded-xl bg-slate-50 p-3 text-xs text-slate-500 ring-1 ring-slate-100">
                    <summary class="cursor-pointer font-semibold text-slate-600">Maklumat tambahan</summary>
                    <p class="mt-2 leading-relaxed break-words whitespace-pre-line"><?= esc(trim($meta)) ?></p>
                </details>
            <?php endif ?>
        </div>
        <a href="<?= url_to('pemohon.aduan.baru') ?>" class="flex items-center justify-between rounded-2xl bg-white p-4 text-sm font-semibold text-brand-950 ring-1 ring-slate-200 transition hover:ring-sky-300">
            Hantar aduan lain
            <svg class="size-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
        </a>
    </aside>
</div>
<?= $this->endSection() ?>
