<?php

use App\Http\Controllers\Web\SimpulWebController;
use Illuminate\Support\Facades\Route;

// Autentikasi
Route::get('/login', [SimpulWebController::class, 'showLogin'])->name('login');
Route::post('/login', [SimpulWebController::class, 'login'])->name('login.post');
Route::post('/logout', [SimpulWebController::class, 'logout'])->name('logout');

Route::middleware('simpul.auth')->group(function () {
    Route::post('/cabang/switch', [SimpulWebController::class, 'switchCabang'])->name('cabang.switch');

    // Halaman Utama & Modul Cabang
    Route::get('/', [SimpulWebController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard', [SimpulWebController::class, 'dashboard'])->name('simpul.dashboard');

    Route::get('/master', [SimpulWebController::class, 'master'])->name('master');
    Route::get('/produk-promo-pelanggan', [SimpulWebController::class, 'master'])->name('produk-promo-pelanggan');
    Route::post('/master/pelanggan', [SimpulWebController::class, 'storePelanggan'])->name('pelanggan.store');

    Route::get('/stok', [SimpulWebController::class, 'stok'])->name('stok');
    Route::get('/stok-gudang', [SimpulWebController::class, 'stok'])->name('stok-gudang');
    Route::post('/stok/terima', [SimpulWebController::class, 'konfirmasiTerima'])->name('stok.terima');

    Route::get('/penjualan', [SimpulWebController::class, 'penjualan'])->name('penjualan');
    Route::get('/penjualan-faktur', [SimpulWebController::class, 'penjualan'])->name('penjualan-faktur');
    Route::post('/penjualan/faktur', [SimpulWebController::class, 'storeFaktur'])->name('faktur.store');
    Route::post('/penjualan/pembayaran', [SimpulWebController::class, 'storePembayaran'])->name('pembayaran.store');

    Route::get('/keuangan', [SimpulWebController::class, 'keuangan'])->name('keuangan');
    Route::get('/kas-laporan', [SimpulWebController::class, 'keuangan'])->name('kas-laporan');
    Route::post('/keuangan/kas', [SimpulWebController::class, 'storeKas'])->name('kas.store');
    Route::post('/keuangan/kirim-pusat', [SimpulWebController::class, 'kirimLaporanHarian'])->name('laporan.kirim');

    Route::get('/integrasi', [SimpulWebController::class, 'integrasi'])->name('integrasi');
    Route::get('/integrasi-pusat', [SimpulWebController::class, 'integrasi'])->name('integrasi-pusat');
    Route::post('/integrasi/toggle', [SimpulWebController::class, 'toggleKoneksi'])->name('integrasi.toggle');
    Route::post('/integrasi/sync/{tipe}', [SimpulWebController::class, 'syncPusat'])->name('integrasi.sync');

    // Sistem Pusat Tiruan
    Route::get('/pusat', [SimpulWebController::class, 'pusat'])->name('pusat');
    Route::get('/pantau-pusat', [SimpulWebController::class, 'pusat'])->name('pantau-pusat');
    Route::post('/pusat/cek-pembayaran/{idBayar}', [SimpulWebController::class, 'tandaiDicekPusat'])->name('pusat.cek-pembayaran');
    Route::post('/pusat/kirim-barang', [SimpulWebController::class, 'pusatKirimBarang'])->name('pusat.kirim-barang');
    Route::get('/pusat/promo', [SimpulWebController::class, 'promoPusat'])->name('pusat.promo.index');
    Route::post('/pusat/promo', [SimpulWebController::class, 'storePromo'])->name('pusat.promo.store');
    Route::post('/pusat/promo/{idPromo}/toggle', [SimpulWebController::class, 'togglePromoStatus'])->name('pusat.promo.toggle');
});