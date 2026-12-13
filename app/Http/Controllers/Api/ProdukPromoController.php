<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\Promo;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class ProdukPromoController extends Controller
{
    // B14: GET /api/v1/produk
    public function indexProduk(): JsonResponse
    {
        $produk = Produk::select('id_produk', 'kode_produk', 'nama_produk', 'kategori', 'harga', 'masa_garansi', 'satuan')
            ->orderBy('kode_produk')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $produk,
        ], 200);
    }

    // Detail Produk: GET /api/v1/produk/{id}
    public function showProduk(int $id): JsonResponse
    {
        $produk = Produk::findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $produk,
        ], 200);
    }

    // B15: GET /api/v1/promo (hanya status aktif & dalam rentang tanggal berlaku)
    public function indexPromo(): JsonResponse
    {
        $today = Carbon::today()->toDateString();

        $promo = Promo::where('status', 'aktif')
            ->whereDate('tgl_mulai', '<=', $today)
            ->whereDate('tgl_selesai', '>=', $today)
            ->select('id_promo', 'kode_promo', 'nama_promo', 'deskripsi', 'jenis_potongan', 'nilai', 'tgl_mulai', 'tgl_selesai', 'status')
            ->orderBy('tgl_selesai')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $promo,
        ], 200);
    }

    // Detail Promo: GET /api/v1/promo/{id}
    public function showPromo(int $id): JsonResponse
    {
        $promo = Promo::findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $promo,
        ], 200);
    }
}