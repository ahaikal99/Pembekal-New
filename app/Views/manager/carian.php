<?= $this->extend('layouts/manager') ?>

<?= $this->section('content') ?>
<?php
use App\Controllers\Manager\Carian;
use App\Models\CarianModel;
use App\Models\SyarikatModel;

/**
 * Carian syarikat mengikut agensi (menu 9).
 *
 * @var string               $tab
 * @var array<string,int>    $statistik
 * @var array<string,array>  $pilihan    pilihan penapis
 * @var array<string,string> $penapis    nilai penapis semasa
 * @var list<array>          $senarai
 * @var array<string,array>  $butiran    vid => [senarai, jumlah]
 * @var int    $jumlah, $halaman, $jumlahMuka, $perHalaman
 * @var bool   $bolehLihat  boleh membuka halaman syarikat (menu Senarai Syarikat)
 */
$kad    = 'rounded-3xl bg-white shadow-[0_1px_3px_rgba(15,23,42,.05)] ring-1 ring-slate-200/70';
$f      = $penapis;
$umum   = array_intersect_key($f, array_flip(['q', 'status', 'kategori', 'negeri']));
$bina   = static fn (string $laluan, array $q): string => $laluan . (($q = array_filter($q, static fn ($v) => $v !== '' && $v !== null)) !== [] ? '?' . http_build_query($q) : '');
$url    = static fn (array $ubah): string => $bina(url_to('manager.carian.tab', $tab), array_merge($f, ['per' => $perHalaman === 25 ? '' : $perHalaman], $ubah, ['halaman' => ($ubah['halaman'] ?? 1) === 1 ? '' : $ubah['halaman']]));
$bertapis = array_filter($f) !== [];
$tarikh = static fn (?string $t): string => $t !== null && $t > '1000-01-01' ? date('d/m/Y', (int) strtotime($t)) : '—';
$pilih  = static function (string $nama, string $label, array $pilihan, string $semua, array $attr = []) use ($f, $perHalaman): string {
    $f += ['per' => $perHalaman === 25 ? '' : (string) $perHalaman];
    $html = '<label class="block"><span class="mb-1 block text-[11px] font-medium text-slate-500">' . esc($label) . '</span><select name="' . esc($nama, 'attr') . '" aria-controls="hasil-carian" class="medan ring-slate-200"';
    foreach ($attr as $k => $v) {
        $html .= ' ' . esc($k, 'attr') . '="' . esc($v, 'attr') . '"';
    }
    $html .= '><option value="">' . esc($semua) . '</option>';
    foreach ($pilihan as $k => $v) {
        $teks  = is_array($v) ? $v['teks'] : $v;
        $induk = is_array($v) && isset($v['induk']) ? ' data-induk="' . esc($v['induk'], 'attr') . '"' : '';
        $html .= '<option value="' . esc((string) $k, 'attr') . '"' . $induk . (($f[$nama] ?? '') === (string) $k ? ' selected' : '') . '>' . esc($teks) . '</option>';
    }

    return $html . '</select></label>';
};
?>
<div class="dash-masuk">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Carian</h1>
    <p class="mt-1 text-sm text-slate-500">Cari syarikat berdaftar mengikut pendaftaran agensi: kod bidang KKM, gred &amp; pengkhususan CIDB, atau kelas permit SPAN.</p>
</div>

<!-- ============ Agensi ============ -->
<nav id="tab-carian" data-kemas-langsung class="dash-masuk mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4" style="--d:60ms" aria-label="Agensi">
    <?php foreach (CarianModel::TAB as $k => [$label, $agensi]): ?>
        <a href="<?= esc($bina(url_to('manager.carian.tab', $k), $umum), 'attr') ?>" <?= $tab === $k ? 'aria-current="page"' : '' ?>
           class="<?= $kad ?> block p-4 transition hover:ring-slate-300 <?= $tab === $k ? 'ring-2 ring-sky-500! hover:ring-sky-500' : '' ?>">
            <span class="block text-xs font-semibold text-slate-700"><?= esc($label) ?></span>
            <span class="mt-2 block text-2xl font-bold tracking-tight text-slate-900 tabular-nums"><?= number_format($statistik[$k] ?? 0) ?></span>
            <span class="mt-0.5 block truncate text-[11px] text-slate-400" title="<?= esc($agensi, 'attr') ?>"><?= esc($agensi) ?></span>
        </a>
    <?php endforeach ?>
</nav>

