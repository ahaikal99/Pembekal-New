<?php
/**
 * Bahagian 1: Maklumat latar belakang.
 *
 * @var int   $vid
 * @var array $lb
 * @var array $jenisDaftar  id => [nama, kod, ...]
 * @var array $kategori     id => nama
 * @var array $organisasi   id => nama
 * @var array $negeri       kod => nama
 * @var list<array> $bandar [id, nama, negeri]
 */
$tarikh = static fn ($t): string => ($t && $t !== '0000-00-00') ? substr((string) $t, 0, 10) : '';
$isBaru = ((string) $lb['isNoROCBaru'] === '1' || trim((string) $lb['NoROCBaru']) !== '') ? '1' : '0';

$pilihBandar = [];
foreach ($bandar as $b) {
    $pilihBandar[$b['id']] = ['label' => $b['nama'], 'attrs' => ['data-induk' => $b['negeri']]];
}

$kepala = static fn (string $tajuk, string $ket, string $ikon): string => '<header class="flex items-center gap-3 border-b border-slate-100 px-6 py-4 sm:px-8">'
    . '<span class="ikon-lembut size-9"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $ikon . '"/></svg></span>'
    . '<div><h3 class="text-base font-semibold text-slate-900">' . esc($tajuk) . '</h3><p class="text-xs text-slate-500">' . esc($ket) . '</p></div></header>';
