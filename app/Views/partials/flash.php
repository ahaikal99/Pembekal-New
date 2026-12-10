<?php foreach (['success', 'error', 'warning', 'info'] as $type): ?>
    <?php if (is_string($msg = session()->getFlashdata($type))): ?>
        <div hidden data-flash="<?= esc($type, 'attr') ?>" data-message="<?= esc($msg, 'attr') ?>"></div>
    <?php endif ?>
<?php endforeach ?>
