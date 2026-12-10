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
   class="group inline-flex items-center gap-3 rounded-2xl bg-white py-2.5 pr-8 pl-4 text-sm font-semibold tracking-wide text-brand-900 shadow-sm ring-1 ring-slate-200 transition hover:-translate-y-0.5 hover:text-brand-700 hover:shadow-md hover:ring-sky-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
    <span class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-sky-400 to-brand-600 text-white shadow-sm transition group-hover:-translate-x-0.5">
        <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.6l4.2 4.2a.75.75 0 1 1-1.06 1.06l-5.5-5.5a.75.75 0 0 1 0-1.06l5.5-5.5a.75.75 0 1 1 1.06 1.06L5.6 9.25h10.65A.75.75 0 0 1 17 10Z" clip-rule="evenodd"/></svg>
    </span>
    <?= esc($label) ?>
</a>
