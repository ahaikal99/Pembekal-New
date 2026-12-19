<?php
/**
 * Resit rasmi bayaran yuran (cetakan A4).
 *
 * @var array      $bil        bilyuran (status 00)
 * @var array|null $p          maklumat_latar_belakang + label (PenyemakModel::cari)
 * @var string     $perkataan  amaun dalam perkataan
 */
$tarikh   = static fn ($t, string $f = 'd/m/Y'): string => is_string($t) && $t > '1000-01-01' && ($ts = strtotime($t)) ? date($f, $ts) : '-';
$simulasi = str_starts_with((string) $bil['NoResit'], 'SIM');
$baharu   = (int) $bil['Jenis'] !== 2;
$noDaftar = trim((string) ($p['NoROCBaru'] ?? '')) ?: trim((string) $bil['NoROC']);
$alamat   = array_filter([
    trim((string) ($p['AlamatSyarikat'] ?? '')),
    trim(($p['Poskod'] ?? '') . ' ' . ($p['nama_bandar'] ?? '')),
    trim((string) ($p['nama_negeri'] ?? '')),
]);
$draf     = trim((string) ($bil['NoBankDraft'] ?? ''));
$kaedah   = $simulasi ? 'FPX (simulasi)' : ($draf !== '' ? 'Bank draf ' . $draf : 'FPX');
$amaun    = number_format((float) $bil['Caj'], 2);
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resit <?= esc((string) $bil['NoResit']) ?> · <?= esc((string) $bil['NamaSyarikat']) ?></title>
    <style>
        @page { size: A4 portrait; margin: 14mm 16mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e2e8f0; color: #111827; font: 13px/1.5 Arial, Helvetica, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .kertas { position: relative; overflow: hidden; width: 210mm; max-width: 100%; min-height: 297mm; margin: 24px auto; background: #fff; padding: 16mm 18mm; box-shadow: 0 10px 30px rgba(15,23,42,.18); }
        .kepala { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding-bottom: 16px; border-bottom: 3px solid #1267cf; }
        .organisasi { display: flex; align-items: center; gap: 14px; }
        .organisasi img { height: 62px; width: auto; }
        .organisasi b { display: block; font-size: 16px; line-height: 1.25; }
        .organisasi span { color: #4b5563; }
        h1 { margin: 0; font-size: 23px; line-height: 1.2; text-align: right; white-space: nowrap; }
        .dua { display: flex; justify-content: space-between; gap: 32px; margin-top: 26px; }
        .pembayar { flex: 1; }
        .kecil { margin-bottom: 4px; color: #4b5563; font-size: 12px; }
        .pembayar b { font-size: 15px; }
        .rujukan { border-collapse: collapse; align-self: flex-start; }
        .rujukan td { padding: 2px 0; vertical-align: top; }
        .rujukan td:first-child { padding-right: 18px; color: #4b5563; }
        .rujukan td:last-child { text-align: right; font-weight: bold; }
        .item { width: 100%; margin-top: 30px; border-collapse: collapse; }
        .item th { padding: 9px 12px; background: #eaf2fc; border-bottom: 1px solid #1267cf; text-align: left; }
        .item td { padding: 14px 12px; border-bottom: 1px solid #d1d5db; vertical-align: top; }
        .item .kanan { text-align: right; white-space: nowrap; width: 34mm; }
        .item small { display: block; color: #4b5563; font-size: 12px; }
        .item tfoot td { border-bottom: 3px double #111827; font-size: 16px; font-weight: bold; }
        .perkataan { margin-top: 16px; }
        .bayaran { margin-top: 24px; }
        .bayaran td:last-child { text-align: left; }
        .nota { margin-top: 48px; padding-top: 12px; border-top: 1px solid #d1d5db; color: #4b5563; font-size: 12px; text-align: center; }
        .simulasi { margin-top: 18px; padding: 8px 12px; border: 1px solid #b45309; color: #92400e; font-weight: bold; text-align: center; }
        .tera { position: absolute; top: 45%; left: 50%; transform: translate(-50%, -50%) rotate(-30deg); color: rgba(180,83,9,.10); font-size: 110px; font-weight: bold; pointer-events: none; }
        @media print { body { background: none; } .kertas { width: auto; min-height: 240mm; margin: 0; padding: 0; box-shadow: none; } }
        @media screen and (max-width: 640px) { .kertas { margin: 0; padding: 20px; min-height: 0; } .kepala, .dua { flex-direction: column; align-items: flex-start; } h1 { text-align: left; } }
    </style>
</head>
<body>
<?= view('manager/syarikat/_bar_cetak', ['tajukCetak' => 'Resit Rasmi · ' . $bil['NoResit']]) ?>
<main class="kertas">
    <?php if ($simulasi): ?><div class="tera" aria-hidden="true">SIMULASI</div><?php endif ?>

    <header class="kepala">
        <div class="organisasi">
            <img src="<?= base_url('assets/img/logo-paip-mark.png') ?>" alt="Logo PAIP">
            <div><b>PENGURUSAN AIR PAHANG BERHAD</b><span>Sistem Pendaftaran Pembekal</span></div>
        </div>
        <h1>RESIT RASMI</h1>
    </header>

    <?php if ($simulasi): ?><div class="simulasi">Resit ujian daripada simulasi FPX. Bukan bukti bayaran yang sah.</div><?php endif ?>

    <section class="dua">
        <div class="pembayar">
            <div class="kecil">Diterima daripada</div>
            <b><?= esc((string) $bil['NamaSyarikat']) ?></b><br>
            <?= $noDaftar !== '' ? 'No. pendaftaran: ' . esc($noDaftar) . '<br>' : '' ?>
            <?= nl2br(esc(implode("\n", $alamat))) ?>
        </div>
        <table class="rujukan">
            <tr><td>No. resit</td><td><?= esc((string) $bil['NoResit']) ?></td></tr>
            <tr><td>Tarikh bayaran</td><td><?= esc($tarikh($bil['TarikhMasa'])) ?></td></tr>
            <tr><td>Masa</td><td><?= esc($tarikh($bil['TarikhMasa'], 'h:i A')) ?></td></tr>
            <tr><td>No. rujukan</td><td><?= esc((string) $bil['NoRujukan']) ?></td></tr>
        </table>
    </section>

    <table class="item">
        <thead><tr><th>Perkara</th><th class="kanan">Amaun (RM)</th></tr></thead>
        <tbody>
            <tr>
                <td>
                    <?= $baharu ? 'Yuran pendaftaran pembekal' : 'Yuran pembaharuan pendaftaran pembekal' ?>
                    <?php if (! empty($p['nama_kategori'])): ?><small>Kategori: <?= esc((string) $p['nama_kategori']) ?></small><?php endif ?>
                    <?php if ($tarikh($bil['Tamat'] ?? null) !== '-'): ?><small>Tempoh sah: <?= esc($tarikh($bil['Mula'] ?? null)) ?> hingga <?= esc($tarikh($bil['Tamat'])) ?></small><?php endif ?>
                </td>
                <td class="kanan"><?= $amaun ?></td>
            </tr>
        </tbody>
        <tfoot><tr><td>Jumlah diterima</td><td class="kanan"><?= $amaun ?></td></tr></tfoot>
    </table>

    <p class="perkataan"><b>Ringgit Malaysia:</b> <?= esc($perkataan) ?></p>

    <table class="rujukan bayaran">
        <tr><td>Kaedah bayaran</td><td><?= esc($kaedah) ?></td></tr>
        <tr><td>ID transaksi</td><td><?= esc((string) ($bil['TransaksiID'] ?: '-')) ?></td></tr>
    </table>

    <p class="nota">Resit ini ialah cetakan komputer dan tidak memerlukan tandatangan.<br>Dicetak pada <?= date('d/m/Y, h:i A') ?></p>
</main>
</body>
</html>
