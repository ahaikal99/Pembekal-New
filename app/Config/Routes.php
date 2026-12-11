<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index', ['as' => 'landing']);
$routes->post('semak-status', 'SemakStatus::semak', ['as' => 'semak.status']);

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

    // Permohonan (selepas syarikat didaftarkan)
    $routes->get('permohonan/(:num)', 'Pemohon\Permohonan::index/$1', ['as' => 'pemohon.permohonan']);
});
$routes->post('log-keluar', 'Pemohon\Auth::logout', ['as' => 'pemohon.logout']);

// ---------------------------------------------------------------------------
// Portal Pegawai (manager)
// ---------------------------------------------------------------------------
$routes->group('manager', static function (RouteCollection $routes): void {
    $routes->get('/', 'Home::akanDatang/manager', ['as' => 'manager.home']);
});
