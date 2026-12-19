<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\SyarikatModel;

/**
 * Maklumat syarikat berdaftar (menu 8).
 *
 * @var array  $syarikat
 * @var bool   $bolehPengguna  boleh membuka akaun pemohon (menu Pengguna)
 * @var string $kembali
 */
$s      = $syarikat;
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$tarikh = static function (?string $t) use ($bulan): string {
    $ts = $t !== null && $t > '1000-01-01' ? strtotime($t) : false;

    return $ts !== false ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '';
};
$teks   = static fn ($v): string => trim((string) $v) !== '' ? esc(trim((string) $v)) : '<span class="text-slate-400">—</span>';
$baris  = static fn (string $label, string $nilai, string $lebar = ''): string => '<div class="' . $lebar . '"><dt class="text-xs font-medium text-slate-500">' . esc($label) . '</dt><dd class="mt-1 text-sm break-words whitespace-pre-line text-slate-900">' . $nilai . '</dd></div>';
$alamat = static fn (string ...$bahagian): string => implode("\n", array_filter(array_map('trim', $bahagian), static fn ($b) => $b !== ''));

$sah     = SyarikatModel::sijilSah($s);
[$labelStatus, $nadaStatus] = SyarikatModel::STATUS[(int) $s['status']] ?? ['Tidak diketahui', 'slate'];
$gaya    = [
    'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'red' => 'bg-rose-50 text-rose-700 ring-rose-200', 'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
    'amber' => 'bg-amber-50 text-amber-800 ring-amber-200', 'blue' => 'bg-sky-50 text-sky-700 ring-sky-200', 'sky' => 'bg-sky-50 text-sky-700 ring-sky-200',
][$nadaStatus] ?? 'bg-slate-100 text-slate-600 ring-slate-200';
$roc     = trim((string) $s['NoROC']);
$rocBaru = trim((string) $s['NoROCBaru']);

