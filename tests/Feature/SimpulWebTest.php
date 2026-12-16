<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SimpulWebTest extends TestCase
{
protected function setUp(): void
    {
        parent::setUp();

        Schema::create('produk', function (Blueprint $table) {
            $table->increments('id_produk');
            $table->string('kode_produk', 30)->unique();
            $table->string('nama_produk', 150);
            $table->string('kategori', 50);
            $table->decimal('harga', 15, 2);
            $table->integer('masa_garansi')->default(0);
        });

        Schema::create('promo', function (Blueprint $table) {
            $table->increments('id_promo');
            $table->string('kode_promo', 30)->unique();
            $table->string('deskripsi', 255);
            $table->string('jenis_potongan', 20);
            $table->decimal('nilai', 15, 2);
            $table->date('tgl_mulai');
            $table->date('tgl_selesai');
            $table->string('status', 20)->default('aktif');
        });

        Schema::create('cabang', function (Blueprint $table) {
            $table->increments('id_cabang');
            $table->string('nama_cabang', 100);
            $table->string('jenis', 20);
            $table->text('alamat');
        });

        Schema::create('pelanggan', function (Blueprint $table) {
            $table->increments('id_pelanggan');
            $table->string('nama', 100);
            $table->text('alamat');
            $table->string('no_hp', 20);
        });

        Schema::create('karyawan', function (Blueprint $table) {
            $table->increments('id_karyawan');
            $table->string('keycloak_id', 36)->nullable()->unique();
            $table->unsignedInteger('id_cabang');
            $table->string('nama', 100);
            $table->string('peran', 30);
            $table->string('status', 20)->default('aktif');
        });

        Schema::create('stok', function (Blueprint $table) {
            $table->increments('id_stok');
            $table->unsignedInteger('id_cabang');
            $table->unsignedInteger('id_produk');
            $table->integer('jumlah')->default(0);
            $table->integer('batas_minimum')->default(0);
            $table->dateTime('tgl_update')->useCurrent();

            $table->unique(['id_cabang', 'id_produk']);
        });

        Schema::create('penerimaan_barang', function (Blueprint $table) {
            $table->increments('id_penerimaan');
            $table->unsignedInteger('id_cabang');
            $table->unsignedInteger('id_produk');
            $table->unsignedInteger('id_karyawan');
            $table->integer('jumlah');
            $table->dateTime('tanggal')->useCurrent();
            $table->string('no_dokumen_pusat', 30);

            $table->unique([
                'no_dokumen_pusat',
                'id_cabang',
                'id_produk',
            ]);
        });

        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->increments('id_mutasi');
            $table->unsignedInteger('id_stok');
            $table->unsignedInteger('id_karyawan');
            $table->string('jenis', 20);
            $table->integer('jumlah');
            $table->dateTime('tanggal')->useCurrent();
            $table->string('referensi_dokumen', 50)->nullable();
        });

        Schema::create('faktur', function (Blueprint $table) {
            $table->increments('id_faktur');
            $table->string('no_faktur', 30)->unique();
            $table->unsignedInteger('id_cabang');
            $table->unsignedInteger('id_pelanggan');
            $table->unsignedInteger('id_karyawan');
            $table->unsignedInteger('id_promo')->nullable();
            $table->dateTime('tanggal')->useCurrent();
            $table->decimal('total', 15, 2)->default(0);
            $table->string('skema_pembayaran', 20)
                ->default('sekali_bayar');
            $table->string('status', 20)->default('belum_dibayar');
            $table->index(['id_cabang', 'tanggal']);
        });

        Schema::create('detail_faktur', function (Blueprint $table) {
            $table->increments('id_detail');
            $table->unsignedInteger('id_faktur');
            $table->unsignedInteger('id_produk');
            $table->integer('jumlah');
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
        });

        Schema::create('po_pengantaran', function (Blueprint $table) {
            $table->increments('id_po');
            $table->unsignedInteger('id_faktur')->unique();
            $table->date('tanggal');
            $table->string('status', 20)->default('baru');
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->increments('id_bayar');
            $table->unsignedInteger('id_faktur');
            $table->string('metode', 20);
            $table->decimal('jumlah', 15, 2);
            $table->dateTime('tanggal')->useCurrent();
            $table->boolean('status_verifikasi_sales')->default(false);
            $table->boolean('status_cek_pusat')->default(false);
            $table->dateTime('tgl_cek_pusat')->nullable();
        });

        Schema::create('kas_transaksi', function (Blueprint $table) {
            $table->increments('id_kas');
            $table->unsignedInteger('id_cabang');
            $table->unsignedInteger('id_karyawan');
            $table->unsignedInteger('id_faktur')->nullable();
            $table->dateTime('tanggal')->useCurrent();
            $table->string('jenis', 20);
            $table->decimal('jumlah', 15, 2);
            $table->string('keterangan', 255)->nullable();
            $table->index(['id_cabang', 'tanggal']);
        });

        Schema::create('laporan_harian', function (Blueprint $table) {
            $table->increments('id_laporan');
            $table->unsignedInteger('id_cabang');
            $table->unsignedInteger('id_karyawan');
            $table->date('tanggal');
            $table->string('jenis_laporan');
            $table->string('status_kirim', 20)->default('belum_kirim');
            $table->dateTime('tgl_kirim')->nullable();

            $table->unique(
                ['id_cabang', 'tanggal', 'jenis_laporan'],
                'laporan_harian_id_cabang_tanggal_jenis_laporan_unique'
            );
        });

    }

    private function seedCabangDanKaryawan(): array
    {
        $idJambi = DB::table('cabang')->insertGetId([
            'nama_cabang' => 'Cabang Jambi',
            'jenis' => 'showroom',
            'alamat' => 'Jl. Jenderal Sudirman, Jambi',
        ], 'id_cabang');

        $idPalembang = DB::table('cabang')->insertGetId([
            'nama_cabang' => 'Cabang Palembang',
            'jenis' => 'showroom',
            'alamat' => 'Jl. Jenderal Sudirman, Palembang',
        ], 'id_cabang');

        $idAdmin = DB::table('karyawan')->insertGetId([
            'id_cabang' => $idJambi,
            'nama' => 'Putri Admin',
            'peran' => 'admin_cabang',
            'status' => 'aktif',
        ], 'id_karyawan');

        $idSales = DB::table('karyawan')->insertGetId([
            'id_cabang' => $idJambi,
            'nama' => 'Rina Sales',
            'peran' => 'sales_cabang',
            'status' => 'aktif',
        ], 'id_karyawan');

        $idGudang = DB::table('karyawan')->insertGetId([
            'id_cabang' => $idJambi,
            'nama' => 'Budi Gudang',
            'peran' => 'gudang_cabang',
            'status' => 'aktif',
        ], 'id_karyawan');

        return [
            'id_jambi' => $idJambi,
            'id_palembang' => $idPalembang,
            'id_admin' => $idAdmin,
            'id_sales' => $idSales,
            'id_gudang' => $idGudang,
        ];
    }

    private function loginSession(string $roleKey, int $idCabang, string $name = 'Pengguna Uji'): array
    {
        return [
            'role_key' => $roleKey,
            'user_name' => $name,
            'user_role' => ucwords(str_replace('_', ' ', $roleKey)),
            'user_initials' => 'PU',
            'id_cabang' => $idCabang,
            'pusat_online' => true,
        ];
    }

    public function test_branch_user_can_login_with_valid_credentials(): void
    {
        $ctx = $this->seedCabangDanKaryawan();

        $this->post('/login', [
            'username' => 'sales.jambi',
            'password' => 'simpul2026',
        ])->assertRedirect('/dashboard')
            ->assertSessionHas('role_key', 'sales_cabang')
            ->assertSessionHas('id_cabang', $ctx['id_jambi']);
    }

    public function test_admin_pusat_redirects_to_pusat_panel_on_login(): void
    {
        $this->seedCabangDanKaryawan();

        $this->post('/login', [
            'username' => 'admin.pusat',
            'password' => 'simpul2026',
        ])->assertRedirect('/pusat')
            ->assertSessionHas('role_key', 'admin_pusat');
    }

    public function test_login_rejects_wrong_password_and_invalid_username_format(): void
    {
        $this->seedCabangDanKaryawan();

        $this->post('/login', [
            'username' => 'sales.jambi',
            'password' => 'salah',
        ])->assertSessionHas('error');

        $this->post('/login', [
            'username' => 'tanpatitik',
            'password' => 'simpul2026',
        ])->assertSessionHas('error');
    }

    public function test_user_can_switch_branch_and_logout(): void
    {
        $ctx = $this->seedCabangDanKaryawan();

        $this->withSession($this->loginSession('admin_cabang', $ctx['id_jambi']))
            ->post('/cabang/switch', ['id_cabang' => $ctx['id_palembang']])
            ->assertSessionHas('error')
            ->assertSessionHas('id_cabang', $ctx['id_jambi']);

        $this->withSession($this->loginSession('admin_pusat', $ctx['id_jambi']))
            ->post('/cabang/switch', ['id_cabang' => $ctx['id_palembang']])
            ->assertSessionHas('sukses')
            ->assertSessionHas('id_cabang', $ctx['id_palembang']);

        $this->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionMissing('role_key');
    }

    public function test_sales_can_create_customer_but_gudang_cannot(): void
    {
        $ctx = $this->seedCabangDanKaryawan();

        $this->withSession($this->loginSession('sales_cabang', $ctx['id_jambi']))
            ->post('/master/pelanggan', [
                'nama' => 'Toko Maju Jaya',
                'alamat' => 'Jl. Gatot Subroto, Jambi',
                'no_hp' => '081234567890',
            ])->assertRedirect('/master?tab=pelanggan')
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pelanggan', ['nama' => 'Toko Maju Jaya']);

        $this->withSession($this->loginSession('gudang_cabang', $ctx['id_jambi']))
            ->post('/master/pelanggan', [
                'nama' => 'Pelanggan Ditolak',
                'alamat' => 'Jambi',
                'no_hp' => '08111111111',
            ])->assertRedirect('/master?tab=produk')
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('pelanggan', ['nama' => 'Pelanggan Ditolak']);
    }

    public function test_gudang_can_confirm_central_shipment_and_prevent_duplicate(): void
    {
        $ctx = $this->seedCabangDanKaryawan();

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD-WEB-01',
            'nama_produk' => 'Kursi Pijat Jaco',
            'kategori' => 'Kesehatan',
            'harga' => 5000000,
            'masa_garansi' => 12,
        ], 'id_produk');

        $session = $this->loginSession('gudang_cabang', $ctx['id_jambi']);

        $this->withSession($session)
            ->post('/stok/terima', [
                'no_dokumen_pusat' => 'DOK-PST-2026-999',
                'id_produk' => $idProduk,
                'jumlah' => 10,
            ])->assertRedirect('/stok?tab=kiriman')
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('penerimaan_barang', [
            'id_cabang' => $ctx['id_jambi'],
            'no_dokumen_pusat' => 'DOK-PST-2026-999',
            'jumlah' => 10,
        ]);
        $this->assertDatabaseHas('stok', [
            'id_cabang' => $ctx['id_jambi'],
            'id_produk' => $idProduk,
            'jumlah' => 10,
        ]);
        $this->assertDatabaseHas('mutasi_stok', [
            'jenis' => 'masuk',
            'jumlah' => 10,
            'referensi_dokumen' => 'DOK-PST-2026-999',
        ]);

        $this->withSession($session)
            ->post('/stok/terima', [
                'no_dokumen_pusat' => 'DOK-PST-2026-999',
                'id_produk' => $idProduk,
                'jumlah' => 10,
            ])->assertRedirect('/stok?tab=kiriman')
            ->assertSessionHas('error');
    }

    public function test_sales_cannot_confirm_goods_receipt(): void
    {
        $ctx = $this->seedCabangDanKaryawan();

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD-WEB-02',
            'nama_produk' => 'Alat Terapi',
            'kategori' => 'Kesehatan',
            'harga' => 1000000,
            'masa_garansi' => 12,
        ], 'id_produk');

        $this->withSession($this->loginSession('sales_cabang', $ctx['id_jambi']))
            ->post('/stok/terima', [
                'no_dokumen_pusat' => 'DOK-PST-2026-888',
                'id_produk' => $idProduk,
                'jumlah' => 5,
            ])->assertRedirect('/stok?tab=kiriman')
            ->assertSessionHas('error');

        $this->assertDatabaseCount('penerimaan_barang', 0);
    }

    public function test_sales_can_create_invoice_with_promo_and_deduct_stock(): void
    {
        $ctx = $this->seedCabangDanKaryawan();

        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Promo',
            'alamat' => 'Jambi',
            'no_hp' => '081200001111',
        ], 'id_pelanggan');

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD-WEB-03',
            'nama_produk' => 'Treadmill',
            'kategori' => 'Olahraga',
            'harga' => 2000000,
            'masa_garansi' => 12,
        ], 'id_produk');

        DB::table('stok')->insert([
            'id_cabang' => $ctx['id_jambi'],
            'id_produk' => $idProduk,
            'jumlah' => 8,
            'batas_minimum' => 2,
        ]);

        DB::table('promo')->insert([
            'kode_promo' => 'HEMAT10',
            'deskripsi' => 'Diskon 10 Persen',
            'jenis_potongan' => 'persen',
            'nilai' => 10,
            'tgl_mulai' => now()->subDay()->toDateString(),
            'tgl_selesai' => now()->addDay()->toDateString(),
            'status' => 'aktif',
        ]);

        $this->withSession($this->loginSession('sales_cabang', $ctx['id_jambi']))
            ->post('/penjualan/faktur', [
                'id_pelanggan' => $idPelanggan,
                'skema_pembayaran' => 'cicilan',
                'kode_promo' => 'HEMAT10',
                'items' => [
                    ['id_produk' => $idProduk, 'jumlah' => 2],
                ],
            ])->assertRedirect('/penjualan?tab=daftar')
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('faktur', [
            'id_cabang' => $ctx['id_jambi'],
            'id_pelanggan' => $idPelanggan,
            'total' => 3600000,
            'status' => 'belum_dibayar',
        ]);
        $this->assertDatabaseHas('stok', [
            'id_cabang' => $ctx['id_jambi'],
            'id_produk' => $idProduk,
            'jumlah' => 6,
        ]);
        $this->assertDatabaseCount('po_pengantaran', 1);
    }

    public function test_invoice_creation_fails_when_stock_is_insufficient_and_gudang_is_denied(): void
    {
        $ctx = $this->seedCabangDanKaryawan();

        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Stok',
            'alamat' => 'Jambi',
            'no_hp' => '081200002222',
        ], 'id_pelanggan');

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD-WEB-04',
            'nama_produk' => 'Sepeda Statis',
            'kategori' => 'Olahraga',
            'harga' => 1500000,
            'masa_garansi' => 12,
        ], 'id_produk');

        DB::table('stok')->insert([
            'id_cabang' => $ctx['id_jambi'],
            'id_produk' => $idProduk,
            'jumlah' => 1,
            'batas_minimum' => 2,
        ]);

        $this->withSession($this->loginSession('gudang_cabang', $ctx['id_jambi']))
            ->post('/penjualan/faktur', [
                'id_pelanggan' => $idPelanggan,
                'skema_pembayaran' => 'sekali_bayar',
                'items' => [['id_produk' => $idProduk, 'jumlah' => 1]],
            ])->assertRedirect('/penjualan?tab=daftar')
            ->assertSessionHas('error');

        $this->withSession($this->loginSession('sales_cabang', $ctx['id_jambi']))
            ->post('/penjualan/faktur', [
                'id_pelanggan' => $idPelanggan,
                'skema_pembayaran' => 'sekali_bayar',
                'items' => [['id_produk' => $idProduk, 'jumlah' => 3]],
            ])->assertSessionHas('error');

        $this->assertDatabaseCount('faktur', 0);
    }

    public function test_payment_updates_invoice_status_and_auto_records_cash_in(): void
    {
        $ctx = $this->seedCabangDanKaryawan();

        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Cicil',
            'alamat' => 'Jambi',
            'no_hp' => '081200003333',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'FKT-20261216-TEST',
            'id_cabang' => $ctx['id_jambi'],
            'id_karyawan' => $ctx['id_sales'],
            'id_pelanggan' => $idPelanggan,
            'tanggal' => now(),
            'total' => 1000000,
            'skema_pembayaran' => 'cicilan',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        $session = $this->loginSession('sales_cabang', $ctx['id_jambi']);

        $this->withSession($session)
            ->post('/penjualan/pembayaran', [
                'id_faktur' => $idFaktur,
                'metode' => 'tunai',
                'jumlah' => 400000,
            ])->assertRedirect('/penjualan?tab=daftar')
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('faktur', ['id_faktur' => $idFaktur, 'status' => 'dibayar_sebagian']);

        $this->withSession($session)
            ->post('/penjualan/pembayaran', [
                'id_faktur' => $idFaktur,
                'metode' => 'transfer',
                'jumlah' => 600000,
            ])->assertRedirect('/penjualan?tab=daftar');

        $this->assertDatabaseHas('faktur', ['id_faktur' => $idFaktur, 'status' => 'lunas']);
        $this->assertDatabaseCount('kas_transaksi', 2);
    }

    public function test_admin_cabang_can_record_cash_and_send_daily_reports_with_connection_toggle(): void
    {
        $ctx = $this->seedCabangDanKaryawan();
        $session = $this->loginSession('admin_cabang', $ctx['id_jambi']);

        $this->withSession($this->loginSession('manajer_cabang', $ctx['id_jambi']))
            ->post('/keuangan/kas', [
                'jenis' => 'keluar',
                'jumlah' => 50000,
                'keterangan' => 'Beli ATK',
            ])->assertRedirect('/keuangan?tab=kas')
            ->assertSessionHas('error');

        $this->withSession($session)
            ->post('/keuangan/kas', [
                'jenis' => 'keluar',
                'jumlah' => 75000,
                'keterangan' => 'Operasional Kurir',
            ])->assertRedirect('/keuangan?tab=kas')
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('kas_transaksi', ['jenis' => 'keluar', 'jumlah' => 75000]);

        $this->withSession($session)
            ->post('/integrasi/toggle')
            ->assertSessionHas('pusat_online', false);

        $this->post('/keuangan/kirim-pusat')
            ->assertRedirect('/keuangan?tab=kirim')
            ->assertSessionHas('error');

        $this->post('/integrasi/toggle')
            ->assertSessionHas('pusat_online', true);

        $this->post('/keuangan/kirim-pusat')
            ->assertRedirect('/keuangan?tab=kirim')
            ->assertSessionHas('sukses');

        $this->assertDatabaseCount('laporan_harian', 4);
    }

    public function test_admin_pusat_panel_actions_and_branch_access_restriction(): void
    {
        $ctx = $this->seedCabangDanKaryawan();

        $this->withSession($this->loginSession('admin_cabang', $ctx['id_jambi']))
            ->get('/pusat')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD-PST-01',
            'nama_produk' => 'Produk Pusat',
            'kategori' => 'Elektronik',
            'harga' => 1200000,
            'masa_garansi' => 12,
        ], 'id_produk');

        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Pusat',
            'alamat' => 'Jambi',
            'no_hp' => '081200004444',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'FKT-PST-001',
            'id_cabang' => $ctx['id_jambi'],
            'id_karyawan' => $ctx['id_sales'],
            'id_pelanggan' => $idPelanggan,
            'tanggal' => now(),
            'total' => 1200000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'lunas',
        ], 'id_faktur');

        $idBayar = DB::table('pembayaran')->insertGetId([
            'id_faktur' => $idFaktur,
            'metode' => 'tunai',
            'jumlah' => 1200000,
            'tanggal' => now(),
            'status_cek_pusat' => 0,
        ], 'id_bayar');

        $pusatSession = $this->loginSession('admin_pusat', $ctx['id_jambi'], 'Admin Pusat');

        $this->withSession($pusatSession)
            ->post('/pusat/kirim-barang', [
                'id_cabang' => $ctx['id_jambi'],
                'id_produk' => $idProduk,
                'jumlah' => 15,
                'no_dokumen_pusat' => 'DOK-PST-WEB-01',
            ])->assertRedirect('/pusat')
            ->assertSessionHas('sukses');

        if (Schema::hasTable('kiriman_pusat')) {
            $this->assertDatabaseHas('kiriman_pusat', ['no_dokumen_pusat' => 'DOK-PST-WEB-01', 'jumlah' => 15]);
        }

        $this->withSession($pusatSession)
            ->post("/pusat/cek-pembayaran/{$idBayar}")
            ->assertRedirect('/pusat')
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pembayaran', ['id_bayar' => $idBayar, 'status_cek_pusat' => 1]);

        $this->withSession($pusatSession)
            ->post('/pusat/promo', [
                'kode_promo' => 'PUSAT50K',
                'deskripsi' => 'Potongan 50 Ribu',
                'jenis_potongan' => 'nominal',
                'nilai' => 50000,
            ])->assertRedirect('/pusat/promo')
            ->assertSessionHas('sukses');

        $idPromo = (int) DB::table('promo')->where('kode_promo', 'PUSAT50K')->value('id_promo');
        $this->assertNotSame(0, $idPromo);

        $this->withSession($pusatSession)
            ->post("/pusat/promo/{$idPromo}/toggle")
            ->assertRedirect('/pusat/promo')
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('promo', ['id_promo' => $idPromo, 'status' => 'nonaktif']);
    }
}
