<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\KaunterModel;
use App\Models\PenyemakModel;
use App\Models\PermohonanModel;
use App\Models\SyarikatModel;

/**
 * Semakan permohonan oleh penyemak (paparan penuh, senarai semak, pihak ketiga, keputusan).
 *
 * @var array       $p           maklumat_latar_belakang + label
 * @var array       $perniagaan  maklumat_perniagaan
 * @var array<string,list<array>> $senarai  pemilik-saham / pengarah / projek / pelanggan
 * @var array       $daftar      maklumat_pendaftaran
 * @var list<array> $kkm, $cidb, $span, $pihakKetiga, $rekod
 * @var array       $semak       maklumat_semak
 * @var array|null  $keputusan   keputusan penyemak terkini
 * @var bool        $boleh       penyemak boleh mengambil tindakan (status 2)
 * @var bool        $bolehLulus  pelulus boleh membuat keputusan (status 3 / 10)
 * @var string      $peranan     penyemak | pelulus
 * @var array|null  $keputusanPelulus
 * @var callable(string):string $laluanDokumen
 * @var array<string,string> $bank, $jenisKerja
 * @var string      $kembali
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static function (?string $t, bool $masa = false) use ($bulan): string {
    $ts = $t !== null && $t > '1000-01-01' ? strtotime($t) : false;

    return $ts !== false ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ($masa ? ', ' . date('g:i a', $ts) : '') : '';
};
$teks   = static fn ($v): string => trim((string) $v) !== '' ? esc(trim((string) $v)) : '<span class="text-slate-400">—</span>';
$wang   = static fn ($v): string => is_numeric($v) ? 'RM ' . number_format((float) $v, 2) : $teks($v);
$baris  = static fn (string $label, string $nilai, string $lebar = ''): string => '<div class="min-w-0 ' . $lebar . '"><dt class="text-[11px] font-medium text-slate-500">' . esc($label) . '</dt><dd class="mt-0.5 text-sm break-words whitespace-pre-line text-slate-900">' . $nilai . '</dd></div>';
$alamat = static fn (string ...$b): string => implode("\n", array_filter(array_map('trim', $b), static fn ($x) => $x !== ''));
$tajuk  = static fn (string $id, string $huruf, string $label, string $sub = ''): string => '<div class="border-b border-slate-100 px-5 py-4 sm:px-6"><h2 id="' . $id . '" class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="grid size-6 place-items-center rounded-lg bg-slate-900 text-[11px] font-bold text-white">' . $huruf . '</span>' . esc($label) . '</h2>' . ($sub !== '' ? '<p class="mt-0.5 pl-8 text-xs text-slate-500">' . esc($sub) . '</p>' : '') . '</div>';
$jadual = static function (array $kepala, array $isi, string $kosong): string {
    if ($isi === []) {
        return '<p class="px-5 py-4 text-xs text-slate-400 sm:px-6">' . esc($kosong) . '</p>';
    }
    $h = '<div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase"><tr>';
    foreach ($kepala as $i => $k) {
        $h .= '<th scope="col" class="py-2.5 ' . ($i === 0 ? 'pr-4 pl-5 sm:pl-6' : 'px-4') . '">' . esc($k) . '</th>';
    }
    $h .= '</tr></thead><tbody class="divide-y divide-slate-100">';
    foreach ($isi as $r) {
        $h .= '<tr>';
        foreach (array_values($r) as $i => $sel) {
            $h .= '<td class="py-2.5 align-top text-slate-700 ' . ($i === 0 ? 'pr-4 pl-5 sm:pl-6' : 'px-4') . '">' . $sel . '</td>';
        }
        $h .= '</tr>';
    }

    return $h . '</tbody></table></div>';
};
$tanda = static function (?string $v): string {
    [$kelas, $label, $d] = match ((string) $v) {
        '1'     => ['bg-emerald-100 text-emerald-700', 'Ya', 'M5 12l5 5L20 7'],
        '0'     => ['bg-rose-100 text-rose-700', 'Tidak', 'M6 6l12 12M18 6 6 18'],
        default => ['bg-slate-100 text-slate-400', 'Tiada jawapan', 'M6 12h12'],
    };

    return '<span class="inline-grid size-7 place-items-center rounded-full ' . $kelas . '" title="' . $label . '"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg><span class="sr-only">' . $label . '</span></span>';
};

$roc     = trim((string) $p['NoROC']);
$rocBaru = trim((string) $p['NoROCBaru']);
$jenis   = trim((string) $p['NoSijil']) !== '' ? 'Pembaharuan' : 'Permohonan Baru';
[$labelStatus, $nada] = SyarikatModel::STATUS[(int) $p['status']] ?? ['Tidak diketahui', 'slate'];
$gaya = [
    'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'red' => 'bg-rose-50 text-rose-700 ring-rose-200', 'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
    'amber' => 'bg-amber-50 text-amber-800 ring-amber-200', 'blue' => 'bg-sky-50 text-sky-700 ring-sky-200', 'sky' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-200', 'violet' => 'bg-violet-50 text-violet-700 ring-violet-200', 'orange' => 'bg-orange-50 text-orange-700 ring-orange-200',
][$nada] ?? 'bg-slate-100 text-slate-600 ring-slate-200';
$hariIni = date('Y-m-d');
$kosong  = (array) (session('semak_kosong') ?? []);
$lama    = (array) (old('semakan') ?? []);
$belumSemak = PenyemakModel::semakanBelumLengkap($semak);
$navigasi = ['latar' => 'Latar Belakang', 'perniagaan' => 'Perniagaan', 'dokumen' => 'Dokumen', 'pendaftaran' => 'Pendaftaran', 'senarai-semak' => 'Senarai Semak', 'pihak-ketiga' => 'Pihak Ketiga', 'keputusan' => 'Keputusan Penyemak'] + ($peranan === 'pelulus' || $keputusanPelulus !== null ? ['pelulus' => 'Keputusan Pelulus'] : []) + ['rekod' => 'Rekod Urusan'];
$semakanKemaskini = (int) $p['status'] === PenyemakModel::STATUS_SEMAKAN_KEMASKINI;
?>
<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-900">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        Kembali ke senarai
    </a>
    <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase"><?= esc($jenis) ?> · No. Rujukan <?= esc((string) $p['NoRujukan'] ?: '—') ?></p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight break-words text-slate-900 uppercase sm:text-3xl"><?= esc((string) $p['NamaSyarikat']) ?></h1>
            <p class="mt-1 font-mono text-sm text-slate-500"><?= esc($rocBaru ?: $roc ?: '—') ?><?= $rocBaru !== '' && $roc !== '' && $roc !== $rocBaru ? ' (' . esc($roc) . ')' : '' ?></p>
        </div>
        <span class="inline-flex w-fit shrink-0 items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset <?= $gaya ?>"><?= esc($labelStatus) ?></span>
    </div>
</div>

<!-- Navigasi bahagian -->
<nav class="dash-masuk sticky top-16 z-20 -mx-4 mt-5 overflow-x-auto bg-slate-100/85 px-4 py-2 backdrop-blur sm:mx-0 sm:rounded-2xl sm:px-2" style="--d:40ms" aria-label="Bahagian permohonan">
    <ul class="flex gap-1 whitespace-nowrap" role="list">
        <?php foreach ($navigasi as $id => $label): ?>
            <li><a href="#<?= $id ?>" class="block rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900"><?= esc($label) ?><?php if ($id === 'pihak-ketiga' && $pihakKetiga !== []): ?> <span class="text-slate-400">(<?= count($pihakKetiga) ?>)</span><?php endif ?></a></li>
        <?php endforeach ?>
    </ul>
</nav>

<!-- ============ A. Latar belakang ============ -->
<section id="latar" class="dash-masuk <?= $kad ?> mt-4 scroll-mt-32 overflow-hidden" style="--d:60ms" aria-labelledby="tajuk-latar">
    <?= $tajuk('tajuk-latar', 'A', 'Maklumat Latar Belakang') ?>
    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
        <?= $baris('Jenis no. pendaftaran', $teks($p['nama_jenis_pendaftaran'] ?? '')) ?>
        <?= $baris('No. pendaftaran', $teks($roc)) ?>
        <?= $baris('No. daftar baru', $teks($rocBaru)) ?>
        <?= $baris('No. TIN', $teks($p['NoTIN'])) ?>
        <?= $baris('Tarikh penubuhan', $teks($tarikh($p['TarikhPenubuhan']))) ?>
        <?= $baris('Kategori', $teks($p['nama_kategori'] ?? '')) ?>
        <?= $baris('Jenis organisasi', $teks($p['nama_organisasi'] ?? '')) ?>
        <?= $baris('Keterangan / skop perniagaan', $teks($p['Keterangan']), 'sm:col-span-2') ?>
        <?= $baris('Alamat syarikat', $teks($alamat((string) $p['AlamatSyarikat'], trim($p['Poskod'] . ' ' . $p['nama_bandar']), (string) ($p['nama_negeri'] ?? ''))), 'lg:col-span-1') ?>
        <?= $baris('Alamat perniagaan', $teks($alamat((string) $p['AlamatPerniagaan'], trim($p['Poskod1'] . ' ' . $p['nama_bandar1']), (string) ($p['nama_negeri1'] ?? '')))) ?>
        <?= $baris('E-mel rasmi', trim((string) $p['Email']) !== '' ? '<a href="mailto:' . esc((string) $p['Email'], 'attr') . '" class="text-sky-700 hover:underline">' . esc((string) $p['Email']) . '</a>' : $teks('')) ?>
        <?= $baris('No. telefon / faks', $teks(implode(' / ', array_filter([trim((string) $p['NoTel']), trim((string) $p['NoFax'])])))) ?>
        <?= $baris('Pegawai untuk dihubungi', $teks(implode(', ', array_filter([trim((string) $p['NamaPegawai']), trim((string) $p['Jawatan'])])))) ?>
        <?= $baris('No. telefon bimbit', $teks($p['NoTelBimbit'])) ?>
        <?= $baris('Akaun pemohon', $teks(implode(' · ', array_filter([trim((string) ($p['nama_pemohon'] ?? '')), trim((string) ($p['emel_pemohon'] ?? ''))])))) ?>
    </dl>
</section>

<!-- ============ B. Perniagaan ============ -->
<section id="perniagaan" class="dash-masuk <?= $kad ?> mt-6 scroll-mt-32 overflow-hidden" style="--d:70ms" aria-labelledby="tajuk-perniagaan">
    <?= $tajuk('tajuk-perniagaan', 'B', 'Maklumat Perniagaan') ?>
    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
        <?= $baris('Dagangan tahunan', $wang($perniagaan['DaganganTahunanSyarikat'] ?? '')) ?>
        <?= $baris('Modal berbayar', $wang($perniagaan['ModalBerbayar'] ?? '')) ?>
        <?= $baris('Bank utama', $teks($bank[(string) ($perniagaan['BankUtama'] ?? '')] ?? ($perniagaan['BankUtama'] ?? ''))) ?>
        <?= $baris('Cawangan / No. akaun', $teks(implode(' · ', array_filter([trim((string) ($perniagaan['cawanganBank'] ?? '')), trim((string) ($perniagaan['NoAkaun'] ?? ''))])))) ?>
        <?= $baris('Kemudahan kredit', $teks($perniagaan['KemudahanKredit'] ?? '')) ?>
        <?= $baris('Taraf Bumiputera', $teks($perniagaan['TarafBumiputra'] ?? '')) ?>
        <?= $baris('Peratusan milik Bumiputera', is_numeric($perniagaan['PeratusanMilikBumiputra'] ?? null) ? esc((string) (float) $perniagaan['PeratusanMilikBumiputra']) . '%' : $teks('')) ?>
    </dl>
    <?php
    $sub = [
        'pemilik-saham' => ['Pemilik saham', ['Nama', 'No. KP / Pasport', 'Jawatan', 'Pegangan'], static fn (array $r) => [esc((string) $r['Nama']), esc((string) $r['ICNo']), esc((string) $r['Jawatan']), is_numeric($r['Pegangan']) ? esc((string) (float) $r['Pegangan']) . '%' : esc((string) $r['Pegangan'])]],
        'pengarah'      => ['Pengarah', ['Nama', 'No. KP / Pasport', 'Jawatan'], static fn (array $r) => [esc((string) $r['Nama']), esc((string) $r['ICNo']), esc((string) $r['Jawatan'])]],
        'projek'        => ['Projek utama', ['Projek', 'Jenis kerja', 'Pemaju / klien', 'Nilai', 'Tempoh'], static fn (array $r) => [esc((string) $r['JenisProjek']), esc($jenisKerja[(string) $r['JenisKerja']] ?? (string) $r['JenisKerja']), esc((string) $r['Pemaju']), $wang($r['NilaiRM']), '<span class="whitespace-nowrap">' . esc($tarikh($r['Mula']) ?: '—') . ' – ' . esc($tarikh($r['Siap']) ?: '—') . '</span>']],
        'pelanggan'     => ['Pelanggan utama', ['Pelanggan', 'Projek / perkhidmatan'], static fn (array $r) => [esc((string) $r['Nama']), esc((string) $r['Projek'])]],
    ];
    ?>
    <?php foreach ($sub as $k => [$label, $kepala, $fn]): ?>
        <div class="border-t border-slate-100">
            <h3 class="px-5 pt-4 pb-2 text-xs font-semibold text-slate-700 sm:px-6"><?= esc($label) ?> <span class="font-normal text-slate-400">(<?= count($senarai[$k]) ?>)</span></h3>
            <?= $jadual($kepala, array_map($fn, $senarai[$k]), 'Tiada rekod.') ?>
        </div>
    <?php endforeach ?>
</section>

<!-- ============ C. Dokumen ============ -->
<section id="dokumen" class="dash-masuk <?= $kad ?> mt-6 scroll-mt-32 overflow-hidden" style="--d:80ms" aria-labelledby="tajuk-dokumen">
    <?= $tajuk('tajuk-dokumen', 'C', 'Dokumen Sijil', 'Sijil yang dimuat naik oleh pemohon.') ?>
    <ul class="divide-y divide-slate-100" role="list">
        <?php foreach (PermohonanModel::DOKUMEN as $j => [$nama, $singkat, $medanFail, $medanTarikh]):
            $fail  = trim((string) ($daftar[$medanFail] ?? ''));
            $tamat = (string) ($daftar[$medanTarikh] ?? '');
            $tiadaTamat = $tamat === PermohonanModel::TIADA_TARIKH_TAMAT;
            $luput = ! $tiadaTamat && $tamat > '1000-01-01' && $tamat < $hariIni;
        ?>
            <li class="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-900"><?= esc($singkat) ?> <span class="font-normal text-slate-500">· <?= esc($nama) ?></span></p>
                    <p class="text-xs <?= $luput ? 'font-semibold text-rose-600' : 'text-slate-500' ?>">
                        <?php if ($fail === ''): ?>Tiada fail dimuat naik
                        <?php elseif ($tiadaTamat): ?>Tiada tarikh tamat
                        <?php elseif ($tarikh($tamat) !== ''): ?><?= $luput ? 'Tamat' : 'Sah hingga' ?> <?= esc($tarikh($tamat)) ?>
                        <?php else: ?>Tarikh tamat tidak diisi<?php endif ?>
                    </p>
                </div>
                <?php if ($fail !== ''): ?>
                    <a href="<?= esc($laluanDokumen($j), 'attr') ?>" target="_blank" rel="noopener" class="btn-lembut w-fit px-3! py-1.5! text-xs!">Buka fail<span class="sr-only"> <?= esc($singkat) ?> (tab baharu)</span></a>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
</section>

<!-- ============ D. Pendaftaran ============ -->
<section id="pendaftaran" class="dash-masuk <?= $kad ?> mt-6 scroll-mt-32 overflow-hidden" style="--d:90ms" aria-labelledby="tajuk-pendaftaran">
    <?= $tajuk('tajuk-pendaftaran', 'D', 'Maklumat Pendaftaran') ?>
    <div>
        <h3 class="px-5 pt-4 pb-2 text-xs font-semibold text-slate-700 sm:px-6">Kod bidang KKM <span class="font-normal text-slate-400">(<?= count($kkm) ?>)</span></h3>
        <?= $jadual(['Kod', 'Bidang'], array_map(static fn (array $r) => ['<span class="font-mono text-xs">' . esc((string) $r['Kod']) . '</span>', esc((string) $r['Bidang'])], $kkm), 'Tiada kod bidang KKM.') ?>
    </div>
    <div class="border-t border-slate-100">
        <h3 class="px-5 pt-4 pb-2 text-xs font-semibold text-slate-700 sm:px-6">CIDB <span class="font-normal text-slate-400">(<?= count($cidb) ?>)</span></h3>
        <?= $jadual(['Gred', 'Kategori', 'Pengkhususan'], array_map(static fn (array $r) => [esc((string) $r['gred_label'] ?: '—'), esc((string) $r['kategori_label'] ?: '—'), esc((string) $r['pengkhususan_label'] ?: '—')], $cidb), 'Tiada rekod CIDB.') ?>
    </div>
    <div class="border-t border-slate-100">
        <h3 class="px-5 pt-4 pb-2 text-xs font-semibold text-slate-700 sm:px-6">Permit SPAN <span class="font-normal text-slate-400">(<?= count($span) ?>)</span></h3>
        <?= $jadual(['Kelas', 'No. permit', 'Sah sehingga'], array_map(static fn (array $r) => [esc((string) $r['Kelas']), esc((string) $r['NoPermit']), esc($tarikh($r['SahSehingga']) ?: '—')], $span), 'Tiada permit SPAN.') ?>
    </div>
    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 border-t border-slate-100 p-5 sm:grid-cols-3 sm:p-6">
        <?= $baris('Lesen Suruhanjaya Tenaga', (string) ($daftar['ST'] ?? '') === '1' ? 'Ya' : ((string) ($daftar['ST'] ?? '') === '0' ? 'Tidak' : $teks(''))) ?>
        <?php if ((string) ($daftar['ST'] ?? '') === '1'): ?>
            <?= $baris('No. lesen / kelas', $teks(implode(' · ', array_filter([trim((string) $daftar['NoLesenST']), trim((string) $daftar['KelasTNB'])])))) ?>
            <?= $baris('Sah hingga', $teks($tarikh($daftar['SahTempohHinggaTNB'] ?? null))) ?>
        <?php endif ?>
    </dl>
</section>

<!-- ============ E. Senarai semak ============ -->
<?php if ($boleh): ?>
<form method="post" action="<?= url_to('manager.penyemak.semak', (int) $p['vid']) ?>" data-simpan="Simpan senarai semak penyemak?" data-sahkan-teks="Semakan boleh dikemas kini semula sebelum keputusan dibuat.">
    <?= csrf_field() ?>
<?php endif ?>
    <section id="senarai-semak" class="dash-masuk <?= $kad ?> mt-6 scroll-mt-32 overflow-hidden" style="--d:100ms" aria-labelledby="tajuk-semak">
        <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 id="tajuk-semak" class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="grid size-6 place-items-center rounded-lg bg-slate-900 text-[11px] font-bold text-white">E</span>Senarai Semak Dokumen</h2>
                <p class="mt-0.5 pl-8 text-xs text-slate-500">Bandingkan jawapan pemohon dan kaunter, kemudian tandakan semakan penyemak.</p>
            </div>
            <?php if ($boleh): ?><button type="button" data-tanda-semua="1" class="btn-lembut w-fit px-3! py-1.5! text-xs!">Tandakan semua Ya</button><?php endif ?>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-12 py-3 pr-2 pl-5 text-right sm:pl-6">#</th>
                        <th scope="col" class="px-4 py-3">Dokumen Sokongan</th>
                        <th scope="col" class="w-20 px-2 py-3 text-center">Pemohon</th>
                        <th scope="col" class="w-20 px-2 py-3 text-center">Kaunter</th>
                        <th scope="col" class="w-44 py-3 pr-5 pl-2 text-center sm:pr-6">Penyemak</th>
                    </tr>
                </thead>
                <?php $n = 0; foreach (PermohonanModel::SEMAK as $kod => [$tajukBhg, , $medan]): ?>
                    <tbody class="divide-y divide-slate-100 border-t border-slate-100">
                        <tr><th colspan="5" scope="colgroup" class="bg-slate-50/40 px-5 py-2 text-left text-xs font-semibold text-slate-600 sm:px-6"><?= esc($tajukBhg) ?></th></tr>
                        <?php foreach ($medan as $m => $label): $n++;
                            $nilai = (string) ($lama[$m] ?? ($semak[$m . '_Penyemak'] ?? ''));
                            $ralat = in_array($m, $kosong, true);
                        ?>
                            <tr class="<?= $ralat ? 'bg-rose-50/60' : '' ?>" <?= $ralat ? 'data-ralat-semak' : '' ?>>
                                <td class="py-3 pr-2 pl-5 text-right align-top text-xs font-medium text-slate-400 tabular-nums sm:pl-6"><?= $n ?></td>
                                <td class="px-4 py-3 text-slate-700" id="pdok-<?= esc($m, 'attr') ?>">
                                    <?= esc($label) ?>
                                    <?php if ($ralat): ?><span class="mt-0.5 block text-xs font-medium text-rose-600">Sila tandakan Ya atau Tidak.</span><?php endif ?>
                                </td>
                                <td class="px-2 py-3 text-center"><?= $tanda($semak[$m] ?? null) ?></td>
                                <td class="px-2 py-3 text-center"><?= $tanda(isset($semak[$m . '_Kaunter']) ? (string) $semak[$m . '_Kaunter'] : null) ?></td>
                                <td class="py-3 pr-5 pl-2 text-center sm:pr-6">
                                    <?php if ($boleh): ?>
                                        <div class="inline-flex rounded-xl bg-slate-100 p-1" role="radiogroup" aria-labelledby="pdok-<?= esc($m, 'attr') ?>">
                                            <?php foreach (['1' => ['Ya', 'peer-checked:bg-emerald-600'], '0' => ['Tidak', 'peer-checked:bg-rose-600']] as $v => [$t, $warna]): ?>
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="semakan[<?= esc($m, 'attr') ?>]" value="<?= $v ?>" class="peer sr-only" <?= $nilai === (string) $v ? 'checked' : '' ?>>
                                                    <span class="block rounded-lg px-3 py-1 text-xs font-semibold text-slate-600 transition peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500 <?= $warna ?>"><?= $t ?></span>
                                                </label>
                                            <?php endforeach ?>
                                        </div>
                                    <?php else: ?>
                                        <?= $tanda($nilai !== '' ? $nilai : null) ?>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                <?php endforeach ?>
            </table>
        </div>
        <?php if ($boleh): ?>
            <div class="flex flex-col gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs <?= $belumSemak === [] ? 'text-emerald-700' : 'text-slate-500' ?>"><?= $belumSemak === [] ? 'Senarai semak penyemak telah disimpan.' : count($belumSemak) . ' daripada ' . count(KaunterModel::medanSemak()) . ' dokumen belum disimpan.' ?></p>
                <button type="submit" class="btn-gelap justify-center">Simpan senarai semak</button>
            </div>
        <?php endif ?>
    </section>
<?php if ($boleh): ?></form><?php endif ?>

<!-- ============ F. Semakan pihak ketiga ============ -->
<section id="pihak-ketiga" class="dash-masuk <?= $kad ?> mt-6 scroll-mt-32 overflow-hidden" style="--d:110ms" aria-labelledby="tajuk-pihak">
    <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 id="tajuk-pihak" class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="grid size-6 place-items-center rounded-lg bg-slate-900 text-[11px] font-bold text-white">F</span>Semakan Pihak Ketiga</h2>
            <p class="mt-0.5 pl-8 text-xs text-slate-500">Hasil semakan dengan agensi (SSM, KKM, CIDB, SPAN, SPRM).</p>
        </div>
        <?php if ($boleh): ?><button type="button" data-buka-dialog="dialog-pihak-ketiga" class="btn-gelap w-fit px-3! py-1.5! text-xs!">Tambah semakan</button><?php endif ?>
    </div>
    <?php if ($pihakKetiga === []): ?>
        <p class="px-5 py-6 text-center text-xs text-slate-400 sm:px-6">Tiada semakan pihak ketiga direkodkan.</p>
    <?php else: ?>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach ($pihakKetiga as $s): ?>
                <li class="flex items-start gap-3 px-5 py-3 sm:px-6">
                    <span class="mt-0.5 inline-flex w-14 shrink-0 justify-center rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-700" title="<?= esc(PenyemakModel::PIHAK_KETIGA[$s['JenisSemakan']] ?? '', 'attr') ?>"><?= esc((string) $s['JenisSemakan']) ?></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm break-words whitespace-pre-line text-slate-900"><?= esc((string) $s['Ulasan']) ?></p>
                        <p class="mt-0.5 text-xs text-slate-400"><?= esc(trim((string) ($s['nama_penyemak'] ?? '')) ?: 'Pegawai #' . $s['DisemakOleh']) ?> · <?= esc($tarikh($s['TarikhSemak'], true)) ?></p>
                    </div>
                    <?php if ($boleh): ?><?= butang_padam(url_to('manager.penyemak.pihakketiga.padam', (int) $p['vid'], (int) $s['sid']), 'Semakan ' . $s['JenisSemakan']) ?><?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>

<!-- ============ G. Keputusan ============ -->
<section id="keputusan" class="dash-masuk <?= $kad ?> mt-6 scroll-mt-32 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-keputusan">
    <?= $tajuk('tajuk-keputusan', 'G', 'Keputusan Penyemak') ?>
    <?php if ($boleh): ?>
        <form method="post" action="<?= url_to('manager.penyemak.keputusan', (int) $p['vid']) ?>" class="grid gap-5 p-5 sm:p-6"
              data-sahkan="Simpan keputusan semakan?" data-sahkan-teks="LENGKAP: dihantar kepada pelulus. TIDAK LENGKAP: dipulangkan kepada pemohon untuk dikemas kini. Keputusan tidak boleh diubah." data-sahkan-butang="Ya, simpan keputusan">
            <?= csrf_field() ?>
            <?php if ($belumSemak !== []): ?>
                <p class="rounded-2xl bg-amber-50 px-4 py-3 text-xs text-amber-900">Simpan senarai semak penyemak (bahagian E) dahulu sebelum membuat keputusan.</p>
            <?php endif ?>
            <?= medan_radio('keputusan', 'Keputusan semakan', ['LENGKAP' => 'Lengkap: hantar kepada pelulus', 'TIDAK LENGKAP' => 'Tidak lengkap: pulangkan kepada pemohon'], '', ['wajib' => true]) ?>
            <?= medan('textarea', 'ulasan', 'Ulasan', '', ['wajib' => true, 'baris' => 3, 'petunjuk' => 'Bagi Tidak Lengkap, nyatakan perkara yang perlu dikemas kini. Ulasan dihantar kepada pemohon melalui emel.', 'attrs' => ['maxlength' => 255]]) ?>
            <label class="flex items-start gap-3 rounded-2xl bg-sky-50 px-4 py-3 text-xs leading-relaxed text-sky-900">
                <input type="checkbox" name="akuan" value="1" required class="mt-0.5 size-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500" <?= old('akuan') === '1' ? 'checked' : '' ?>>
                <span>Saya mengesahkan bahawa permohonan ini telah disemak berdasarkan dokumen dan maklumat yang dikemukakan.</span>
            </label>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="<?= esc($kembali, 'attr') ?>" class="btn-lembut justify-center">Batal</a>
                <button type="submit" class="btn-gelap justify-center">Simpan keputusan</button>
            </div>
        </form>
    <?php elseif ($keputusan !== null): ?>
        <dl class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3 sm:p-6">
            <?= $baris('Keputusan', '<span class="font-semibold ' . ($keputusan['jenis'] === 'LENGKAP' ? 'text-emerald-700' : 'text-rose-700') . '">' . esc(ucwords(strtolower((string) $keputusan['jenis']))) . '</span>') ?>
            <?= $baris('Disemak oleh', $teks($keputusan['nama_penuh'])) ?>
            <?= $baris('Tarikh', $teks($tarikh($keputusan['tarikhmasa'], true))) ?>
            <?= $baris('Ulasan', $teks($keputusan['ulasan']), 'sm:col-span-3') ?>
        </dl>
    <?php else: ?>
        <p class="px-5 py-6 text-center text-xs text-slate-400 sm:px-6">Tiada keputusan penyemak bagi permohonan ini<?= (int) $p['status'] === PenyemakModel::STATUS_DITERIMA ? ' (anda tiada akses Tindakan Penyemak)' : '' ?>.</p>
    <?php endif ?>
</section>

<?php if (isset($navigasi['pelulus'])): ?>
<!-- ============ H. Keputusan pelulus ============ -->
<section id="pelulus" class="dash-masuk <?= $kad ?> mt-6 scroll-mt-32 overflow-hidden" style="--d:125ms" aria-labelledby="tajuk-pelulus">
    <?= $tajuk('tajuk-pelulus', 'H', 'Keputusan Pelulus', $semakanKemaskini ? 'Kemas kini maklumat syarikat berdaftar.' : '') ?>
    <?php if ($bolehLulus): ?>
        <form method="post" action="<?= url_to('manager.pelulus.keputusan', (int) $p['vid']) ?>" class="grid gap-5 p-5 sm:p-6"
              data-sahkan="Simpan keputusan pelulus?" data-sahkan-teks="<?= esc($semakanKemaskini ? 'LULUS: kemas kini diterima dan syarikat kekal aktif. TOLAK: dipulangkan kepada syarikat untuk dibetulkan.' : 'LULUS: pemohon perlu membuat bayaran yuran untuk diaktifkan. TOLAK: permohonan ditolak.', 'attr') ?> Keputusan tidak boleh diubah." data-sahkan-butang="Ya, simpan keputusan">
            <?= csrf_field() ?>
            <?= medan_radio('keputusan_lulus', 'Keputusan', $semakanKemaskini
                ? ['LULUS' => 'Lulus: terima kemas kini', 'TOLAK' => 'Tolak: pulangkan untuk dibetulkan']
                : ['LULUS' => 'Lulus: pemohon membuat bayaran', 'TOLAK' => 'Tolak permohonan'], '', ['wajib' => true]) ?>
            <?= medan('textarea', 'ulasan_lulus', 'Ulasan pelulus', '', ['wajib' => true, 'baris' => 3, 'petunjuk' => $semakanKemaskini ? 'Bagi Tolak, nyatakan perkara yang perlu dibetulkan. Ulasan dihantar kepada syarikat melalui emel.' : '', 'attrs' => ['maxlength' => 255]]) ?>
            <label class="flex items-start gap-3 rounded-2xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
                <input type="checkbox" name="akuan_lulus" value="1" required class="mt-0.5 size-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500" <?= old('akuan_lulus') === '1' ? 'checked' : '' ?>>
                <span>Saya telah meneliti maklumat permohonan, senarai semak, semakan pihak ketiga dan keputusan penyemak sebelum membuat keputusan ini.</span>
            </label>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="<?= esc($kembali, 'attr') ?>" class="btn-lembut justify-center">Batal</a>
                <button type="submit" class="btn-gelap justify-center">Simpan keputusan</button>
            </div>
        </form>
    <?php elseif ($keputusanPelulus !== null && ! in_array((int) $p['status'], [PenyemakModel::STATUS_DISEMAK, PenyemakModel::STATUS_SEMAKAN_KEMASKINI], true)): ?>
        <dl class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3 sm:p-6">
            <?= $baris('Keputusan', '<span class="font-semibold ' . ($keputusanPelulus['jenis'] === 'LULUS' ? 'text-emerald-700' : 'text-rose-700') . '">' . ($keputusanPelulus['jenis'] === 'LULUS' ? 'Lulus' : 'Tolak') . '</span>') ?>
            <?= $baris('Oleh', $teks($keputusanPelulus['nama_penuh'])) ?>
            <?= $baris('Tarikh', $teks($tarikh($keputusanPelulus['tarikhmasa'], true))) ?>
            <?= $baris('Ulasan', $teks($keputusanPelulus['ulasan']), 'sm:col-span-3') ?>
        </dl>
    <?php else: ?>
        <p class="px-5 py-6 text-center text-xs text-slate-400 sm:px-6"><?= in_array((int) $p['status'], [PenyemakModel::STATUS_DISEMAK, PenyemakModel::STATUS_SEMAKAN_KEMASKINI], true) ? 'Menunggu keputusan pelulus.' : 'Tiada keputusan pelulus bagi permohonan ini.' ?></p>
    <?php endif ?>
</section>
<?php endif ?>

<!-- ============ H. Rekod urusan ============ -->
<section id="rekod" class="dash-masuk <?= $kad ?> mt-6 scroll-mt-32 overflow-hidden" style="--d:130ms" aria-labelledby="tajuk-rekod">
    <?= $tajuk('tajuk-rekod', isset($navigasi['pelulus']) ? 'I' : 'H', 'Rekod Urusan') ?>
    <?php if ($rekod === []): ?>
        <p class="px-5 py-6 text-center text-xs text-slate-400 sm:px-6">Tiada rekod urusan.</p>
    <?php else: ?>
        <ol class="space-y-4 p-5 sm:p-6">
            <?php foreach ($rekod as $r): ?>
                <li class="relative flex gap-3">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full <?= in_array($r['jenis'], ['TIDAK LENGKAP', 'TOLAK'], true) ? 'bg-rose-500' : 'bg-sky-500' ?>" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-900"><?= esc(PenyemakModel::AKTIVITI[$r['jenis']] ?? ucwords(strtolower((string) $r['jenis']))) ?></p>
                        <p class="text-xs text-slate-500"><?= esc(trim((string) $r['nama_penuh']) ?: '—') ?> · <?= esc($tarikh($r['tarikhmasa'], true) ?: '—') ?></p>
                        <?php if (trim((string) $r['ulasan']) !== ''): ?><p class="mt-1 text-xs break-words text-slate-600">“<?= esc((string) $r['ulasan']) ?>”</p><?php endif ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ol>
    <?php endif ?>
</section>

<?php if ($boleh): ?>
    <?php if (session('buka_dialog')): ?><div hidden data-buka-dialog-auto="<?= esc(session('buka_dialog'), 'attr') ?>"></div><?php endif ?>
    <?= dialog_buka('dialog-pihak-ketiga', 'Tambah semakan pihak ketiga', 'Tambah semakan pihak ketiga', url_to('manager.penyemak.pihakketiga', (int) $p['vid']), 'Rekod hasil semakan dengan agensi berkaitan.') ?>
        <?= medan('pilih', 'jenis_semakan', 'Agensi', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pilihan' => array_combine(array_keys(PenyemakModel::PIHAK_KETIGA), array_map(static fn ($k, $v) => $k . ' – ' . $v, array_keys(PenyemakModel::PIHAK_KETIGA), PenyemakModel::PIHAK_KETIGA))]) ?>
        <?= medan('textarea', 'ulasan_pihak', 'Hasil semakan', '', ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pemegang' => 'cth. AKTIF, REKOD BERSIH - G2, TIADA REKOD', 'attrs' => ['maxlength' => 1000]]) ?>
    <?= dialog_tutup('Simpan') ?>
<?php endif ?>
<?= $this->endSection() ?>
