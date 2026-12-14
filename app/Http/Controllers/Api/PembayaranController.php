<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Faktur;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\JsonResponse;

class PembayaranController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Pembayaran::with('faktur.pelanggan')->orderByDesc('id_bayar');

        $idCabang = $request->attributes->get('id_cabang') ?? $request->query('id_cabang');
        if ($idCabang !== null) {
            $query->whereHas('faktur', fn ($q) => $q->where('id_cabang', (int) $idCabang));
        }

        return response()->json([
            'message' => 'Daftar pembayaran berhasil diambil.',
            'data' => $query->get(),
        ], 200);
    }

    public function store(Request $request, ?int $id = null)
    {
        $targetFakturId = $id ?? $request->input('id_faktur');

        $validated = $request->validate([
            'id_faktur' => [$id === null ? 'required' : 'nullable', 'integer', 'exists:faktur,id_faktur'],
            'metode' => 'required|in:tunai,debit,transfer',
            'jumlah' => 'required|numeric|gt:0',
            'tanggal' => 'sometimes|date',
        ]);

        $fakturId = (int) ($targetFakturId ?? $validated['id_faktur']);

        $pembayaran = DB::transaction(function () use ($validated, $fakturId) {
            $faktur = Faktur::where('id_faktur', $fakturId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($faktur->status === 'lunas') {
                throw ValidationException::withMessages([
                    'id_faktur' => 'Faktur sudah lunas dan tidak menerima pembayaran lagi.',
                ]);
            }

            $totalTerverifikasi = Pembayaran::where('id_faktur', $faktur->id_faktur)
                ->where('status_verifikasi_sales', true)
                ->sum('jumlah');

            $totalMenungguVerifikasi = Pembayaran::where('id_faktur', $faktur->id_faktur)
                ->where('status_verifikasi_sales', false)
                ->sum('jumlah');

            $sisaTagihan = (float) $faktur->total - (float) $totalTerverifikasi;

            if ((float) $validated['jumlah'] > $sisaTagihan - (float) $totalMenungguVerifikasi) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah pembayaran melebihi sisa tagihan yang tersedia.',
                ]);
            }

            if (
                $faktur->skema_pembayaran === 'sekali_bayar' &&
                (float) $validated['jumlah'] !== round($sisaTagihan - (float) $totalMenungguVerifikasi, 2)
            ) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Pembayaran dengan skema sekali bayar harus melunasi seluruh sisa tagihan.',
                ]);
            }

            return Pembayaran::create([
                'id_faktur' => $faktur->id_faktur,
                'metode' => $validated['metode'],
                'jumlah' => $validated['jumlah'],
                'tanggal' => $validated['tanggal'] ?? now(),
                'status_verifikasi_sales' => false,
                'status_cek_pusat' => false,
                'tgl_cek_pusat' => null,
            ]);
        });

        return response()->json([
            'message' => 'Pembayaran berhasil dicatat dan menunggu verifikasi sales.',
            'data' => $pembayaran->load('faktur'),
        ], 201);
    }

    public function verifySales(int $id)
    {
        $txResult = DB::transaction(function () use ($id) {
            $pembayaran = Pembayaran::where('id_bayar', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pembayaran->status_verifikasi_sales) {
                throw ValidationException::withMessages([
                    'id_bayar' => 'Pembayaran sudah diverifikasi oleh sales.',
                ]);
            }

            $faktur = Faktur::where('id_faktur', $pembayaran->id_faktur)
                ->lockForUpdate()
                ->firstOrFail();

            $totalTerverifikasi = (float) Pembayaran::where('id_faktur', $faktur->id_faktur)
                ->where('status_verifikasi_sales', true)
                ->sum('jumlah');

            $totalSetelahVerifikasi = $totalTerverifikasi + (float) $pembayaran->jumlah;

            if ($totalSetelahVerifikasi > (float) $faktur->total) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Total pembayaran terverifikasi melebihi total faktur.',
                ]);
            }

            $pembayaran->update([
                'status_verifikasi_sales' => true,
            ]);

            if ($totalSetelahVerifikasi >= (float) $faktur->total) {
                $faktur->status = 'lunas';
            } elseif ($totalSetelahVerifikasi > 0) {
                $faktur->status = 'dibayar_sebagian';
            } else {
                $faktur->status = 'belum_dibayar';
            }

            $faktur->save();

            $kasMasuk = \App\Models\KasTransaksi::create([
                'id_cabang' => $faktur->id_cabang,
                'id_karyawan' => $faktur->id_karyawan,
                'id_faktur' => $faktur->id_faktur,
                'tanggal' => $pembayaran->tanggal,
                'jenis' => 'masuk',
                'jumlah' => $pembayaran->jumlah,
                'keterangan' => 'Pembayaran faktur ' . $faktur->no_faktur,
            ]);

            return [
                'pembayaran' => $pembayaran->load('faktur'),
                'kas' => $kasMasuk,
            ];
        });

        $pembayaran = $txResult['pembayaran'];
        $kasMasuk = $txResult['kas'];
        $sinkronisasiPusat = [
            'status' => 'terkirim',
            'pesan' => 'Kas masuk berhasil dikirim ke sistem pusat.',
        ];

        try {
            app(\App\Services\IntegrasiPusatService::class)->kirimKas([
                'id_kas' => $kasMasuk->id_kas,
                'id_cabang' => $kasMasuk->id_cabang,
                'id_karyawan' => $kasMasuk->id_karyawan,
                'id_faktur' => $kasMasuk->id_faktur,
                'jenis' => 'masuk',
                'jumlah' => $kasMasuk->jumlah,
                'tanggal' => (string) $kasMasuk->tanggal,
                'keterangan' => $kasMasuk->keterangan,
            ]);
        } catch (\RuntimeException $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal sinkronisasi kas masuk A3 ke pusat: ' . $e->getMessage());
            $sinkronisasiPusat = [
                'status' => 'tertunda',
                'pesan' => $e->getMessage(),
            ];
        }

        return response()->json([
            'message' => 'Pembayaran berhasil diverifikasi dan kas masuk telah dicatat.',
            'data' => $pembayaran,
            'sinkronisasi_pusat' => $sinkronisasiPusat,
        ]);
    }

    // A9: Dipanggil Sistem Pusat untuk menandai pembayaran sudah dicek pusat
    public function cekPusat(int $id): JsonResponse
    {
        $pembayaran = Pembayaran::findOrFail($id);

        if (!$pembayaran->status_verifikasi_sales) {
            return response()->json([
                'message' => 'Pembayaran belum diverifikasi oleh sales.',
            ], 422);
        }

        if ($pembayaran->status_cek_pusat) {
            return response()->json([
                'message' => 'Pembayaran sudah pernah dicek oleh pusat.',
            ], 422);
        }

        $pembayaran->update([
            'status_cek_pusat' => true,
            'tgl_cek_pusat' => now(),
        ]);

        return response()->json([
            'message' => 'Status pengecekan pusat berhasil diperbarui.',
            'id_bayar' => $pembayaran->id_bayar,
            'status_cek_pusat' => (bool) $pembayaran->status_cek_pusat,
            'tgl_cek_pusat' => $pembayaran->tgl_cek_pusat,
            'data' => $pembayaran->fresh('faktur'),
        ], 200);
    }
}