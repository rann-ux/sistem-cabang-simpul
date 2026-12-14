<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KasTransaksi;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\IntegrasiPusatService;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class KasController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'id_cabang' => 'sometimes|integer|exists:cabang,id_cabang',
            'tanggal' => 'sometimes|date',
            'jenis' => 'sometimes|in:masuk,keluar,setoran',
        ]);

        $query = KasTransaksi::with(['cabang', 'karyawan', 'faktur'])
            ->orderByDesc('tanggal');

        $idCabang = $validated['id_cabang'] ?? $request->attributes->get('id_cabang');
        if ($idCabang !== null) {
            $query->where('id_cabang', (int) $idCabang);
        }

        if (isset($validated['tanggal'])) {
            $query->whereDate('tanggal', $validated['tanggal']);
        }

        if (isset($validated['jenis'])) {
            $query->where('jenis', $validated['jenis']);
        }

        return response()->json([
            'message' => 'Daftar transaksi kas berhasil diambil.',
            'data' => $query->get(),
        ], 200);
    }

    public function show(int $id)
    {
        $kas = \App\Models\KasTransaksi::with(['cabang', 'karyawan', 'faktur'])
            ->findOrFail($id);

        return response()->json([
            'message' => 'Detail transaksi kas berhasil diambil.',
            'data' => $kas,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_cabang' => 'required|integer|exists:cabang,id_cabang',
            'id_karyawan' => 'required|integer|exists:karyawan,id_karyawan',
            'jenis' => 'required|in:masuk,keluar,setoran',
            'jumlah' => 'required|numeric|gt:0',
            'tanggal' => 'sometimes|required|date',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $karyawan = Karyawan::where(
            'id_karyawan',
            $validated['id_karyawan']
        )
            ->where('id_cabang', $validated['id_cabang'])
            ->where('status', 'aktif')
            ->first();

        if (!$karyawan) {
            return response()->json([
                'message' => 'Karyawan tidak aktif atau bukan bagian dari cabang tersebut.',
            ], 422);
        }

        // Simpan transaksi kas ke database cabang.
        $transaksi = DB::transaction(function () use ($validated) {
            return KasTransaksi::create([
                'id_cabang' => $validated['id_cabang'],
                'id_karyawan' => $validated['id_karyawan'],
                'id_faktur' => null,
                'tanggal' => $validated['tanggal'] ?? now(),
                'jenis' => $validated['jenis'],
                'jumlah' => $validated['jumlah'],
                'keterangan' => $validated['keterangan'] ?? null,
            ]);
        });

        // Kirim transaksi kas ke sistem pusat setelah transaksi lokal berhasil.
        $statusSinkronisasi = 'berhasil';
        $responsPusat = null;

        try {
            $responsPusat = app(IntegrasiPusatService::class)->kirimKas([
                'id_kas' => $transaksi->id_kas,
                'id_cabang' => $transaksi->id_cabang,
                'id_karyawan' => $transaksi->id_karyawan,
                'id_faktur' => $transaksi->id_faktur,
                'jenis' => $transaksi->jenis,
                'jumlah' => $transaksi->jumlah,
                'tanggal' => $transaksi->tanggal->toDateTimeString(),
                'keterangan' => $transaksi->keterangan,
            ]);
        } catch (RuntimeException $e) {
            $statusSinkronisasi = 'gagal';

            Log::warning('Sinkronisasi transaksi kas ke pusat gagal.', [
                'id_kas' => $transaksi->id_kas,
                'id_cabang' => $transaksi->id_cabang,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'Transaksi kas berhasil dicatat.',
            'data' => $transaksi->load(['cabang', 'karyawan']),
            'sinkronisasi_pusat' => $statusSinkronisasi,
            'respons_pusat' => $responsPusat,
        ], 201);
    }

}