// Tarikh sah lesen / pendaftaran agensi (master_pembekal)
$lesen = array_filter([
    'SSM'  => $tarikh($s['ssmValidDate']),
    'CIDB' => $tarikh($s['cidbValidDate']),
    'KKM'  => $tarikh($s['kkmValidDate']),
    'SPAN' => $tarikh($s['spanValidDate']),
    'PKK'  => $tarikh($s['pkkValidDate']),
    'SPKK' => $tarikh($s['spkkValidDate']),
    'TNB / ST' => $tarikh($s['tnbValidDate']),
]);
$hariIni = date('Y-m-d');
?>
<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-900">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 5.2a.75.75 0 0 1 0 1.06L9.06 10l3.74 3.74a.75.75 0 1 1-1.06 1.06l-4.27-4.27a.75.75 0 0 1 0-1.06l4.27-4.27a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
        Senarai syarikat
    </a>
    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">No. Sijil <?= esc((string) $s['NoSijil']) ?></p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight break-words text-slate-900 uppercase sm:text-3xl"><?= esc((string) $s['NamaSyarikat']) ?></h1>
            <p class="mt-1 font-mono text-sm text-slate-500"><?= esc($rocBaru ?: $roc) ?><?= $rocBaru !== '' && $roc !== '' && $roc !== $rocBaru ? ' (' . esc($roc) . ')' : '' ?></p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset <?= $gaya ?>"><?= esc($labelStatus) ?></span>
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset <?= (string) $s['Lock'] === '1' ? 'bg-slate-100 text-slate-600 ring-slate-200' : 'bg-amber-50 text-amber-800 ring-amber-200' ?>"><?= (string) $s['Lock'] === '1' ? 'Akses dikunci' : 'Akses kemas kini dibuka' ?></span>
        </div>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <div class="space-y-6 lg:col-span-2">
        <section class="dash-masuk <?= $kad ?> p-6" style="--d:60ms" aria-labelledby="tajuk-syarikat">
            <h2 id="tajuk-syarikat" class="text-sm font-semibold text-slate-900">Maklumat syarikat</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                <?= $baris('No. Rujukan', $teks($s['NoRujukan'])) ?>
                <?= $baris('Kategori', $teks($s['nama_kategori'])) ?>
                <?= $baris('Jenis organisasi', $teks($s['nama_organisasi'])) ?>
                <?= $baris('No. TIN', $teks($s['NoTIN'])) ?>
                <?= $baris('Tarikh penubuhan', $teks($tarikh($s['TarikhPenubuhan']))) ?>
                <?= $baris('Syarikat induk', $teks($s['NamaSyarkatInduk'])) ?>
                <?= $baris('Alamat berdaftar', $teks($alamat((string) $s['AlamatSyarikat'], trim($s['Poskod'] . ' ' . ($s['nama_bandar'] ?: (trim((string) $s['Bandar']) ?: (string) $s['nama_daerah']))), (string) ($s['nama_negeri'] ?? '')))) ?>
                <?= $baris('Alamat perniagaan', $teks($alamat((string) $s['AlamatPerniagaan'], trim($s['Poskod1'] . ' ' . ($s['nama_bandar1'] ?: $s['Bandar1'])), (string) ($s['nama_negeri1'] ?? '')))) ?>
            </dl>
        </section>

        <section class="dash-masuk <?= $kad ?> p-6" style="--d:120ms" aria-labelledby="tajuk-hubungan">
            <h2 id="tajuk-hubungan" class="text-sm font-semibold text-slate-900">Hubungan</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                <?= $baris('Pegawai untuk dihubungi', $teks(trim($s['NamaPegawai'] . ($s['Jawatan'] ? ' (' . $s['Jawatan'] . ')' : '')))) ?>
                <?= $baris('E-mel', filter_var(trim((string) $s['Email']), FILTER_VALIDATE_EMAIL) ? '<a class="text-sky-700 hover:underline" href="mailto:' . esc(trim((string) $s['Email']), 'attr') . '">' . esc(trim((string) $s['Email'])) . '</a>' : $teks($s['Email'])) ?>
                <?= $baris('No. telefon', $teks(implode(' / ', array_filter(array_map('trim', [(string) $s['NoTel'], (string) $s['NoTelBimbit'], (string) $s['NoTel2']]))))) ?>
                <?= $baris('No. faks', $teks($s['NoFax'])) ?>
                <?= $baris('Laman web', $teks($s['LamanWeb'])) ?>
            </dl>
        </section>
    </div>

    <aside class="space-y-6">
        <section class="dash-masuk <?= $kad ?> p-6" style="--d:60ms" aria-labelledby="tajuk-sijil">
            <h2 id="tajuk-sijil" class="text-sm font-semibold text-slate-900">Sijil PAIP</h2>
            <dl class="mt-4 space-y-3">
                <?= $baris('No. Sijil', '<span class="font-mono">' . $teks($s['NoSijil']) . '</span>') ?>
                <?= $baris('Tarikh daftar', $teks($tarikh($s['TarikhPendaftaran']))) ?>
                <?= $baris('Tempoh sah', $teks(trim($tarikh($s['TarikhMula']) . ' – ' . $tarikh($s['TarikhTamat']), ' –'))) ?>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Keadaan sijil</dt>
                    <dd class="mt-1 text-sm font-semibold <?= $sah ? 'text-emerald-600' : 'text-rose-600' ?>"><?= $sah ? 'Masih sah' : 'Tidak sah / tamat' ?></dd>
                </div>
                <?php if ($tarikh($s['TarikhKemaskini']) !== ''): ?>
                    <?= $baris('Kemas kini terakhir', esc($tarikh($s['TarikhKemaskini']))) ?>
                <?php endif ?>
            </dl>
        </section>

        <?php if ($lesen !== []): ?>
            <section class="dash-masuk <?= $kad ?> p-6" style="--d:120ms" aria-labelledby="tajuk-lesen">
                <h2 id="tajuk-lesen" class="text-sm font-semibold text-slate-900">Tarikh sah pendaftaran agensi</h2>
                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                    <?php foreach ($lesen as $agensi => $t):
                        $col = ['SSM' => 'ssmValidDate', 'CIDB' => 'cidbValidDate', 'KKM' => 'kkmValidDate', 'SPAN' => 'spanValidDate', 'PKK' => 'pkkValidDate', 'SPKK' => 'spkkValidDate', 'TNB / ST' => 'tnbValidDate'][$agensi];
                        $luput = (string) $s[$col] < $hariIni;
                    ?>
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span class="font-medium text-slate-700"><?= esc($agensi) ?></span>
                            <span class="<?= $luput ? 'text-rose-600' : 'text-slate-600' ?>"><?= esc($t) ?><?= $luput ? ' <span class="text-xs">(luput)</span>' : '' ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
            </section>
        <?php endif ?>

        <section class="dash-masuk <?= $kad ?> p-6" style="--d:180ms" aria-labelledby="tajuk-akaun">
            <h2 id="tajuk-akaun" class="text-sm font-semibold text-slate-900">Akaun pemohon</h2>
            <?php if (! empty($s['id_pemohon'])): ?>
                <p class="mt-3 text-sm font-medium break-words text-slate-900"><?= esc((string) $s['nama_pemohon']) ?></p>
                <p class="text-sm break-all text-slate-500"><?= esc((string) $s['emel_pemohon']) ?></p>
                <?php if ((int) $s['status_pemohon'] !== 1): ?><p class="mt-1 text-xs font-medium text-rose-600">Akaun tidak aktif</p><?php endif ?>
                <?php if ($bolehPengguna): ?>
                    <a href="<?= url_to('manager.pengguna.lihat', (int) $s['id_pemohon']) ?>" class="btn-lembut mt-4 w-full justify-center">Lihat akaun</a>
                <?php endif ?>
            <?php else: ?>
                <p class="mt-3 text-sm text-slate-500">Tiada akaun pemohon dipautkan.</p>
            <?php endif ?>
        </section>
    </aside>
</div>

<?= $this->endSection() ?>
