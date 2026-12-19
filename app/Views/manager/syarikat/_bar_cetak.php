<?php
/**
 * Bar alat halaman cetakan (tidak dicetak): butang Cetak & Tutup. Dialog cetak dibuka automatik.
 *
 * @var string $tajukCetak
 */
?>
<style>
    .bar-cetak{position:sticky;top:0;z-index:10;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 16px;background:#0f172a;color:#fff;font:600 13px/1.2 system-ui,-apple-system,"Segoe UI",sans-serif}
    .bar-cetak button{cursor:pointer;border:0;border-radius:10px;padding:8px 14px;font:inherit}
    .bar-cetak .utama{background:#0ea5e9;color:#fff}
    .bar-cetak .lembut{background:rgba(255,255,255,.12);color:#fff;margin-left:8px}
    @media print{.bar-cetak{display:none!important}}
</style>
<div class="bar-cetak">
    <span><?= esc($tajukCetak) ?></span>
    <span>
        <button type="button" class="utama" onclick="window.print()">Cetak</button>
        <button type="button" class="lembut" onclick="window.close()">Tutup</button>
    </span>
</div>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
