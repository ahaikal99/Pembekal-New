<?php
/**
 * Medan borang pegawai (dialog tambah & kemas kini).
 *
 * @var array              $nilai           nilai asal: nama, id_pekerja, emel, telefon, peranan, bahagian, jawatan, gred
 * @var array<int, string> $pilihanPeranan
 * @var array<int, string> $bahagian
 * @var array<int, string> $jawatan
 * @var bool               $kunciPeranan    peranan tidak boleh diubah (akaun sendiri)
 * @var string|null        $namaPeranan     label peranan semasa (jika dikunci)
 */
$kunciPeranan ??= false;
?>
<div class="sm:col-span-2"><?= medan('text', 'nama', 'Nama penuh', $nilai['nama'], ['wajib' => true, 'attrs' => ['maxlength' => 150, 'autocomplete' => 'off']]) ?></div>
<?= medan('text', 'id_pekerja', 'ID Pekerja', $nilai['id_pekerja'], ['wajib' => true, 'pemegang' => 'Contoh: K00123', 'petunjuk' => 'Digunakan untuk log masuk.', 'attrs' => ['maxlength' => 50, 'autocomplete' => 'off', 'data-tanpa-huruf-besar' => true, 'spellcheck' => 'false']]) ?>
<?= medan('email', 'emel', 'E-mel', $nilai['emel'], ['wajib' => true, 'pemegang' => 'nama@paip.com.my', 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off']]) ?>
<?php if ($kunciPeranan): ?>
    <div>
        <span class="mb-1.5 block text-sm font-medium text-slate-700">Peranan</span>
        <p class="flex h-11 items-center rounded-xl bg-slate-50 px-3.5 text-sm text-slate-600 ring-1 ring-slate-200"><?= esc($namaPeranan ?? '—') ?></p>
        <p class="mt-1.5 text-xs text-slate-500">Anda tidak boleh menukar peranan sendiri.</p>
    </div>
<?php else: ?>
    <?= medan('pilih', 'peranan', 'Peranan', (string) $nilai['peranan'], ['wajib' => true, 'pilihan' => $pilihanPeranan]) ?>
<?php endif ?>
<?= medan('tel', 'telefon', 'No. telefon', $nilai['telefon'], ['pemegang' => '0123456789', 'attrs' => ['maxlength' => 15, 'inputmode' => 'tel']]) ?>
<?= medan('pilih', 'bahagian', 'Bahagian', (string) $nilai['bahagian'], ['pilihan' => $bahagian, 'pemegang' => '— Tiada —']) ?>
<?= medan('pilih', 'jawatan', 'Jawatan', (string) $nilai['jawatan'], ['pilihan' => $jawatan, 'pemegang' => '— Tiada —']) ?>
<?= medan('text', 'gred', 'Gred jawatan', $nilai['gred'], ['pemegang' => 'Contoh: M1', 'attrs' => ['maxlength' => 10, 'autocomplete' => 'off']]) ?>
