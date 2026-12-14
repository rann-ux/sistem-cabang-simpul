<?php

use App\Http\Controllers\Api\CabangController;
use App\Http\Controllers\Api\FakturController;
use App\Http\Controllers\Api\KasController;
use App\Http\Controllers\Api\LaporanHarianController;
use App\Http\Controllers\Api\MutasiStokController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\PenerimaanBarangController;
use App\Http\Controllers\Api\SinkronisasiMasterDataController;
use App\Http\Controllers\Api\StokController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Sistem Informasi Cabang (SIMPUL)
|--------------------------------------------------------------------------
| Seluruh komunikasi data terenkripsi melalui HTTPS, menggunakan format JSON,
| diautentikasi dengan OAuth 2.0 / OpenID Connect (Keycloak) untuk pengguna
| cabang dan Service Token untuk integrasi terpusat.
*/

Route::prefix('v1')->group(function () {
    // Health check ringan
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'service' => 'SIMPUL Cabang API',
            'timestamp' => now()->toIso8601String(),
        ]);
    });

    // =========================================================================
    // ENDPOINT PENGGUNA CABANG (Diautentikasi via Keycloak OAuth2 / OIDC)
    // =========================================================================
    Route::middleware('keycloak.auth')->group(function () {
        // Data referensi cabang, produk, & promo
        Route::get('/cabang', [CabangController::class, 'index']);
        Route::get('/produk', [SinkronisasiMasterDataController::class, 'daftarProduk']);
        Route::get('/promo', [SinkronisasiMasterDataController::class, 'daftarPromo']);

        // Pelanggan Cabang
        Route::get('/pelanggan', [PelangganController::class, 'index']);
        Route::post('/pelanggan', [PelangganController::class, 'store'])
            ->middleware('role:admin_cabang,sales_cabang');

        // Saldo Stok & Riwayat Mutasi
        Route::get('/stok', [StokController::class, 'index']);
        Route::get('/mutasi-stok', [MutasiStokController::class, 'index']);

        // Penerimaan Barang dari Pusat
        Route::get('/penerimaan-barang', [PenerimaanBarangController::class, 'index']);
        Route::post('/penerimaan-barang/konfirmasi', [PenerimaanBarangController::class, 'konfirmasi'])
            ->middleware('role:gudang_cabang,admin_cabang');

        // Faktur Penjualan & PO Pengantaran
        Route::get('/faktur', [FakturController::class, 'index']);
        Route::post('/faktur', [FakturController::class, 'store'])
            ->middleware('role:sales_cabang');

        // Pembayaran Pelanggan, Verifikasi Sales & Cek Pusat
        Route::get('/pembayaran', [PembayaranController::class, 'index']);
        Route::post('/pembayaran', [PembayaranController::class, 'store'])
            ->middleware('role:sales_cabang');
        Route::post('/faktur/{id}/pembayaran', [PembayaranController::class, 'store'])
            ->middleware('role:sales_cabang');
        Route::patch('/pembayaran/{id}/verifikasi-sales', [PembayaranController::class, 'verifySales'])
            ->middleware('role:sales_cabang');

        // Buku Kas Cabang
        Route::get('/kas', [KasController::class, 'index']);
        Route::post('/kas', [KasController::class, 'store'])
            ->middleware('role:admin_cabang');

        // Penyusunan & Pengiriman Laporan Harian ke Pusat
        Route::get('/laporan-harian/preview', [LaporanHarianController::class, 'preview'])
            ->middleware('role:admin_cabang,manajer_cabang');
        Route::post('/laporan-harian/kirim', [LaporanHarianController::class, 'kirimKePusat'])
            ->middleware('role:admin_cabang');

        // Pengecekan stok antar-cabang & sinkronisasi master data dari pusat
        Route::get('/pusat/stok-antarcabang', [SinkronisasiMasterDataController::class, 'cekStokAntarCabang']);
        Route::post('/pusat/sinkron-master', [SinkronisasiMasterDataController::class, 'sinkronDariPusat'])
            ->middleware('role:admin_cabang');
    });

    // =========================================================================
    // ENDPOINT INTEGRASI ANTAR-LAYANAN TERPUSAT (Diautentikasi via Service Token)
    // =========================================================================
    Route::prefix('m7')->middleware('m7.token')->group(function () {
        // Sinkronisasi pembaruan katalog produk & promo dari pusat ke cabang
        Route::post('/master-data/sync', [SinkronisasiMasterDataController::class, 'terimaPushDariPusat']);

        // Pembaruan status verifikasi pembayaran oleh pusat
        Route::patch('/pembayaran/{id_bayar}/cek-pusat', [PembayaranController::class, 'cekPusat']);

        // Pencatatan pengiriman stok dari pusat ke cabang
        Route::post('/kiriman-pusat', [PenerimaanBarangController::class, 'catatKirimanPusat']);
    });
});