?>
<form id="borang-bahagian" method="post" action="<?= url_to('pemohon.permohonan.latar', $vid) ?>" novalidate data-pantau-ubah data-simpan="Simpan maklumat latar belakang?" class="space-y-6">
    <?= csrf_field() ?>

    <!-- Pendaftaran syarikat -->
    <section class="kad">
        <?= $kepala('Pendaftaran syarikat', 'Butiran seperti dalam sijil pendaftaran', 'M3 5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5Zm4 4h6M7 13h10M7 17h4') ?>
        <div class="grid gap-5 p-6 sm:grid-cols-2 sm:px-8">
            <?= medan('pilih', 'JenisNoPendaftaran', 'Jenis no. pendaftaran', $lb['JenisNoPendaftaran'], ['wajib' => true, 'pilihan' => array_map(static fn (array $j): string => $j['nama'], $jenisDaftar)]) ?>

            <div>
                <span class="mb-1.5 block text-sm font-medium text-slate-700">No. syarikat</span>
                <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm font-semibold tracking-wide text-slate-700 ring-1 ring-slate-200 ring-inset">
                    <?= esc(trim((string) $lb['NoROC'])) ?>
                    <svg class="size-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                </div>
                <p class="mt-1.5 text-xs text-slate-500">Telah disemak semasa pendaftaran dan tidak boleh diubah.</p>
            </div>

            <?= medan_radio('isNoROCBaru', 'Mempunyai no. daftar baru? (ROC / SSM / SKM)', ['1' => 'Ya', '0' => 'Tidak'], $isBaru, ['wajib' => true]) ?>
            <?= medan('text', 'NoROCBaru', 'No. daftar baru', $lb['NoROCBaru'], [
                'wajib' => true, 'pemegang' => 'Contoh: 202301045678', 'petunjuk' => 'SSM format baru: 12 digit.',
                'attrs' => ['maxlength' => 30, 'autocomplete' => 'off'], 'bungkus' => ['data-tunjuk-jika' => 'isNoROCBaru=1'],
            ]) ?>

            <?= medan('text', 'NoTIN', 'No. TIN', $lb['NoTIN'], ['wajib' => true, 'pemegang' => 'Contoh: C12345678090', 'petunjuk' => 'Nombor Pengenalan Cukai (LHDN) untuk e-invois.', 'attrs' => ['maxlength' => 15, 'autocomplete' => 'off']]) ?>
            <?= medan('date', 'TarikhPenubuhan', 'Tarikh penubuhan', $tarikh($lb['TarikhPenubuhan']), ['wajib' => true, 'attrs' => ['max' => date('Y-m-d')]]) ?>

            <?= medan('pilih', 'Kategori', 'Kategori', $lb['Kategori'], ['wajib' => true, 'pilihan' => $kategori]) ?>
            <?= medan('pilih', 'JenisOrganisasi', 'Jenis organisasi', $lb['JenisOrganisasi'], ['wajib' => true, 'pilihan' => $organisasi]) ?>

            <?= medan('text', 'NamaSyarikat', 'Nama syarikat', $lb['NamaSyarikat'], ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => 255, 'autocomplete' => 'organization']]) ?>
            <?= medan('textarea', 'Keterangan', 'Keterangan syarikat / skop perniagaan', $lb['Keterangan'], [
                'wajib' => true, 'lebar' => 'sm:col-span-2', 'baris' => 3, 'pemegang' => 'Contoh: Pembekal bahan kimia rawatan air dan peralatan makmal.',
                'attrs' => ['maxlength' => 255, 'data-kiraan' => '255'],
            ]) ?>
        </div>
    </section>

    <!-- Alamat -->
    <section class="kad">
        <?= $kepala('Alamat', 'Alamat berdaftar dan premis operasi perniagaan', 'M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11Zm0-8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z') ?>
        <div class="grid gap-5 p-6 sm:px-8 lg:grid-cols-2">
            <?php foreach ([
                ['Alamat syarikat', 'Seperti dalam sijil pendaftaran', '', 'AlamatSyarikat'],
                ['Alamat perniagaan', 'Premis operasi syarikat', '1', 'AlamatPerniagaan'],
            ] as [$tajuk, $ket, $s, $mAlamat]): ?>
                <div class="space-y-4 rounded-2xl bg-slate-50/80 p-5 ring-1 ring-slate-100">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold text-slate-900"><?= $tajuk ?></p>
                            <p class="text-xs text-slate-500"><?= $ket ?></p>
                        </div>
                        <?php if ($s === '1' && $bolehUbah): ?>
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 ring-1 ring-slate-200 has-[:checked]:bg-sky-50 has-[:checked]:text-sky-700 has-[:checked]:ring-sky-300">
                                <input type="checkbox" data-salin-alamat class="size-3.5 accent-sky-600">
                                Sama seperti alamat syarikat
                            </label>
                        <?php endif ?>
                    </div>
                    <?php $salin = static fn (string $dari): array => $s === '1' ? ['data-salin-dari' => 'f-' . $dari] : [] ?>
                    <?= medan('textarea', $mAlamat, 'Alamat', $lb[$mAlamat], ['wajib' => true, 'baris' => 2, 'attrs' => ['maxlength' => 255] + $salin('AlamatSyarikat')]) ?>
                    <div class="grid gap-4 sm:grid-cols-[8rem_minmax(0,1fr)]">
                        <?= medan('text', 'Poskod' . $s, 'Poskod', $lb['Poskod' . $s], ['wajib' => true, 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 5, 'autocomplete' => 'postal-code'] + $salin('Poskod')]) ?>
                        <?= medan('pilih', 'Negeri' . $s, 'Negeri', $lb['Negeri' . $s], ['wajib' => true, 'pilihan' => $negeri, 'attrs' => ['data-tapis-sasaran' => 'f-Bandar' . $s] + $salin('Negeri')]) ?>
                        <?= medan('pilih', 'Bandar' . $s, 'Bandar', $lb['Bandar' . $s], ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pilihan' => $pilihBandar, 'attrs' => $salin('Bandar')]) ?>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </section>

    <!-- Perhubungan & pegawai -->
    <section class="kad">
        <?= $kepala('Perhubungan & pegawai utama', 'Untuk urusan rasmi dengan Pengurusan Air Pahang Berhad', 'M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2Z') ?>
        <div class="grid gap-5 p-6 sm:grid-cols-2 sm:px-8">
            <?= medan('email', 'Email', 'E-mel rasmi syarikat', $lb['Email'], ['wajib' => true, 'lebar' => 'sm:col-span-2', 'pemegang' => 'nama@syarikat.com.my', 'attrs' => ['maxlength' => 50, 'autocomplete' => 'email']]) ?>
            <?= medan('tel', 'NoTel', 'No. telefon pejabat', $lb['NoTel'], ['wajib' => true, 'pemegang' => '0912345678', 'attrs' => ['maxlength' => 20, 'autocomplete' => 'tel']]) ?>
            <?= medan('tel', 'NoFax', 'No. faks', $lb['NoFax'] === '0' ? '' : $lb['NoFax'], ['petunjuk' => 'Pilihan.', 'attrs' => ['maxlength' => 20]]) ?>

            <div class="border-t border-dashed border-slate-200 pt-5 sm:col-span-2">
                <p class="text-sm font-semibold text-slate-900">Pegawai utama</p>
                <p class="text-xs text-slate-500">Orang yang boleh dihubungi berkenaan permohonan ini.</p>
            </div>
            <?= medan('text', 'NamaPegawai', 'Nama pegawai', $lb['NamaPegawai'], ['wajib' => true, 'lebar' => 'sm:col-span-2', 'attrs' => ['maxlength' => 255, 'autocomplete' => 'name']]) ?>
            <?= medan('text', 'Jawatan', 'Jawatan', $lb['Jawatan'], ['wajib' => true, 'pemegang' => 'Contoh: Pengurus Besar', 'attrs' => ['maxlength' => 50, 'autocomplete' => 'organization-title']]) ?>
            <?= medan('tel', 'NoTelBimbit', 'No. telefon bimbit', $lb['NoTelBimbit'], ['wajib' => true, 'pemegang' => '0123456789', 'attrs' => ['maxlength' => 20, 'autocomplete' => 'tel']]) ?>
        </div>
    </section>
</form>

<?= view('pemohon/permohonan/_tindakan', ['vid' => $vid, 'slug' => $slug, 'bahagian' => $bahagian, 'bolehUbah' => $bolehUbah, 'borang' => 'borang-bahagian'], ['saveData' => false]) ?>
