<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Models\LogSistemModel;
use App\Models\SemakanDataModel;

/**
 * Semakan satu rekod (menu 26). Nilai dipaparkan seperti dalam pangkalan data;
 * butang JSON pada setiap baris memaparkan semua lajur baris itu dalam popup.
 *
 * @var array       $rekod master_pembekal
 * @var list<array> $latar maklumat_latar_belakang (vid atau No. ROC sama)
 * @var array<int, array{label:string, StatusSyarikat:int, Lock:string}> $pilihanStatus
 */
$bahagian = [
    ['A. Master Pembekal', 'master_pembekal', [$rekod]],
    ['B. Maklumat Latar Belakang', 'maklumat_latar_belakang', $latar],
];
?>
<div class="dash-masuk">
    <a href="<?= url_to('manager.semakandata') ?>" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Semakan Data</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 uppercase sm:text-3xl"><?= esc(trim((string) $rekod['NamaSyarikat']) ?: '—') ?></h1>
        <div class="flex flex-wrap gap-2">
        <form method="post" action="<?= url_to('manager.semakandata.tamat', (int) $rekod['id']) ?>" novalidate data-simpan="Tamatkan tempoh?"
              data-sahkan-teks="Rekod yang ditanda akan menjadi Telah Tamat Tempoh (status 99, StatusSyarikat 0, Lock 1) dan TarikhTamat ditetapkan kepada <?= date('d/m/Y', strtotime('-1 day')) ?>." data-sahkan-butang="Ya, tamatkan" data-tajuk-berjaya="Tempoh ditamatkan" data-tajuk-gagal="Gagal ditamatkan">
            <?= csrf_field() ?>
            <div data-salinan-tanda hidden></div>
            <button type="submit" data-perlu-tanda="borang-user" disabled class="btn-gelap disabled:cursor-not-allowed disabled:opacity-50">Tamat Tempoh<span data-bil-tanda></span></button>
        </form>
        <button type="button" data-buka-dialog="dialog-status" data-perlu-tanda="borang-user" aria-haspopup="dialog" disabled class="btn-gelap disabled:cursor-not-allowed disabled:opacity-50">Set Semula Status<span data-bil-tanda></span></button>
        <button type="button" data-buka-dialog="dialog-user" data-perlu-tanda="borang-user" aria-haspopup="dialog" disabled class="btn-gelap disabled:cursor-not-allowed disabled:opacity-50">Tetapkan Semula User<span data-bil-tanda></span></button>
        </div>
    </div>
</div>

<?php foreach ($bahagian as $n => [$tajuk, $jadual, $baris]): ?>
    <section class="dash-masuk mt-6 overflow-hidden rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70" style="--d:<?= 60 * ($n + 1) ?>ms" aria-labelledby="bahagian-<?= $n ?>">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 id="bahagian-<?= $n ?>" class="font-semibold text-slate-900"><?= esc($tajuk) ?></h2>
            <span class="text-xs text-slate-500"><?= count($baris) ?> rekod</span>
        </div>
        <?php if ($baris === []): ?>
            <p class="px-6 py-10 text-center text-sm text-slate-500">Tiada rekod dalam <?= esc($jadual) ?>.</p>
        <?php else: ?>
            <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="bahagian-<?= $n ?>">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/70 font-semibold text-slate-500">
                        <tr><th scope="col" class="w-px py-3 pr-2 pl-5"><span class="sr-only">Pilih</span></th><?php foreach (SemakanDataModel::LAJUR_SEMAK as $l): ?><th scope="col" class="px-2 py-3 whitespace-nowrap"><?= esc($l) ?></th><?php endforeach ?><th scope="col" class="sticky right-0 bg-slate-50 py-3 pr-5 pl-2"><span class="sr-only">Tindakan</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($baris as $i => $r): ?>
                            <tr>
                                <td class="w-px py-3 pr-2 pl-5"><input type="checkbox" form="borang-user" name="<?= $n === 0 ? 'master' : 'latar[]' ?>" value="<?= $n === 0 ? 1 : (int) $r['vid'] ?>" autocomplete="off" class="block size-4 cursor-pointer accent-sky-600" aria-label="Pilih <?= esc($jadual, 'attr') ?> vid <?= esc((string) $r['vid'], 'attr') ?>"></td>
                                <?php foreach (SemakanDataModel::LAJUR_SEMAK as $l): ?>
                                    <td class="px-2 py-3 <?= $l === 'NamaSyarikat' ? 'min-w-40 font-semibold text-slate-900' : 'whitespace-nowrap text-slate-700 tabular-nums' ?>"><?= $r[$l] === null ? '<span class="text-slate-400 italic">NULL</span>' : esc((string) $r[$l]) ?></td>
                                <?php endforeach ?>
                                <td class="sticky right-0 bg-white py-2 pr-5 pl-2 text-right"><button type="button" data-buka-dialog="dialog-json-<?= $n ?>-<?= $i ?>" aria-haspopup="dialog" aria-label="JSON <?= esc($jadual, 'attr') ?> vid <?= esc((string) $r['vid'], 'attr') ?>" class="btn-lembut px-3! py-1.5! text-xs!">JSON</button></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
