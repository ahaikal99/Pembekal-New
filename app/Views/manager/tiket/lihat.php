<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\TiketModel;

/**
 * Paparan & balasan Tiket Bantuan (menu 19).
 *
 * @var array                 $tiket
 * @var string                $isi       mesej asal (tanpa maklumat tambahan)
 * @var array<string,string>  $maklumat  maklumat tambahan daripada borang aduan pemohon
 * @var list<array>           $lampiran
 * @var list<array>           $balasan
 * @var array<int,array>      $pengguna  id => [first_name, role]
 * @var list<array>           $nota
 * @var array<int,string>     $jabatan
 * @var bool                  $bolehEmel
 * @var string                $kembali
 */
$kad     = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$errors  = session('errors') ?? [];
$id      = (int) $tiket['id'];
$terbuka = (int) $tiket['status'] === TiketModel::STATUS_TERBUKA;
$pemilik = (int) $tiket['user_id'];
$bulan   = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$masa    = static fn (int $ts): string => $ts > 0 ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, g:i a', $ts) : '—';
$namaPemohon = trim((string) ($tiket['nama_pemohon'] ?? '')) ?: 'Pemohon';
$emel    = trim((string) ($tiket['emel_pemohon'] ?: $tiket['email_address']));
$gaya    = [
    'menunggu_pegawai' => 'bg-amber-50 text-amber-800 ring-amber-200',
    'menunggu_pemohon' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'ditutup'          => 'bg-slate-100 text-slate-600 ring-slate-200',
][$tiket['keadaan']] ?? 'bg-slate-100 text-slate-600 ring-slate-200';

$galeri = static function (array $senarai, callable $url): string {
    if ($senarai === []) {
        return '';
    }
    $html = '<ul class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-3" role="list">';
    foreach ($senarai as $l) {
        $nama = esc($l['attachment_name']);
        if (empty($l['tersedia'])) {
            $html .= '<li class="flex items-center gap-2 rounded-xl bg-white/70 px-3 py-2.5 text-xs text-slate-400 ring-1 ring-slate-200" title="Fail disimpan dalam sistem helpdesk lama">'
                . '<span class="truncate">' . $nama . '</span></li>';
            continue;
        }
        $u    = esc($url($l), 'attr');
        $imej = preg_match('/\.(png|jpe?g)$/i', (string) $l['attachment']) === 1;
        $html .= '<li><a href="' . $u . '" target="_blank" rel="noopener" class="group block overflow-hidden rounded-xl bg-white ring-1 ring-slate-200 transition hover:shadow-md hover:ring-sky-300">'
            . ($imej
                ? '<img src="' . $u . '" alt="' . esc($l['attachment_name'], 'attr') . '" loading="lazy" class="aspect-[4/3] w-full bg-slate-50 object-cover">'
                : '<span class="grid aspect-[4/3] w-full place-items-center bg-red-50 text-sm font-bold text-red-500">PDF</span>')
            . '<span class="block truncate border-t border-slate-100 px-2.5 py-1.5 text-[11px] font-medium text-slate-600">' . $nama . '</span></a></li>';
    }

    return $html . '</ul>';
};

