<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Root & Authentication (UI-01)
$routes->get('/', 'Auth::index');
$routes->get('login', 'Auth::loginCustomer');
$routes->get('login/internal', 'Auth::loginInternal');
$routes->post('login', 'Auth::attemptLogin');
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::attemptRegister');
$routes->post('logout', 'Auth::logout');

// Customer (UI-02, UI-03, UI-04, UI-05)
$routes->group('customer', ['filter' => 'role:Customer'], static function ($routes) {
    $routes->get('jadwal', 'Customer::jadwal');
    $routes->get('pesan', 'Customer::pesan');
    $routes->post('pesan', 'Customer::storeBooking');
    $routes->get('pembayaran', 'Customer::pembayaran');
    $routes->post('pembayaran', 'Customer::processPayment');
    $routes->post('pembayaran/cancel', 'Customer::cancelOrder');
    $routes->get('tiket/(:segment)', 'Customer::printTicket/$1');
    $routes->get('qr/(:segment)', 'Customer::qrImage/$1');
});

// Kasir (UI-05, UI-06)
$routes->group('kasir', ['filter' => 'role:Kasir'], static function ($routes) {
    $routes->get('pembayaran', 'Kasir::pembayaran');
    $routes->post('pembayaran/confirm', 'Kasir::confirmPayment');
    $routes->get('walkin', 'Kasir::walkin');
    $routes->post('walkin', 'Kasir::processWalkin');
    $routes->get('tiket/(:segment)', 'Kasir::printTicket/$1');
    $routes->get('qr/(:segment)', 'Kasir::qrImage/$1');
});

// Rink Operator (UI-07, UI-08)
$routes->group('rink-operator', ['filter' => 'role:Rink Operator'], static function ($routes) {
    $routes->get('validasi', 'RinkOperator::validasi');
    $routes->post('validasi', 'RinkOperator::processValidasi');
    $routes->get('sepatu', 'RinkOperator::sepatu');
    $routes->post('sepatu', 'RinkOperator::processSepatu');
});

// SPV Operasional (UI-09)
$routes->group('spv-operasional', ['filter' => 'role:SPV Operasional'], static function ($routes) {
    $routes->get('rekap', 'SpvOperasional::rekap');
    $routes->post('rekap/verify', 'SpvOperasional::verify');
});

// Manager (UI-10, UI-11/FR-09, UI-12, UI-13, UI-14)
$routes->group('manager', ['filter' => 'role:Manager'], static function ($routes) {
    $routes->get('jadwal', 'Manager::jadwal');
    $routes->post('jadwal', 'Manager::updateJadwal');

    $routes->get('pengguna', 'Manager::pengguna');
    $routes->get('pengguna/tambah', 'Manager::tambahPengguna');
    $routes->post('pengguna/tambah', 'Manager::storePengguna');
    $routes->get('pengguna/edit/(:segment)', 'Manager::editPengguna/$1');
    $routes->post('pengguna/edit/(:segment)', 'Manager::updatePengguna/$1');
    $routes->post('pengguna/toggle-status/(:segment)', 'Manager::togglePenggunaStatus/$1');
    $routes->post('pengguna/reset-password/(:segment)', 'Manager::resetPenggunaPassword/$1');

    $routes->get('harga', 'Manager::harga');
    $routes->post('harga', 'Manager::updateHarga');

    $routes->get('inventaris', 'Manager::inventaris');
    $routes->post('inventaris', 'Manager::updateInventaris');

    $routes->get('laporan', 'Manager::laporan');
    $routes->post('laporan/verify', 'Manager::verifyLaporan');
});

// Owner (UI-15)
$routes->group('owner', ['filter' => 'role:Owner'], static function ($routes) {
    $routes->get('laporan', 'Owner::laporan');
});
