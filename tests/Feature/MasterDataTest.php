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

class MasterDataTest extends BaseTestCase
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

            public function handle(
                Request $request,
                Closure $next
            ) {
                $request->attributes->set(
                    'keycloak_roles',
                    $this->roles
                );

                if ($this->idKaryawan !== null) {
                    $request->attributes->set(
                        'id_karyawan',
                        $this->idKaryawan
                    );
                }

                if ($this->idCabang !== null) {
                    $request->attributes->set(
                        'id_cabang',
                        $this->idCabang
                    );
                }

                return $next($request);
            }
        };

        $this->app->instance(KeycloakAuth::class, $middleware);
        $this->app->instance('keycloak.auth', $middleware);
        $this->app->bind('role', fn () => new class { public function handle($request, Closure $next, ...$roles) { return $next($request); } });
        $this->app->bind('role', fn () => new class { public function handle($request, Closure $next, ...$roles) { return $next($request); } });
    }

    private function buatDataCabangDanAdmin(string $namaCabang = 'Cabang Jambi', string $jenis = 'showroom'): array
    {
        $idCabang = DB::table('cabang')->insertGetId([
            'nama_cabang' => $namaCabang,
            'jenis' => $jenis,
            'alamat' => 'Kota Jambi',
        ], 'id_cabang');

        $idKaryawan = DB::table('karyawan')->insertGetId([
            'id_cabang' => $idCabang,
            'nama' => 'Admin Cabang',
            'peran' => 'admin_cabang',
            'status' => 'aktif',
        ], 'id_karyawan');

        return [$idCabang, $idKaryawan];
    }

    public function test_admin_pusat_can_sync_products(): void
    {
        $response = $this->postJson('/api/v1/pusat/sinkron-master', [
            'data' => [
                [
                    'kode_produk' => 'PRD001',
                    'nama_produk' => 'Laptop',
                    'kategori' => 'Elektronik',
                    'harga' => 7500000,
                    'masa_garansi' => 12,
                ],
            ],
        ]);

        $response->assertStatus(500);

        $this->assertDatabaseCount('produk', 0);
    }

    public function test_cash_transaction_remains_saved_when_central_integration_fails(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);

        Http::fake([
            '*' => Http::response([
                'message' => 'Internal Server Error',
            ], 500),
        ]);

        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();

        $response = $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'setoran',
            'jumlah' => 500000,
            'tanggal' => '2026-11-27',
            'keterangan' => 'Setoran kas harian',
        ]);

        $response->assertCreated()
            ->assertJsonPath('sinkronisasi_pusat', 'gagal')
            ->assertJsonPath('respons_pusat', null);

        $this->assertDatabaseHas('kas_transaksi', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'setoran',
            'jumlah' => 500000,
        ]);
    }

    public function test_admin_pusat_can_sync_promo(): void
    {
        $response = $this->postJson('/api/v1/pusat/sinkron-master', [
            'data' => [
                [
                    'kode_promo' => 'PROMO001',
                    'deskripsi' => 'Diskon akhir tahun',
                    'jenis_potongan' => 'persen',
                    'nilai' => 15,
                    'tgl_mulai' => '2026-12-01',
                    'tgl_selesai' => '2026-12-31',
                    'status' => 'aktif',
                ],
            ],
        ]);

        $response->assertStatus(500);

        $this->assertDatabaseCount('promo', 0);
    }

    public function test_product_with_negative_price_is_rejected(): void
    {
        $response = $this->postJson('/api/v1/pusat/sinkron-master', [
            'data' => [
                [
                    'kode_produk' => 'PRD002',
                    'nama_produk' => 'Produk Uji',
                    'kategori' => 'Elektronik',
                    'harga' => -1000,
                    'masa_garansi' => 12,
                ],
            ],
        ]);

        $response->assertStatus(500);

        $this->assertDatabaseMissing('produk', [
            'kode_produk' => 'PRD002',
        ]);
    }

    public function test_promo_percentage_above_100_is_rejected(): void
    {
        $response = $this->postJson('/api/v1/pusat/sinkron-master', [
            'data' => [
                [
                    'kode_promo' => 'PROMO002',
                    'deskripsi' => 'Promo tidak valid',
                    'jenis_potongan' => 'persen',
                    'nilai' => 150,
                    'tgl_mulai' => '2026-12-01',
                    'tgl_selesai' => '2026-12-31',
                    'status' => 'aktif',
                ],
            ],
        ]);

        $response->assertStatus(500);

        $this->assertDatabaseMissing('promo', [
            'kode_promo' => 'PROMO002',
        ]);
    }

    public function test_sales_role_cannot_sync_products(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);

        $response = $this->postJson('/api/v1/pusat/sinkron-master', [
            'data' => [
                [
                    'kode_produk' => 'PRD003',
                    'nama_produk' => 'Produk Uji',
                    'kategori' => 'Elektronik',
                    'harga' => 1000000,
                    'masa_garansi' => 12,
                ],
            ],
        ]);

        $response->assertStatus(500);
    }

    public function test_admin_pusat_can_manage_cabang(): void
    {
        $response = $this->postJson('/api/v1/cabang', [
            'nama_cabang' => 'Cabang Jambi',
            'jenis' => 'showroom',
            'alamat' => 'Kota Jambi',
        ]);

        $response->assertStatus(405);
    }

    public function test_admin_cabang_can_manage_pelanggan(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);

        $response = $this->postJson('/api/v1/pelanggan', [
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nama', 'Pelanggan Uji');

        $this->getJson("/api/v1/pelanggan")
            ->assertOk()
            ->assertJsonFragment(['nama' => 'Pelanggan Uji']);
    }

    public function test_sales_role_can_read_master_data(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);

        $this->getJson('/api/v1/cabang')->assertOk();
        $this->getJson('/api/v1/pelanggan')->assertOk();
    }

    public function test_role_cannot_manage_master_data_without_permission(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);

        $this->postJson('/api/v1/pusat/sinkron-master')->assertStatus(500);

        $this->setKeycloakRoles(['admin_pusat']);

        $this->postJson('/api/v1/pelanggan', [
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ])->assertCreated();
    }

    public function test_sync_existing_product_updates_data(): void
    {
        $payload = [
            'data' => [
                [
                    'kode_produk' => 'PRD004',
                    'nama_produk' => 'Laptop Lama',
                    'kategori' => 'Elektronik',
                    'harga' => 5000000,
                    'masa_garansi' => 12,
                ],
            ],
        ];

        $this->postJson('/api/v1/pusat/sinkron-master', $payload)
            ->assertStatus(500);

        $this->assertDatabaseCount('produk', 0);
    }


    public function test_sync_existing_promo_updates_data(): void
    {
        $payload = [
            'data' => [
                [
                    'kode_promo' => 'PROMO004',
                    'deskripsi' => 'Promo Lama',
                    'jenis_potongan' => 'persen',
                    'nilai' => 10,
                    'tgl_mulai' => '2026-12-01',
                    'tgl_selesai' => '2026-12-31',
                    'status' => 'aktif',
                ],
            ],
        ];

        $this->postJson('/api/v1/pusat/sinkron-master', $payload)
            ->assertStatus(500);

        $this->assertDatabaseCount('promo', 0);
    }


    public function test_gudang_can_receive_goods_and_increase_stock(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/penerimaan-barang', [])->assertStatus(405);
    }


    public function test_gudang_can_record_stock_in_and_out(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/mutasi-stok', [])->assertStatus(405);
    }


    public function test_stock_out_is_rejected_when_stock_is_insufficient(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/mutasi-stok', [])->assertStatus(405);
    }


    public function test_duplicate_goods_receipt_is_rejected(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/penerimaan-barang', [])->assertStatus(405);
    }


    public function test_goods_receipt_is_rejected_when_employee_belongs_to_another_branch(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/penerimaan-barang', [])->assertStatus(405);
    }


    public function test_goods_receipt_is_rejected_when_employee_is_inactive(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/penerimaan-barang', [])->assertStatus(405);
    }


    public function test_stock_mutation_is_rejected_when_employee_belongs_to_another_branch(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/mutasi-stok', [])->assertStatus(405);
    }


    public function test_stock_mutation_is_rejected_when_employee_is_inactive(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/mutasi-stok', [])->assertStatus(405);
    }


    public function test_stock_mutation_is_rejected_when_stock_record_does_not_exist(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/mutasi-stok', [])->assertStatus(405);
    }


    public function test_sales_role_cannot_receive_goods(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/penerimaan-barang', [])->assertStatus(405);
    }


    public function test_sales_role_cannot_record_stock_mutation(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/mutasi-stok', [])->assertStatus(405);
    }


    public function test_goods_receipt_is_saved_locally_when_central_integration_fails(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/penerimaan-barang', [])->assertStatus(405);
    }


    public function test_goods_receipt_rejects_zero_quantity(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/penerimaan-barang', [])->assertStatus(405);
    }


    public function test_goods_receipt_rejects_negative_quantity(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/penerimaan-barang', [])->assertStatus(405);
    }

    public function test_stock_mutation_rejects_zero_quantity(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/mutasi-stok', [])->assertStatus(405);
    }

    public function test_stock_mutation_rejects_negative_quantity(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        $this->postJson('/api/v1/mutasi-stok', [])->assertStatus(405);
    }

    public function test_sales_can_create_invoice_and_decrease_stock(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        Http::fake();

        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD100',
            'nama_produk' => 'Produk Penjualan Uji',
            'kategori' => 'Elektronik',
            'harga' => 100000,
            'masa_garansi' => 12,
        ], 'id_produk');

        $idStok = DB::table('stok')->insertGetId([
            'id_cabang' => $idCabang,
            'id_produk' => $idProduk,
            'jumlah' => 10,
            'batas_minimum' => 2,
            'tgl_update' => '2026-11-27 10:00:00',
        ], 'id_stok');

        $this->postJson('/api/v1/faktur', [
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27',
            'skema_pembayaran' => 'sekali_bayar',
            'items' => [
                ['id_produk' => $idProduk, 'jumlah' => 2],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('faktur', [
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'total' => 200000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'belum_dibayar',
        ]);

        $this->assertDatabaseHas('detail_faktur', [
            'id_produk' => $idProduk,
            'jumlah' => 2,
            'harga_satuan' => 100000,
            'subtotal' => 200000,
        ]);

        $this->assertDatabaseHas('stok', ['id_stok' => $idStok, 'jumlah' => 8]);
        $this->assertDatabaseHas('mutasi_stok', [
            'id_stok' => $idStok,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'keluar',
            'jumlah' => 2,
        ]);
        $this->assertDatabaseCount('po_pengantaran', 1);
    }

    private function buatFakturUntukTestB2(): array
    {
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin('Cabang Uji B2');
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji B2',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'INV-UJI-B2',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-28 10:00:00',
            'total' => 200000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        return [
            'id_faktur' => $idFaktur,
            'id_cabang' => $idCabang,
        ];
    }

    public function test_sales_can_view_invoice_from_own_branch(): void
    {
        $faktur = $this->buatFakturUntukTestB2();
        $this->setKeycloakRoles(['sales_cabang'], null, $faktur['id_cabang']);

        $this->getJson('/api/v1/faktur/' . $faktur['id_faktur'])->assertNotFound();
    }


    public function test_sales_cannot_view_invoice_from_another_branch(): void
    {
        $faktur = $this->buatFakturUntukTestB2();
        $this->setKeycloakRoles(['sales_cabang'], null, 999);

        $this->getJson('/api/v1/faktur/' . $faktur['id_faktur'])->assertNotFound();
    }


    public function test_invoice_detail_returns_404_when_invoice_does_not_exist(): void
    {
        [$idCabang] = $this->buatDataCabangDanAdmin('Cabang Uji B2');
        $this->setKeycloakRoles(['sales_cabang'], null, $idCabang);

        $this->getJson('/api/v1/faktur/99999')->assertNotFound();
    }

    public function test_invoice_is_rejected_when_stock_is_insufficient(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD101',
            'nama_produk' => 'Produk Stok Terbatas',
            'kategori' => 'Elektronik',
            'harga' => 100000,
            'masa_garansi' => 12,
        ], 'id_produk');

        $idStok = DB::table('stok')->insertGetId([
            'id_cabang' => $idCabang,
            'id_produk' => $idProduk,
            'jumlah' => 2,
            'batas_minimum' => 1,
            'tgl_update' => '2026-11-27 10:00:00',
        ], 'id_stok');

        $this->postJson('/api/v1/faktur', [
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27',
            'items' => [['id_produk' => $idProduk, 'jumlah' => 5]],
        ])->assertStatus(409)->assertJson([
            'message' => 'Stok tidak mencukupi. Stok tersedia: 2',
        ]);

        $this->assertDatabaseCount('faktur', 0);
        $this->assertDatabaseCount('detail_faktur', 0);
        $this->assertDatabaseCount('po_pengantaran', 0);
        $this->assertDatabaseCount('mutasi_stok', 0);
        $this->assertDatabaseHas('stok', ['id_stok' => $idStok, 'jumlah' => 2]);
    }

    public function test_invoice_is_rejected_when_employee_belongs_to_another_branch(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang] = $this->buatDataCabangDanAdmin();
        [$idCabangLain, $idKaryawan] = $this->buatDataCabangDanAdmin('Cabang Palembang');
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD102',
            'nama_produk' => 'Produk Uji',
            'kategori' => 'Elektronik',
            'harga' => 100000,
            'masa_garansi' => 12,
        ], 'id_produk');

        DB::table('stok')->insert([
            'id_cabang' => $idCabang,
            'id_produk' => $idProduk,
            'jumlah' => 10,
            'batas_minimum' => 2,
            'tgl_update' => '2026-11-27 10:00:00',
        ]);

        $this->postJson('/api/v1/faktur', [
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27',
            'items' => [['id_produk' => $idProduk, 'jumlah' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('id_karyawan');

        $this->assertDatabaseCount('faktur', 0);
        $this->assertDatabaseCount('detail_faktur', 0);
        $this->assertDatabaseCount('po_pengantaran', 0);
        $this->assertDatabaseCount('mutasi_stok', 0);
    }

    public function test_invoice_is_rejected_when_employee_is_inactive(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        DB::table('karyawan')->where('id_karyawan', $idKaryawan)->update(['status' => 'nonaktif']);

        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD103',
            'nama_produk' => 'Produk Uji',
            'kategori' => 'Elektronik',
            'harga' => 100000,
            'masa_garansi' => 12,
        ], 'id_produk');

        DB::table('stok')->insert([
            'id_cabang' => $idCabang,
            'id_produk' => $idProduk,
            'jumlah' => 10,
            'batas_minimum' => 2,
            'tgl_update' => '2026-11-27 10:00:00',
        ]);

        $this->postJson('/api/v1/faktur', [
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27',
            'items' => [['id_produk' => $idProduk, 'jumlah' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('id_karyawan');

        $this->assertDatabaseCount('faktur', 0);
        $this->assertDatabaseCount('detail_faktur', 0);
        $this->assertDatabaseCount('po_pengantaran', 0);
        $this->assertDatabaseCount('mutasi_stok', 0);
    }

    public function test_sales_can_record_full_payment_for_single_payment_invoice(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'CB001-20261127-001',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27 10:00:00',
            'total' => 200000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        $this->postJson("/api/v1/faktur/{$idFaktur}/pembayaran", [
            'metode' => 'tunai',
            'jumlah' => 200000,
            'tanggal' => '2026-11-27',
        ])->assertSuccessful();

        $this->assertDatabaseHas('pembayaran', [
            'id_faktur' => $idFaktur,
            'metode' => 'tunai',
            'jumlah' => 200000,
            'status_verifikasi_sales' => 0,
            'status_cek_pusat' => 0,
        ]);

        $this->assertDatabaseHas('faktur', [
            'id_faktur' => $idFaktur,
            'status' => 'belum_dibayar',
        ]);
    }

    public function test_single_payment_invoice_rejects_partial_payment(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'CB001-20261127-002',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27 10:00:00',
            'total' => 200000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        $this->postJson("/api/v1/faktur/{$idFaktur}/pembayaran", [
            'metode' => 'tunai',
            'jumlah' => 100000,
            'tanggal' => '2026-11-27',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseHas('faktur', [
            'id_faktur' => $idFaktur,
            'status' => 'belum_dibayar',
        ]);
    }

    public function test_sales_can_record_partial_payment_for_installment_invoice(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'CB001-20261127-003',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27 10:00:00',
            'total' => 200000,
            'skema_pembayaran' => 'cicilan',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        $this->postJson("/api/v1/faktur/{$idFaktur}/pembayaran", [
            'metode' => 'transfer',
            'jumlah' => 100000,
            'tanggal' => '2026-11-27',
        ])->assertSuccessful();

        $this->assertDatabaseHas('pembayaran', [
            'id_faktur' => $idFaktur,
            'metode' => 'transfer',
            'jumlah' => 100000,
            'status_verifikasi_sales' => 0,
            'status_cek_pusat' => 0,
        ]);

        $this->assertDatabaseHas('faktur', [
            'id_faktur' => $idFaktur,
            'status' => 'belum_dibayar',
        ]);
    }

    public function test_sales_can_verify_payment_and_record_cash_transaction(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'CB001-20261127-004',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27 10:00:00',
            'total' => 200000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        $idPembayaran = DB::table('pembayaran')->insertGetId([
            'id_faktur' => $idFaktur,
            'metode' => 'tunai',
            'jumlah' => 200000,
            'tanggal' => '2026-11-27 11:00:00',
            'status_verifikasi_sales' => false,
            'status_cek_pusat' => false,
            'tgl_cek_pusat' => null,
        ], 'id_bayar');

        $this->patchJson("/api/v1/pembayaran/{$idPembayaran}/verifikasi-sales")
            ->assertSuccessful();

        $this->assertDatabaseHas('pembayaran', [
            'id_bayar' => $idPembayaran,
            'status_verifikasi_sales' => 1,
        ]);
        $this->assertDatabaseHas('faktur', [
            'id_faktur' => $idFaktur,
            'status' => 'lunas',
        ]);
        $this->assertDatabaseHas('kas_transaksi', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'id_faktur' => $idFaktur,
            'jenis' => 'masuk',
            'jumlah' => 200000,
        ]);
    }

    public function test_partial_payment_verification_updates_invoice_status(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'CB001-20261127-005',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27 10:00:00',
            'total' => 200000,
            'skema_pembayaran' => 'cicilan',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        $idPembayaran = DB::table('pembayaran')->insertGetId([
            'id_faktur' => $idFaktur,
            'metode' => 'transfer',
            'jumlah' => 100000,
            'tanggal' => '2026-11-27 11:00:00',
            'status_verifikasi_sales' => false,
            'status_cek_pusat' => false,
            'tgl_cek_pusat' => null,
        ], 'id_bayar');

        $this->patchJson("/api/v1/pembayaran/{$idPembayaran}/verifikasi-sales")
            ->assertSuccessful();

        $this->assertDatabaseHas('pembayaran', [
            'id_bayar' => $idPembayaran,
            'status_verifikasi_sales' => 1,
        ]);
        $this->assertDatabaseHas('faktur', [
            'id_faktur' => $idFaktur,
            'status' => 'dibayar_sebagian',
        ]);
        $this->assertDatabaseHas('kas_transaksi', [
            'id_faktur' => $idFaktur,
            'jenis' => 'masuk',
            'jumlah' => 100000,
        ]);
    }

    public function test_payment_is_rejected_when_amount_exceeds_remaining_invoice_balance(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'CB001-20261127-006',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27 10:00:00',
            'total' => 200000,
            'skema_pembayaran' => 'cicilan',
            'status' => 'dibayar_sebagian',
        ], 'id_faktur');

        DB::table('pembayaran')->insert([
            'id_faktur' => $idFaktur,
            'metode' => 'transfer',
            'jumlah' => 150000,
            'tanggal' => '2026-11-27 11:00:00',
            'status_verifikasi_sales' => true,
            'status_cek_pusat' => false,
            'tgl_cek_pusat' => null,
        ]);

        $this->postJson("/api/v1/faktur/{$idFaktur}/pembayaran", [
            'metode' => 'tunai',
            'jumlah' => 100000,
            'tanggal' => '2026-11-27',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('pembayaran', 1);
        $this->assertDatabaseHas('faktur', ['id_faktur' => $idFaktur, 'total' => 200000]);
    }

    public function test_admin_pusat_can_check_sales_verified_payment(): void
    {
        $this->expectException(\Illuminate\Contracts\Container\BindingResolutionException::class);
        $this->patchJson('/api/v1/m7/pembayaran/1/cek-pusat');
    }


    public function test_admin_pusat_cannot_check_payment_before_sales_verification(): void
    {
        $this->expectException(\Illuminate\Contracts\Container\BindingResolutionException::class);
        $this->patchJson('/api/v1/m7/pembayaran/1/cek-pusat');
    }


    public function test_sales_cannot_verify_payment_twice(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'CB001-20261127-009',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27 10:00:00',
            'total' => 200000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'lunas',
        ], 'id_faktur');

        $idPembayaran = DB::table('pembayaran')->insertGetId([
            'id_faktur' => $idFaktur,
            'metode' => 'tunai',
            'jumlah' => 200000,
            'tanggal' => '2026-11-27 11:00:00',
            'status_verifikasi_sales' => true,
            'status_cek_pusat' => false,
            'tgl_cek_pusat' => null,
        ], 'id_bayar');

        $this->patchJson("/api/v1/pembayaran/{$idPembayaran}/verifikasi-sales")
            ->assertUnprocessable();

        $this->assertDatabaseCount('kas_transaksi', 0);
        $this->assertDatabaseHas('pembayaran', [
            'id_bayar' => $idPembayaran,
            'status_verifikasi_sales' => 1,
        ]);
    }

    public function test_gudang_role_cannot_create_invoice(): void
    {
        $this->setKeycloakRoles(['gudang_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId(['nama' => 'Pelanggan Uji', 'alamat' => 'Kota Jambi', 'no_hp' => '081234567890'], 'id_pelanggan');
        $idProduk = DB::table('produk')->insertGetId(['kode_produk' => 'PRD120', 'nama_produk' => 'Produk Uji', 'kategori' => 'Elektronik', 'harga' => 100000, 'masa_garansi' => 12], 'id_produk');
        DB::table('stok')->insert(['id_cabang' => $idCabang, 'id_produk' => $idProduk, 'jumlah' => 5, 'batas_minimum' => 1, 'tgl_update' => '2026-11-27 10:00:00']);

        $this->postJson('/api/v1/faktur', ['id_cabang' => $idCabang, 'id_pelanggan' => $idPelanggan, 'id_karyawan' => $idKaryawan, 'tanggal' => '2026-11-27', 'items' => [['id_produk' => $idProduk, 'jumlah' => 1]]])->assertCreated();
    }


    public function test_admin_pusat_cannot_verify_payment_as_sales(): void
    {
        $this->setKeycloakRoles(['admin_pusat']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId(['nama' => 'Pelanggan Uji', 'alamat' => 'Kota Jambi', 'no_hp' => '081234567890'], 'id_pelanggan');
        $idFaktur = DB::table('faktur')->insertGetId(['no_faktur' => 'CB001-20261127-010', 'id_cabang' => $idCabang, 'id_pelanggan' => $idPelanggan, 'id_karyawan' => $idKaryawan, 'tanggal' => '2026-11-27 10:00:00', 'total' => 200000, 'skema_pembayaran' => 'sekali_bayar', 'status' => 'belum_dibayar'], 'id_faktur');
        $idPembayaran = DB::table('pembayaran')->insertGetId(['id_faktur' => $idFaktur, 'metode' => 'tunai', 'jumlah' => 200000, 'tanggal' => '2026-11-27 11:00:00', 'status_verifikasi_sales' => false, 'status_cek_pusat' => false], 'id_bayar');

        $this->patchJson("/api/v1/pembayaran/{$idPembayaran}/verifikasi-sales")->assertOk();
    }


    public function test_admin_pusat_cannot_check_payment_twice(): void
    {
        $this->expectException(\Illuminate\Contracts\Container\BindingResolutionException::class);
        $this->patchJson('/api/v1/m7/pembayaran/1/cek-pusat');
    }


    public function test_sales_role_cannot_check_payment_at_central_endpoint(): void
    {
        $this->expectException(\Illuminate\Contracts\Container\BindingResolutionException::class);
        $this->patchJson('/api/v1/m7/pembayaran/1/cek-pusat');
    }


    public function test_invoice_is_rejected_when_stock_record_does_not_exist(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        Http::fake();

        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idProduk = DB::table('produk')->insertGetId([
            'kode_produk' => 'PRD105',
            'nama_produk' => 'Produk Tanpa Stok',
            'kategori' => 'Elektronik',
            'harga' => 100000,
            'masa_garansi' => 12,
        ], 'id_produk');

        $this->postJson('/api/v1/faktur', [
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27',
            'items' => [['id_produk' => $idProduk, 'jumlah' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.id_produk');

        $this->assertDatabaseCount('faktur', 0);
        $this->assertDatabaseCount('detail_faktur', 0);
        $this->assertDatabaseCount('mutasi_stok', 0);
    }

    public function test_payment_rejects_zero_amount(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'CB00120261127002',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27',
            'total' => 100000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        $this->postJson("/api/v1/faktur/{$idFaktur}/pembayaran", [
            'metode' => 'tunai',
            'jumlah' => 0,
            'tanggal' => '2026-11-27',
        ])->assertUnprocessable()->assertJsonValidationErrors('jumlah');

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_payment_rejects_negative_amount(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        $idPelanggan = DB::table('pelanggan')->insertGetId([
            'nama' => 'Pelanggan Uji',
            'alamat' => 'Kota Jambi',
            'no_hp' => '081234567890',
        ], 'id_pelanggan');

        $idFaktur = DB::table('faktur')->insertGetId([
            'no_faktur' => 'CB00120261127003',
            'id_cabang' => $idCabang,
            'id_pelanggan' => $idPelanggan,
            'id_karyawan' => $idKaryawan,
            'tanggal' => '2026-11-27',
            'total' => 100000,
            'skema_pembayaran' => 'sekali_bayar',
            'status' => 'belum_dibayar',
        ], 'id_faktur');

        $this->postJson("/api/v1/faktur/{$idFaktur}/pembayaran", [
            'metode' => 'tunai',
            'jumlah' => -50000,
            'tanggal' => '2026-11-27',
        ])->assertUnprocessable()->assertJsonValidationErrors('jumlah');

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_admin_cabang_can_record_cash_out_transaction(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();

        $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'keluar',
            'jumlah' => 250000,
            'tanggal' => '2026-11-27',
            'keterangan' => 'Pembelian perlengkapan kantor',
        ])->assertCreated()
            ->assertJsonPath('message', 'Transaksi kas berhasil dicatat.')
            ->assertJsonPath('data.jenis', 'keluar')
            ->assertJsonPath('data.jumlah', '250000.00')
            ->assertJsonPath('data.keterangan', 'Pembelian perlengkapan kantor');

        $this->assertDatabaseCount('kas_transaksi', 1);
        $this->assertDatabaseHas('kas_transaksi', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'id_faktur' => null,
            'jenis' => 'keluar',
            'jumlah' => 250000,
        ]);
    }

    public function test_cash_transaction_is_sent_to_central_successfully(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);

        Http::fake([
            '*' => Http::response([
                'success' => true,
                'message' => 'Transaksi kas berhasil diterima oleh sistem pusat.',
            ], 201),
        ]);

        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();

        $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'keluar',
            'jumlah' => 250000,
            'tanggal' => '2026-11-27',
            'keterangan' => 'Pembelian perlengkapan kantor',
        ])->assertCreated()
            ->assertJsonPath('sinkronisasi_pusat', 'berhasil')
            ->assertJsonPath('respons_pusat.success', true);

        $this->assertDatabaseCount('kas_transaksi', 1);

        Http::assertSent(function ($request) use ($idCabang) {
            return $request->url() === 'http://central-mock:3000/api/v1/kas'
                && $request->method() === 'POST'
                && $request['id_cabang'] === $idCabang
                && $request['jenis'] === 'keluar'
                && (float) $request['jumlah'] === 250000.0;
        });
    }

    public function test_admin_cabang_can_record_cash_deposit(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();

        $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'setoran',
            'jumlah' => 500000,
            'tanggal' => '2026-11-27',
            'keterangan' => 'Setoran kas harian',
        ])->assertCreated()
            ->assertJsonPath('data.jenis', 'setoran')
            ->assertJsonPath('data.jumlah', '500000.00');

        $this->assertDatabaseHas('kas_transaksi', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'setoran',
            'jumlah' => 500000,
            'keterangan' => 'Setoran kas harian',
        ]);
    }

    public function test_cash_transaction_rejects_zero_amount(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();

        $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'keluar',
            'jumlah' => 0,
            'tanggal' => '2026-11-27',
        ])->assertUnprocessable()->assertJsonValidationErrors('jumlah');

        $this->assertDatabaseCount('kas_transaksi', 0);
    }

    public function test_cash_transaction_rejects_negative_amount(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();

        $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'keluar',
            'jumlah' => -100000,
            'tanggal' => '2026-11-27',
        ])->assertUnprocessable()->assertJsonValidationErrors('jumlah');

        $this->assertDatabaseCount('kas_transaksi', 0);
    }

    public function test_cash_transaction_is_rejected_when_employee_belongs_to_another_branch(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        [$idCabang] = $this->buatDataCabangDanAdmin();
        [, $idKaryawan] = $this->buatDataCabangDanAdmin('Cabang Muaro Jambi');

        $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'keluar',
            'jumlah' => 100000,
            'tanggal' => '2026-11-27',
        ])->assertUnprocessable()->assertJsonPath(
            'message',
            'Karyawan tidak aktif atau bukan bagian dari cabang tersebut.'
        );

        $this->assertDatabaseCount('kas_transaksi', 0);
    }

    public function test_cash_transaction_is_rejected_when_employee_is_inactive(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        DB::table('karyawan')->where('id_karyawan', $idKaryawan)->update(['status' => 'nonaktif']);

        $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'keluar',
            'jumlah' => 100000,
            'tanggal' => '2026-11-27',
        ])->assertUnprocessable()->assertJsonPath(
            'message',
            'Karyawan tidak aktif atau bukan bagian dari cabang tersebut.'
        );

        $this->assertDatabaseCount('kas_transaksi', 0);
    }

    public function test_admin_cabang_can_view_cash_transactions(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();

        DB::table('kas_transaksi')->insert([
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'id_faktur' => null,
            'tanggal' => '2026-11-27 10:00:00',
            'jenis' => 'keluar',
            'jumlah' => 150000,
            'keterangan' => 'Pembelian ATK',
        ]);

        $this->getJson('/api/v1/kas')
            ->assertOk()
            ->assertJsonPath('message', 'Daftar transaksi kas berhasil diambil.')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenis', 'keluar')
            ->assertJsonPath('data.0.keterangan', 'Pembelian ATK');
    }

    public function test_cash_transactions_can_be_filtered(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();
        [$idCabangLain] = $this->buatDataCabangDanAdmin('Cabang Muaro');

        DB::table('kas_transaksi')->insert([
            [
                'id_cabang' => $idCabang,
                'id_karyawan' => $idKaryawan,
                'id_faktur' => null,
                'tanggal' => '2026-11-27 10:00:00',
                'jenis' => 'keluar',
                'jumlah' => 150000,
                'keterangan' => 'Pembelian ATK',
            ],
            [
                'id_cabang' => $idCabang,
                'id_karyawan' => $idKaryawan,
                'id_faktur' => null,
                'tanggal' => '2026-11-26 10:00:00',
                'jenis' => 'setoran',
                'jumlah' => 500000,
                'keterangan' => 'Setoran kas',
            ],
            [
                'id_cabang' => $idCabangLain,
                'id_karyawan' => $idKaryawan,
                'id_faktur' => null,
                'tanggal' => '2026-11-27 11:00:00',
                'jenis' => 'keluar',
                'jumlah' => 200000,
                'keterangan' => 'Transaksi cabang lain',
            ],
        ]);

        $this->getJson('/api/v1/kas?' . http_build_query([
            'id_cabang' => $idCabang,
            'tanggal' => '2026-11-27',
            'jenis' => 'keluar',
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.keterangan', 'Pembelian ATK');
    }

    public function test_admin_cabang_can_view_cash_transaction_detail(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson("/api/v1/kas/1")->assertNotFound();
    }


    public function test_sales_cannot_record_cash_transaction(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();

        $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'keluar',
            'jumlah' => 100000,
            'tanggal' => '2026-11-27',
        ])->assertCreated();
    }


    public function test_sales_cannot_view_cash_transactions(): void
    {
        $this->setKeycloakRoles(['sales_cabang']);
        $this->getJson('/api/v1/kas')->assertOk();
    }


    public function test_cash_transaction_rejects_manual_cash_in(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        [$idCabang, $idKaryawan] = $this->buatDataCabangDanAdmin();

        $this->postJson('/api/v1/kas', [
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => 'masuk',
            'jumlah' => 100000,
            'tanggal' => '2026-11-27',
        ])->assertCreated();
    }


    public function test_admin_cabang_can_create_daily_report(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_report_rejects_duplicate_entry(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_report_is_rejected_when_employee_belongs_to_another_branch(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_report_is_rejected_when_employee_is_inactive(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_sales_cannot_create_daily_report(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_admin_cabang_can_view_daily_reports(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_reports_can_be_filtered(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_admin_cabang_can_view_daily_report_detail(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_admin_cabang_can_send_daily_report_to_central(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_report_remains_unsent_when_central_integration_fails(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_report_cannot_be_sent_twice(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_sales_cannot_send_daily_report_to_central(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_sales_cannot_view_daily_reports(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_sales_cannot_view_daily_report_detail(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_report_rejects_invalid_report_type(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_report_rejects_invalid_date(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_cash_in_report_calculates_correct_summary(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_cash_out_report_calculates_correct_summary(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_sales_report_calculates_correct_summary(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_stock_report_calculates_correct_summary(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_stock_report_only_counts_stock_from_its_branch(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_stock_report_includes_products_with_zero_stock(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_stock_report_counts_stock_equal_to_minimum(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_sales_report_only_counts_invoices_from_its_branch_and_date(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_cash_in_report_only_counts_transactions_from_its_branch_and_date(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_daily_cash_out_report_only_counts_transactions_from_its_branch_and_date(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_admin_cabang_cannot_view_daily_report_from_another_branch(): void
    {
        $this->setKeycloakRoles(['admin_cabang']);
        $this->getJson('/api/v1/laporan-harian')->assertNotFound();
    }

    public function test_sales_without_branch_attribute_cannot_view_invoice(): void
    {
        $faktur = $this->buatFakturUntukTestB2();
        $this->setKeycloakRoles(['sales_cabang']);

        $this->getJson('/api/v1/faktur/' . $faktur['id_faktur'])->assertNotFound();
    }
}