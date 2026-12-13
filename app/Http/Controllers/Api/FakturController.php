<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\DetailFaktur;
use App\Models\Faktur;
use App\Models\Karyawan;
use App\Models\MutasiStok;
use App\Models\POPengantaran;
use App\Models\Produk;
use App\Models\Promo;
use App\Models\Stok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\IntegrasiPusatService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FakturController extends Controller
{
    public function index(Request $request)
    {
        $query = Faktur::with(['detailfaktur.produk', 'pelanggan', 'cabang', 'pembayaran'])
            ->orderByDesc('id_faktur');

        $idCabang = $request->attributes->get('id_cabang') ?? $request->query('id_cabang');
        if ($idCabang !== null) {
            $query->where('id_cabang', (int) $idCabang);
        }

        return response()->json([
            'message' => 'Daftar faktur berhasil diambil.',
            'data' => $query->get(),
        ], 200);
    }

    public function store(Request $request, IntegrasiPusatService $integrasi)
    {
        $validated = $request->validate([
            'id_cabang' => 'required|integer|exists:cabang,id_cabang',
            'id_pelanggan' => 'required|integer|exists:pelanggan,id_pelanggan',
            'id_karyawan' => 'required|integer|exists:karyawan,id_karyawan',
            'id_promo' => 'nullable|integer|exists:promo,id_promo',
            'tanggal' => 'required|date',
            'skema_pembayaran' => 'sometimes|in:sekali_bayar,cicilan',
            'items' => 'required|array|min:1',
            'items.*.id_produk' => 'required|integer|distinct|exists:produk,id_produk',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        $skemaPembayaran = $validated['skema_pembayaran'] ?? 'sekali_bayar';

        $result = DB::transaction(function () use ($validated, $skemaPembayaran) {
            $cabang = Cabang::where('id_cabang', $validated['id_cabang'])
                ->lockForUpdate()
                ->firstOrFail();

            $karyawanSesuai = Karyawan::where('id_karyawan', $validated['id_karyawan'])
                ->where('id_cabang', $cabang->id_cabang)
                ->where('status', 'aktif')
                ->exists();

            if (!$karyawanSesuai) {
                throw ValidationException::withMessages([
                    'id_karyawan' => 'Karyawan tidak aktif atau tidak terdaftar pada cabang yang dipilih.',
                ]);
            }

            $nomorHarian = Faktur::where('id_cabang', $cabang->id_cabang)
                ->whereDate('tanggal', $validated['tanggal'])
                ->count() + 1;

            $prefixCabang = 'CB' . str_pad((string) $cabang->id_cabang, 3, '0', STR_PAD_LEFT);
            $noFaktur = $prefixCabang . '-' .
                date('Ymd', strtotime($validated['tanggal'])) . '-' .
                str_pad((string) $nomorHarian, 3, '0', STR_PAD_LEFT);

            $detailItems = [];
            $subtotalAll = 0;

            foreach ($validated['items'] as $index => $item) {
                $produk = Produk::findOrFail($item['id_produk']);

                $stok = Stok::where('id_cabang', $cabang->id_cabang)
                    ->where('id_produk', $item['id_produk'])
                    ->lockForUpdate()
                    ->first();

                if (!$stok) {
                    throw ValidationException::withMessages([
                        "items.$index.id_produk" => 'Stok produk tidak ditemukan pada cabang ini.',
                    ]);
                }

                if ($stok->jumlah < $item['jumlah']) {
                    throw new HttpException(409, 'Stok tidak mencukupi. Stok tersedia: ' . $stok->jumlah);
                }

                $harga = (float) $produk->harga;
                $subtotal = $harga * $item['jumlah'];
                $subtotalAll += $subtotal;

                $detailItems[] = [
                    'id_produk' => $produk->id_produk,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $harga,
                    'subtotal' => $subtotal,
                    'stok' => $stok,
                ];
            }

            $diskon = 0;
            $promoId = $validated['id_promo'] ?? null;
            if ($promoId) {
                $promo = Promo::where('id_promo', $promoId)->where('status', 'aktif')->first();
                if ($promo) {
                    $diskon = $promo->jenis_potongan === 'persen'
                        ? ($subtotalAll * ($promo->nilai / 100))
                        : min($subtotalAll, $promo->nilai);
                }
            }

            $total = max(0, $subtotalAll - $diskon);

            $faktur = Faktur::create([
                'no_faktur' => $noFaktur,
                'tanggal' => $validated['tanggal'],
                'total' => $total,
                'skema_pembayaran' => $skemaPembayaran,
                'status' => 'belum_dibayar',
                'id_cabang' => $cabang->id_cabang,
                'id_pelanggan' => $validated['id_pelanggan'],
                'id_karyawan' => $validated['id_karyawan'],
                'id_promo' => $promoId,
            ]);

            foreach ($detailItems as $item) {
                DetailFaktur::create([
                    'id_faktur' => $faktur->id_faktur,
                    'id_produk' => $item['id_produk'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal' => $item['subtotal'],
                ]);

                $stok = $item['stok'];
                $stok->jumlah -= $item['jumlah'];
                $stok->tgl_update = $validated['tanggal'];
                $stok->save();

                MutasiStok::create([
                    'id_stok' => $stok->id_stok,
                    'id_karyawan' => $validated['id_karyawan'],
                    'jenis' => 'keluar',
                    'jumlah' => $item['jumlah'],
                    'tanggal' => $validated['tanggal'],
                    'referensi_dokumen' => $noFaktur,
                ]);
            }

            POPengantaran::create([
                'id_faktur' => $faktur->id_faktur,
                'tanggal' => $validated['tanggal'],
                'status' => 'baru',
            ]);

            return $faktur->load([
                'detailfaktur.produk',
                'pelanggan',
                'cabang',
                'karyawan',
                'poPengantaran',
            ]);
        });

        $hasilIntegrasi = null;
        $statusSinkronisasi = 'berhasil';

        try {
            $hasilIntegrasi = $integrasi->kirimTransaksi([
                'id_transaksi' => $result->no_faktur,
                'id_cabang' => $result->id_cabang,
                'total' => $result->total,
                'tanggal' => $result->tanggal,
            ]);
        } catch (\RuntimeException $e) {
            $statusSinkronisasi = 'gagal';
            Log::warning('Sinkronisasi transaksi penjualan ke pusat gagal.', [
                'id_faktur' => $result->id_faktur,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'Faktur berhasil dibuat.',
            'data' => $result,
            'sinkronisasi_pusat' => $statusSinkronisasi,
            'respons_pusat' => $hasilIntegrasi,
        ], 201);
    }

    public function show(Request $request, int $id)
    {
        $faktur = Faktur::with([
            'detailfaktur.produk',
            'pelanggan',
            'cabang',
            'karyawan',
            'promo',
            'poPengantaran',
            'pembayaran',
        ])->findOrFail($id);

        $idCabang = $request->attributes->get('id_cabang');
        $roles = (array) $request->attributes->get('keycloak_roles', []);

        $branchRoles = ['sales_cabang', 'admin_cabang', 'gudang_cabang', 'manajer_cabang'];

        if (count(array_intersect($branchRoles, $roles)) > 0 && $idCabang === null) {
            return response()->json([
                'message' => 'Identitas cabang pengguna tidak ditemukan.',
            ], 403);
        }

        if ($idCabang !== null && (int) $faktur->id_cabang !== (int) $idCabang) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke faktur dari cabang lain.',
            ], 403);
        }

        return response()->json([
            'message' => 'Detail faktur berhasil diambil.',
            'data' => $faktur,
        ], 200);
    }
}