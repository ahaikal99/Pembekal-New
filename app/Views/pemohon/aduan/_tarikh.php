<?php
// Pembantu tarikh (Bahasa Melayu) untuk paparan aduan
$bulanAduan = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikhAduan = static fn (?int $ts, bool $masa = false): string => $ts
    ? date('j', $ts) . ' ' . $bulanAduan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ($masa ? ', ' . date('g:i a', $ts) : '')
    : '—';
