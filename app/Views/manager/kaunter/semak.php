<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\KaunterModel;
use App\Models\PermohonanModel;

/**
 * Senarai semak kaunter & sah terima dokumen.
 *
 * @var array      $p           permohonan (maklumat_latar_belakang + label)
 * @var array      $semak       maklumat_semak
 * @var array|null $penerimaan  rekod hantar_permohonan "SAH TERIMA DOKUMEN"
 * @var bool       $diterima
 * @var string     $kembali
 * @var array      $pegawai
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$tarikh = static function (?string $t, bool $masa = false) use ($bulan): string {
    $ts = $t !== null && $t > '1000-01-01' ? strtotime($t) : false;

    return $ts !== false ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ($masa ? ', ' . date('g:i a', $ts) : '') : '—';
};
$kosong  = (array) (session('semak_kosong') ?? []);
$lama    = (array) (old('semakan') ?? []);
$roc     = trim((string) ($p['NoROCBaru'] ?: $p['NoROC']));
$jenis   = trim((string) $p['NoSijil']) !== '' ? 'Pembaharuan' : 'Permohonan Baru';
$jumlahMedan = count(KaunterModel::medanSemak());
$tanda = static function (?string $v, string $saiz = 'size-7'): string {
    [$kelas, $label, $d] = match ((string) $v) {
        '1'     => ['bg-emerald-100 text-emerald-700', 'Ya', 'M5 12l5 5L20 7'],
        '0'     => ['bg-rose-100 text-rose-700', 'Tidak', 'M6 6l12 12M18 6 6 18'],
        default => ['bg-slate-100 text-slate-400', 'Tiada jawapan', 'M6 12h12'],
    };

    return '<span class="inline-grid ' . $saiz . ' place-items-center rounded-full ' . $kelas . '" title="' . $label . '"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg><span class="sr-only">' . $label . '</span></span>';
};
$info = [
    'No. Pendaftaran Syarikat' => $roc ?: '—',
    'No. Rujukan'              => (string) $p['NoRujukan'] ?: '—',
    'Jenis Permohonan'         => $jenis . (trim((string) $p['NoSijil']) !== '' ? ' (' . $p['NoSijil'] . ')' : ''),
    'Kategori'                 => (string) ($p['nama_kategori'] ?? '') ?: '—',
    'Jenis Organisasi'         => (string) ($p['nama_organisasi'] ?? '') ?: '—',
    'Tarikh Dihantar'          => $tarikh($p['Hantar'], true),
];
?>
<div class="dash-masuk flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-900">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Kembali ke senarai
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight break-words text-slate-900 uppercase sm:text-3xl"><?= esc((string) $p['NamaSyarikat']) ?></h1>
        <p class="mt-1 text-sm text-slate-500">Senarai semak kaunter: sahkan penerimaan dokumen sokongan fizikal yang dihantar oleh pemohon.</p>
    </div>
    <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold <?= $diterima ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' ?>">
        <span class="size-1.5 rounded-full <?= $diterima ? 'bg-emerald-500' : 'bg-amber-500' ?>" aria-hidden="true"></span>
        <?= $diterima ? 'Telah Diterima' : 'Menunggu Penerimaan' ?>
    </span>
</div>

<!-- ============ Maklumat permohonan ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 p-5 sm:p-6" style="--d:60ms" aria-labelledby="tajuk-maklumat">
    <h2 id="tajuk-maklumat" class="text-sm font-semibold text-slate-900">Maklumat Permohonan</h2>
    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($info as $label => $nilai): ?>
            <div class="min-w-0">
                <dt class="text-[11px] font-medium text-slate-500"><?= esc($label) ?></dt>
                <dd class="mt-0.5 truncate text-sm font-medium text-slate-900" title="<?= esc($nilai, 'attr') ?>"><?= esc($nilai) ?></dd>
            </div>
        <?php endforeach ?>
        <div class="min-w-0 sm:col-span-2 lg:col-span-3">
            <dt class="text-[11px] font-medium text-slate-500">Pegawai Untuk Dihubungi</dt>
            <dd class="mt-0.5 text-sm text-slate-900">
                <span class="font-medium"><?= esc((string) $p['NamaPegawai'] ?: '—') ?></span><?php if (trim((string) $p['Jawatan']) !== ''): ?><span class="text-slate-500">, <?= esc((string) $p['Jawatan']) ?></span><?php endif ?>
                <span class="block text-xs text-slate-500 sm:inline sm:before:content-['_·_']">
                    <?php if (trim((string) $p['NoTelBimbit']) !== ''): ?><a href="tel:<?= esc(preg_replace('/[^\d+]/', '', (string) $p['NoTelBimbit']), 'attr') ?>" class="hover:text-sky-700"><?= esc((string) $p['NoTelBimbit']) ?></a><?php endif ?>
                    <?php if (trim((string) $p['Email']) !== ''): ?> · <a href="mailto:<?= esc((string) $p['Email'], 'attr') ?>" class="hover:text-sky-700"><?= esc((string) $p['Email']) ?></a><?php endif ?>
                </span>
            </dd>
        </div>
    </dl>
</section>

<form method="post" action="<?= url_to('manager.kaunter.terima', (int) $p['vid']) ?>" id="borang-terima"
      data-sahkan="Sah terima dokumen permohonan ini?" data-sahkan-teks="Permohonan akan diserahkan kepada penyemak. Tindakan ini tidak boleh dibatalkan." data-sahkan-butang="Ya, sah terima">
    <?= csrf_field() ?>

    <!-- ============ Senarai semak ============ -->
    <?php $n = 0; foreach (PermohonanModel::SEMAK as $kod => [$tajukBhg, $ketBhg, $medan]): ?>
        <section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:<?= 90 + $n * 10 ?>ms" aria-labelledby="tajuk-semak-<?= $kod ?>">
            <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 id="tajuk-semak-<?= $kod ?>" class="text-sm font-semibold text-slate-900"><?= esc($tajukBhg) ?></h2>
                    <p class="text-xs text-slate-500"><?= esc($ketBhg) ?></p>
                </div>
                <?php if (! $diterima && $kod === 'a'): ?>
                    <button type="button" data-tanda-semua="1" class="btn-lembut w-fit px-3! py-1.5! text-xs!">Tandakan semua Ya</button>
                <?php endif ?>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-12 py-3 pr-2 pl-5 text-right sm:pl-6">#</th>
                            <th scope="col" class="px-4 py-3">Dokumen Sokongan</th>
                            <th scope="col" class="w-24 px-4 py-3 text-center">Pemohon</th>
                            <th scope="col" class="w-44 py-3 pr-5 pl-4 text-center sm:pr-6">Kaunter</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($medan as $m => $label): $n++;
                            $nilai  = $diterima ? (string) ($semak[$m . '_Kaunter'] ?? '') : (string) ($lama[$m] ?? '');
                            $ralat  = in_array($m, $kosong, true);
                        ?>
                            <tr class="<?= $ralat ? 'bg-rose-50/60' : '' ?>" <?= $ralat ? 'data-ralat-semak' : '' ?>>
                                <td class="py-3 pr-2 pl-5 text-right align-top text-xs font-medium text-slate-400 tabular-nums sm:pl-6"><?= $n ?></td>
                                <td class="px-4 py-3 text-slate-700" id="dok-<?= esc($m, 'attr') ?>">
                                    <?= esc($label) ?>
                                    <?php if ($ralat): ?><span class="mt-0.5 block text-xs font-medium text-rose-600">Sila tandakan Ya atau Tidak.</span><?php endif ?>
                                </td>
                                <td class="px-4 py-3 text-center"><?= $tanda($semak[$m] ?? null) ?></td>
                                <td class="py-3 pr-5 pl-4 text-center sm:pr-6">
                                    <?php if ($diterima): ?>
                                        <?= $tanda($nilai) ?>
                                    <?php else: ?>
                                        <div class="inline-flex rounded-xl bg-slate-100 p-1" role="radiogroup" aria-labelledby="dok-<?= esc($m, 'attr') ?>">
                                            <?php foreach (['1' => ['Ya', 'peer-checked:bg-emerald-600'], '0' => ['Tidak', 'peer-checked:bg-rose-600']] as $v => [$teks, $warna]): ?>
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="semakan[<?= esc($m, 'attr') ?>]" value="<?= $v ?>" class="peer sr-only" <?= $nilai === (string) $v ? 'checked' : '' ?>>
                                                    <span class="block rounded-lg px-3 py-1 text-xs font-semibold text-slate-600 transition peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500 <?= $warna ?>"><?= $teks ?></span>
                                                </label>
                                            <?php endforeach ?>
                                        </div>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach ?>

    <!-- ============ Penerimaan ============ -->
    <section class="dash-masuk <?= $kad ?> mt-6 p-5 sm:p-6" style="--d:140ms" aria-labelledby="tajuk-terima">
        <h2 id="tajuk-terima" class="text-sm font-semibold text-slate-900">Penerimaan Dokumen</h2>
        <?php if ($diterima): ?>
            <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div><dt class="text-[11px] font-medium text-slate-500">Diterima Oleh</dt><dd class="mt-0.5 text-sm font-medium text-slate-900 uppercase"><?= esc((string) ($penerimaan['nama_penuh'] ?? '') ?: '—') ?></dd></div>
                <div><dt class="text-[11px] font-medium text-slate-500">Jawatan</dt><dd class="mt-0.5 text-sm text-slate-900"><?= esc((string) ($penerimaan['jawatan'] ?? '') ?: '—') ?></dd></div>
                <div><dt class="text-[11px] font-medium text-slate-500">Tarikh Diterima</dt><dd class="mt-0.5 text-sm text-slate-900"><?= esc($tarikh($penerimaan['tarikhmasa'] ?? null, true)) ?></dd></div>
            </dl>
            <p class="mt-4 rounded-2xl bg-emerald-50 px-4 py-3 text-xs text-emerald-800">Dokumen permohonan ini telah diterima dan disemak oleh pihak kaunter.</p>
        <?php else: ?>
            <p class="mt-1 text-xs text-slate-500">Dokumen akan direkodkan sebagai diterima oleh:</p>
            <p class="mt-3 text-sm font-semibold text-slate-900 uppercase"><?= esc((string) $pegawai['nama']) ?></p>
            <p class="text-xs text-slate-500"><?= esc((string) ($pegawai['peranan'] ?? '')) ?></p>
            <p class="mt-4 rounded-2xl bg-sky-50 px-4 py-3 text-xs leading-relaxed text-sky-900">Dengan menekan butang <strong>Sah Terima</strong>, saya mengesahkan bahawa semua dokumen permohonan yang dikemukakan telah diterima dan disemak mengikut senarai di atas.</p>
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="<?= esc($kembali, 'attr') ?>" class="btn-lembut justify-center">Batal</a>
                <button type="submit" class="btn-gelap justify-center">Sah Terima (<?= $jumlahMedan ?> dokumen)</button>
            </div>
        <?php endif ?>
    </section>
</form>
<?= $this->endSection() ?>
