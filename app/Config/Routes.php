<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index', ['as' => 'landing']);
$routes->post('semak-status', 'SemakStatus::semak', ['as' => 'semak.status']);
$routes->get('notis/poster/(:num)', 'PosterNotis::papar/$1', ['as' => 'notis.poster']);

// ---------------------------------------------------------------------------
// Portal Pemohon (orang awam)
// ---------------------------------------------------------------------------
$routes->group('', ['filter' => 'pemohon:tetamu'], static function (RouteCollection $routes): void {
    $routes->get('log-masuk', 'Pemohon\Auth::login', ['as' => 'pemohon.login']);
    $routes->post('log-masuk', 'Pemohon\Auth::prosesLogin', ['as' => 'pemohon.login.proses']);
    $routes->get('daftar', 'Pemohon\Auth::daftar', ['as' => 'pemohon.daftar']);
    $routes->post('daftar', 'Pemohon\Auth::prosesDaftar', ['as' => 'pemohon.daftar.proses']);
});

$routes->group('public', ['filter' => 'pemohon'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Pemohon\Dashboard::index', ['as' => 'pemohon.dashboard']);

    // Profil & tetapan akaun
    $routes->get('profil', 'Pemohon\Profil::index', ['as' => 'pemohon.profil']);
    $routes->post('profil', 'Pemohon\Profil::simpan', ['as' => 'pemohon.profil.simpan']);
    $routes->get('tetapan', 'Pemohon\Tetapan::index', ['as' => 'pemohon.tetapan']);
    $routes->post('tetapan/kata-laluan', 'Pemohon\Tetapan::tukarKataLaluan', ['as' => 'pemohon.tetapan.katalaluan']);

    // Bantuan & aduan (helpdesk sedia ada)
    $routes->get('aduan', 'Pemohon\Aduan::index', ['as' => 'pemohon.aduan']);
    $routes->get('aduan/baru', 'Pemohon\Aduan::baru', ['as' => 'pemohon.aduan.baru']);
    $routes->post('aduan', 'Pemohon\Aduan::simpan', ['as' => 'pemohon.aduan.simpan']);
    $routes->get('aduan/(:num)', 'Pemohon\Aduan::lihat/$1', ['as' => 'pemohon.aduan.lihat']);
    $routes->get('aduan/(:num)/lampiran/(:num)', 'Pemohon\Aduan::lampiran/$1/$2', ['as' => 'pemohon.aduan.lampiran']);
    $routes->post('aduan/(:num)/balas', 'Pemohon\Aduan::balas/$1', ['as' => 'pemohon.aduan.balas']);
    $routes->post('aduan/(:num)/tutup', 'Pemohon\Aduan::tutup/$1', ['as' => 'pemohon.aduan.tutup']);
    $routes->get('aduan/(:num)/balasan/(:num)/lampiran/(:num)', 'Pemohon\Aduan::lampiranBalasan/$1/$2/$3', ['as' => 'pemohon.aduan.lampiran.balasan']);

    // Daftar syarikat: semak No. syarikat -> maklumat syarikat
    $routes->get('daftar-syarikat', 'Pemohon\DaftarSyarikat::index', ['as' => 'pemohon.syarikat.daftar']);
    $routes->post('daftar-syarikat/semak', 'Pemohon\DaftarSyarikat::semak', ['as' => 'pemohon.syarikat.semak']);
    $routes->post('daftar-syarikat/tukar', 'Pemohon\DaftarSyarikat::tukar', ['as' => 'pemohon.syarikat.tukar']);
    $routes->post('daftar-syarikat', 'Pemohon\DaftarSyarikat::simpan', ['as' => 'pemohon.syarikat.simpan']);

    // Permohonan (5 bahagian) — selepas syarikat didaftarkan
    $routes->get('permohonan/(:num)', 'Pemohon\Permohonan::index/$1', ['as' => 'pemohon.permohonan']);
    $routes->get('permohonan/(:num)/dokumen/(:segment)/fail', 'Pemohon\Permohonan::lihatDokumen/$1/$2', ['as' => 'pemohon.permohonan.dokumen.lihat']);
    $routes->get('permohonan/(:num)/cetak', 'Pemohon\Permohonan::cetak/$1', ['as' => 'pemohon.permohonan.cetak']);
    $routes->get('permohonan/(:num)/cetak/(:segment)', 'Pemohon\Permohonan::cetakBorang/$1/$2', ['as' => 'pemohon.permohonan.cetak.borang']);
    $routes->get('permohonan/(:num)/(:segment)', 'Pemohon\Permohonan::bahagian/$1/$2', ['as' => 'pemohon.permohonan.bahagian']);
    $routes->post('permohonan/(:num)/latar-belakang', 'Pemohon\Permohonan::simpanLatarBelakang/$1', ['as' => 'pemohon.permohonan.latar']);
    $routes->post('permohonan/(:num)/perniagaan', 'Pemohon\Permohonan::simpanPerniagaan/$1', ['as' => 'pemohon.permohonan.perniagaan']);
    $routes->post('permohonan/(:num)/perniagaan/(:segment)', 'Pemohon\Permohonan::simpanSenarai/$1/$2', ['as' => 'pemohon.permohonan.senarai']);
    $routes->post('permohonan/(:num)/perniagaan/(:segment)/(:num)/padam', 'Pemohon\Permohonan::padamSenarai/$1/$2/$3', ['as' => 'pemohon.permohonan.senarai.padam']);
    $routes->post('permohonan/(:num)/dokumen/(:segment)', 'Pemohon\Permohonan::muatNaikDokumen/$1/$2', ['as' => 'pemohon.permohonan.dokumen']);
    $routes->post('permohonan/(:num)/dokumen/(:segment)/padam', 'Pemohon\Permohonan::padamDokumen/$1/$2', ['as' => 'pemohon.permohonan.dokumen.padam']);
    $routes->post('permohonan/(:num)/pendaftaran/(:segment)', 'Pemohon\Permohonan::simpanPendaftaran/$1/$2', ['as' => 'pemohon.permohonan.pendaftaran']);
    $routes->post('permohonan/(:num)/pendaftaran/(:segment)/(:num)/padam', 'Pemohon\Permohonan::padamPendaftaran/$1/$2/$3', ['as' => 'pemohon.permohonan.pendaftaran.padam']);
    $routes->post('permohonan/(:num)/senarai-semak', 'Pemohon\Permohonan::simpanSenaraiSemak/$1', ['as' => 'pemohon.permohonan.semak']);
    $routes->post('permohonan/(:num)/akuan', 'Pemohon\Permohonan::hantar/$1', ['as' => 'pemohon.permohonan.hantar']);

    // Sijil akuan pendaftaran (syarikat aktif sahaja)
    $routes->get('sijil/(:num)', 'Pemohon\Sijil::cetak/$1', ['as' => 'pemohon.sijil.cetak']);

    // Bayaran yuran pendaftaran (status 5) & pembaharuan (tamat tempoh)
    $routes->get('bayaran', 'Pemohon\Bayaran::sejarah', ['as' => 'pemohon.bayaran.sejarah']);
    $routes->get('bayaran/(:num)', 'Pemohon\Bayaran::index/$1', ['as' => 'pemohon.bayaran']);
    $routes->post('bayaran/(:num)', 'Pemohon\Bayaran::mula/$1', ['as' => 'pemohon.bayaran.mula']);
    $routes->get('bayaran/simulasi/(:num)', 'Pemohon\Bayaran::simulasi/$1', ['as' => 'pemohon.bayaran.simulasi']);
    $routes->post('bayaran/simulasi/(:num)', 'Pemohon\Bayaran::hasilSimulasi/$1', ['as' => 'pemohon.bayaran.simulasi.hasil']);
    $routes->get('bayaran/resit/(:num)', 'Pemohon\Bayaran::resit/$1', ['as' => 'pemohon.bayaran.resit']);
    $routes->get('bayaran/resit/(:num)/cetak', 'Pemohon\Bayaran::cetakResit/$1', ['as' => 'pemohon.bayaran.resit.cetak']);
});
$routes->post('log-keluar', 'Pemohon\Auth::logout', ['as' => 'pemohon.logout']);

