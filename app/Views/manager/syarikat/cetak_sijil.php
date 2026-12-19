<?php
/**
 * Sijil Akuan Pendaftaran Syarikat (cetakan A4) — susun atur mengikut sijil sistem lama.
 *
 * @var array       $syarikat      master_pembekal (SyarikatModel::cari)
 * @var list<array> $pemilik       nama_nama_pemilik_saham
 * @var string      $namaKetua     tetapan pentadbir (dibenarkan tag <i>)
 * @var string      $jawatanKetua
 */
$s      = $syarikat;
$tarikh = static fn ($t): string => is_string($t) && $t > '1000-01-01' && ($ts = strtotime($t)) ? date('d/m/Y', $ts) : '-';
$atas   = static fn ($v): string => esc(mb_strtoupper(trim((string) $v)));
$noDaftar = trim((string) $s['NoROCBaru']) !== '' ? (string) $s['NoROCBaru'] : (string) $s['NoROC'];
$bandar   = trim((string) ($s['nama_bandar'] ?: (trim((string) $s['Bandar']) ?: (string) ($s['nama_daerah'] ?? ''))));
$tarikhDaftar = $tarikh($s['TarikhDidaftarkan'] ?? null) !== '-' ? $tarikh($s['TarikhDidaftarkan']) : $tarikh($s['TarikhMula'] ?? null);
$kategori = trim((string) ($s['nama_kategori'] ?? '')) ?: '-';
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sijil <?= esc((string) $s['NoSijil']) ?> · <?= esc((string) $s['NamaSyarikat']) ?></title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e2e8f0; color: #000; font-family: Arial, sans-serif; }
        .sijil { width: 210mm; min-height: 297mm; margin: 24px auto; background: #fff; padding: 18mm 20mm; box-shadow: 0 10px 30px rgba(15,23,42,.18); }
        .kepala { text-align: center; margin-bottom: 22px; }
        .kepala img { width: 100%; max-width: 150mm; height: auto; }
        .isi { text-align: center; font-size: 15px; line-height: 1.45; }
        .syarikat { font-weight: bold; font-size: 16px; margin-bottom: 15px; }
        .kategori { font-weight: bold; font-size: 19px; letter-spacing: .5px; margin: 15px 0 32px; }
        .tajuk-butiran { font-size: 17px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 16px; }
        .butiran { margin-bottom: 26px; }
        .butiran td { padding: 3px 0; }
        .butiran .label { width: 47%; text-align: right; }
        .butiran .titik { width: 6%; text-align: center; }
        .butiran .nilai { width: 47%; text-align: left; }
        .pemilik { font-size: 16px; margin-bottom: 30px; }
        .pemilik td { padding: 5px 0; }
        .tandatangan { margin-top: 30px; font-size: 16px; line-height: 1.3; }
        .nota { margin-top: 34px; font-size: 14px; line-height: 1.4; }
        @media print {
            body { background: none; }
            .sijil { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
<?= view('manager/syarikat/_bar_cetak', ['tajukCetak' => 'Sijil Akuan Pendaftaran Syarikat · ' . $s['NoSijil']]) ?>
<main class="sijil">
    <div class="kepala"><img src="<?= base_url('assets/img/sijil-header.jpg') ?>" alt="Pengurusan Air Pahang Berhad — Sijil Akuan Pendaftaran Syarikat"></div>

    <div class="isi">
        <div class="syarikat">
            <?= $atas($s['NamaSyarikat']) ?><?= $noDaftar !== '' ? ' (' . $atas($noDaftar) . ')' : '' ?><br>
            <?= nl2br($atas($s['AlamatSyarikat'])) ?><br>
            <?= $atas(trim($s['Poskod'] . ' ' . $bandar)) ?><br>
            <?= $atas($s['nama_negeri'] ?? '') ?>
        </div>
        <div>telah berdaftar dengan <b>PENGURUSAN AIR PAHANG BERHAD</b> sebagai</div>
        <div class="kategori"><?= $atas($kategori) ?></div>
        <div class="tajuk-butiran"><u>Butiran Pendaftaran</u></div>
    </div>

    <table class="butiran">
        <tr><td class="label">Tarikh Pendaftaran</td><td class="titik">:</td><td class="nilai"><?= esc($tarikh($s['TarikhMula'] ?? null)) ?></td></tr>
        <tr><td class="label">No. Sijil Pendaftaran</td><td class="titik">:</td><td class="nilai"><?= esc((string) $s['NoSijil']) ?></td></tr>
        <tr><td class="label">Kategori</td><td class="titik">:</td><td class="nilai"><?= esc($kategori) ?></td></tr>
        <tr><td class="label">Tempoh Sah Laku</td><td class="titik">:</td><td class="nilai"><?= esc($tarikh($s['TarikhMula'] ?? null) . ' - ' . $tarikh($s['TarikhTamat'] ?? null)) ?></td></tr>
    </table>

    <div class="pemilik">
        <div style="text-align:center;margin-bottom:15px">Nama pemilik syarikat adalah seperti berikut :</div>
        <table>
            <?php if ($pemilik === []): ?>
                <tr><td style="text-align:center">-</td></tr>
            <?php endif ?>
            <?php foreach ($pemilik as $r): ?>
                <tr>
                    <td style="width:50%;text-align:left"><?= $atas($r['Nama']) ?></td>
                    <td style="width:25%;text-align:center"><?= esc((string) $r['ICNo']) ?></td>
                    <td style="width:25%;text-align:right"><?= $atas($r['Jawatan']) ?></td>
                </tr>
            <?php endforeach ?>
        </table>
    </div>

    <div class="tandatangan">
        <b><?= strip_tags($namaKetua, '<i><b><br>') /* tetapan pentadbir, dibenarkan tag <i> */ ?></b><br>
        <b><?= esc($jawatanKetua) ?></b><br>
        <b>PENGURUSAN AIR PAHANG BERHAD</b>
    </div>

    <div class="nota">
        Tarikh Berdaftar Dengan Pengurusan Air Pahang Berhad : <?= esc($tarikhDaftar) ?><br>
        <i>(Sijil ini adalah cetakan komputer dan tidak memerlukan tandatangan)</i>
    </div>
</main>
</body>
</html>
