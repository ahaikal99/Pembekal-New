<?php
use App\Models\KaunterModel;
use App\Models\PermohonanModel;

/**
 * Cetakan maklumat permohonan pendaftaran syarikat (A4): semua bahagian permohonan.
 *
 * @var array       $syarikat   master_pembekal
 * @var array       $pegawai
 * @var array       $p          maklumat_latar_belakang + label
 * @var array       $perniagaan
 * @var array<string,list<array>> $senarai
 * @var array       $daftar
 * @var list<array> $kkm, $cidb, $span, $pihakKetiga, $rekod
 * @var array       $semak
 * @var array|null  $keputusan, $keputusanPelulus
 * @var array<string,string> $bank, $jenisKerja
 * @var bool|null   $modPemohon  cetakan dari portal pemohon: tanpa pihak ketiga / keputusan, senarai semak jawapan pemohon sahaja
 */
$modPemohon = ! empty($modPemohon);
$bulan  = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$tarikh = static function ($t, bool $masa = false) use ($bulan): string {
    $ts = is_string($t) && $t > '1000-01-01' ? strtotime($t) : false;

    return $ts ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ($masa ? ', ' . date('g:i a', $ts) : '') : '';
};
$t      = static fn ($v): string => trim((string) $v) !== '' ? nl2br(esc(trim((string) $v))) : '—';
$wang   = static fn ($v): string => is_numeric($v) ? 'RM ' . number_format((float) $v, 2) : $t($v);
$jawapan = static fn ($v): string => match ((string) $v) { '1' => 'Ya', '0' => 'Tidak', default => '—' };
$alamat = static fn (string ...$b): string => implode("\n", array_filter(array_map('trim', $b), static fn ($x) => $x !== ''));
$baris  = static fn (array $pasangan): string => implode('', array_map(static fn ($k, $v) => '<tr><th>' . esc($k) . '</th><td>' . $v . '</td></tr>', array_keys($pasangan), $pasangan));
$jadual = static function (array $kepala, array $isi): string {
    $h = '<table class="grid"><thead><tr>' . implode('', array_map(static fn ($k) => '<th>' . esc($k) . '</th>', $kepala)) . '</tr></thead><tbody>';
    if ($isi === []) {
        return $h . '<tr><td colspan="' . count($kepala) . '" class="kosong">Tiada rekod.</td></tr></tbody></table>';
    }
    foreach ($isi as $r) {
        $h .= '<tr>' . implode('', array_map(static fn ($s) => '<td>' . ($s === '' ? '—' : $s) . '</td>', $r)) . '</tr>';
    }

    return $h . '</tbody></table>';
};
$s = $syarikat;
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permohonan · <?= esc((string) $p['NamaSyarikat']) ?></title>
    <style>
        @page { size: A4 portrait; margin: 14mm 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e2e8f0; color: #0f172a; font: 11.5px/1.45 Arial, Helvetica, sans-serif; }
        .kertas { width: 210mm; margin: 24px auto; background: #fff; padding: 14mm 12mm; box-shadow: 0 10px 30px rgba(15,23,42,.18); }
        header.kepala { display: flex; align-items: center; gap: 14px; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        header.kepala img { height: 46px; }
        header.kepala h1 { margin: 0; font-size: 16px; letter-spacing: .3px; }
        header.kepala p { margin: 2px 0 0; color: #475569; }
        .ringkas { display: grid; grid-template-columns: repeat(4, 1fr); border: 1px solid #cbd5e1; margin-bottom: 14px; }
        .ringkas div { padding: 6px 8px; border-right: 1px solid #cbd5e1; }
        .ringkas div:last-child { border-right: 0; }
        .ringkas span { display: block; font-size: 9px; font-weight: bold; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
        .ringkas b { font-size: 12px; }
        h2 { margin: 18px 0 6px; padding: 5px 8px; background: #0f172a; color: #fff; font-size: 12px; letter-spacing: .3px; break-after: avoid; }
        h3 { margin: 10px 0 4px; font-size: 11.5px; break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        table.dl th { width: 34%; text-align: left; vertical-align: top; font-weight: normal; color: #475569; padding: 3px 8px 3px 0; }
        table.dl td { vertical-align: top; padding: 3px 0; font-weight: bold; }
        table.dl tr { border-bottom: 1px dotted #e2e8f0; }
        table.grid th, table.grid td { border: 1px solid #cbd5e1; padding: 3px 6px; text-align: left; vertical-align: top; }
        table.grid th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; letter-spacing: .3px; }
        table.grid td.kosong { text-align: center; color: #64748b; }
        table.grid .tengah { text-align: center; }
        tr { break-inside: avoid; }
        .kaki { margin-top: 18px; padding-top: 6px; border-top: 1px solid #cbd5e1; color: #64748b; font-size: 10px; display: flex; justify-content: space-between; }
        @media print { body { background: none; } .kertas { width: auto; margin: 0; padding: 0; box-shadow: none; } }
    </style>
</head>
<body>
<?= view('manager/syarikat/_bar_cetak', ['tajukCetak' => 'Maklumat Permohonan · ' . $p['NamaSyarikat']]) ?>
<main class="kertas">
    <header class="kepala">
        <img src="<?= base_url('assets/img/logo-paip-mark.png') ?>" alt="PAIP">
        <div>
            <h1>MAKLUMAT PERMOHONAN PENDAFTARAN PEMBEKAL</h1>
            <p>Pengurusan Air Pahang Berhad · <?= esc(mb_strtoupper((string) $p['NamaSyarikat'])) ?></p>
        </div>
    </header>

    <div class="ringkas">
        <?php if ($modPemohon): ?>
            <div><span>No. Rujukan</span><b><?= $t($p['NoRujukan'] ?? '') ?></b></div>
            <div><span>No. Pendaftaran</span><b><?= $t(trim((string) ($p['NoROCBaru'] ?? '')) ?: ($p['NoROC'] ?? '')) ?></b></div>
            <div><span>Kategori</span><b><?= $t($p['nama_kategori'] ?? '') ?></b></div>
            <div><span>Tarikh Dihantar</span><b><?= $t($tarikh($p['Hantar'] ?? null, true)) ?></b></div>
        <?php else: ?>
            <div><span>No. Sijil</span><b><?= $t($s['NoSijil'] ?? '') ?></b></div>
            <div><span>No. Rujukan</span><b><?= $t($p['NoRujukan'] ?? '') ?></b></div>
            <div><span>Kategori</span><b><?= $t($p['nama_kategori'] ?? '') ?></b></div>
            <div><span>Tempoh Sah</span><b><?= esc(trim($tarikh($s['TarikhMula'] ?? null) . ' – ' . $tarikh($s['TarikhTamat'] ?? null), ' –') ?: '—') ?></b></div>
        <?php endif ?>
    </div>

    <h2>A. MAKLUMAT LATAR BELAKANG</h2>
    <table class="dl"><?= $baris([
        'Nama syarikat'          => $t($p['NamaSyarikat']),
        'Jenis no. pendaftaran'  => $t($p['nama_jenis_pendaftaran'] ?? ''),
        'No. pendaftaran'        => $t($p['NoROC']),
        'No. daftar baru'        => $t($p['NoROCBaru']),
        'No. TIN'                => $t($p['NoTIN'] ?? ''),
        'Tarikh penubuhan'       => $t($tarikh($p['TarikhPenubuhan'] ?? null)),
        'Jenis organisasi'       => $t($p['nama_organisasi'] ?? ''),
        'Keterangan / skop'      => $t($p['Keterangan'] ?? ''),
        'Alamat syarikat'        => $t($alamat((string) $p['AlamatSyarikat'], trim($p['Poskod'] . ' ' . $p['nama_bandar']), (string) ($p['nama_negeri'] ?? ''))),
        'Alamat perniagaan'      => $t($alamat((string) $p['AlamatPerniagaan'], trim($p['Poskod1'] . ' ' . $p['nama_bandar1']), (string) ($p['nama_negeri1'] ?? ''))),
        'E-mel rasmi'            => $t($p['Email']),
        'No. telefon / faks'     => $t(implode(' / ', array_filter([trim((string) $p['NoTel']), trim((string) $p['NoFax'])]))),
        'No. telefon bimbit'     => $t($p['NoTelBimbit']),
        'Pegawai untuk dihubungi' => $t(implode(', ', array_filter([trim((string) $p['NamaPegawai']), trim((string) $p['Jawatan'])]))),
    ]) ?></table>

    <h2>B. MAKLUMAT PERNIAGAAN</h2>
    <table class="dl"><?= $baris([
        'Dagangan tahunan'      => $wang($perniagaan['DaganganTahunanSyarikat'] ?? ''),
        'Modal berbayar'        => $wang($perniagaan['ModalBerbayar'] ?? ''),
        'Taraf Bumiputera'      => $t($perniagaan['TarafBumiputra'] ?? ''),
        'Milik Bumiputera'      => is_numeric($perniagaan['PeratusanMilikBumiputra'] ?? null) ? esc((string) (float) $perniagaan['PeratusanMilikBumiputra']) . '%' : '—',
        'Bank utama'            => $t($bank[(string) ($perniagaan['BankUtama'] ?? '')] ?? ($perniagaan['BankUtama'] ?? '')),
        'Cawangan / No. akaun'  => $t(implode(' · ', array_filter([trim((string) ($perniagaan['cawanganBank'] ?? '')), trim((string) ($perniagaan['NoAkaun'] ?? ''))]))),
        'Kemudahan kredit'      => $t($perniagaan['KemudahanKredit'] ?? ''),
    ]) ?></table>
    <h3>Pemilik Saham</h3>
    <?= $jadual(['Nama', 'No. KP / Pasport', 'Jawatan', 'Pegangan'], array_map(static fn ($r) => [esc((string) $r['Nama']), esc((string) $r['ICNo']), esc((string) $r['Jawatan']), is_numeric($r['Pegangan']) ? esc((string) (float) $r['Pegangan']) . '%' : esc((string) $r['Pegangan'])], $senarai['pemilik-saham'] ?? [])) ?>
    <h3>Pengarah</h3>
    <?= $jadual(['Nama', 'No. KP / Pasport', 'Jawatan'], array_map(static fn ($r) => [esc((string) $r['Nama']), esc((string) $r['ICNo']), esc((string) $r['Jawatan'])], $senarai['pengarah'] ?? [])) ?>
    <h3>Projek Utama</h3>
    <?= $jadual(['Projek', 'Jenis kerja', 'Pemaju / klien', 'Nilai', 'Tempoh'], array_map(static fn ($r) => [esc((string) $r['JenisProjek']), esc($jenisKerja[(string) $r['JenisKerja']] ?? (string) $r['JenisKerja']), esc((string) $r['Pemaju']), $wang($r['NilaiRM']), esc(($tarikh($r['Mula']) ?: '—') . ' – ' . ($tarikh($r['Siap']) ?: '—'))], $senarai['projek'] ?? [])) ?>
    <h3>Pelanggan Utama</h3>
    <?= $jadual(['Pelanggan', 'Projek / perkhidmatan'], array_map(static fn ($r) => [esc((string) $r['Nama']), esc((string) $r['Projek'])], $senarai['pelanggan'] ?? [])) ?>

    <h2>C. DOKUMEN</h2>
    <?= $jadual(['Dokumen', 'Fail', 'Sah hingga'], array_map(static function ($d) use ($daftar, $tarikh) {
        [$nama, $singkat, $medanFail, $medanTarikh] = $d;
        $ada   = trim((string) ($daftar[$medanFail] ?? '')) !== '';
        $tamat = (string) ($daftar[$medanTarikh] ?? '');

        return [esc($singkat . ' — ' . $nama), $ada ? 'Dimuat naik' : 'Tiada fail', $tamat === PermohonanModel::TIADA_TARIKH_TAMAT ? 'Tiada tarikh tamat' : esc($tarikh($tamat) ?: '—')];
    }, array_values(PermohonanModel::DOKUMEN))) ?>

    <h2>D. MAKLUMAT PENDAFTARAN</h2>
    <h3>Kod Bidang KKM</h3>
    <?= $jadual(['Kod', 'Bidang'], array_map(static fn ($r) => [esc((string) $r['Kod']), esc((string) $r['Bidang'])], $kkm)) ?>
    <h3>CIDB</h3>
    <?= $jadual(['Gred', 'Kategori', 'Pengkhususan'], array_map(static fn ($r) => [esc((string) $r['gred_label']), esc((string) $r['kategori_label']), esc((string) $r['pengkhususan_label'])], $cidb)) ?>
    <h3>Permit SPAN</h3>
    <?= $jadual(['Kelas', 'No. permit', 'Sah sehingga'], array_map(static fn ($r) => [esc((string) $r['Kelas']), esc((string) $r['NoPermit']), esc($tarikh($r['SahSehingga']) ?: '—')], $span)) ?>
    <h3>Lesen Suruhanjaya Tenaga</h3>
    <?php $st = (string) ($daftar['ST'] ?? ''); ?>
    <table class="dl"><?= $baris([
        'Status lesen'      => $jawapan($st),
    ] + ($st === '1' ? [
        'No. lesen / kelas' => $t(implode(' · ', array_filter([trim((string) ($daftar['NoLesenST'] ?? '')), trim((string) ($daftar['KelasTNB'] ?? ''))]))),
        'Sah hingga'        => $t($tarikh($daftar['SahTempohHinggaTNB'] ?? null)),
    ] : [])) ?></table>

    <h2>E. SENARAI SEMAK DOKUMEN SOKONGAN</h2>
    <?php $n = 0; foreach (PermohonanModel::SEMAK as [$tajukBhg, $ketBhg, $medan]): ?>
        <h3><?= esc($tajukBhg) ?> <span style="font-weight:normal;color:#64748b">· <?= esc($ketBhg) ?></span></h3>
        <?= $jadual($modPemohon ? ['#', 'Dokumen', 'Jawapan pemohon'] : ['#', 'Dokumen', 'Pemohon', 'Kaunter', 'Penyemak'], array_map(static function ($m, $label) use (&$n, $semak, $jawapan, $modPemohon) {
            $n++;

            return $modPemohon
                ? [(string) $n, esc($label), $jawapan($semak[$m] ?? '')]
                : [(string) $n, esc($label), $jawapan($semak[$m] ?? ''), $jawapan($semak[$m . '_Kaunter'] ?? ''), $jawapan($semak[$m . '_Penyemak'] ?? '')];
        }, array_keys($medan), $medan)) ?>
    <?php endforeach ?>

    <?php if (! $modPemohon): ?>
    <h2>F. SEMAKAN PIHAK KETIGA</h2>
    <?= $jadual(['Agensi', 'Hasil semakan', 'Disemak oleh', 'Tarikh'], array_map(static fn ($r) => [esc((string) $r['JenisSemakan']), esc((string) $r['Ulasan']), esc(trim((string) ($r['nama_penyemak'] ?? '')) ?: '—'), esc($tarikh($r['TarikhSemak'] ?? null, true) ?: '—')], $pihakKetiga)) ?>

    <h2>G. KEPUTUSAN</h2>
    <?= $jadual(['Peringkat', 'Keputusan', 'Ulasan', 'Pegawai', 'Tarikh'], array_values(array_filter([
        $keputusan !== null ? ['Penyemak', esc((string) $keputusan['jenis']), esc((string) $keputusan['ulasan']), esc((string) $keputusan['nama_penuh']), esc($tarikh($keputusan['tarikhmasa'], true))] : null,
        $keputusanPelulus !== null ? ['Pelulus', esc((string) $keputusanPelulus['jenis']), esc((string) $keputusanPelulus['ulasan']), esc((string) $keputusanPelulus['nama_penuh']), esc($tarikh($keputusanPelulus['tarikhmasa'], true))] : null,
    ]))) ?>
    <?php endif ?>

    <div class="kaki">
        <span>Dicetak oleh <?= esc((string) ($pegawai['nama'] ?? '')) ?> pada <?= esc($tarikh(date('Y-m-d H:i:s'), true)) ?></span>
        <span>Sistem Pendaftaran Pembekal PAIP</span>
    </div>
</main>
</body>
</html>
