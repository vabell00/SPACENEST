<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('index.php', 'Home::index');

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attemptLogin');
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::attemptRegister');
$routes->get('lupa_password', 'Auth::forgotPassword');
$routes->post('lupa_password', 'Auth::attemptForgotPassword');
$routes->get('lupa-password', 'Auth::forgotPassword');
$routes->post('lupa-password', 'Auth::attemptForgotPassword');
$routes->get('logout', 'Auth::logout');

$routes->get('dashboard', 'Dashboard::index');
$routes->get('admin/dashboard', 'Admin::dashboard');
$routes->post('admin/dashboard/update-status', 'Admin::updateStatus');
$routes->get('admin/invite', 'AdminInvite::index');
$routes->post('admin/invite', 'AdminInvite::generate');

$routes->get('laporan/buat', 'Laporan::buat');
$routes->post('laporan/buat', 'Laporan::simpan');
$routes->get('laporan/daftar', 'Laporan::daftar');
$routes->get('laporan/detail/(:num)', 'Laporan::detail/$1');
$routes->get('laporan/detail', 'Laporan::detail');

$routes->get('panduan', 'Panduan::index');
$routes->get('profil', 'Profil::index');
$routes->post('profil/simpan', 'Profil::simpan');
$routes->post('profil/avatar', 'Profil::avatar');
$routes->post('profil/avatar/hapus', 'Profil::hapusAvatar');