// ---------------------------------------------------------------------------
// Portal Pegawai (manager)
// ---------------------------------------------------------------------------
// Tiada landing page: /manager terus ke halaman log masuk pegawai
$routes->group('manager', ['filter' => 'manager:tetamu'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Manager\Auth::login', ['as' => 'manager.login']);
    $routes->post('log-masuk', 'Manager\Auth::prosesLogin', ['as' => 'manager.login.proses']);
});
$routes->group('manager', ['filter' => 'manager'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'Manager\Dashboard::index', ['as' => 'manager.dashboard']);
    $routes->get('profil', 'Manager\Profil::index', ['as' => 'manager.profil']);
    $routes->post('profil', 'Manager\Profil::simpan', ['as' => 'manager.profil.simpan']);
    $routes->get('tetapan', 'Manager\Tetapan::index', ['as' => 'manager.tetapan']);
    $routes->post('tetapan/kata-laluan', 'Manager\Tetapan::tukarKataLaluan', ['as' => 'manager.tetapan.katalaluan']);
    $routes->get('tetapan-menu', 'Manager\TetapanMenu::ikutPeranan', ['as' => 'manager.tetapanmenu']);
    $routes->get('tetapan-menu/peranan/(:num)', 'Manager\TetapanMenu::ikutPeranan/$1', ['as' => 'manager.tetapanmenu.peranan']);
    $routes->get('tetapan-menu/pegawai', 'Manager\TetapanMenu::ikutPegawai', ['as' => 'manager.tetapanmenu.pegawai']);
    $routes->get('tetapan-menu/pegawai/(:num)', 'Manager\TetapanMenu::ikutPegawai/$1', ['as' => 'manager.tetapanmenu.pegawai.pilih']);
    $routes->post('tetapan-menu', 'Manager\TetapanMenu::simpan', ['as' => 'manager.tetapanmenu.simpan']);
    $routes->get('tetapan-bayaran', 'Manager\TetapanBayaran::index', ['as' => 'manager.tetapanbayaran']);
    $routes->post('tetapan-bayaran', 'Manager\TetapanBayaran::simpan', ['as' => 'manager.tetapanbayaran.simpan']);
    $routes->get('pengguna', 'Manager\Pengguna::index', ['as' => 'manager.pengguna']);
    $routes->post('pengguna', 'Manager\Pengguna::tambah', ['as' => 'manager.pengguna.tambah']);
    $routes->get('pengguna/(:num)', 'Manager\Pengguna::lihat/$1', ['as' => 'manager.pengguna.lihat']);
    $routes->post('pengguna/(:num)', 'Manager\Pengguna::kemaskini/$1', ['as' => 'manager.pengguna.kemaskini']);
    $routes->post('pengguna/(:num)/status', 'Manager\Pengguna::tukarStatus/$1', ['as' => 'manager.pengguna.status']);
    $routes->post('pengguna/(:num)/kata-laluan', 'Manager\Pengguna::setSemulaKataLaluan/$1', ['as' => 'manager.pengguna.katalaluan']);
    $routes->get('pegawai', 'Manager\Pegawai::index', ['as' => 'manager.pegawai']);
    $routes->post('pegawai', 'Manager\Pegawai::tambah', ['as' => 'manager.pegawai.tambah']);
    $routes->get('pegawai/(:num)', 'Manager\Pegawai::lihat/$1', ['as' => 'manager.pegawai.lihat']);
    $routes->post('pegawai/(:num)', 'Manager\Pegawai::kemaskini/$1', ['as' => 'manager.pegawai.kemaskini']);
    $routes->post('pegawai/(:num)/status', 'Manager\Pegawai::tukarStatus/$1', ['as' => 'manager.pegawai.status']);
    $routes->post('pegawai/(:num)/kata-laluan', 'Manager\Pegawai::setSemulaKataLaluan/$1', ['as' => 'manager.pegawai.katalaluan']);
    $routes->get('notis', 'Manager\Notis::index', ['as' => 'manager.notis']);
    $routes->get('notis/baru', 'Manager\Notis::baru', ['as' => 'manager.notis.baru']);
    $routes->post('notis', 'Manager\Notis::simpan', ['as' => 'manager.notis.simpan']);
    $routes->get('notis/(:num)', 'Manager\Notis::ubah/$1', ['as' => 'manager.notis.ubah']);
    $routes->post('notis/(:num)', 'Manager\Notis::simpan/$1', ['as' => 'manager.notis.kemaskini']);
    $routes->post('notis/(:num)/status', 'Manager\Notis::tukarStatus/$1', ['as' => 'manager.notis.status']);
    $routes->post('notis/(:num)/padam', 'Manager\Notis::padam/$1', ['as' => 'manager.notis.padam']);
    $routes->get('kod-bidang', 'Manager\TetapanKodBidang::index', ['as' => 'manager.kodbidang']);
    $routes->get('kod-bidang/(:alpha)', 'Manager\TetapanKodBidang::index/$1', ['as' => 'manager.kodbidang.jenis']);
    $routes->post('kod-bidang/(:alpha)', 'Manager\TetapanKodBidang::simpan/$1', ['as' => 'manager.kodbidang.simpan']);
    $routes->post('kod-bidang/(:alpha)/(:num)/padam', 'Manager\TetapanKodBidang::padam/$1/$2', ['as' => 'manager.kodbidang.padam']);
    $routes->get('negeri-bandar', 'Manager\TetapanLokasi::index', ['as' => 'manager.lokasi']);
    $routes->get('negeri-bandar/(:alpha)', 'Manager\TetapanLokasi::index/$1', ['as' => 'manager.lokasi.jenis']);
    $routes->post('negeri-bandar/(:alpha)', 'Manager\TetapanLokasi::simpan/$1', ['as' => 'manager.lokasi.simpan']);
    $routes->post('negeri-bandar/(:alpha)/(:alphanum)/padam', 'Manager\TetapanLokasi::padam/$1/$2', ['as' => 'manager.lokasi.padam']);
    $routes->get('kaunter', 'Manager\Kaunter::index', ['as' => 'manager.kaunter']);
    $routes->get('kaunter/diterima', 'Manager\Kaunter::diterima', ['as' => 'manager.kaunter.diterima']);
    $routes->get('kaunter/belum-dihantar', 'Manager\Kaunter::belum', ['as' => 'manager.kaunter.belum']);
    $routes->get('kaunter/(:num)', 'Manager\Kaunter::semak/$1', ['as' => 'manager.kaunter.semak']);
    $routes->post('kaunter/(:num)/terima', 'Manager\Kaunter::sahTerima/$1', ['as' => 'manager.kaunter.terima']);
    $routes->get('penyemak', 'Manager\Penyemak::index', ['as' => 'manager.penyemak']);
    $routes->get('penyemak/disemak', 'Manager\Penyemak::disemak', ['as' => 'manager.penyemak.disemak']);
    $routes->get('penyemak/kemas-kini', 'Manager\Penyemak::kemaskini', ['as' => 'manager.penyemak.kemaskini']);
    $routes->get('penyemak/semakan-kemas-kini', 'Manager\Penyemak::semakan', ['as' => 'manager.penyemak.semakan']);
    $routes->get('penyemak/(:num)', 'Manager\Penyemak::lihat/$1', ['as' => 'manager.penyemak.lihat']);
    $routes->get('penyemak/(:num)/dokumen/(:segment)', 'Manager\Penyemak::dokumen/$1/$2', ['as' => 'manager.penyemak.dokumen']);
    $routes->post('penyemak/(:num)/senarai-semak', 'Manager\Penyemak::simpanSemakan/$1', ['as' => 'manager.penyemak.semak']);
    $routes->post('penyemak/(:num)/pihak-ketiga', 'Manager\Penyemak::tambahPihakKetiga/$1', ['as' => 'manager.penyemak.pihakketiga']);
    $routes->post('penyemak/(:num)/pihak-ketiga/(:num)/padam', 'Manager\Penyemak::padamPihakKetiga/$1/$2', ['as' => 'manager.penyemak.pihakketiga.padam']);
    $routes->post('penyemak/(:num)/keputusan', 'Manager\Penyemak::keputusan/$1', ['as' => 'manager.penyemak.keputusan']);
    $routes->get('pelulus', 'Manager\Pelulus::index', ['as' => 'manager.pelulus']);
    $routes->get('pelulus/diluluskan', 'Manager\Pelulus::diluluskan', ['as' => 'manager.pelulus.diluluskan']);
    $routes->get('pelulus/kemas-kini', 'Manager\Pelulus::kemaskini', ['as' => 'manager.pelulus.kemaskini']);
    $routes->get('pelulus/semakan-kemas-kini', 'Manager\Pelulus::semakan', ['as' => 'manager.pelulus.semakan']);
    $routes->get('pelulus/(:num)', 'Manager\Pelulus::lihat/$1', ['as' => 'manager.pelulus.lihat']);
    $routes->get('pelulus/(:num)/dokumen/(:segment)', 'Manager\Pelulus::dokumen/$1/$2', ['as' => 'manager.pelulus.dokumen']);
    $routes->post('pelulus/(:num)/keputusan', 'Manager\Pelulus::keputusan/$1', ['as' => 'manager.pelulus.keputusan']);
    $routes->get('carian', 'Manager\Carian::index', ['as' => 'manager.carian']);
    $routes->get('carian/(:alpha)', 'Manager\Carian::index/$1', ['as' => 'manager.carian.tab']);
    $routes->get('carian/(:alpha)/eksport', 'Manager\Carian::eksport/$1', ['as' => 'manager.carian.eksport']);
    $routes->get('semakan-data', 'Manager\SemakanData::index', ['as' => 'manager.semakandata']);
    $routes->get('semakan-data/(:num)', 'Manager\SemakanData::semak/$1', ['as' => 'manager.semakandata.semak']);
    $routes->get('semakan-data/pengguna', 'Manager\SemakanData::cariPengguna', ['as' => 'manager.semakandata.pengguna']);
    $routes->post('semakan-data/(:num)/pengguna', 'Manager\SemakanData::tetapkanPengguna/$1', ['as' => 'manager.semakandata.tetapkan']);
    $routes->post('semakan-data/(:num)/status', 'Manager\SemakanData::setStatus/$1', ['as' => 'manager.semakandata.status']);
    $routes->post('semakan-data/(:num)/tamat-tempoh', 'Manager\SemakanData::tamatTempoh/$1', ['as' => 'manager.semakandata.tamat']);
    $routes->get('syarikat', 'Manager\SenaraiSyarikat::index', ['as' => 'manager.syarikat']);
    $routes->get('syarikat/(:num)', 'Manager\SenaraiSyarikat::lihat/$1', ['as' => 'manager.syarikat.lihat']);
    $routes->get('syarikat/(:num)/dokumen/(:segment)', 'Manager\SenaraiSyarikat::dokumen/$1/$2', ['as' => 'manager.syarikat.dokumen']);
    $routes->get('syarikat/(:num)/cetak-sijil', 'Manager\SenaraiSyarikat::cetakSijil/$1', ['as' => 'manager.syarikat.cetak.sijil']);
    $routes->get('syarikat/(:num)/cetak-permohonan', 'Manager\SenaraiSyarikat::cetakPermohonan/$1', ['as' => 'manager.syarikat.cetak.permohonan']);
    $routes->get('syarikat/(:alpha)', 'Manager\SenaraiSyarikat::index/$1', ['as' => 'manager.syarikat.tab']);
    $routes->get('tiket', 'Manager\TiketBantuan::index', ['as' => 'manager.tiket']);
    $routes->get('tiket/(:num)', 'Manager\TiketBantuan::lihat/$1', ['as' => 'manager.tiket.lihat']);
    $routes->post('tiket/(:num)/balas', 'Manager\TiketBantuan::balas/$1', ['as' => 'manager.tiket.balas']);
    $routes->post('tiket/(:num)/status', 'Manager\TiketBantuan::status/$1', ['as' => 'manager.tiket.status']);
    $routes->post('tiket/(:num)/jabatan', 'Manager\TiketBantuan::jabatan/$1', ['as' => 'manager.tiket.jabatan']);
    $routes->post('tiket/(:num)/nota', 'Manager\TiketBantuan::nota/$1', ['as' => 'manager.tiket.nota']);
    $routes->get('tiket/(:num)/lampiran/(:num)', 'Manager\TiketBantuan::lampiran/$1/$2', ['as' => 'manager.tiket.lampiran']);
    $routes->get('tiket/(:num)/balasan/(:num)/lampiran/(:num)', 'Manager\TiketBantuan::lampiranBalasan/$1/$2/$3', ['as' => 'manager.tiket.lampiran.balasan']);
    $routes->get('tetapan-sistem', 'Manager\TetapanSistem::index', ['as' => 'manager.tetapansistem']);
    $routes->post('tetapan-sistem', 'Manager\TetapanSistem::simpan', ['as' => 'manager.tetapansistem.simpan']);
    $routes->post('tetapan-sistem/tamat-tempoh', 'Manager\TetapanSistem::tamatTempoh', ['as' => 'manager.tetapansistem.tamat']);
    $routes->post('tetapan-sistem/tamatkan-sesi', 'Manager\TetapanSistem::tamatkanSesi', ['as' => 'manager.tetapansistem.sesi']);
    $routes->post('tetapan-sistem/tukar-kata-laluan', 'Manager\TetapanSistem::paksaKataLaluan', ['as' => 'manager.tetapansistem.katalaluan']);
    $routes->get('tetapan-smtp', 'Manager\TetapanSmtp::index', ['as' => 'manager.tetapansmtp']);
    $routes->post('tetapan-smtp', 'Manager\TetapanSmtp::simpan', ['as' => 'manager.tetapansmtp.simpan']);
    $routes->post('tetapan-smtp/uji', 'Manager\TetapanSmtp::uji', ['as' => 'manager.tetapansmtp.uji']);
    $routes->get('templat-emel', 'Manager\TemplatEmel::index', ['as' => 'manager.templatemel']);
    $routes->get('templat-emel/(:segment)', 'Manager\TemplatEmel::index/$1', ['as' => 'manager.templatemel.pilih']);
    $routes->post('templat-emel/(:segment)', 'Manager\TemplatEmel::simpan/$1', ['as' => 'manager.templatemel.simpan']);
    $routes->post('templat-emel/(:segment)/asal', 'Manager\TemplatEmel::pulihAsal/$1', ['as' => 'manager.templatemel.asal']);
    $routes->get('one-off', 'Manager\OneOff::index', ['as' => 'manager.oneoff']);
    $routes->get('one-off/baru', 'Manager\OneOff::baru', ['as' => 'manager.oneoff.baru']);
    $routes->post('one-off', 'Manager\OneOff::simpan', ['as' => 'manager.oneoff.simpan']);
    $routes->get('one-off/kelulusan', 'Manager\OneOff::kelulusan', ['as' => 'manager.oneoff.kelulusan']);
    $routes->get('one-off/(:num)', 'Manager\OneOff::lihat/$1', ['as' => 'manager.oneoff.lihat']);
    $routes->get('one-off/(:num)/ubah', 'Manager\OneOff::ubah/$1', ['as' => 'manager.oneoff.ubah']);
    $routes->post('one-off/(:num)', 'Manager\OneOff::simpan/$1', ['as' => 'manager.oneoff.kemaskini']);
    $routes->post('one-off/(:num)/keputusan', 'Manager\OneOff::putuskan/$1', ['as' => 'manager.oneoff.keputusan']);
    $routes->get('log-sistem', 'Manager\LogSistem::index', ['as' => 'manager.logsistem']);
    $routes->get('log-sistem/(:num)', 'Manager\LogSistem::lihat/$1', ['as' => 'manager.logsistem.lihat']);
});
$routes->post('manager/log-keluar', 'Manager\Auth::logout', ['as' => 'manager.logout']);
