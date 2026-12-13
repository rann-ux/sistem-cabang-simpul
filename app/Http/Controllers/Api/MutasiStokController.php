<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\MutasiStok;
use App\Models\Stok;
use App\Services\IntegrasiPusatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MutasiStokController extends Controller
{
    public function index(Request $request)
    {
        $query = MutasiStok::with(['stok.produk', 'stok.cabang', 'karyawan'])
            ->orderByDesc('id_mutasi');

        $idCabang = $request->attributes->get('id_cabang') ?? $request->query('id_cabang');
        if ($idCabang !== null) {
            $query->whereHas('stok', fn ($q) => $q->where('id_cabang', (int) $idCabang));
        }

        return response()->json([
            'message' => 'Riwayat mutasi stok berhasil diambil.',
            'data' => $query->get(),
        ], 200);
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_cabang' => 'required|integer|exists:cabang,id_cabang',
            'id_produk' => 'required|integer|exists:produk,id_produk',
            'id_karyawan' => 'required|integer|exists:karyawan,id_karyawan',
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|integer|min:1',
            'tanggal' => 'sometimes|date',
            'referensi_dokumen' => 'nullable|string|max:50',
        ]);

        $tanggal = $validated['tanggal'] ?? now()->toDateString();

        $result = DB::transaction(function () use ($validated, $tanggal) {

            $karyawanesuai = Karyawan::where('id_karyawan', $validated['id_karyawan'])
                ->where('id_cabang', $validated['id_cabang'])
                ->where('status', 'aktif')
                ->exists();

            if (!$karyawanesuai) {
                throw ValidationException::withMessages([
                    'id_karyawan' => 'Karyawan tidak aktif atau tidak terdaftar pada cabang yang dipilih.',
                ]);
            }

            $stok = Stok::where('id_cabang', $validated['id_cabang'])
                ->where('id_produk', $validated['id_produk'])
                ->lockForUpdate()
                ->first();

            if (!$stok) {
                throw ValidationException::withMessages([
                    'id_produk' => 'Stok produk tidak ditemukan pada cabang ini.',
                ]);
            }

            if (
                $validated['jenis'] === 'keluar' &&
                $stok->jumlah < $validated['jumlah']
            ) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok tidak mencukupi. Stok tersedia: ' . $stok->jumlah,
                ]);
            }

            if ($validated['jenis'] === 'masuk') {
                $stok->jumlah += $validated['jumlah'];
            } else {
                $stok->jumlah -= $validated['jumlah'];
            }

            $stok->tgl_update = $tanggal;
            $stok->save();

            $mutasi = MutasiStok::create([
                'id_stok' => $stok->id_stok,
                'id_karyawan' => $validated['id_karyawan'],
                'jenis' => $validated['jenis'],
                'jumlah' => $validated['jumlah'],
                'tanggal' => $tanggal,
                'referensi_dokumen' => $validated['referensi_dokumen'] ?? null,
            ]);

            return $mutasi->load([
                'stok.cabang',
                'stok.produk',
                'karyawan',
            ]);
        });

        return response()->json([
            'message' => 'Mutasi stok berhasil dicatat dan stok berhasil diperbarui.',
            'data' => $result,
        ], 201);
    }

    // B4: Cek saldo stok cabang aktual
    public function saldo(Request $request)
    {
        $query = Stok::with(['produk', 'cabang']);

        if ($request->filled('id_produk')) {
            $query->where('id_produk', $request->id_produk);
        }

        if ($request->filled('id_cabang')) {
            $query->where('id_cabang', $request->id_cabang);
        } elseif ($request->attributes->get('karyawan')) {
            // Jika id_cabang tidak dikirim, otomatis filter berdasarkan cabang karyawan yang login
            $query->where('id_cabang', $request->attributes->get('karyawan')->id_cabang);
        }

        $data = $query->get()->map(function ($item) {
            $item->peringatan_minimum = $item->jumlah <= $item->batas_minimum;
            return $item;
        });

        if ($request->filled('id_produk') && $data->isEmpty()) {
            return response()->json(['message' => 'Data stok produk tidak ditemukan.'], 404);
        }

        return response()->json([
            'message' => 'Data stok berhasil diambil.',
            'data' => $data,
        ]);
    }

    // A8: Cek ketersediaan stok di cabang lain via M7
    public function antarcabang(Request $request, IntegrasiPusatService $integrasi)
    {
        $request->validate([
            'id_produk' => 'required|integer|exists:produk,id_produk',
        ]);

        try {
            $hasil = $integrasi->cekStokAntarcabang((int) $request->id_produk);

            return response()->json([
                'message' => 'Data stok antarcabang berhasil diambil.',
                'data' => $hasil['data'] ?? $hasil,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }
    }
}