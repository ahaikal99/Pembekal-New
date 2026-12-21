<?php
/**
 * Bahagian 6: Akuan & hantar permohonan.
 *
 * @var int          $vid
 * @var array        $lb
 * @var array        $bahagian
 * @var bool         $bolehUbah
 * @var array|null   $akuan         rekod hantar_permohonan (jika telah dihantar)
 * @var list<string> $belumLengkap  slug bahagian yang belum lengkap
 */
$bulan  = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$masa   = static fn (?string $t): string => ($t && ! str_starts_with($t, '0000') && $ts = strtotime($t)) ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ', ' . date('g:i a', $ts) : '';
$perluBaharui ??= false;
$dihantar = ! $bolehUbah && ! $perluBaharui;
// Pembaharuan: bayar dahulu; penghantaran (7 -> 8) belum dibina
$notisBaharui = match (true) {
    $perluBaharui => ['Bayaran pembaharuan diperlukan', 'Buat bayaran pembaharuan dahulu. Selepas itu, maklumat syarikat boleh dikemas kini.'],
    ! $dihantar && $belumLengkap === [] && (int) ($lb['status'] ?? 0) === \App\Libraries\StatusPermohonan::BAHARU_KEMASKINI
                  => ['Maklumat telah lengkap', 'Penghantaran permohonan pembaharuan belum dibuka. Maklumat anda telah disimpan.'],
    default       => null,
};
$perluKaunter = (int) ($lb['status'] ?? 0) <= 1; // dihantar semula selepas dipulangkan: terus kepada Penyemak
?>
<?php if ($dihantar): ?>
    <!-- ============ Telah dihantar ============ -->
    <section class="kad overflow-hidden">
        <div class="flex flex-col items-center px-6 pt-10 pb-8 text-center sm:px-10">
            <span class="grid size-16 place-items-center rounded-full bg-emerald-500 text-white shadow-lg shadow-emerald-500/30">
                <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
            </span>
            <h3 class="mt-5 text-xl font-bold text-slate-900">Permohonan telah dihantar</h3>
            <?php if (($t = $masa($akuan['tarikhmasa'] ?? $lb['Hantar'] ?? null)) !== ''): ?>
                <p class="mt-1 text-sm text-slate-500">Dihantar pada <span class="font-semibold text-slate-700"><?= esc($t) ?></span></p>
            <?php endif ?>
            <?php if ($akuan): ?>
                <p class="mt-1 text-sm text-slate-500">Disahkan oleh <span class="font-semibold text-slate-700"><?= esc($akuan['nama_penuh']) ?></span> (<?= esc($akuan['jawatan']) ?>)</p>
            <?php endif ?>
        </div>

        <div class="border-t border-slate-100 bg-slate-50/70 px-6 py-6 sm:px-10">
            <p class="text-sm font-semibold text-slate-900">Langkah seterusnya</p>
            <ol class="mt-3 space-y-3 text-sm text-slate-600">
                <?php foreach ([
                    ...($perluKaunter ? [
                        'Serahkan dokumen fizikal yang ditandakan <strong>Ya</strong> dalam Senarai Semak ke kaunter PAIP.',
                        'Pegawai kaunter akan mengesahkan penerimaan dokumen, diikuti semakan dan kelulusan.',
                    ] : ['Permohonan anda akan disemak oleh Penyemak, diikuti kelulusan.']),
                    'Pantau status permohonan anda di Dashboard. Anda akan dimaklumkan jika terdapat maklumat yang perlu dikemas kini.',
                ] as $i => $langkah): ?>
                    <li class="flex gap-3">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-sky-100 text-xs font-bold text-sky-700"><?= $i + 1 ?></span>
                        <span class="pt-0.5"><?= $langkah ?></span>
                    </li>
                <?php endforeach ?>
            </ol>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="<?= url_to('pemohon.permohonan.cetak', $vid) ?>" target="_blank" rel="noopener" class="btn-lembut"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>Cetak Permohonan<span class="sr-only"> (tab baharu)</span></a>
                <a href="<?= url_to('pemohon.permohonan.bahagian', $vid, 'senarai-semak') ?>" class="btn-lembut">Lihat Senarai Semak</a>
                <a href="<?= url_to('pemohon.dashboard') ?>" class="btn-gelap">Kembali ke Dashboard</a>
            </div>
        </div>
    </section>