<?php endforeach ?>

<?php foreach ($bahagian as $n => [, $jadual, $baris]): foreach ($baris as $i => $r): ?>
<dialog id="dialog-json-<?= $n ?>-<?= $i ?>" class="dialog-borang w-[56rem]!" aria-labelledby="dialog-json-<?= $n ?>-<?= $i ?>-tajuk">
    <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-4">
        <h2 id="dialog-json-<?= $n ?>-<?= $i ?>-tajuk" class="text-base font-bold text-slate-900"><?= esc($jadual) ?> <span class="font-normal text-slate-500">· vid <?= esc((string) $r['vid']) ?></span></h2>
        <button type="button" data-tutup-dialog class="-mr-2 grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
        </button>
    </div>
    <pre id="json-<?= $n ?>-<?= $i ?>" tabindex="0" class="max-h-[60vh] overflow-auto bg-slate-950 p-6 font-mono text-xs leading-relaxed text-slate-300"><code><?= LogSistemModel::serlahJson((string) json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)) ?></code></pre>
    <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
        <button type="button" data-tutup-dialog class="btn-lembut">Tutup</button>
        <button type="button" data-salin="#json-<?= $n ?>-<?= $i ?>" data-salin-mesej="JSON disalin." class="btn-gelap">Salin JSON</button>
    </div>
</dialog>
<?php endforeach; endforeach ?>

<dialog id="dialog-status" class="dialog-borang" aria-labelledby="dialog-status-tajuk">
    <form method="post" action="<?= url_to('manager.semakandata.status', (int) $rekod['id']) ?>" novalidate data-simpan="Set semula status?"
          data-sahkan-teks="Status, StatusSyarikat dan Lock bagi rekod yang ditanda akan ditukar." data-sahkan-butang="Ya, tukar status" data-tajuk-berjaya="Status ditukar" data-tajuk-gagal="Gagal ditukar">
        <?= csrf_field() ?>
        <div data-salinan-tanda hidden></div>
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
            <div>
                <h2 id="dialog-status-tajuk" class="text-base font-bold text-slate-900">Set semula status</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pilih status baharu bagi rekod yang ditanda.</p>
            </div>
            <button type="button" data-tutup-dialog class="-mt-1 -mr-2 grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
            </button>
        </div>
        <div class="p-6">
            <label for="f-status" class="text-sm font-medium text-slate-700">Status baharu</label>
            <select id="f-status" name="status" required class="medan mt-1.5 ring-slate-200">
                <option value="">Pilih status</option>
                <?php foreach ($pilihanStatus as $kod => $s): ?><option value="<?= $kod ?>"><?= $kod ?> – <?= esc($s['label']) ?> (StatusSyarikat <?= $s['StatusSyarikat'] ?>, Lock <?= esc($s['Lock']) ?>)</option><?php endforeach ?>
            </select>
            <p class="mt-3 text-xs leading-relaxed text-slate-500">No. Sijil, tarikh sah dan bayaran tidak berubah. Status Aktif tidak menjana No. Sijil baharu.</p>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <button type="button" data-tutup-dialog class="btn-lembut">Batal</button>
            <button type="submit" class="btn-gelap">Tukar Status</button>
        </div>
    </form>
</dialog>

<dialog id="dialog-user" class="dialog-borang" aria-labelledby="dialog-user-tajuk">
    <form id="borang-user" method="post" action="<?= url_to('manager.semakandata.tetapkan', (int) $rekod['id']) ?>" novalidate data-simpan="Tetapkan semula user?"
          data-sahkan-teks="Pemilik (loid) rekod yang ditanda akan ditukar kepada akaun yang dipilih. Bil yuran bagi baris maklumat latar belakang yang ditanda turut ditukar." data-sahkan-butang="Ya, tetapkan" data-tajuk-berjaya="User ditetapkan semula" data-tajuk-gagal="Gagal ditetapkan">
        <?= csrf_field() ?>
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
            <div>
                <h2 id="dialog-user-tajuk" class="text-base font-bold text-slate-900">Tetapkan semula user</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pilih akaun pemohon baharu bagi rekod yang ditanda.</p>
            </div>
            <button type="button" data-tutup-dialog class="-mt-1 -mr-2 grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>
            </button>
        </div>
        <div class="p-6">
            <input type="search" data-cari-pengguna="<?= url_to('manager.semakandata.pengguna') ?>" maxlength="100" autocomplete="off" data-tanpa-huruf-besar placeholder="Cari nama, e-mel atau ID" aria-label="Cari akaun pemohon" aria-controls="hasil-pengguna" class="medan ring-slate-200">
            <div id="hasil-pengguna" data-hasil-pengguna aria-live="polite" class="mt-3 max-h-72 space-y-1 overflow-y-auto"><p class="py-6 text-center text-xs text-slate-500">Taip untuk mencari akaun pemohon yang aktif.</p></div>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
            <button type="button" data-tutup-dialog class="btn-lembut">Batal</button>
            <button type="submit" data-hantar-pengguna disabled class="btn-gelap disabled:cursor-not-allowed disabled:opacity-50">Tetapkan</button>
        </div>
    </form>
</dialog>
<?= $this->endSection() ?>
