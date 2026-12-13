<?php
/*
 * Mesej flash dari server (dipaparkan oleh resources/js/app.js):
 *   success / info   -> toast
 *   warning / error  -> popup
 *   errors (ralat pengesahan borang) -> satu popup yang menyenaraikan semua ralat
 */
?>
<?php foreach (['success', 'error', 'warning', 'info'] as $type): ?>
    <?php if (is_string($msg = session()->getFlashdata($type))): ?>
        <div hidden data-flash="<?= esc($type, 'attr') ?>" data-message="<?= esc($msg, 'attr') ?>"></div>
    <?php endif ?>
<?php endforeach ?>
<?php $ralat = session('errors'); ?>
<?php if (is_array($ralat) && $ralat !== []): ?>
    <div hidden data-ralat-borang="<?= esc((string) json_encode(array_map('strval', $ralat), JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT), 'attr') ?>"></div>
<?php endif ?>
