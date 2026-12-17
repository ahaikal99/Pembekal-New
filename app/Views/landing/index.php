<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
$check = '<svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0L3.3 9.7a1 1 0 1 1 1.4-1.4l3.8 3.8 6.8-6.8a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>';
?>

<!-- ============ HERO ============ -->
<section class="relative isolate overflow-hidden bg-brand-950 pt-32 pb-24 sm:pt-40 lg:pb-32">
    <!-- hiasan latar -->
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
        <img src="<?= base_url('assets/img/hero-bg.jpg') ?>" alt="" class="absolute inset-0 size-full object-cover opacity-35">
        <div class="absolute inset-0 bg-gradient-to-r from-brand-950 via-brand-950/90 to-brand-950/60"></div>
        <div class="absolute -top-40 -right-32 size-[36rem] rounded-full bg-brand-600/40 blur-3xl"></div>
        <div class="absolute top-1/2 -left-40 size-[28rem] rounded-full bg-brand-500/20 blur-3xl"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(255,255,255,.05)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,.05)_1px,transparent_1px)] bg-[size:56px_56px] [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"></div>
    </div>

    <div class="mx-auto grid max-w-7xl items-center gap-16 px-5 sm:px-8 lg:grid-cols-2">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-brand-100 ring-1 ring-white/15 backdrop-blur">
                <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-accent-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-accent-400"></span></span>
                Pendaftaran syarikat secara dalam talian
            </span>

            <h1 class="mt-6 text-4xl font-extrabold leading-[1.12] tracking-tight text-white sm:text-5xl xl:text-[3.4rem]">
                Sistem Pendaftaran
                <span class="bg-gradient-to-r from-accent-300 to-accent-500 bg-clip-text text-transparent">Pembekal &amp; Kontraktor</span>
            </h1>

            <p class="mt-6 max-w-xl text-lg leading-relaxed text-brand-100/80">
                Sistem pendaftaran rasmi pembekal dan kontraktor Pengurusan Air Pahang Berhad (PAIP).
                Pendaftaran, penyerahan dokumen dan semakan status dilaksanakan sepenuhnya secara
                dalam talian.
            </p>

            <div class="mt-9 flex flex-wrap gap-3">
                <a href="<?= url_to('pemohon.daftar') ?>" class="btn-accent !px-6 !py-3.5 !text-base">
                    Daftar Syarikat
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-4.22a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                </a>
                <a href="#semak-status" class="btn-ghost !px-6 !py-3.5 !text-base">Semak Status Pendaftaran</a>
            </div>

            <ul class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm text-brand-100/80">
                <li class="flex items-center gap-2"><span class="text-accent-400"><?= $check ?></span>Telus &amp; berintegriti</li>
                <li class="flex items-center gap-2"><span class="text-accent-400"><?= $check ?></span>Penyerahan dokumen secara digital</li>
                <li class="flex items-center gap-2"><span class="text-accent-400"><?= $check ?></span>Makluman status melalui e-mel</li>
            </ul>
        </div>

        <!-- ilustrasi + kad terapung -->
        <div class="relative mx-auto w-full max-w-xl lg:max-w-none">
            <div class="absolute -inset-4 -z-10 rounded-[2.5rem] bg-gradient-to-tr from-brand-500/30 to-accent-400/20 blur-2xl" aria-hidden="true"></div>
            <img src="<?= base_url('assets/img/hero-workspace.jpg') ?>" width="1400" height="788"
                 alt="Pelan bangunan, topi keselamatan dan peralatan kejuruteraan di atas meja kerja"
                 class="aspect-[4/3] w-full rounded-[1.75rem] object-cover shadow-2xl shadow-black/40 ring-1 ring-white/10">

            <div class="absolute -left-4 top-8 hidden w-60 animate-float rounded-2xl bg-white/95 p-4 shadow-xl ring-1 ring-slate-900/5 backdrop-blur sm:block lg:-left-10" aria-hidden="true">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg>
                    </span>
                    <div>
                        <p class="text-xs text-slate-500">Status pendaftaran</p>
                        <p class="text-sm font-bold text-slate-900">Diluluskan</p>
                    </div>
                </div>
            </div>

            <div class="absolute -right-3 bottom-10 hidden w-64 animate-float-slow rounded-2xl bg-white/95 p-4 shadow-xl ring-1 ring-slate-900/5 backdrop-blur sm:block lg:-right-8" aria-hidden="true">
                <p class="text-xs font-semibold text-slate-500">Dokumen dimuat naik</p>
                <ul class="mt-3 space-y-2 text-sm">
                    <li class="flex items-center justify-between"><span class="flex items-center gap-2 text-slate-700"><span class="size-2 rounded-full bg-brand-500"></span>Sijil SSM</span><span class="text-emerald-600"><?= $check ?></span></li>
                    <li class="flex items-center justify-between"><span class="flex items-center gap-2 text-slate-700"><span class="size-2 rounded-full bg-accent-500"></span>Sijil CIDB</span><span class="text-emerald-600"><?= $check ?></span></li>
                    <li class="flex items-center justify-between"><span class="flex items-center gap-2 text-slate-700"><span class="size-2 rounded-full bg-slate-300"></span>Penyata bank</span><span class="text-xs font-medium text-slate-400">Menunggu</span></li>
                </ul>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-2/3 rounded-full bg-gradient-to-r from-brand-500 to-brand-600"></div></div>
            </div>
        </div>
    </div>

    <!-- gelombang -->
    <svg class="absolute inset-x-0 -bottom-px w-full text-white" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
        <path fill="currentColor" d="M0 48c120 18 240 28 360 24s240-24 360-28 240 8 360 16 240 10 360 4v16H0Z"/>
    </svg>
</section>

<!-- ============ NOTIS ============ -->
<?= view('partials/notis', ['notis' => $notis ?? [], 'kelas' => 'mx-auto max-w-7xl px-5 pt-12 sm:px-8'], ['saveData' => false]) ?>

<!-- ============ SEMAK STATUS ============ -->
<?php
$semakRalat = session()->getFlashdata('semak_ralat') ?? [];
$semakInfo  = session()->getFlashdata('semak_info');
$inputKelas = 'block w-full rounded-xl border-0 bg-white px-4 py-3 text-sm text-brand-950 shadow-sm ring-1 placeholder:text-slate-400 focus:ring-2 focus:outline-none';
?>
<section id="semak-status" class="scroll-mt-20 py-24">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="grid gap-12 lg:grid-cols-2 lg:items-center">
            <div data-reveal>
                <span class="section-eyebrow">Semakan status</span>
                <h2 class="section-title">Semak status pendaftaran syarikat</h2>
                <p class="mt-4 text-lg text-slate-500">
                    Masukkan no. rujukan pendaftaran dan no. pendaftaran SSM syarikat untuk mengetahui
                    status terkini pendaftaran.
                </p>
                <ul class="mt-8 space-y-4">
                    <?php foreach ([
                        ['No. rujukan pendaftaran', 'Dinyatakan dalam e-mel pengesahan selepas pendaftaran dihantar.'],
                        ['No. pendaftaran SSM', 'Nombor pendaftaran syarikat seperti dalam sijil SSM.'],
                    ] as [$tajuk, $huraian]): ?>
                        <li class="flex gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12h6M9 16h6M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/></svg>
                            </span>
                            <div>
                                <p class="font-semibold text-brand-950"><?= esc($tajuk) ?></p>
                                <p class="text-sm text-slate-500"><?= esc($huraian) ?></p>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>

            <div data-reveal class="relative">
                <div class="absolute -inset-3 -z-10 rounded-[2rem] bg-gradient-to-tr from-brand-200/60 to-accent-300/40 blur-2xl" aria-hidden="true"></div>
                <div class="rounded-3xl bg-slate-50 p-6 ring-1 ring-slate-200 sm:p-10">
                    <form action="<?= url_to('semak.status') ?>" method="post" novalidate class="space-y-5">
                        <?= csrf_field() ?>

                        <?php if ($semakRalat !== []): ?>
                            <div role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700 ring-1 ring-red-200">
                                <ul class="list-inside list-disc space-y-1">
                                    <?php foreach ($semakRalat as $ralat): ?>
                                        <li><?= esc($ralat) ?></li>
                                    <?php endforeach ?>
                                </ul>
                            </div>
                        <?php elseif ($semakInfo): ?>
                            <div role="status" class="flex gap-3 rounded-xl bg-brand-50 p-4 text-sm text-brand-800 ring-1 ring-brand-200">
                                <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.25v2.75a.75.75 0 0 0 1.5 0V10A.75.75 0 0 0 10 9H9Z" clip-rule="evenodd"/></svg>
                                <p><?= esc($semakInfo) ?></p>
                            </div>
                        <?php endif ?>

                        <div>
                            <label for="no_rujukan" class="mb-2 block text-sm font-semibold text-brand-950">No. rujukan pendaftaran</label>
                            <input type="text" id="no_rujukan" name="no_rujukan" value="<?= esc(old('no_rujukan'), 'attr') ?>"
                                   maxlength="30" autocomplete="off" required placeholder="Contoh: PAIP-2026-00123"
                                   class="<?= $inputKelas ?> <?= isset($semakRalat['no_rujukan']) ? 'ring-red-300 focus:ring-red-500' : 'ring-slate-200 focus:ring-brand-500' ?>">
                        </div>
                        <div>
                            <label for="no_ssm" class="mb-2 block text-sm font-semibold text-brand-950">No. pendaftaran SSM</label>
                            <input type="text" id="no_ssm" name="no_ssm" value="<?= esc(old('no_ssm'), 'attr') ?>"
                                   maxlength="20" autocomplete="off" required placeholder="Contoh: 202401012345"
                                   class="<?= $inputKelas ?> <?= isset($semakRalat['no_ssm']) ? 'ring-red-300 focus:ring-red-500' : 'ring-slate-200 focus:ring-brand-500' ?>">
                        </div>
                        <button type="submit" class="btn-primary w-full !py-3.5 !text-base">
                            <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                            Semak Status
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ KELEBIHAN ============ -->
<section id="kelebihan" class="scroll-mt-20 bg-slate-50 py-24">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="grid gap-14 lg:grid-cols-[1fr_1.6fr] lg:items-start">
            <div class="lg:sticky lg:top-28" data-reveal>
                <span class="section-eyebrow">Kelebihan</span>
                <h2 class="section-title">Pendaftaran yang teratur, telus dan berintegriti</h2>
                <p class="mt-4 text-lg text-slate-500">
                    Semua urusan pendaftaran syarikat diuruskan melalui satu platform, tanpa perlu hadir
                    ke pejabat atau mengemukakan dokumen fizikal.
                </p>
                <a href="<?= url_to('pemohon.daftar') ?>" class="btn-primary mt-8">Daftar Syarikat</a>
                <img src="<?= base_url('assets/img/jurutera-pelan.jpg') ?>" width="800" height="533" loading="lazy"
                     alt="Jurutera menyemak pelan kejuruteraan di meja kerja"
                     class="mt-10 hidden aspect-[3/2] w-full rounded-3xl object-cover shadow-xl ring-1 ring-slate-900/5 lg:block">
            </div>

            <?php
            $kelebihan = [
                ['Pendaftaran dalam talian', 'Borang pendaftaran diisi dan dihantar secara dalam talian.', 'M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Zm0 3h18M7 15h4'],
                ['Penyerahan dokumen digital', 'Sijil dan dokumen sokongan dimuat naik secara digital dan selamat.', 'M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2'],
                ['Semakan status', 'Status pendaftaran boleh disemak pada setiap peringkat.', 'M3 12h4l3-8 4 16 3-8h4'],
                ['Makluman e-mel', 'Makluman dihantar apabila status pendaftaran dikemas kini.', 'M4 6h16v12H4V6Zm0 0 8 7 8-7'],
                ['Pembaharuan pendaftaran', 'Pendaftaran hendaklah diperbaharui sebelum tamat tempoh bagi memastikan status syarikat kekal aktif.', 'M4 4v6h6M20 20v-6h-6M5.6 15a7 7 0 0 0 12.7 2M18.4 9A7 7 0 0 0 5.7 7'],
                ['Data dilindungi', 'Maklumat syarikat disimpan dengan selamat dan dikendalikan secara sulit.', 'M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3Zm-3 9 2 2 4-4'],
            ];
            ?>
            <div class="grid gap-5 sm:grid-cols-2">
                <?php foreach ($kelebihan as $i => [$tajuk, $huraian, $ikon]): ?>
                    <div data-reveal class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 transition hover:-translate-y-0.5 hover:shadow-lg hover:ring-brand-200">
                        <span class="grid size-12 place-items-center rounded-xl <?= $i % 2 ? 'bg-accent-400/15 text-amber-600' : 'bg-brand-50 text-brand-600' ?>">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ikon ?>"/></svg>
                        </span>
                        <h3 class="mt-5 font-bold text-brand-950"><?= esc($tajuk) ?></h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-500"><?= esc($huraian) ?></p>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</section>

<!-- ============ PROSES ============ -->
<section id="proses" class="scroll-mt-20 py-24">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="mx-auto max-w-2xl text-center" data-reveal>
            <span class="section-eyebrow">Proses pendaftaran</span>
            <h2 class="section-title">Langkah pendaftaran</h2>
        </div>

        <?php
        $langkah = [
            ['Daftar akaun', 'Wujudkan akaun menggunakan maklumat syarikat dan alamat e-mel yang sah.'],
            ['Lengkapkan maklumat', 'Isi maklumat syarikat, kategori pendaftaran dan muat naik dokumen sokongan.'],
            ['Semakan & pengesahan', 'Maklumat dan dokumen syarikat akan disemak dan disahkan.'],
            ['Pendaftaran diluluskan', 'Keputusan pendaftaran dimaklumkan melalui e-mel dan boleh disemak dalam sistem.'],
        ];
        ?>
        <div class="relative mt-16">
        <div class="absolute top-7 right-[12.5%] left-[12.5%] hidden h-0.5 bg-gradient-to-r from-brand-200 via-brand-400 to-accent-400 md:block" aria-hidden="true"></div>
        <ol class="relative grid gap-10 md:grid-cols-4 md:gap-6">
            <?php foreach ($langkah as $i => [$tajuk, $huraian]): ?>
                <li data-reveal class="relative text-center">
                    <span class="relative mx-auto grid size-14 place-items-center rounded-2xl <?= $i === 3 ? 'bg-accent-400 text-brand-950' : 'bg-brand-600 text-white' ?> text-lg font-bold shadow-lg ring-8 ring-white">
                        <?= $i + 1 ?>
                    </span>
                    <h3 class="mt-6 text-lg font-bold text-brand-950"><?= esc($tajuk) ?></h3>
                    <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-500"><?= esc($huraian) ?></p>
                </li>
            <?php endforeach ?>
        </ol>
        </div>
    </div>
</section>

<!-- ============ DOKUMEN ============ -->
<section id="dokumen" class="scroll-mt-20 pb-24">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="overflow-hidden rounded-3xl bg-gradient-to-br from-brand-50 to-white ring-1 ring-brand-100" data-reveal>
            <div class="grid gap-10 p-8 sm:p-12 lg:grid-cols-[1fr_1.4fr] lg:items-center">
                <div>
                    <span class="section-eyebrow bg-white">Persediaan</span>
                    <h2 class="section-title">Sediakan dokumen anda</h2>
                    <p class="mt-4 text-slate-500">
                        Pastikan salinan dokumen berikut tersedia dalam format PDF atau imej sebelum memulakan pendaftaran.
                    </p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <?php
                    $dokumen = [
                        ['Sijil pendaftaran SSM', 'Semua pemohon'],
                        ['Profil syarikat', 'Semua pemohon'],
                        ['Salinan kad pengenalan pengarah', 'Semua pemohon'],
                        ['Penyata bank terkini', 'Semua pemohon'],
                        ['Sijil CIDB & SPKK', 'Kontraktor'],
                        ['Sijil MOF / lesen berkaitan', 'Jika berkaitan'],
                    ];
                    ?>
                    <?php foreach ($dokumen as [$nama, $untuk]): ?>
                        <div class="flex items-start gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-600/10 text-brand-600">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-brand-950"><?= esc($nama) ?></p>
                                <p class="text-xs text-slate-500"><?= esc($untuk) ?></p>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ SOALAN LAZIM ============ -->
<section id="soalan" class="scroll-mt-20 bg-slate-50 py-24">
    <div class="mx-auto max-w-3xl px-5 sm:px-8">
        <div class="text-center" data-reveal>
            <span class="section-eyebrow">Soalan lazim</span>
            <h2 class="section-title">Ada pertanyaan?</h2>
        </div>
        <?php
        $soalan = [
            ['Siapa yang boleh mendaftar dalam sistem ini?', 'Syarikat yang berdaftar dengan Suruhanjaya Syarikat Malaysia (SSM) dan ingin mendaftar sebagai pembekal atau kontraktor Pengurusan Air Pahang Berhad (PAIP).'],
            ['Berapa lama tempoh semakan pendaftaran?', 'Tempoh semakan bergantung kepada kelengkapan maklumat dan dokumen yang dikemukakan. Status pendaftaran boleh disemak pada bila-bila masa melalui sistem.'],
            ['Bagaimana untuk menyemak status pendaftaran?', 'Log masuk ke akaun syarikat atau gunakan fungsi "Semak Status" dengan nombor rujukan pendaftaran. Makluman e-mel juga akan dihantar setiap kali status dikemas kini.'],
            ['Bolehkah maklumat syarikat dikemas kini selepas berdaftar?', 'Boleh. Maklumat syarikat dan dokumen boleh dikemas kini melalui akaun syarikat. Perubahan tertentu memerlukan semakan dan pengesahan semula.'],
            ['Bagaimana jika pendaftaran syarikat telah tamat tempoh?', 'Pendaftaran yang telah tamat tempoh perlu diperbaharui melalui sistem ini bagi mengaktifkan semula status syarikat.'],
        ];
        ?>
        <div class="mt-12 space-y-3">
            <?php foreach ($soalan as $i => [$s, $j]): ?>
                <details data-reveal class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 open:ring-brand-200" <?= $i === 0 ? 'open' : '' ?>>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950 [&::-webkit-details-marker]:hidden">
                        <?= esc($s) ?>
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-slate-100 text-slate-500 transition group-open:rotate-45 group-open:bg-brand-600 group-open:text-white">
                            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
                        </span>
                    </summary>
                    <p class="mt-4 text-sm leading-relaxed text-slate-500"><?= esc($j) ?></p>
                </details>
            <?php endforeach ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
