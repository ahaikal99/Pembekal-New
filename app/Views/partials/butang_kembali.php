<?php
/**
 * Butang kembali (cth. ke Dashboard).
 * @var string|null $href  lalai: Dashboard
 * @var string|null $label lalai: "Dashboard"
 */
$href  ??= url_to('pemohon.dashboard');
$label ??= 'Dashboard';
?>
<a href="<?= esc($href, 'attr') ?>"
   class="group inline-flex items-center gap-2 rounded-xl bg-white py-2 pr-4 pl-2.5 text-sm font-semibold text-slate-700 shadow-xs ring-1 ring-slate-200 transition hover:text-slate-900 hover:ring-slate-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600">
    <span class="grid size-7 place-items-center rounded-lg bg-slate-100 text-slate-500 transition group-hover:-translate-x-0.5 group-hover:bg-sky-50 group-hover:text-sky-600">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.6l4.2 4.2a.75.75 0 1 1-1.06 1.06l-5.5-5.5a.75.75 0 0 1 0-1.06l5.5-5.5a.75.75 0 1 1 1.06 1.06L5.6 9.25h10.65A.75.75 0 0 1 17 10Z" clip-rule="evenodd"/></svg>
    </span>
    <?= esc($label) ?>
</a>