<?php elseif ($notisBaharui !== null): ?>
    <!-- ============ Pembaharuan ============ -->
    <section class="kad px-6 py-8 text-center sm:px-10">
        <h3 class="text-lg font-bold text-slate-900"><?= esc($notisBaharui[0]) ?></h3>
        <p class="mt-1 text-sm text-slate-500"><?= esc($notisBaharui[1]) ?></p>
    </section>

<?php elseif ($belumLengkap !== []): ?>
    <!-- ============ Belum boleh dihantar ============ -->
    <section class="kad overflow-hidden">
        <header class="flex items-start gap-3 border-b border-slate-100 px-6 py-5 sm:px-8">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
            </span>
            <div>
                <h3 class="text-base font-semibold text-slate-900">Permohonan belum lengkap</h3>
                <p class="text-sm text-slate-500">Lengkapkan bahagian berikut sebelum permohonan boleh dihantar.</p>
            </div>
        </header>
        <ul class="divide-y divide-slate-100" role="list">
            <?php foreach (array_diff_key($bahagian, ['pembaharuan' => 0, 'akuan' => 0]) as $s => [$tajuk]): ?>
                <?php $siap = ! in_array($s, $belumLengkap, true); ?>
                <li>
                    <a href="<?= url_to('pemohon.permohonan.bahagian', $vid, $s) ?>" class="group flex items-center gap-4 px-6 py-3.5 transition hover:bg-slate-50 sm:px-8">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full <?= $siap ? 'bg-emerald-500 text-white' : 'bg-white text-amber-600 ring-2 ring-amber-400' ?>">
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $siap ? 'm5 12 5 5L20 7' : 'M12 8v4M12 16h.01' ?>"/></svg>
                        </span>
                        <span class="flex-1 text-sm font-medium text-slate-800"><?= esc($tajuk) ?></span>
                        <span class="text-xs font-semibold <?= $siap ? 'text-emerald-600' : 'text-amber-700' ?>"><?= $siap ? 'Lengkap' : 'Belum lengkap' ?></span>
                        <svg class="size-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-sky-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    </section>

