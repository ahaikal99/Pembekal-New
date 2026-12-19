<?php
/**
 * Makluman portal ditutup (Tetapan Sistem).
 * @var string|null $ditutup  mesej penutupan; null = dibuka
 * @var string|null $nota     teks tambahan (pilihan)
 */
$ditutup ??= null;
$nota    ??= null;
?>
<?php if ($ditutup !== null): ?>
    <div class="mt-6 flex gap-3 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200" role="alert">
        <svg class="mt-0.5 size-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        <div class="text-sm">
            <p class="font-semibold text-amber-900">Ditutup sementara</p>
            <p class="mt-0.5 whitespace-pre-line text-amber-800"><?= esc($ditutup) ?></p>
            <?php if ($nota !== null): ?><p class="mt-1 text-xs text-amber-700"><?= esc($nota) ?></p><?php endif ?>
        </div>
    </div>
<?php endif ?>
