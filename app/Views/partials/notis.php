<?php
/**
 * Notis pengumuman yang sedang disiarkan (halaman utama, dashboard pemohon & papan pemuka pegawai).
 * Popup & butang tutup dikendalikan oleh resources/js/app.js.
 *
 * @var list<array> $notis  NotisModel::aktif()
 * @var string      $kelas  kelas bekas
 */
use App\Models\NotisModel;

if ($notis === []) {
    return;
}
$bulan  = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$masa   = static fn (string $t): string => date('j', $ts = strtotime($t)) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, g:i a', $ts);
// tahap => [latar & garisan, ikon, teks label, ikon (path)]
$tema = [
    'INFO'    => ['bg-sky-50 ring-sky-200', 'bg-sky-600', 'text-sky-700', 'M12 16v-5m0-3h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    'SUCCESS' => ['bg-emerald-50 ring-emerald-200', 'bg-emerald-600', 'text-emerald-700', 'M8 12l3 3 5-6M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    'WARNING' => ['bg-amber-50 ring-amber-200', 'bg-amber-500', 'text-amber-800', 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z'],
    'DANGER'  => ['bg-rose-50 ring-rose-200', 'bg-rose-600', 'text-rose-700', 'M12 8v4m0 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
];
$ikon   = static fn (string $d): string => '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
$kunci  = static fn (array $n): string => (int) $n['id'] . '-' . (int) strtotime((string) $n['updated_at']);
$poster = static fn (array $n, string $k): string => $n['ada_poster']
    ? '<img src="' . esc(url_to('notis.poster', (int) $n['id']) . '?v=' . (int) strtotime((string) $n['updated_at']), 'attr') . '" alt="' . esc($n['poster_alt'] ?: $n['title'], 'attr') . '" class="' . $k . '">' : '';
$pautan = static function (array $n): string {
    if ((string) $n['action_label'] === '' || ! NotisModel::pautanSah((string) $n['action_url'])) {
        return '';
    }
    $url = str_starts_with($n['action_url'], '/') ? site_url(ltrim($n['action_url'], '/')) : $n['action_url'];

    return '<a href="' . esc($url, 'attr') . '"' . ((int) $n['open_new_tab'] === 1 ? ' target="_blank" rel="noopener noreferrer"' : '') . ' class="btn-gelap">' . esc($n['action_label']) . '</a>';
};
$dalam  = array_filter($notis, static fn (array $n): bool => $n['display_type'] !== 'MODAL');
$popup  = array_filter($notis, static fn (array $n): bool => $n['display_type'] === 'MODAL');
?>
<?php if ($dalam !== []): ?>
<section class="<?= esc($kelas, 'attr') ?>" data-senarai-notis aria-label="Notis pengumuman">
    <div class="space-y-3">
    <?php foreach ($dalam as $n): [$latar, $ikonBg, $warna, $d] = $tema[$n['severity']] ?? $tema['INFO']; ?>
        <article data-notis="<?= $kunci($n) ?>" class="flex items-start gap-4 rounded-2xl p-5 ring-1 <?= $latar ?>">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl text-white <?= $ikonBg ?>"><?= $ikon($d) ?></span>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold <?= $warna ?>"><?= esc(NotisModel::JENIS[$n['content_type']] ?? 'Pengumuman') ?></p>
                <h2 class="mt-0.5 text-base font-bold break-words text-slate-900"><?= esc($n['title']) ?></h2>
                <?php if ((string) $n['summary'] !== ''): ?><p class="mt-1 text-sm leading-relaxed break-words text-slate-700"><?= nl2br(esc($n['summary'])) ?></p><?php endif ?>
                <?php if ((string) $n['content'] !== ''): ?><p class="mt-2 text-sm leading-relaxed break-words text-slate-600"><?= nl2br(esc($n['content'])) ?></p><?php endif ?>
                <?= $poster($n, 'mt-4 max-h-96 max-w-full rounded-xl') ?>
                <?php if (($p = $pautan($n)) !== ''): ?><div class="mt-4"><?= $p ?></div><?php endif ?>
                <?php if (! empty($n['ends_at'])): ?><p class="mt-3 text-xs text-slate-500">Sehingga <?= esc($masa($n['ends_at'])) ?></p><?php endif ?>
            </div>
            <?php if ((int) $n['is_dismissible'] === 1): ?>
                <button type="button" data-notis-tutup class="-mt-1 -mr-1 grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-slate-500 transition hover:bg-white hover:text-slate-900" aria-label="Tutup notis <?= esc($n['title'], 'attr') ?>">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            <?php endif ?>
        </article>
    <?php endforeach ?>
    </div>
</section>
<?php endif ?>
<?php foreach ($popup as $n): [, $ikonBg, $warna, $d] = $tema[$n['severity']] ?? $tema['INFO']; ?>
<dialog class="dialog-borang" data-notis-popup="<?= $kunci($n) ?>" <?= (int) $n['is_dismissible'] === 1 ? '' : 'data-notis-sentiasa' ?> aria-labelledby="notis-popup-<?= (int) $n['id'] ?>">
    <?= $poster($n, 'max-h-[60dvh] w-full bg-slate-50 object-contain') ?>
    <div class="p-6">
        <div class="flex items-start gap-4">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl text-white <?= $ikonBg ?>"><?= $ikon($d) ?></span>
            <div class="min-w-0">
                <p class="text-xs font-semibold <?= $warna ?>"><?= esc(NotisModel::JENIS[$n['content_type']] ?? 'Pengumuman') ?></p>
                <h2 id="notis-popup-<?= (int) $n['id'] ?>" class="mt-0.5 text-lg font-bold break-words text-slate-900"><?= esc($n['title']) ?></h2>
            </div>
        </div>
        <?php if ((string) $n['summary'] !== ''): ?><p class="mt-4 text-sm leading-relaxed font-medium break-words text-slate-700"><?= nl2br(esc($n['summary'])) ?></p><?php endif ?>
        <?php if ((string) $n['content'] !== ''): ?><p class="mt-3 text-sm leading-relaxed break-words text-slate-600"><?= nl2br(esc($n['content'])) ?></p><?php endif ?>
        <?php if (! empty($n['ends_at'])): ?><p class="mt-4 text-xs text-slate-500">Sehingga <?= esc($masa($n['ends_at'])) ?></p><?php endif ?>
    </div>
    <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
        <button type="button" data-tutup-dialog class="btn-lembut">Tutup</button>
        <?= $pautan($n) ?>
    </div>
</dialog>
<?php endforeach ?>
