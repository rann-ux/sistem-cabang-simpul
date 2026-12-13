<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CabangController;
use App\Http\Controllers\Api\FakturController;
use App\Http\Controllers\Api\KasController;
use App\Http\Controllers\Api\LaporanHarianController;
use App\Http\Controllers\Api\MutasiStokController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\PenerimaanBarangController;
use App\Http\Controllers\Api\ProdukPromoController;
use App\Http\Controllers\Api\SinkronisasiMasterDataController;
use App\Http\Controllers\Api\StokController;

/*
|--------------------------------------------------------------------------
| Jalur Integrasi Pusat <-> Cabang via M7 (Token Layanan) - US-08
|--------------------------------------------------------------------------
*/
Route::middleware(['m7.service'])->group(function () {
    // A9: Konfirmasi pengecekan pembayaran oleh Admin Pusat
    Route::patch('/pembayaran/{id}/cek-pusat', [PembayaranController::class, 'cekPusat']);
    Route::post('/pusat/cek-pembayaran/{id}', [PembayaranController::class, 'cekPusat']);

    // A4 & A5: Sinkronisasi Master Produk & Promo dari Pusat
    Route::post('/sinkronisasi/produk', [SinkronisasiMasterDataController::class, 'syncProduk']);
    Route::post('/sinkronisasi/promo', [SinkronisasiMasterDataController::class, 'syncPromo']);
});

/*
|--------------------------------------------------------------------------
| API Cabang (Wajib Autentikasi Pengguna)
|--------------------------------------------------------------------------
*/
Route::middleware(['keycloak'])->group(function () {

    // US-01: Daftar Produk (B14) & Promo Aktif (B15) - Read Only, Semua Role Cabang
    Route::middleware(['role:sales_cabang,gudang_cabang,admin_cabang,manajer_cabang'])->group(function () {
        Route::get('/produk', [ProdukPromoController::class, 'indexProduk']);
        Route::get('/promo', [ProdukPromoController::class, 'indexPromo']);
    });

    // US-02: Pelanggan (B12 Lihat Semua Role, B13 Tambah Hanya Admin Cabang)
    Route::get('/pelanggan', [PelangganController::class, 'index'])
        ->middleware('role:sales_cabang,gudang_cabang,admin_cabang,manajer_cabang');
    Route::post('/pelanggan', [PelangganController::class, 'store'])
        ->middleware('role:admin_cabang');

    // US-03: Penerimaan Barang dari Pusat (Hanya Petugas Gudang)
    Route::middleware(['role:gudang_cabang'])->group(function () {
        Route::get('/penerimaan-barang', [PenerimaanBarangController::class, 'index']);
        Route::post('/penerimaan-barang', [PenerimaanBarangController::class, 'store']);
        Route::get('/pengiriman-pusat', [PenerimaanBarangController::class, 'pengirimanPusat']);
    });

    // US-04: Cek Saldo Stok Cabang (B4) & Stok Cabang Lain (A8)
    Route::middleware(['role:sales_cabang,gudang_cabang,admin_cabang,manajer_cabang'])->group(function () {
        Route::get('/stok', [StokController::class, 'index']);
        Route::get('/stok/cabang-lain', [StokController::class, 'cekCabangLain']);
        Route::get('/mutasi-stok', [MutasiStokController::class, 'index']);
    });

    // US-05: Faktur Penjualan (B1 Buat Hanya Sales, B2 Lihat Semua Role Terkait)
    Route::get('/faktur', [FakturController::class, 'index'])
        ->middleware('role:sales_cabang,admin_cabang,manajer_cabang,gudang_cabang');
    Route::get('/faktur/{id}', [FakturController::class, 'show'])
        ->middleware('role:sales_cabang,admin_cabang,manajer_cabang,gudang_cabang');
    Route::post('/faktur', [FakturController::class, 'store'])
        ->middleware('role:sales_cabang');

    // US-06: Pembayaran Faktur (B3 Catat Hanya Sales, Lihat Admin & Manajer)
    Route::get('/pembayaran', [PembayaranController::class, 'index'])
        ->middleware('role:sales_cabang,admin_cabang,manajer_cabang');
    Route::post('/faktur/{id}/pembayaran', [PembayaranController::class, 'store'])
        ->middleware('role:sales_cabang');
    Route::patch('/pembayaran/{id}/verifikasi-sales', [PembayaranController::class, 'verifySales'])
        ->middleware('role:sales_cabang');

    // US-07: Kas Keluar/Setoran (B9) & Laporan Harian (B10)
    Route::middleware(['role:admin_cabang,manajer_cabang'])->group(function () {
        Route::get('/kas', [KasController::class, 'index']);
        Route::get('/laporan/harian', [LaporanHarianController::class, 'index']);
    });
    Route::post('/kas', [KasController::class, 'store'])
        ->middleware('role:admin_cabang');

    // US-08: Pengiriman Laporan & Sinkronisasi ke Pusat (A1, A4, A5)
    Route::middleware(['role:admin_cabang'])->group(function () {
        Route::post('/laporan/{id}/kirim-pusat', [LaporanHarianController::class, 'kirim']);
        Route::post('/integrasi/tarik-produk', [SinkronisasiMasterDataController::class, 'tarikProdukDariPusat']);
        Route::post('/integrasi/tarik-promo', [SinkronisasiMasterDataController::class, 'tarikPromoDariPusat']);
    });

    Route::get('/cabang', [CabangController::class, 'index']);
});