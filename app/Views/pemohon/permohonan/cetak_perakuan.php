<?php
/**
 * Surat Perakuan / Pledge (item senarai semak "Perakuan Pendaftaran") — mengikut templat rasmi
 * Surat-Akuan.pdf: dicetak, ditandatangani pemilik syarikat, dicop dan diserahkan ke kaunter PAIP.
 *
 * @var array $p maklumat_latar_belakang + label
 */
$noDaftar = trim((string) ($p['NoROCBaru'] ?? '')) !== '' ? (string) $p['NoROCBaru'] : (string) ($p['NoROC'] ?? '');
$namaSyarikat = trim((string) ($p['NamaSyarikat'] ?? '')) . ($noDaftar !== '' ? '(' . $noDaftar . ')' : '');
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Perakuan · <?= esc((string) $p['NamaSyarikat']) ?></title>
    <style>
        @page { size: A4 portrait; margin: 15mm 16mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e2e8f0; color: #000; font: 11.5px/1.35 Arial, Helvetica, sans-serif; }
        .kertas { width: 210mm; min-height: 297mm; margin: 24px auto; background: #fff; padding: 15mm 16mm; box-shadow: 0 10px 30px rgba(15,23,42,.18); }
        .rujukan { text-align: right; font: bold 15px "Times New Roman", Times, serif; }
        h1 { margin: 14px 0 18px; text-align: center; font-size: 12px; }
        .soalan { display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 16px; }
        .soalan div { max-width: 62%; }
        p { margin: 0 0 14px; text-align: justify; }
        .en p { font-style: italic; }
        .en { margin-top: 26px; }
        .yang-benar { margin-top: 46px; }
        .tandatangan { display: flex; justify-content: space-between; margin-top: 34px; }
        .tandatangan div { width: 44%; border-top: 1px solid #000; padding-top: 2px; }
        .butiran { margin-top: 20px; }
        @media print { body { background: none; } .kertas { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; } }
    </style>
</head>
<body>
<?= view('manager/syarikat/_bar_cetak', ['tajukCetak' => 'Perakuan · ' . $p['NamaSyarikat']]) ?>
<main class="kertas">
    <div class="rujukan"><?= esc((string) ($p['NoRujukan'] ?? '')) ?></div>
    <h1>PERAKUAN/PLEDGE</h1>

    <div class="soalan">
        <div>Adakah pekerja Pengurusan Air Pahang Berhad mempunyai syer didalam perniagaan anda<br>Jika ya, sila catit nama ___________________________</div>
        <span>Ya/Tidak</span>
    </div>
    <div class="soalan">
        <div>Adakah anda mempunyai ahli keluarga yang berkhidmat dengan Pengurusan Air Pahang Berhad?<br>Jika ya, sila catit nama ___________________________</div>
        <span>Ya/Tidak</span>
    </div>

    <p>Dengan membuat tawaran untuk ataupun menerima perniagaan dari Pengurusan Air Pahang Berhad, saya dan syarikat saya tidak akan melakukan perbuatan rasuah, pemberian hadiah, hiburan, memberi pinjaman walaupun dalam keadaan nominal kepada pekerja Pengurusan Air Pahang Berhad, keluarga atau anak-anak tanggungan bagi tujuan untuk mempengaruhi seseorang individu di mana dianggap sebagai kelakuan yang bertentangan dengan kepentingan Pengurusan Air berhad.</p>
    <p>Saya bersetuju untuk membuat laporan bertulis kepada Pengurus Kanan Perolehan dan Pengurusan Projek atau Ketua Pegawai Eksekutif mengenai sebarang aktiviti pekerja Pengurusan Air Pahang berhad yang dianggap bertentangan dengan kepentingan Pengurusan Air Pahang Berhad.</p>
    <p>Pengurusan Air Pahang Berhad berhak untuk membatalkan pendaftaran sekiranya prestasi kerja pembekal adalah kurang memuaskan.</p>
    <p>Saya memahami dan bersetuju Pengurusan Air Pahang Berhad akan menamatkan urusan perniagaan jika saya tidak mematuhi perkara- perkara diatas ataupun maklumat yang diberi adalah tidak benar.</p>

    <div class="en">
        <p>By bidding for or/and accepting business from Pengurusan Air Pahang Berhad, I and my company pledge to uphold the highest ethical standards. I agree that I and my company will not engage in any form of payment activities, offering gifts, entertainment, loans and other considerations no matter how minor, to Pengurusan Air Pahang Berhad employees, or spouses or dependant children for influencing individuals to act contrary to Pengurusan Air Pahang Berhad interest.</p>
        <p>I agree to report in writing to the Senior Manager Project Management and Procurement or the Chief Executive Officer on any activities by Pengurusan Air Pahang Berhad employees which may now or in the future be contrary to Pengurusan Air Pahang Berhad interest.</p>
        <p>Pengurusan Air Pahang Berhad may have the rights to terminate the suppliers registration with Pengurusan Air Pahang Berhad for any unsatisfactory work by supplier.</p>
        <p>I understand that Pengurusan Air Pahang Berhad will terminate our business relationship if the above is not followed or information provide above are found be false.</p>
    </div>

    <div class="yang-benar">Yang Benar / Yours Faithfully,</div>
    <div class="tandatangan">
        <div>(Pemilik Syarikat / Owner)</div>
        <div>(Cop Syarikat / Company Stamp )</div>
    </div>

    <div class="butiran">
        Nama Syarikat : <?= esc($namaSyarikat) ?><br>
        Nama / Name : <?= esc(trim((string) ($p['NamaPegawai'] ?? ''))) ?><br>
        Jawatan / Position : <?= esc(trim((string) ($p['Jawatan'] ?? ''))) ?><br>
        Tarikh / Date : <?= date('d/m/Y') ?>
    </div>
</main>
</body>
</html>
