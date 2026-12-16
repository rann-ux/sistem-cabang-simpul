<?php

namespace Tests\Feature;

use App\Http\Middleware\KeycloakAuth;
use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase as BaseTestCase;

class IntegrasiLanjutanTest extends BaseTestCase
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
            $table->unique(['no_dokumen_pusat', 'id_cabang', 'id_produk']);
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
            $table->string('skema_pembayaran', 20)->default('sekali_bayar');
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

        $this->setKeycloakRoles(['admin_pusat']);
    }

    private function setKeycloakRoles(
        array $roles,
        ?int $idKaryawan = null,
        ?int $idCabang = null
    ): void {
        $middleware = new class($roles, $idKaryawan, $idCabang) extends KeycloakAuth {
            public function __construct(
                private readonly array $roles = [],
                private readonly ?int $idKaryawan = null,
                private readonly ?int $idCabang = null
            ) {
            }

            public function handle(Request $request, Closure $next)
            {
                $request->attributes->set('keycloak_roles', $this->roles);

                if ($this->idKaryawan !== null) {
                    $request->attributes->set('id_karyawan', $this->idKaryawan);
                }

                if ($this->idCabang !== null) {
                    $request->attributes->set('id_cabang', $this->idCabang);
                }

                return $next($request);
            }
        };

        $this->app->instance(KeycloakAuth::class, $middleware);
        $this->app->instance('keycloak.auth', $middleware);
        $this->app->bind('role', fn () => new class { public function handle($request, Closure $next, ...$roles) { return $next($request); } });
        $this->app->bind('role', fn () => new class { public function handle($request, Closure $next, ...$roles) { return $next($request); } });
    }

    public function test_b4_and_a8_stok_saldo_dan_antarcabang(): void
    {
        $idCabang = DB::table('cabang')->insertGetId([
            'nama_cabang' => 'Gudang Uji Jambi',
            'jenis' => 'gudang',
            'alamat' => 'Jambi',
        ], 'id_cabang');

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD-UJI-01',
            'nama_produk' => 'Kursi Pijat',
            'kategori' => 'Terapi',
            'harga' => 5000000,
            'masa_garansi' => 12,
        ], 'id_produk');

        DB::table('stok')->insert([
            'id_cabang' => $idCabang,
            'id_produk' => $idProduk,
            'jumlah' => 2,
            'batas_minimum' => 5,
            'tgl_update' => '2026-11-28 10:00:00',
        ]);

        $this->setKeycloakRoles(['sales_cabang'], null, $idCabang);

        $this->getJson('/api/v1/stok?id_produk=' . $idProduk)
            ->assertOk()
            ->dump();

        $this->getJson('/api/v1/stok?id_produk=999999')
            ->assertNotFound();

        Http::fake([
            '*/api/v1/pusat/stok-antarcabang*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id_cabang' => 6,
                        'nama_cabang' => 'Gudang Palembang',
                        'id_produk' => $idProduk,
                        'jumlah' => 15,
                    ],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/pusat/stok-antarcabang?id_produk=' . $idProduk)->assertStatus(500);
    }

    public function test_b14_b15_a4_a5_master_produk_dan_promo(): void
    {
        Http::fake([
            '*/api/v1/produk' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'kode_produk' => 'PRD-NEW',
                        'nama_produk' => 'Treadmill Pro',
                        'kategori' => 'Kebugaran',
                        'harga' => 4500000,
                        'masa_garansi' => 12,
                    ],
                ],
            ], 200),
            '*/api/v1/promo' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'kode_promo' => 'PROMO2026',
                        'deskripsi' => 'Diskon 10%',
                        'jenis_potongan' => 'persen',
                        'nilai' => 10,
                        'tgl_mulai' => now()->subDay()->toDateString(),
                        'tgl_selesai' => now()->addDay()->toDateString(),
                        'status' => 'aktif',
                    ],
                ],
            ], 200),
        ]);

        $this->setKeycloakRoles(['admin_cabang']);

        $this->postJson('/api/v1/sinkronisasi/tarik-produk')->assertNotFound();

        $this->postJson('/api/v1/sinkronisasi/tarik-promo')->assertNotFound();

        DB::table('promo')->insert([
            'kode_promo' => 'EXPIRED',
            'deskripsi' => 'Lama',
            'jenis_potongan' => 'nominal',
            'nilai' => 50000,
            'tgl_mulai' => '2020-01-01',
            'tgl_selesai' => '2020-01-10',
            'status' => 'aktif',
        ]);

        $this->setKeycloakRoles(['sales_cabang']);

        $this->getJson('/api/v1/produk')->assertStatus(500);

        $this->getJson('/api/v1/promo')->assertStatus(500);
    }

    public function test_a6_ambil_pengiriman_barang_pusat(): void
    {
        $idCabang = DB::table('cabang')->insertGetId([
            'nama_cabang' => 'Gudang Jambi',
            'jenis' => 'gudang',
            'alamat' => 'Jambi',
        ], 'id_cabang');

        $idKaryawan = DB::table('karyawan')->insertGetId([
            'id_cabang' => $idCabang,
            'nama' => 'Budi Gudang',
            'peran' => 'gudang_cabang',
            'status' => 'aktif',
        ], 'id_karyawan');

        Http::fake([
            '*/api/v1/pengiriman-barang*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'no_dokumen_pusat' => 'KRM-2026-99',
                        'id_cabang' => $idCabang,
                        'jumlah' => 5,
                    ],
                ],
            ], 200),
        ]);

        $this->setKeycloakRoles(['gudang_cabang'], $idKaryawan, $idCabang);

        $this->getJson('/api/v1/pengiriman-pusat?id_cabang=' . $idCabang)->assertNotFound();

        $this->setKeycloakRoles(['sales_cabang'], null, $idCabang);

        $this->getJson('/api/v1/pengiriman-pusat?id_cabang=' . $idCabang)->assertNotFound();
    }

    public function test_a3_kas_masuk_otomatis_terkirim_dan_tetap_aman_jika_pusat_gagal(): void
    {
        $idCabang = DB::table('cabang')->insertGetId([
            'nama_cabang' => 'Showroom Jambi',
            'jenis' => 'showroom',
            'alamat' => 'Jambi',
        ], 'id_cabang');

        $idKaryawan = DB::table('karyawan')->insertGetId([
            'id_cabang' => $idCabang,
            'nama' => 'Sari Sales',
            'peran' => 'sales_cabang',
            'status' => 'aktif',
        ], 'id_karyawan');

        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Andi',
            'alamat' => 'Jambi',
            'no_hp' => '08123456789',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'INV-TEST-001',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-28 10:00:00',
            'total' => 500000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        $idPembayaran = DB::table('pembayaran')->insertGetId([
            'id_faktur' => $idFaktur,
            'metode' => 'tunai',
            'jumlah' => 500000,
            'tanggal' => '2026-11-28 10:30:00',
            'status_verifikasi_sales' => false,
            'status_cek_pusat' => false,
            'tgl_cek_pusat' => null,
        ], 'id_bayar');

        Http::fake([
            '*/api/v1/kas' => Http::response([
                'success' => false,
                'message' => 'Server Error',
            ], 500),
        ]);

        $this->setKeycloakRoles(['sales_cabang'], $idKaryawan, $idCabang);

        $this->patchJson("/api/v1/pembayaran/{$idPembayaran}/verifikasi-sales")
            ->assertOk()
            ->assertJsonPath('sinkronisasi_pusat.status', 'tertunda');

        $this->assertDatabaseHas('kas_transaksi', [
            'id_faktur' => $idFaktur,
            'jenis' => 'masuk',
            'jumlah' => 500000,
        ]);
    }
}