$mesejSemua = array_merge(
    [['id' => 0, 'user_id' => $pemilik, 'message' => $isi, 'replied_at' => $tiket['created_at'], 'lampiran' => $lampiran]],
    $balasan,
);
$maklumat += array_filter(['Jabatan' => (string) ($tiket['jabatan'] ?? '')]);
?>
<div class="dash-masuk">
    <a href="<?= esc($kembali, 'attr') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-900">
        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 5.2a.75.75 0 0 1 0 1.06L9.06 10l3.74 3.74a.75.75 0 1 1-1.06 1.06l-4.27-4.27a.75.75 0 0 1 0-1.06l4.27-4.27a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
        Senarai tiket
    </a>
    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Tiket #<?= $id ?></p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight break-words text-slate-900 sm:text-3xl"><?= esc((string) $tiket['subject']) ?></h1>
            <p class="mt-1 text-sm text-slate-500">Dihantar <?= esc($masa((int) $tiket['created_at'])) ?></p>
        </div>
        <span class="inline-flex shrink-0 items-center self-start rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset <?= $gaya ?>"><?= esc(TiketModel::KEADAAN[$tiket['keadaan']] ?? '—') ?></span>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
    <div class="space-y-6 lg:col-span-2">
        <!-- Perbualan -->
        <section class="dash-masuk <?= $kad ?>" style="--d:60ms" aria-labelledby="tajuk-perbualan">
            <h2 id="tajuk-perbualan" class="border-b border-slate-100 px-6 py-4 text-sm font-semibold text-slate-900">Perbualan</h2>
            <ol class="space-y-6 p-6">
                <?php foreach ($mesejSemua as $m):
                    $dariPemohon = (int) $m['user_id'] === $pemilik;
                    $nama = $dariPemohon ? $namaPemohon : (trim((string) ($pengguna[(int) $m['user_id']]['first_name'] ?? '')) ?: 'Pegawai PAIP');
                    $url  = (int) $m['id'] === 0
                        ? static fn (array $l): string => url_to('manager.tiket.lampiran', $id, $l['id'])
                        : static fn (array $l): string => url_to('manager.tiket.lampiran.balasan', $id, $m['id'], $l['id']);
                ?>
                    <li class="flex gap-3 <?= $dariPemohon ? '' : 'flex-row-reverse' ?>">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-bold <?= $dariPemohon ? 'bg-slate-100 text-slate-600 ring-1 ring-slate-200' : 'bg-sky-600 text-white' ?>" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr($nama, 0, 1))) ?></span>
                        <div class="max-w-[85%] min-w-0">
                            <p class="mb-1.5 flex flex-wrap items-center gap-x-2 text-xs <?= $dariPemohon ? '' : 'justify-end' ?>">
                                <span class="font-semibold <?= $dariPemohon ? 'text-slate-700' : 'text-sky-700' ?>"><?= esc($nama) ?></span>
                                <span class="text-slate-400"><?= $dariPemohon ? 'Pemohon' : 'Pegawai' ?> · <?= esc($masa((int) $m['replied_at'])) ?></span>
                            </p>
                            <div class="rounded-2xl px-4 py-3 text-sm leading-relaxed <?= $dariPemohon ? 'rounded-tl-md bg-white text-slate-900 ring-1 ring-slate-200' : 'rounded-tr-md bg-sky-50 text-slate-900 ring-1 ring-sky-100' ?>">
                                <p class="break-words whitespace-pre-line"><?= esc(trim(html_entity_decode(strip_tags((string) $m['message']), ENT_QUOTES | ENT_HTML5))) ?></p>
                                <?= $galeri($m['lampiran'] ?? [], $url) ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach ?>
                <li id="akhir" class="scroll-mt-24" aria-hidden="true"></li>
            </ol>
        </section>

        <!-- Balas -->
        <section id="balas" class="dash-masuk scroll-mt-24 <?= $kad ?>" style="--d:120ms" aria-labelledby="tajuk-balas">
            <?php if (! $terbuka): ?>
                <p class="rounded-t-3xl border-b border-slate-100 bg-slate-50 px-6 py-3 text-sm text-slate-600">Tiket ini telah ditutup. Balasan anda tidak membukanya semula; guna <em>Buka semula tiket</em> jika tindakan lanjut diperlukan.</p>
            <?php endif ?>
            <form action="<?= url_to('manager.tiket.balas', $id) ?>" method="post" enctype="multipart/form-data" novalidate class="p-6"
                  data-simpan="Hantar balasan kepada pemohon?" data-sahkan-butang="Ya, hantar" data-memuat="Sedang menghantar…" data-pantau-ubah>
                <?= csrf_field() ?>
                <div class="mb-2 flex items-end justify-between">
                    <h2 id="tajuk-balas" class="text-sm font-semibold text-slate-900"><label for="mesej">Balasan kepada pemohon</label></h2>
                    <span class="text-xs text-slate-400" data-kiraan-untuk="mesej"></span>
                </div>
                <textarea id="mesej" name="mesej" rows="5" maxlength="5000" required data-tanpa-huruf-besar placeholder="Tulis jawapan atau maklumat tindakan…"
                          <?= isset($errors['mesej']) ? 'aria-invalid="true" aria-describedby="ralat-mesej"' : '' ?>
                          class="medan resize-y leading-relaxed <?= isset($errors['mesej']) ? 'ring-red-300' : 'ring-slate-200' ?>"><?= esc(old('mesej')) ?></textarea>
                <?php if (isset($errors['mesej'])): ?><p id="ralat-mesej" class="mt-1.5 text-xs font-medium text-red-600"><?= esc($errors['mesej']) ?></p><?php endif ?>

                <div class="mt-4" data-zon-lampiran data-maks-fail="3" data-maks-saiz="5242880">
                    <label for="lampiran" data-zon-lepas class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed px-4 py-3 text-sm transition hover:border-sky-400 hover:bg-sky-50/50 data-[seret]:border-sky-500 data-[seret]:bg-sky-50 <?= isset($errors['lampiran']) ? 'border-red-300 bg-red-50/30' : 'border-slate-200 bg-slate-50/50' ?>">
                        <svg class="size-5 shrink-0 text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 12-8.5 8.5a5 5 0 0 1-7-7L14 5a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.3-2.3L16 8"/></svg>
                        <span class="text-slate-600"><span class="font-semibold text-sky-600">Lampirkan fail</span>, seret ke sini, atau tampal screenshot</span>
                        <span class="ml-auto hidden text-[11px] text-slate-400 sm:inline">PNG, JPG, PDF · 5MB · maks 3</span>
                    </label>
                    <input id="lampiran" name="lampiran[]" type="file" multiple accept="image/png,image/jpeg,application/pdf" class="sr-only">
                    <ul data-senarai-lampiran class="mt-3 grid grid-cols-2 gap-3 empty:hidden sm:grid-cols-4" aria-live="polite"></ul>
                    <?php if (isset($errors['lampiran'])): ?><p class="mt-1.5 text-xs font-medium text-red-600"><?= esc($errors['lampiran']) ?></p><?php endif ?>
                </div>

                <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-2 text-sm text-slate-700">
                        <?php if ($terbuka): ?>
                            <label class="flex items-center gap-2"><input type="checkbox" name="tutup" value="1" <?= old('tutup') === '1' ? 'checked' : '' ?> class="size-4 rounded border-slate-300 text-sky-600"> Tutup tiket selepas membalas</label>
                        <?php endif ?>
                        <?php if ($bolehEmel): ?>
                            <label class="flex items-center gap-2"><input type="checkbox" name="emel" value="1" <?= old('mesej') === null || old('emel') === '1' ? 'checked' : '' ?> class="size-4 rounded border-slate-300 text-sky-600"> Maklumkan pemohon melalui e-mel <span class="text-xs text-slate-400">(<?= esc($emel) ?>)</span></label>
                        <?php else: ?>
                            <p class="text-xs text-slate-400">E-mel makluman tidak tersedia (<?= $emel === '' ? 'tiada e-mel pemohon' : 'tetapan SMTP belum lengkap' ?>).</p>
                        <?php endif ?>
                    </div>
                    <button type="submit" class="btn-gelap self-end">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"/></svg>
                        Hantar Balasan
                    </button>
                </div>
            </form>
        </section>
    </div>

    <aside class="space-y-6">
        <!-- Pemohon & maklumat -->
        <section class="dash-masuk <?= $kad ?> p-6" style="--d:60ms" aria-labelledby="tajuk-pemohon">
            <h2 id="tajuk-pemohon" class="text-sm font-semibold text-slate-900">Pemohon</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-xs font-medium text-slate-500">Nama</dt><dd class="mt-0.5 break-words text-slate-900"><?= esc($namaPemohon) ?></dd></div>
                <div><dt class="text-xs font-medium text-slate-500">E-mel</dt><dd class="mt-0.5 break-all text-slate-900"><?= $emel !== '' ? '<a class="text-sky-700 hover:underline" href="mailto:' . esc($emel, 'attr') . '">' . esc($emel) . '</a>' : '—' ?></dd></div>
                <?php if (trim((string) ($tiket['telefon_pemohon'] ?? '')) !== ''): ?>
                    <div><dt class="text-xs font-medium text-slate-500">Telefon</dt><dd class="mt-0.5 text-slate-900"><?= esc((string) $tiket['telefon_pemohon']) ?></dd></div>
                <?php endif ?>
                <?php foreach ($maklumat as $label => $nilai): ?>
                    <div><dt class="text-xs font-medium text-slate-500"><?= esc($label) ?></dt><dd class="mt-0.5 break-words text-slate-900"><?= esc($nilai) ?></dd></div>
                <?php endforeach ?>
                <?php if (! $terbuka && trim((string) ($tiket['nama_penutup'] ?? '')) !== ''): ?>
                    <div><dt class="text-xs font-medium text-slate-500">Ditutup oleh</dt><dd class="mt-0.5 text-slate-900"><?= esc((string) $tiket['nama_penutup']) ?><?= (int) $tiket['closed_by'] === $pemilik ? ' (pemohon)' : '' ?></dd></div>
                <?php endif ?>
            </dl>
        </section>

        <!-- Tindakan -->
        <section class="dash-masuk <?= $kad ?> p-6" style="--d:120ms" aria-labelledby="tajuk-tindakan">
            <h2 id="tajuk-tindakan" class="text-sm font-semibold text-slate-900">Tindakan</h2>
            <form action="<?= url_to('manager.tiket.jabatan', $id) ?>" method="post" class="mt-4" data-sahkan="Pindahkan tiket ke jabatan dipilih?" data-sahkan-butang="Ya, pindahkan">
                <?= csrf_field() ?>
                <label for="jabatan" class="text-xs font-medium text-slate-500">Jabatan</label>
                <div class="mt-1 flex gap-2">
                    <select id="jabatan" name="jabatan" class="medan min-w-0 flex-1 ring-slate-200">
                        <?php foreach ($jabatan as $k => $label): ?><option value="<?= (int) $k ?>" <?= (int) $tiket['department_id'] === (int) $k ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
                    </select>
                    <button type="submit" class="btn-lembut">Pindah</button>
                </div>
            </form>
            <form action="<?= url_to('manager.tiket.status', $id) ?>" method="post" class="mt-4"
                  data-sahkan="<?= $terbuka ? 'Tutup tiket ini tanpa membalas?' : 'Buka semula tiket ini?' ?>" data-sahkan-butang="<?= $terbuka ? 'Ya, tutup' : 'Ya, buka semula' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="tindakan" value="<?= $terbuka ? 'tutup' : 'buka' ?>">
                <button type="submit" class="btn-lembut w-full justify-center"><?= $terbuka ? 'Tutup tiket' : 'Buka semula tiket' ?></button>
            </form>
        </section>

        <!-- Nota dalaman -->
        <section id="nota" class="dash-masuk scroll-mt-24 <?= $kad ?> p-6" style="--d:180ms" aria-labelledby="tajuk-nota">
            <h2 id="tajuk-nota" class="text-sm font-semibold text-slate-900">Nota dalaman</h2>
            <p class="mt-1 text-xs text-slate-500">Hanya dilihat oleh pegawai, tidak dipaparkan kepada pemohon.</p>
            <form action="<?= url_to('manager.tiket.nota', $id) ?>" method="post" class="mt-3" novalidate>
                <?= csrf_field() ?>
                <label for="medan-nota" class="sr-only">Nota dalaman</label>
                <textarea id="medan-nota" name="nota" rows="3" maxlength="500" data-tanpa-huruf-besar placeholder="Cth. telah dirujuk kepada Bahagian Kewangan" class="medan resize-y ring-slate-200"><?= esc(old('nota')) ?></textarea>
                <div class="mt-2 flex items-center justify-between">
                    <span class="text-xs text-slate-400" data-kiraan-untuk="medan-nota"></span>
                    <button type="submit" class="btn-lembut">Simpan nota</button>
                </div>
            </form>
            <?php if ($nota !== []): ?>
                <ul class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                    <?php foreach ($nota as $n): ?>
                        <li class="rounded-xl bg-amber-50/60 px-3 py-2.5 text-sm ring-1 ring-amber-100">
                            <p class="break-words whitespace-pre-line text-slate-800"><?= esc((string) $n['note']) ?></p>
                            <p class="mt-1 text-[11px] text-slate-500"><?= esc((string) ($n['nama_pegawai'] ?: 'Pegawai')) ?> · <?= esc($masa((int) $n['created_at'])) ?></p>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    </aside>
</div>

<?= $this->endSection() ?>