<?php else: ?>
    <!-- ============ Akuan & hantar ============ -->
    <form id="borang-bahagian" method="post" action="<?= url_to('pemohon.permohonan.hantar', $vid) ?>" novalidate data-pantau-ubah
          data-simpan="Hantar permohonan ini?" data-sahkan-teks="Selepas dihantar, maklumat permohonan tidak boleh diubah lagi."
          data-sahkan-butang="Ya, hantar" data-memuat="Sedang menghantar permohonan…" data-tajuk-berjaya="Permohonan dihantar" data-tajuk-gagal="Gagal dihantar"
          class="space-y-6">
        <?= csrf_field() ?>

        <!-- Ringkasan -->
        <section class="kad">
            <div class="flex flex-wrap items-center gap-4 px-6 py-5 sm:px-8">
                <span class="grid size-11 place-items-center rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-slate-900">Semua bahagian telah lengkap</p>
                    <p class="text-sm text-slate-500"><?= esc($lb['NamaSyarikat']) ?> · No. rujukan <?= esc($lb['NoRujukan']) ?></p>
                </div>
                <a href="<?= url_to('pemohon.permohonan.cetak', $vid) ?>" target="_blank" rel="noopener" title="Cetak dan semak semula maklumat sebelum menghantar" class="btn-lembut"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>Cetak Permohonan<span class="sr-only"> (tab baharu)</span></a>
            </div>
        </section>

        <!-- Surat perakuan -->
        <section class="kad">
            <header class="flex items-center gap-3 border-b border-slate-100 px-6 py-4 sm:px-8">
                <span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h4"/></svg></span>
                <div><h3 class="text-base font-semibold text-slate-900">Surat Perakuan dan Akuan Pembekal</h3><p class="text-xs text-slate-500">Pengurusan Air Pahang Berhad (PAIP)</p></div>
            </header>
            <div class="space-y-5 p-6 sm:px-8">
                <div class="max-h-80 space-y-3 overflow-y-auto rounded-2xl bg-slate-50 p-5 text-sm leading-relaxed text-slate-700 ring-1 ring-slate-100">
                    <p class="font-semibold text-slate-900">Kepada pihak Pengurusan Air Pahang Berhad (PAIP),</p>
                    <ol class="list-decimal space-y-3 pl-5">
                        <li>Kami memperakui bahawa segala maklumat, dokumen sokongan, sijil-sijil pendaftaran perniagaan dan kenyataan yang diberikan di dalam Portal Pembekal PAIP ini adalah <strong>benar, sah dan terkini</strong>.</li>
                        <li>Kami sedia maklum bahawa pihak Pengurusan Air Pahang Berhad berhak melakukan semakan, pengesahan silang atau rujukan terus dengan agensi pengeluar sijil (seperti SSM, KKM, CIDB, SPAN, ST) pada bila-bila masa bagi mengesahkan dokumen sokongan kami.</li>
                        <li>Sekiranya didapati mana-mana maklumat atau dokumen yang dikemukakan adalah palsu, tidak benar atau sengaja disembunyikan, pihak PAIP mempunyai hak mutlak untuk <strong>menolak permohonan pendaftaran ini serta-merta</strong>, atau membatalkan kelayakan pendaftaran sedia ada.</li>
                        <li>Kami juga berikrar akan sentiasa mematuhi Kod Etika Pembekal PAIP dan dasar anti-rasuah, serta menjaga integriti sepanjang tempoh pendaftaran dan dalam mana-mana urusan perolehan atau sebut harga pada masa hadapan.</li>
                    </ol>
                </div>

                <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4 transition has-[:checked]:border-emerald-300 has-[:checked]:bg-emerald-50/70">
                    <input type="checkbox" id="f-setuju_akuan" name="setuju_akuan" value="1" required class="mt-0.5 size-5 shrink-0 accent-emerald-600" <?= old('setuju_akuan') === '1' ? 'checked' : '' ?>
                           <?= borang_ralat('setuju_akuan') ? 'aria-invalid="true"' : '' ?>>
                    <span class="text-sm font-medium leading-relaxed text-slate-800">Saya telah membaca, memahami dan bersetuju dengan segala terma serta syarat dalam Surat Perakuan dan Akuan Pembekal di atas. <span class="text-rose-500" aria-hidden="true">*</span></span>
                </label>

                <div class="grid gap-5 sm:grid-cols-2">
                    <?= medan('text', 'nama_penuh', 'Nama penuh pengesah (seperti dalam MyKad)', $lb['NamaPegawai'] ?? '', ['wajib' => true, 'attrs' => ['maxlength' => 255, 'autocomplete' => 'name']]) ?>
                    <?= medan('text', 'jawatan', 'Jawatan dalam syarikat', $lb['Jawatan'] ?? '', ['wajib' => true, 'pemegang' => 'Contoh: Pengarah Urusan / Pemilik', 'attrs' => ['maxlength' => 225]]) ?>
                </div>
            </div>
        </section>

        <div class="flex items-start gap-3 rounded-2xl border border-sky-100 bg-sky-50/70 px-5 py-4 text-sm text-sky-900">
            <svg class="mt-0.5 size-4 shrink-0 text-sky-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></svg>
            <p>Selepas dihantar, maklumat permohonan <strong>tidak boleh diubah</strong>. <?= $perluKaunter ? 'Sila serahkan dokumen fizikal ke kaunter PAIP untuk semakan.' : 'Permohonan akan dihantar semula terus kepada Penyemak.' ?></p>
        </div>
    </form>
<?php endif ?>

<?= view('pemohon/permohonan/_tindakan', [
    'vid' => $vid, 'slug' => $slug, 'bahagian' => $bahagian, 'bolehUbah' => $bolehUbah,
    'borang' => (! $dihantar && $notisBaharui === null && $belumLengkap === []) ? 'borang-bahagian' : null,
    'labelSimpan' => 'Hantar Permohonan',
], ['saveData' => false]) ?>