<!-- ============ Penapis ============ -->
<section class="dash-masuk <?= $kad ?> mt-6 overflow-hidden" style="--d:120ms" aria-labelledby="tajuk-hasil">
    <form method="get" action="<?= url_to('manager.carian.tab', $tab) ?>" role="search" data-carian-langsung class="space-y-3 border-b border-slate-100 p-4 sm:p-5">
        <div class="flex flex-col gap-2 md:flex-row">
            <input type="search" name="q" value="<?= esc($f['q'], 'attr') ?>" maxlength="100" placeholder="Cari nama syarikat, No. Pendaftaran, No. Sijil atau No. Rujukan" aria-label="Cari syarikat" aria-controls="hasil-carian" autocomplete="off" data-tanpa-huruf-besar class="medan ring-slate-200 md:flex-1">
            <?php if ($tab === 'kkm'): ?>
                <input type="search" name="kod" value="<?= esc($f['kod'], 'attr') ?>" maxlength="100" placeholder="Kod bidang atau keterangan, cth. 020103" aria-label="Kod bidang KKM" aria-controls="hasil-carian" autocomplete="off" data-tanpa-huruf-besar class="medan ring-slate-200 md:w-80">
            <?php endif ?>
        </div>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
            <?php if ($tab === 'kkm'): ?>
                <div class="sm:col-span-2"><?= $pilih('bidang', 'Bidang KKM', array_combine(array_keys($pilihan['bidang']), array_map(static fn ($k, $v) => $k . ' – ' . $v, array_keys($pilihan['bidang']), $pilihan['bidang'])), 'Semua bidang') ?></div>
            <?php elseif ($tab === 'cidb'): ?>
                <?= $pilih('gred', 'Gred', $pilihan['gred'], 'Semua gred') ?>
                <?= $pilih('kat', 'Kategori CIDB', array_map(static fn (array $k) => $k['kod'] . ' – ' . $k['nama'], $pilihan['kat']), 'Semua kategori', ['data-tapis-sasaran' => 'penapis-khusus']) ?>
                <div class="sm:col-span-2"><?= str_replace('<select name="khusus"', '<select id="penapis-khusus" name="khusus"', $pilih('khusus', 'Pengkhususan (pilih kategori dahulu)', array_map(static fn (array $p) => ['teks' => $p['kod'] . ' – ' . $p['nama'], 'induk' => $p['kategori']], $pilihan['khusus']), 'Semua pengkhususan')) ?></div>
            <?php elseif ($tab === 'span'): ?>
                <?= $pilih('kelas', 'Kelas SPAN', array_combine($pilihan['kelas'], $pilihan['kelas']), 'Semua kelas') ?>
            <?php endif ?>
            <?= $pilih('status', 'Status sijil PAIP', CarianModel::STATUS, 'Semua status') ?>
            <?= $pilih('kategori', 'Kategori syarikat', $pilihan['kategori'], 'Semua kategori') ?>
            <?= $pilih('negeri', 'Negeri', $pilihan['negeri'], 'Semua negeri') ?>
            <?= $pilih('per', 'Rekod setiap halaman', array_map(static fn ($p) => $p . ' / halaman', array_combine($lainPer = array_values(array_diff(Carian::PER_HALAMAN, [25])), $lainPer)), '25 / halaman') ?>
        </div>
        <noscript><button type="submit" class="btn-gelap">Cari</button></noscript>
    </form>

    <div id="hasil-carian" data-kemas-langsung aria-live="polite" class="transition-opacity aria-busy:opacity-50">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 id="tajuk-hasil" class="text-sm text-slate-600"><strong class="font-semibold text-slate-900"><?= number_format($jumlah) ?></strong> syarikat <?= $tab === 'ssm' ? 'berdaftar' : 'berdaftar dengan ' . esc(CarianModel::TAB[$tab][0]) ?><?= $bertapis ? ' sepadan dengan carian' : '' ?></h2>
            <div class="flex items-center gap-2">
                <?php if ($jumlah > 0): ?>
                    <a href="<?= esc($bina(url_to('manager.carian.eksport', $tab), $f), 'attr') ?>" class="btn-lembut py-1.5! text-xs!" download>
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                        Eksport Excel
                    </a>
                <?php endif ?>
            </div>
        </div>

        <?php if ($senarai === []): ?>
            <div class="px-6 py-16 text-center">
                <p class="text-sm font-semibold text-slate-900">Tiada syarikat ditemui</p>
                <p class="mt-1 text-xs text-slate-500"><?= $bertapis ? 'Cuba perkataan carian lain atau buang sebahagian penapis.' : 'Tiada syarikat berdaftar dengan agensi ini.' ?></p>
                <?php if ($bertapis): ?><a href="<?= url_to('manager.carian.tab', $tab) ?>" class="btn-lembut mt-4">Kosongkan carian</a><?php endif ?>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Syarikat</th>
                            <th scope="col" class="hidden px-4 py-3 md:table-cell">Lokasi</th>
                            <th scope="col" class="px-4 py-3"><?= $tab === 'ssm' ? 'Sah SSM' : 'Pendaftaran ' . esc(CarianModel::TAB[$tab][0]) ?></th>
                            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Sijil PAIP</th>
                            <?php if ($bolehLihat): ?><th scope="col" class="w-px py-3 pr-5 pl-2 text-right"><span class="sr-only">Tindakan</span></th><?php endif ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($senarai as $r):
                            $sah  = SyarikatModel::sijilSah($r);
                            $b    = $butiran[(string) $r['vid']] ?? null;
                            $bdr  = $r['nama_bandar'] ?: (preg_match('/^\d+$/', (string) $r['Bandar']) ? '' : trim((string) $r['Bandar']));
                        ?>
                            <tr class="align-top transition hover:bg-slate-50/70">
                                <td class="max-w-0 min-w-56 px-5 py-3.5">
                                    <p class="font-semibold break-words text-slate-900 uppercase"><?= esc((string) $r['NamaSyarikat']) ?></p>
                                    <p class="truncate font-mono text-xs text-slate-500"><?= esc(trim((string) ($r['NoROCBaru'] ?: $r['NoROC'])) ?: '—') ?> · <?= esc((string) ($r['nama_kategori'] ?? '') ?: '—') ?></p>
                                    <p class="truncate text-xs text-slate-400 md:hidden"><?= esc(implode(', ', array_filter([$bdr, (string) ($r['nama_negeri'] ?? '')])) ?: '—') ?></p>
                                </td>
                                <td class="hidden px-4 py-3.5 text-xs text-slate-600 md:table-cell"><?= esc($bdr ?: '—') ?><br><span class="text-slate-400"><?= esc((string) ($r['nama_negeri'] ?? '') ?: '—') ?></span></td>
                                <td class="w-2/5 max-w-0 px-4 py-3.5 text-xs text-slate-700">
                                    <?php if ($tab === 'ssm'): ?>
                                        <?php $ssm = (string) $r['ssmValidDate']; ?>
                                        <span class="<?= $ssm > '1000-01-01' && $ssm < date('Y-m-d') ? 'text-rose-600' : '' ?>"><?= esc($tarikh($ssm)) ?></span>
                                    <?php elseif ($b !== null): ?>
                                        <ul class="space-y-0.5">
                                            <?php foreach ($b['senarai'] as $baris): ?><li class="truncate" title="<?= esc($baris, 'attr') ?>"><?= esc($baris) ?></li><?php endforeach ?>
                                        </ul>
                                        <?php if ($b['jumlah'] > count($b['senarai'])): ?><p class="mt-0.5 text-[11px] text-slate-400">dan <?= number_format($b['jumlah'] - count($b['senarai'])) ?> lagi</p><?php endif ?>
                                    <?php else: ?>—<?php endif ?>
                                </td>
                                <td class="hidden px-4 py-3.5 text-xs whitespace-nowrap sm:table-cell">
                                    <p class="font-mono text-slate-700"><?= esc((string) $r['NoSijil']) ?></p>
                                    <p class="font-semibold <?= $sah ? 'text-emerald-600' : 'text-rose-600' ?>"><?= $sah ? 'Sah hingga ' . esc($tarikh($r['TarikhTamat'])) : 'Tamat ' . esc($tarikh($r['TarikhTamat'])) ?></p>
                                </td>
                                <?php if ($bolehLihat): ?>
                                    <td class="w-px py-3.5 pr-5 pl-2 text-right whitespace-nowrap">
                                        <a href="<?= url_to('manager.syarikat.lihat', (int) $r['vid']) ?>" class="btn-lembut px-3! py-1.5! text-xs!" aria-label="<?= esc('Lihat ' . $r['NamaSyarikat'], 'attr') ?>">Lihat</a>
                                    </td>
                                <?php endif ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?= view('partials/halaman_pegawai', ['url' => $url, 'halaman' => $halaman, 'jumlahMuka' => $jumlahMuka, 'jumlah' => $jumlah, 'perHalaman' => $perHalaman, 'unit' => 'syarikat'], ['saveData' => false]) ?>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
