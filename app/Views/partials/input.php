<?php
/**
 * Medan input borang.
 * @var string      $name
 * @var string      $label
 * @var string      $type
 * @var string|null $placeholder
 * @var string|null $autocomplete
 * @var string|null $hint
 * @var array       $errors
 * @var array       $attrs   atribut tambahan
 * @var string|null $value   nilai asal (old() diutamakan)
 */
$type   ??= 'text';
$errors ??= [];
$attrs  ??= [];
$ralat  = $errors[$name] ?? null;
$id     = 'f-' . $name;
$isPass = $type === 'password';
$extra  = '';
foreach ($attrs as $k => $v) {
    $extra .= ' ' . esc($k, 'attr') . '="' . esc($v, 'attr') . '"';
}
?>
<div>
    <label for="<?= $id ?>" class="mb-2 block text-sm font-semibold text-brand-950"><?= esc($label) ?></label>
    <div class="relative">
        <input id="<?= $id ?>" name="<?= esc($name, 'attr') ?>" type="<?= esc($type, 'attr') ?>"
               <?php if (! $isPass): ?>value="<?= esc(old($name, $value ?? ''), 'attr') ?>"<?php endif ?>
               <?php if (! empty($placeholder)): ?>placeholder="<?= esc($placeholder, 'attr') ?>"<?php endif ?>
               <?php if (! empty($autocomplete)): ?>autocomplete="<?= esc($autocomplete, 'attr') ?>"<?php endif ?>
               <?php if ($ralat): ?>aria-invalid="true" aria-describedby="<?= $id ?>-ralat"<?php elseif (! empty($hint)): ?>aria-describedby="<?= $id ?>-hint"<?php endif ?>
               <?= $extra ?>
               class="block w-full rounded-xl border-0 bg-white px-4 py-3 text-sm text-brand-950 shadow-sm ring-1 placeholder:text-slate-400 focus:ring-2 focus:outline-none <?= $isPass ? 'pr-12' : '' ?> <?= $ralat ? 'ring-red-300 focus:ring-red-500' : 'ring-slate-200 focus:ring-brand-500' ?>">
        <?php if ($isPass): ?>
            <button type="button" data-toggle-password="<?= $id ?>" aria-label="Tunjuk kata laluan"
                    class="absolute inset-y-0 right-0 grid w-12 place-items-center text-slate-400 hover:text-brand-600 cursor-pointer">
                <svg data-eye class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg data-eye-off class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17.6 17.6 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
        <?php endif ?>
    </div>
    <?php if ($ralat): ?>
        <p id="<?= $id ?>-ralat" class="mt-1.5 text-xs font-medium text-red-600"><?= esc($ralat) ?></p>
    <?php elseif (! empty($hint)): ?>
        <p id="<?= $id ?>-hint" class="mt-1.5 text-xs text-slate-500"><?= esc($hint) ?></p>
    <?php endif ?>
</div>
