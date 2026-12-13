<footer class="bg-brand-950 text-brand-100/70">
    <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8">
        <div class="grid gap-10 md:grid-cols-[1.5fr_1fr_1fr]">
            <div>
                <a href="<?= url_to('landing') ?>" class="flex items-center gap-3">
                    <?= $this->include('partials/logo') ?>
                    <span class="leading-tight">
                        <span class="block text-sm font-bold text-white sm:text-[15px]">Sistem Pendaftaran Pembekal</span>
                        <span class="block text-xs text-brand-200">Pengurusan Air Pahang Berhad</span>
                    </span>
                </a>
                <p class="mt-5 max-w-sm text-sm leading-relaxed">
                    Sistem pendaftaran rasmi pembekal dan kontraktor Pengurusan Air Pahang Berhad.
                </p>
            </div>
            <div>
                <h2 class="text-sm font-semibold text-white">Pautan</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a class="hover:text-white" href="<?= url_to('landing') ?>#proses">Proses pendaftaran</a></li>
                    <li><a class="hover:text-white" href="<?= url_to('landing') ?>#dokumen">Dokumen diperlukan</a></li>
                    <li><a class="hover:text-white" href="<?= url_to('landing') ?>#soalan">Soalan lazim</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold text-white">Pemohon</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a class="hover:text-white" href="<?= url_to('pemohon.daftar') ?>">Daftar syarikat</a></li>
                    <li><a class="hover:text-white" href="<?= url_to('pemohon.login') ?>">Log masuk</a></li>
                    <li><a class="hover:text-white" href="<?= url_to('landing') ?>#semak-status">Semak status pendaftaran</a></li>
                </ul>
            </div>
        </div>
        <div class="mt-12 flex flex-col gap-2 border-t border-white/10 pt-6 text-xs sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; <?= date('Y') ?> Pengurusan Air Pahang Berhad. Hak cipta terpelihara.</p>
            <p>Sistem Pendaftaran Pembekal &amp; Kontraktor</p>
        </div>
    </div>
</footer>
