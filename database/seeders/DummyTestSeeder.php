<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DummyTestSeeder extends Seeder
{
    public function run(): void
    {
        $idCabang = 1; // Cabang Jambi
        $now = now();

        // 1. Ambil karyawan sales & gudang di cabang 1
        $idSales = DB::table('karyawan')
            ->where('id_cabang', $idCabang)
            ->where('peran', 'sales_cabang')
            ->value('id_karyawan') ?? 2;

        $idGudang = DB::table('karyawan')
            ->where('id_cabang', $idCabang)
            ->where('peran', 'gudang_cabang')
            ->value('id_karyawan') ?? 3;

        // 2. Ambil pelanggan & produk pertama yang tersedia
        $idPelanggan = DB::table('pelanggan')->value('id_pelanggan');
        $produk1 = DB::table('produk')->orderBy('id_produk')->first();
        $produk2 = DB::table('produk')->orderBy('id_produk')->skip(1)->first() ?? $produk1;

        if (!$idPelanggan || !$produk1) {
            return;
        }

        // 3. Faktur dummy hari ini (status belum_dibayar -> cocok untuk test tombol bayar)
        $noFaktur1 = 'DUMMY-FKT-' . strtoupper(Str::random(5));
        $total1 = (float) $produk1->harga;

        $idFaktur1 = DB::table('faktur')->insertGetId([
            'no_faktur' => $noFaktur1,
            'id_cabang' => $idCabang,
            'id_karyawan' => $idSales,
            'id_pelanggan' => $idPelanggan,
            'tanggal' => $now,
            'total' => $total1,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'belum_dibayar',
        ]);

        DB::table('detail_faktur')->insert([
            'id_faktur' => $idFaktur1,
            'id_produk' => $produk1->id_produk,
            'jumlah' => 1,
            'harga_satuan' => $total1,
            'subtotal' => $total1,
        ]);

        // 4. Faktur dummy kedua + pembayaran (cocok untuk test tombol cek/verifikasi di /pusat)
        $noFaktur2 = 'DUMMY-FKT-' . strtoupper(Str::random(5));
        $total2 = (float) ($produk2->harga ?? $produk1->harga);

        $idFaktur2 = DB::table('faktur')->insertGetId([
            'no_faktur' => $noFaktur2,
            'id_cabang' => $idCabang,
            'id_karyawan' => $idSales,
            'id_pelanggan' => $idPelanggan,
            'tanggal' => $now,
            'total' => $total2,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'lunas',
        ]);

        DB::table('detail_faktur')->insert([
            'id_faktur' => $idFaktur2,
            'id_produk' => $produk2->id_produk ?? $produk1->id_produk,
            'jumlah' => 1,
            'harga_satuan' => $total2,
            'subtotal' => $total2,
        ]);

        DB::table('pembayaran')->insert([
            'id_faktur' => $idFaktur2,
            'metode' => 'transfer',
            'jumlah' => $total2,
            'tanggal' => $now,
            'status_cek_pusat' => 0,
            'tgl_cek_pusat' => null,
        ]);

        // 5. Transaksi kas dummy hari ini (kas masuk & keluar untuk test kartu kas & laporan harian)
        DB::table('kas_transaksi')->insert([
            [
                'id_cabang' => $idCabang,
                'id_karyawan' => $idSales,
                'jenis' => 'masuk',
                'jumlah' => $total2,
                'keterangan' => 'DUMMY Pembayaran ' . $noFaktur2,
                'tanggal' => $now,
            ],
            [
                'id_cabang' => $idCabang,
                'id_karyawan' => $idSales,
                'jenis' => 'keluar',
                'jumlah' => 50000,
                'keterangan' => 'DUMMY Belanja operasional test',
                'tanggal' => $now,
            ],
        ]);

        // 6. Kiriman pusat dummy (jika tabel kiriman_pusat ada, cocok untuk test konfirmasi terima gudang)
        if (DB::getSchemaBuilder()->hasTable('kiriman_pusat')) {
            DB::table('kiriman_pusat')->updateOrInsert(
                ['no_dokumen_pusat' => 'DUMMY-DOK-901'],
                [
                    'id_cabang' => $idCabang,
                    'id_produk' => $produk1->id_produk,
                    'jumlah' => 5,
                    'tanggal_kirim' => $now,
                    'status' => 'dikirim',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}