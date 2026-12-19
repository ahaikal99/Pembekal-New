<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\TemplatEmelModel;

/**
 * @var array<string, array> $semua    semua templat (lihat TemplatEmelModel::semua)
 * @var array                $templat  templat yang dipilih
 * @var string               $bingkai  HTML bingkai emel dengan penanda {{KANDUNGAN}}
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$bulan  = ['', 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
$masa   = static fn (?string $t): string => ($ts = $t ? strtotime($t) : false) ? date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, g:i a', $ts) : '';
$kunci  = $templat['kunci'];
$semula = old('subjek', null, false) !== null;
$kandungan = borang_nilai('kandungan', $templat['kandungan']);
$aktif  = $semula ? old('aktif') !== null : $templat['aktif'];
$contoh = array_intersect_key(TemplatEmelModel::contoh(), array_flip($templat['placeholder']));
$ralatKandungan = borang_ralat('kandungan');
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Templat Emel</h1>
    <p class="mt-1 text-sm text-slate-500">Subjek, kandungan dan status emel automatik yang dihantar oleh portal kepada pemohon.</p>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-[17rem_minmax(0,1fr)] lg:items-start">
    <!-- ============ Senarai templat ============ -->
    <nav class="dash-masuk <?= $kad ?> overflow-hidden lg:sticky lg:top-24" style="--d:40ms" aria-label="Senarai templat emel">
        <p class="border-b border-slate-100 px-5 py-3.5 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Jenis emel</p>
        <ul class="space-y-0.5 p-2" role="list">
            <?php foreach ($semua as $t): $dipilih = $t['kunci'] === $kunci; ?>
                <li>
                    <a href="<?= url_to('manager.templatemel.pilih', $t['kunci']) ?>" <?= $dipilih ? 'aria-current="page"' : '' ?>
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition <?= $dipilih ? 'bg-sky-50 font-semibold text-sky-900 ring-1 ring-sky-200' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' ?>">
                        <span class="size-2 shrink-0 rounded-full <?= $t['aktif'] ? 'bg-emerald-500' : 'bg-slate-300' ?>" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1 truncate"><?= esc($t['label']) ?></span>
                        <?php if (! $t['aktif']): ?><span class="text-[11px] font-medium text-slate-400">Tidak aktif</span><?php endif ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    </nav>

    <!-- ============ Penyunting ============ -->
    <section class="dash-masuk <?= $kad ?> overflow-hidden" style="--d:80ms" aria-labelledby="tajuk-templat">
        <header class="flex flex-col gap-3 border-b border-slate-100 px-6 py-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h2 id="tajuk-templat" class="text-base font-semibold text-slate-900"><?= esc($templat['label']) ?></h2>
                <p class="text-xs text-slate-500"><?= esc($templat['keterangan']) ?></p>
                <?php if ($templat['dikemaskini']): ?>
                    <p class="mt-1 text-xs text-slate-400">Dikemas kini <?= esc($masa($templat['dikemaskini'])) ?><?= $templat['oleh'] ? ' oleh ' . esc($templat['oleh']) : '' ?></p>
                <?php endif ?>
            </div>
            <?php if (! $templat['asal']): ?>
                <form method="post" action="<?= url_to('manager.templatemel.asal', $kunci) ?>" class="shrink-0"
                      data-sahkan="Pulihkan templat asal?" data-sahkan-teks="Subjek dan kandungan yang telah diubah akan digantikan dengan templat asal sistem." data-sahkan-butang="Ya, pulihkan">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-lembut">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.64-6.36M3 3v6h6"/></svg>
                        Pulih asal
                    </button>
                </form>
            <?php endif ?>
        </header>

        <form method="post" action="<?= url_to('manager.templatemel.simpan', $kunci) ?>" novalidate data-tanpa-huruf-besar data-pantau-ubah data-simpan="Simpan templat emel ini?">
            <?= csrf_field() ?>
            <div class="grid gap-6 p-6 xl:grid-cols-2">
                <div class="min-w-0 space-y-5">
                    <?= medan('text', 'subjek', 'Subjek emel', $templat['subjek'], ['wajib' => true, 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off', 'data-subjek-emel' => true]]) ?>

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl px-4 py-3 ring-1 ring-slate-200 transition has-[:checked]:bg-emerald-50/60 has-[:checked]:ring-emerald-300">
                        <input type="checkbox" name="aktif" value="1" <?= $aktif ? 'checked' : '' ?> class="mt-0.5 size-4 shrink-0 accent-emerald-600">
                        <span class="text-sm">
                            <span class="block font-medium text-slate-900">Emel aktif</span>
                            <span class="block text-xs text-slate-500">Jika tidak ditanda, emel ini tidak akan dihantar.</span>
                        </span>
                    </label>

                    <div>
                        <label for="f-kandungan" class="mb-1.5 block text-sm font-medium text-slate-700">Kandungan (HTML) <span class="text-rose-500" aria-hidden="true">*</span></label>
                        <div class="mb-2 flex flex-wrap gap-1.5" role="group" aria-label="Sisip placeholder">
                            <?php foreach ($templat['placeholder'] as $p): ?>
                                <button type="button" data-sisip="{{<?= esc($p, 'attr') ?>}}" data-sisip-sasaran="f-kandungan" title="<?= esc(TemplatEmelModel::PLACEHOLDER[$p][0], 'attr') ?>"
                                        class="cursor-pointer rounded-lg bg-sky-50 px-2 py-1 font-mono text-[11px] text-sky-700 ring-1 ring-sky-200 transition hover:bg-sky-600 hover:text-white">{{<?= esc($p) ?>}}</button>
                            <?php endforeach ?>
                        </div>
                        <textarea id="f-kandungan" name="kandungan" rows="16" required spellcheck="false" maxlength="60000"
                                  <?= $ralatKandungan !== null ? 'aria-invalid="true" aria-describedby="f-kandungan-ralat"' : 'aria-describedby="f-kandungan-petunjuk"' ?>
                                  class="medan resize-y font-mono text-[13px]! leading-relaxed <?= $ralatKandungan !== null ? 'ring-rose-300 focus:ring-rose-500' : 'ring-slate-200 focus:ring-sky-500' ?>"><?= esc($kandungan) ?></textarea>
                        <?= borang_bawah('f-kandungan', $ralatKandungan, 'Tag HTML asas dibenarkan (p, h2, b, a, br, table dan lain-lain). Skrip dan borang tidak dibenarkan.') ?>
                    </div>
                </div>

                <div class="min-w-0">
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <p class="text-sm font-medium text-slate-700">Pratonton</p>
                        <p class="text-xs text-slate-400">Menggunakan contoh nilai</p>
                    </div>
                    <div class="overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200">
                        <p class="truncate border-b border-slate-200 bg-white px-4 py-2.5 text-sm"><span class="text-slate-400">Subjek:</span> <span class="font-semibold text-slate-900" data-pratonton-subjek><?= esc(TemplatEmelModel::isi(borang_nilai('subjek', $templat['subjek']), $contoh, false)) ?></span></p>
                        <iframe sandbox="" title="Pratonton emel <?= esc($templat['label'], 'attr') ?>" class="block h-[34rem] w-full bg-white"
                                data-pratonton-emel data-sumber="f-kandungan" data-bingkai="<?= esc($bingkai, 'attr') ?>" data-contoh="<?= esc((string) json_encode($contoh, JSON_UNESCAPED_UNICODE), 'attr') ?>"
                                srcdoc="<?= esc(TemplatEmelModel::bungkus(TemplatEmelModel::isi($kandungan, $contoh)), 'attr') ?>"></iframe>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
                <a href="<?= url_to('manager.templatemel.pilih', $kunci) ?>" class="btn-lembut">Batal</a>
                <button type="submit" class="btn-gelap">Simpan templat</button>
            </div>
        </form>
    </section>
</div>
<?= $this->endSection() ?>
