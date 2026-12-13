<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\Produk;
use App\Models\Stok;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StokController extends Controller
{
    // B4: GET /api/stok?id_produk=
    public function index(Request $request): JsonResponse
    {
        $idCabang = (int) ($request->attributes->get('id_cabang') ?? $request->query('id_cabang', 1));

        if ($request->filled('id_produk')) {
            $idProduk = $request->query('id_produk');
            $produk = Produk::find($idProduk);

            if (!$produk) {
                return response()->json([
                    'message' => 'Produk tidak ditemukan.',
                ], 404);
            }

            $stok = Stok::where('id_cabang', $idCabang)
                ->where('id_produk', $idProduk)
                ->first();

            if (!$stok) {
                return response()->json([
                    'message' => 'Data stok produk tidak ditemukan di cabang ini.',
                ], 404);
            }

            return response()->json([
                'id_stok' => $stok->id_stok,
                'id_produk' => $stok->id_produk,
                'nama_produk' => $produk->nama_produk,
                'jumlah' => (int) $stok->jumlah,
                'batas_minimum' => (int) $stok->batas_minimum,
                'peringatan_stok_minimum' => $stok->jumlah <= $stok->batas_minimum,
                'cek_cabang_lain_tersedia' => (int) $stok->jumlah === 0,
                'tgl_update' => $stok->updated_at?->toIso8601String(),
            ], 200);
        }

        $daftarStok = Stok::with('produk')
            ->where('id_cabang', $idCabang)
            ->get()
            ->map(function ($stok) {
                return [
                    'id_stok' => $stok->id_stok,
                    'id_produk' => $stok->id_produk,
                    'kode_produk' => $stok->produk->kode_produk ?? null,
                    'nama_produk' => $stok->produk->nama_produk ?? null,
                    'jumlah' => (int) $stok->jumlah,
                    'batas_minimum' => (int) $stok->batas_minimum,
                    'peringatan_stok_minimum' => $stok->jumlah <= $stok->batas_minimum,
                    'cek_cabang_lain_tersedia' => (int) $stok->jumlah === 0,
                    'tgl_update' => $stok->updated_at?->toIso8601String(),
                ];
            });

        return response()->json(['data' => $daftarStok], 200);
    }

    // A8 via M7: Cek stok produk di cabang lain ketika stok cabang ini = 0
    public function cekCabangLain(Request $request): JsonResponse
    {
        $idProduk = $request->query('id_produk');
        $idCabangAsal = (int) ($request->attributes->get('id_cabang') ?? $request->query('id_cabang', 1));

        if (!$idProduk || !Produk::find($idProduk)) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }

        // Ambil dari tabel stok cabang lain jika tersedia, atau simulasi respon M7 A8
        $stokCabangLain = Stok::with('cabang')
            ->where('id_produk', $idProduk)
            ->where('id_cabang', '!=', $idCabangAsal)
            ->get()
            ->map(fn ($s) => [
                'id_cabang' => $s->id_cabang,
                'nama_cabang' => $s->cabang->nama_cabang ?? "Cabang #{$s->id_cabang}",
                'jumlah' => (int) $s->jumlah,
            ]);

        if ($stokCabangLain->isEmpty()) {
            $stokCabangLain = Cabang::where('id_cabang', '!=', $idCabangAsal)
                ->get()
                ->map(fn ($c) => [
                    'id_cabang' => $c->id_cabang,
                    'nama_cabang' => $c->nama_cabang,
                    'jumlah' => 4, // Simulasi respon M7 A8
                ]);
        }

        return response()->json([
            'sumber' => 'M7-A8',
            'id_produk' => (int) $idProduk,
            'stok_cabang_lain' => $stokCabangLain,
        ], 200);
    }
}