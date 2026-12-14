<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\DetailFaktur;
use App\Models\Faktur;
use App\Models\KasTransaksi as Kas;
use App\Models\MutasiStok;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PenerimaanBarang;
use App\Models\POPengantaran as PoPengantaran;
use App\Models\Produk;
use App\Models\Promo;
use App\Models\Stok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SimpulWebController extends Controller
{
    private const ROLES = [
        'admin_cabang' => [
            'username' => 'admin.cabang',
            'name' => 'Admin Cabang',
            'role' => 'Admin Cabang',
            'initials' => 'AC',
        ],
        'sales_cabang' => [
            'username' => 'sales.jambi',
            'name' => 'Sales Cabang',
            'role' => 'Sales Cabang',
            'initials' => 'SC',
        ],
        'gudang_cabang' => [
            'username' => 'gudang.jambi',
            'name' => 'Petugas Gudang',
            'role' => 'Petugas Gudang',
            'initials' => 'PG',
        ],
        'manajer_cabang' => [
            'username' => 'manajer.jambi',
            'name' => 'Manajer Cabang',
            'role' => 'Manajer Cabang',
            'initials' => 'MC',
        ],
        'admin_pusat' => [
            'username' => 'admin.pusat',
            'name' => 'Admin Pusat',
            'role' => 'Admin Pusat',
            'initials' => 'AP',
        ],
    ];

    // =========================================================================
    // AUTENTIKASI & SESI
    // =========================================================================

    public function showLogin()
    {
        if (session()->has('role_key')) {
            return session('role_key') === 'admin_pusat'
                ? redirect('/pusat')
                : redirect('/dashboard');
        }

        return view('pages.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $uname = strtolower(trim($request->input('username')));
        $pwd = $request->input('password');

        if ($pwd !== 'simpul2026') {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Nama pengguna atau kata sandi salah.');
        }

        // Pecah format "peran.cabang" (contoh: admin.jambi, sales.jambi, gudang.jambi, admin.pusat)
        $parts = explode('.', $uname, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Format nama pengguna harus peran.cabang (contoh: gudang.jambi atau sales.jambi).');
        }

        [$prefixPeran, $suffixCabang] = $parts;

        $matchedKey = match (true) {
            $prefixPeran === 'admin' && $suffixCabang === 'pusat' => 'admin_pusat',
            $prefixPeran === 'admin' => 'admin_cabang',
            $prefixPeran === 'sales' => 'sales_cabang',
            in_array($prefixPeran, ['gudang', 'petugas', 'petugas_gudang'], true) => 'gudang_cabang',
            $prefixPeran === 'manajer' => 'manajer_cabang',
            default => null,
        };

        if (!$matchedKey) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Peran tidak dikenali. Gunakan awalan admin, sales, gudang, atau manajer.');
        }

        // Cocokkan cabang dari bagian belakang username (jambi, palembang, pekanbaru, jakarta, bandung)
        $matchedCabang = null;
        if (!in_array($suffixCabang, ['pusat', 'cabang'], true)) {
            $matchedCabang = Cabang::whereRaw('LOWER(nama_cabang) LIKE ?', ['%' . $suffixCabang . '%'])
                ->orderBy('id_cabang')
                ->first();
        }

        $defaultCabang = $matchedCabang ?? Cabang::orderBy('id_cabang')->first();
        $idCabang = $defaultCabang ? (int) $defaultCabang->id_cabang : 1;

        // Ambil nama asli karyawan aktif dari tabel karyawan sesuai peran & cabang
        $karyawanQuery = DB::table('karyawan')
            ->where('peran', $matchedKey)
            ->where('status', 'aktif');

        if ($matchedKey !== 'admin_pusat') {
            $karyawanQuery->where('id_cabang', $idCabang);
        }

        $karyawan = $karyawanQuery->first()
            ?? DB::table('karyawan')->where('peran', $matchedKey)->where('status', 'aktif')->first();

        $displayName = $karyawan->nama ?? self::ROLES[$matchedKey]['name'];
        $words = preg_split('/\s+/', trim($displayName));
        $initials = count($words) >= 2
            ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
            : strtoupper(substr($displayName, 0, 2));

        session([
            'role_key' => $matchedKey,
            'user_name' => $displayName,
            'user_role' => self::ROLES[$matchedKey]['role'],
            'user_initials' => $initials,
            'id_cabang' => $idCabang,
            'pusat_online' => true,
        ]);

        return $matchedKey === 'admin_pusat'
            ? redirect('/pusat')
            : redirect('/dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->flush();

        return redirect('/login')->with('sukses', 'Anda telah keluar dari sistem.');
    }

    public function switchCabang(Request $request)
    {
        if ($this->currentRoleKey() !== 'admin_pusat') {
            return back()->with('error', 'Akses terbatas pada cabang masing-masing.');
        }

        $request->validate([
            'id_cabang' => ['required', 'integer', 'exists:cabang,id_cabang'],
        ]);

        session(['id_cabang' => (int) $request->input('id_cabang')]);

        return back()->with('sukses', 'Cabang aktif berhasil diperbarui.');
    }

    // =========================================================================
    // HELPER KONTEKS CABANG & USER
    // =========================================================================

    private function currentCabangId(): int
    {
        $id = (int) session('id_cabang', 0);
        if ($id > 0 && Cabang::where('id_cabang', $id)->exists()) {
            return $id;
        }

        $first = Cabang::orderBy('id_cabang')->first();
        $fallback = $first ? (int) $first->id_cabang : 1;
        session(['id_cabang' => $fallback]);

        return $fallback;
    }

    private function sharedViewData(): array
    {
        $roleKey = (string) session('role_key', 'admin_cabang');
        $roleMeta = self::ROLES[$roleKey] ?? self::ROLES['admin_cabang'];
        $idCabang = $this->currentCabangId();
        $cabangs = Cabang::orderBy('id_cabang')->get();
        $activeCabang = $cabangs->firstWhere('id_cabang', $idCabang) ?? $cabangs->first();

        return [
            'roleKey' => $roleKey,
            'userName' => session('user_name', $roleMeta['name']),
            'userRole' => session('user_role', $roleMeta['role']),
            'userInitials' => session('user_initials', $roleMeta['initials']),
            'idCabang' => $idCabang,
            'cabangs' => $cabangs,
            'activeCabang' => $activeCabang,
        ];
    }

    private function currentRoleKey(): string
    {
        return (string) session('role_key', '');
    }

    private function denyIfRole(array $forbiddenRoles, string $redirectTo, string $message)
    {
        if (in_array($this->currentRoleKey(), $forbiddenRoles, true)) {
            return redirect($redirectTo)->with('error', $message);
        }

        return null;
    }

    private function allowOnlyRoles(array $allowedRoles, string $redirectTo, string $message)
    {
        if (!in_array($this->currentRoleKey(), $allowedRoles, true)) {
            return redirect($redirectTo)->with('error', $message);
        }

        return null;
    }

    // =========================================================================
    // 1. DASHBOARD CABANG
    // =========================================================================

    public function dashboard()
    {
        $data = $this->sharedViewData();
        $idCabang = $data['idCabang'];
        $today = now()->toDateString();

        $faktursHariIni = Faktur::with('pelanggan')
            ->where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->orderByDesc('id_faktur')
            ->get();

        $penjualanHariIni = (float) $faktursHariIni->sum('total');
        $jumlahFakturHariIni = $faktursHariIni->count();

        $fakturBelumLunas = Faktur::where('id_cabang', $idCabang)
            ->whereIn('status', ['belum_dibayar', 'dibayar_sebagian'])
            ->count();

        $kasMasukHariIni = (float) Kas::where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->where('jenis', 'masuk')
            ->sum('jumlah');

        $kasKeluarHariIni = (float) Kas::where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->where('jenis', 'keluar')
            ->sum('jumlah');

        $setoranHariIni = (float) Kas::where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->where('jenis', 'setoran')
            ->sum('jumlah');

        $totalKeluarHariIni = $kasKeluarHariIni + $setoranHariIni;
        $saldoKasHariIni = $kasMasukHariIni - $totalKeluarHariIni;

        $stokList = Stok::with('produk')
            ->where('id_cabang', $idCabang)
            ->get();

        $stokTersedia = (int) $stokList->sum('jumlah');
        $kategoriCount = $stokList->pluck('produk.kategori')->filter()->unique()->count() ?: $stokList->count();
        $stokMinimumList = $stokList->filter(fn ($s) => $s->jumlah <= $s->batas_minimum)->values();

        $kirimanMenunggu = PenerimaanBarang::where('id_cabang', $idCabang)->count();
        $menungguCount = max(0, 2 - $kirimanMenunggu);

        // Tren penjualan 7 hari terakhir untuk grafik dashboard
        $tren7Hari = [];
        for ($i = 6; $i >= 0; $i--) {
            $tgl = now()->subDays($i);
            $totalHari = (float) Faktur::where('id_cabang', $idCabang)
                ->whereDate('tanggal', $tgl->toDateString())
                ->sum('total');

            $tren7Hari[] = [
                'tanggal' => $tgl->format('d M'),
                'hari' => $tgl->translatedFormat('D'),
                'total' => $totalHari,
            ];
        }

        $fakturTerbaru = Faktur::with(['pelanggan', 'pembayaran'])
            ->where('id_cabang', $idCabang)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_faktur')
            ->limit(6)
            ->get();

        $aktivitas = $fakturTerbaru->take(5)->map(function ($f) {
            return [
                'judul' => 'Faktur ' . $f->no_faktur . ' (' . ($f->pelanggan->nama ?? 'Pelanggan') . ')',
                'sub' => \Carbon\Carbon::parse($f->tanggal)->format('d M Y · H:i'),
                'nilai' => 'Rp' . number_format((float) $f->total, 0, ',', '.'),
                'warna' => $f->status === 'lunas' ? 'emerald' : 'amber',
            ];
        })->toArray();

        return view('pages.dashboard', array_merge($data, [
            'penjualanHariIni' => $penjualanHariIni,
            'jumlahFakturHariIni' => $jumlahFakturHariIni,
            'fakturBelumLunas' => $fakturBelumLunas,
            'stokTersedia' => $stokTersedia,
            'kategoriCount' => $kategoriCount,
            'kasMasuk' => $kasMasukHariIni,
            'kasKeluar' => $totalKeluarHariIni,
            'saldoKasHariIni' => $saldoKasHariIni,
            'kasMasukHariIni' => $kasMasukHariIni,
            'kasKeluarHariIni' => $totalKeluarHariIni,
            'stokMinimumList' => $stokMinimumList,
            'menungguCount' => $menungguCount,
            'tren7Hari' => $tren7Hari,
            'total7Hari' => collect($tren7Hari)->sum('total'),
            'aktivitas' => $aktivitas,
            'faktur' => $fakturTerbaru,
            'fakturTerbaru' => $fakturTerbaru,
        ]));
    }

    // =========================================================================
    // 2. PRODUK, PROMO & PELANGGAN
    // =========================================================================

    public function master(Request $request)
    {
        $data = $this->sharedViewData();
        $idCabang = $data['idCabang'];
        $tab = $request->query('tab', 'produk');

        if ($data['roleKey'] === 'gudang_cabang' && $tab === 'pelanggan') {
            $tab = 'produk';
        }

        $produk = Produk::orderBy('kode_produk')->get();
        $kategoris = $produk->pluck('kategori')->filter()->unique()->values();
        $stokMap = Stok::where('id_cabang', $idCabang)->pluck('jumlah', 'id_produk');
        $promo = Promo::orderByDesc('id_promo')->get();
        $pelangganQuery = Pelanggan::orderByDesc('id_pelanggan');
        if ($data['roleKey'] !== 'admin_pusat') {
            $pelangganQuery->whereRaw('LOWER(alamat) LIKE ?', ['%jambi%']);
        }
        $pelanggan = $pelangganQuery->get();

        return view('pages.produk-promo-pelanggan', array_merge($data, [
            'tab' => $tab,
            'produk' => $produk,
            'kategoris' => $kategoris,
            'stokMap' => $stokMap,
            'promo' => $promo,
            'pelanggan' => $pelanggan,
            'cabang' => $data['cabangs'],
        ]));
    }

    public function storePelanggan(Request $request)
    {
        if ($resp = $this->denyIfRole(['gudang_cabang'], '/master?tab=produk', 'Petugas Gudang tidak memiliki akses untuk menambah pelanggan.')) {
            return $resp;
        }

        $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'alamat' => ['required', 'string'],
            'no_hp' => ['required', 'string', 'max:30'],
        ]);

        Pelanggan::create([
            'nama' => $request->input('nama'),
            'alamat' => $request->input('alamat'),
            'no_hp' => $request->input('no_hp'),
        ]);

        return redirect('/master?tab=pelanggan')->with('sukses', 'Pelanggan baru berhasil ditambahkan.');
    }

    // =========================================================================
    // 3. STOK & GUDANG
    // =========================================================================

    public function stok(Request $request)
    {
        $data = $this->sharedViewData();
        $idCabang = $data['idCabang'];
        $tab = $request->query('tab', 'saldo');

        if ($data['roleKey'] === 'sales_cabang' && in_array($tab, ['kiriman', 'mutasi'], true)) {
            $tab = 'saldo';
        }

        $stok = Stok::with('produk')
            ->where('id_cabang', $idCabang)
            ->orderBy('id_produk')
            ->get();

        $totalStok = (int) $stok->sum('jumlah');
        $stokMinimumCount = $stok->filter(fn ($s) => $s->jumlah <= $s->batas_minimum)->count();

        $produkList = Produk::orderBy('kode_produk')->get();
        $p1 = $produkList->first();
        $p2 = $produkList->skip(1)->first() ?? $p1;

        $daftarKiriman = [];
        if ($p1) {
            $daftarKiriman[] = [
                'no_dokumen_pusat' => 'DOK-PST-2026-081',
                'id_produk' => $p1->id_produk,
                'kode_produk' => $p1->kode_produk,
                'nama_produk' => $p1->nama_produk,
                'jumlah' => 8,
                'tanggal_kirim' => now()->subDay()->format('d M Y'),
            ];
        }
        if ($p2) {
            $daftarKiriman[] = [
                'no_dokumen_pusat' => 'DOK-PST-2026-082',
                'id_produk' => $p2->id_produk,
                'kode_produk' => $p2->kode_produk,
                'nama_produk' => $p2->nama_produk,
                'jumlah' => 12,
                'tanggal_kirim' => now()->format('d M Y'),
            ];
        }

        $diterimaDocs = PenerimaanBarang::where('id_cabang', $idCabang)
            ->pluck('no_dokumen_pusat')
            ->toArray();

        $kirimanPusat = collect($daftarKiriman)->map(function ($item) use ($diterimaDocs) {
            $item['sudah_diterima'] = in_array($item['no_dokumen_pusat'], $diterimaDocs, true);

            return $item;
        });

        if (Schema::hasTable('kiriman_pusat')) {
            $kirimanDb = DB::table('kiriman_pusat')
                ->where('id_cabang', $idCabang)
                ->orderByDesc('id_kiriman')
                ->get();

            foreach ($kirimanDb as $kd) {
                $prod = $produkList->firstWhere('id_produk', $kd->id_produk);
                if ($prod) {
                    $kirimanPusat->push([
                        'no_dokumen_pusat' => $kd->no_dokumen_pusat,
                        'id_produk' => $prod->id_produk,
                        'kode_produk' => $prod->kode_produk,
                        'nama_produk' => $prod->nama_produk,
                        'jumlah' => (int) $kd->jumlah,
                        'tanggal_kirim' => \Carbon\Carbon::parse($kd->tanggal_kirim)->format('d M Y'),
                        'sudah_diterima' => $sudahDiterima = in_array($kd->no_dokumen_pusat, $diterimaDocs, true) || $kd->status === 'diterima',
                    ]);
                }
            }
        }

        $menungguCount = $kirimanPusat->where('sudah_diterima', false)->count();

        $mutasis = MutasiStok::with('stok.produk')
            ->whereHas('stok', fn ($q) => $q->where('id_cabang', $idCabang))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_mutasi')
            ->limit(30)
            ->get();

        $selectedProdukId = (int) $request->query('id_produk', $p1 ? $p1->id_produk : 1);
        $selectedProduk = $produkList->firstWhere('id_produk', $selectedProdukId) ?? $p1;
        $stokAntarCabang = [];

        if ($selectedProduk) {
            foreach ($data['cabangs'] as $cb) {
                $stCab = Stok::where('id_cabang', $cb->id_cabang)
                    ->where('id_produk', $selectedProduk->id_produk)
                    ->first();

                $stokAntarCabang[] = [
                    'id_cabang' => $cb->id_cabang,
                    'nama_cabang' => $cb->nama_cabang,
                    'jumlah' => $stCab ? (int) $stCab->jumlah : 0,
                ];
            }
        }

        return view('pages.stok-gudang', array_merge($data, [
            'tab' => $tab,
            'stok' => $stok,
            'totalStok' => $totalStok,
            'stokMinimumCount' => $stokMinimumCount,
            'kirimanPusat' => $kirimanPusat,
            'menungguCount' => $menungguCount,
            'mutasis' => $mutasis,
            'produk' => $produkList,
            'selectedProduk' => $selectedProduk,
            'selectedProdukId' => $selectedProduk ? $selectedProduk->id_produk : 0,
            'stokAntarCabang' => $stokAntarCabang,
        ]));
    }

    public function konfirmasiTerima(Request $request)
    {
        return $this->konfirmasiTerimaBarang($request);
    }

    public function konfirmasiTerimaBarang(Request $request)
    {
        if ($resp = $this->allowOnlyRoles(['gudang_cabang', 'admin_cabang', 'admin_pusat'], '/stok?tab=kiriman', 'Hanya Petugas Gudang atau Admin yang dapat mengonfirmasi penerimaan barang.')) {
            return $resp;
        }

        $request->validate([
            'no_dokumen_pusat' => ['required', 'string', 'max:100'],
            'id_produk' => ['required', 'integer', 'exists:produk,id_produk'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $idCabang = $this->currentCabangId();
        $noDok = $request->input('no_dokumen_pusat');
        $idProduk = (int) $request->input('id_produk');
        $jumlah = (int) $request->input('jumlah');

        $sudahAda = PenerimaanBarang::where('id_cabang', $idCabang)
            ->where('no_dokumen_pusat', $noDok)
            ->exists();

        if ($sudahAda) {
            return redirect('/stok?tab=kiriman')->with('error', 'Dokumen kiriman tersebut sudah pernah dikonfirmasi.');
        }

        $idKaryawan = DB::table('karyawan')
            ->where('id_cabang', $idCabang)
            ->where('peran', 'gudang_cabang')
            ->value('id_karyawan')
            ?? DB::table('karyawan')->where('id_cabang', $idCabang)->value('id_karyawan')
            ?? 3;

        DB::transaction(function () use ($idCabang, $idKaryawan, $noDok, $idProduk, $jumlah) {
            DB::table('penerimaan_barang')->insert([
                'id_cabang' => $idCabang,
                'id_karyawan' => $idKaryawan,
                'id_produk' => $idProduk,
                'no_dokumen_pusat' => $noDok,
                'jumlah' => $jumlah,
                'tanggal' => now(),
            ]);

            if (Schema::hasTable('kiriman_pusat')) {
                DB::table('kiriman_pusat')
                    ->where('id_cabang', $idCabang)
                    ->where('no_dokumen_pusat', $noDok)
                    ->update(['status' => 'diterima', 'updated_at' => now()]);
            }

            $stok = Stok::where('id_cabang', $idCabang)
                ->where('id_produk', $idProduk)
                ->lockForUpdate()
                ->first();

            if (!$stok) {
                $stok = Stok::create([
                    'id_cabang' => $idCabang,
                    'id_produk' => $idProduk,
                    'jumlah' => 0,
                    'batas_minimum' => 5,
                ]);
            }

            $stok->increment('jumlah', $jumlah);

            DB::table('mutasi_stok')->insert([
                'id_stok' => $stok->id_stok,
                'id_karyawan' => $idKaryawan,
                'jenis' => 'masuk',
                'jumlah' => $jumlah,
                'referensi_dokumen' => $noDok,
                'tanggal' => now(),
            ]);
        });

        return redirect('/stok?tab=kiriman')->with('sukses', 'Penerimaan barang dikonfirmasi & saldo stok bertambah.');
    }

    // =========================================================================
    // 4. PENJUALAN & FAKTUR
    // =========================================================================

    public function penjualan(Request $request)
    {
        $data = $this->sharedViewData();
        $idCabang = $data['idCabang'];
        $defaultTab = $data['roleKey'] === 'sales_cabang' ? 'buat' : 'daftar';
        $tab = $request->query('tab', $defaultTab);

        if ($data['roleKey'] !== 'sales_cabang' && $tab === 'buat') {
            $tab = 'daftar';
        }

        $pelangganQuery = Pelanggan::orderBy('nama');
        if ($data['roleKey'] !== 'admin_pusat') {
            $pelangganQuery->whereRaw('LOWER(alamat) LIKE ?', ['%jambi%']);
        }

        $pelanggan = $pelangganQuery->get();
        $stok = Stok::with('produk')->where('id_cabang', $idCabang)->get();
        $promo = Promo::where('status', 'aktif')->get();

        $faktur = Faktur::with(['pelanggan', 'detailFaktur.produk', 'pembayaran', 'poPengantaran'])
            ->where('id_cabang', $idCabang)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_faktur')
            ->get();

        return view('pages.penjualan-faktur', array_merge($data, [
            'tab' => $tab,
            'pelanggan' => $pelanggan,
            'stok' => $stok,
            'promo' => $promo,
            'faktur' => $faktur,
        ]));
    }

    public function storeFaktur(Request $request)
    {
        if ($resp = $this->allowOnlyRoles(['sales_cabang', 'admin_cabang', 'admin_pusat'], '/penjualan?tab=daftar', 'Peran Anda tidak berhak membuat faktur.')) {
            return $resp;
        }

        $request->validate([
            'id_pelanggan' => ['required', 'integer', 'exists:pelanggan,id_pelanggan'],
            'skema_pembayaran' => ['required', 'in:sekali_bayar,cicilan'],
            'kode_promo' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_produk' => ['required', 'integer', 'exists:produk,id_produk'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $idCabang = $this->currentCabangId();
        $itemsInput = $request->input('items', []);

        // Gabungkan kuantitas jika produk yang sama dipilih lebih dari satu baris
        $aggregatedItems = [];
        foreach ($itemsInput as $item) {
            $idProduk = (int) $item['id_produk'];
            $qty = (int) $item['jumlah'];
            $aggregatedItems[$idProduk] = ($aggregatedItems[$idProduk] ?? 0) + $qty;
        }

        // Validasi awal ketersediaan stok sebelum membuka transaksi
        foreach ($aggregatedItems as $idProduk => $totalQty) {
            $stok = Stok::with('produk')
                ->where('id_cabang', $idCabang)
                ->where('id_produk', $idProduk)
                ->first();

            if (!$stok || $stok->jumlah < $totalQty) {
                $nama = $stok?->produk?->nama_produk ?? 'Produk';

                return back()->withInput()->with('error', "Stok {$nama} tidak mencukupi (tersedia: " . ($stok->jumlah ?? 0) . ').');
            }
        }

        $promo = null;
        $kodePromo = strtoupper(trim((string) $request->input('kode_promo')));
        if ($kodePromo !== '') {
            $promo = Promo::where('kode_promo', $kodePromo)
                ->where('status', 'aktif')
                ->first();
        }

        $idKaryawanSales = DB::table('karyawan')
            ->where('id_cabang', $idCabang)
            ->where('peran', 'sales_cabang')
            ->value('id_karyawan')
            ?? DB::table('karyawan')->where('id_cabang', $idCabang)->value('id_karyawan')
            ?? 2;

        try {
            $noFaktur = DB::transaction(function () use ($idCabang, $idKaryawanSales, $request, $aggregatedItems, $promo) {
                $subtotal = 0;
                $preparedItems = [];

                // Kunci baris stok dengan lockForUpdate() agar aman dari race condition
                foreach ($aggregatedItems as $idProduk => $qty) {
                    $stok = Stok::with('produk')
                        ->where('id_cabang', $idCabang)
                        ->where('id_produk', $idProduk)
                        ->lockForUpdate()
                        ->first();

                    if (!$stok || $stok->jumlah < $qty) {
                        $nama = $stok?->produk?->nama_produk ?? 'Produk';
                        throw new \RuntimeException("Stok {$nama} tidak mencukupi (tersedia: " . ($stok->jumlah ?? 0) . ').');
                    }

                    $harga = (float) ($stok->produk->harga ?? 0);
                    $sub = $harga * $qty;
                    $subtotal += $sub;

                    $preparedItems[] = [
                        'stok' => $stok,
                        'id_produk' => $idProduk,
                        'jumlah' => $qty,
                        'harga_satuan' => $harga,
                        'subtotal' => $sub,
                    ];
                }

                $diskon = 0;
                if ($promo) {
                    if ($promo->jenis_potongan === 'persen') {
                        $persen = min(100, max(0, (float) $promo->nilai));
                        $diskon = $subtotal * ($persen / 100);
                    } else {
                        $diskon = min($subtotal, max(0, (float) $promo->nilai));
                    }
                }

                $totalAkhir = max(0, $subtotal - $diskon);
                $noFaktur = 'FKT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

                $faktur = Faktur::create([
                    'no_faktur' => $noFaktur,
                    'id_cabang' => $idCabang,
                    'id_karyawan' => $idKaryawanSales,
                    'id_pelanggan' => (int) $request->input('id_pelanggan'),
                    'id_promo' => $promo?->id_promo,
                    'tanggal' => now(),
                    'total' => $totalAkhir,
                    'skema_pembayaran' => $request->input('skema_pembayaran'),
                    'status' => 'belum_dibayar',
                ]);

                foreach ($preparedItems as $pi) {
                    DetailFaktur::create([
                        'id_faktur' => $faktur->id_faktur,
                        'id_produk' => $pi['id_produk'],
                        'jumlah' => $pi['jumlah'],
                        'harga_satuan' => $pi['harga_satuan'],
                        'subtotal' => $pi['subtotal'],
                    ]);

                    $pi['stok']->decrement('jumlah', $pi['jumlah']);

                    DB::table('mutasi_stok')->insert([
                        'id_stok' => $pi['stok']->id_stok,
                        'id_karyawan' => $idKaryawanSales,
                        'jenis' => 'keluar',
                        'jumlah' => $pi['jumlah'],
                        'referensi_dokumen' => $noFaktur,
                        'tanggal' => now(),
                    ]);
                }

                PoPengantaran::create([
                    'id_faktur' => $faktur->id_faktur,
                    'no_po' => 'PO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                    'status' => 'draf',
                    'tanggal' => now(),
                ]);

                return $noFaktur;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect('/penjualan?tab=daftar')->with('sukses', "Faktur {$noFaktur} & draf PO pengantaran berhasil dibuat, stok otomatis terpotong.");
    }

    public function storePembayaran(Request $request)
    {
        if ($resp = $this->allowOnlyRoles(['sales_cabang', 'admin_cabang', 'admin_pusat'], '/penjualan?tab=daftar', 'Peran Anda tidak berhak mencatat pembayaran.')) {
            return $resp;
        }

        $request->validate([
            'id_faktur' => ['required', 'integer', 'exists:faktur,id_faktur'],
            'metode' => ['required', 'in:tunai,transfer,debit,kredit'],
            'jumlah' => ['required', 'numeric', 'min:1'],
        ]);

        $idCabang = $this->currentCabangId();
        $faktur = Faktur::with('pembayaran')
            ->where('id_cabang', $idCabang)
            ->findOrFail((int) $request->input('id_faktur'));

        $sudahDibayar = (float) $faktur->pembayaran->sum('jumlah');
        $sisa = max(0, (float) $faktur->total - $sudahDibayar);
        $bayar = min($sisa, (float) $request->input('jumlah'));

        if ($bayar <= 0) {
            return redirect('/penjualan?tab=daftar')->with('error', 'Faktur ini sudah lunas.');
        }

        $idKaryawan = DB::table('karyawan')
            ->where('id_cabang', $idCabang)
            ->where('peran', 'sales_cabang')
            ->value('id_karyawan')
            ?? DB::table('karyawan')->where('id_cabang', $idCabang)->value('id_karyawan')
            ?? 2;

        $metode = $request->input('metode');
        $now = now();

        DB::transaction(function () use ($faktur, $idCabang, $idKaryawan, $metode, $bayar, $sudahDibayar, $now) {
            DB::table('pembayaran')->insert([
                'id_faktur' => $faktur->id_faktur,
                'metode' => $metode,
                'jumlah' => $bayar,
                'tanggal' => $now,
                'status_cek_pusat' => 0,
                'tgl_cek_pusat' => null,
            ]);

            if (DB::getSchemaBuilder()->hasTable('kas_transaksi')) {
                DB::table('kas_transaksi')->insert([
                    'id_cabang' => $idCabang,
                    'id_karyawan' => $idKaryawan,
                    'jenis' => 'masuk',
                    'jumlah' => $bayar,
                    'keterangan' => 'Pembayaran faktur ' . $faktur->no_faktur . ' (' . strtoupper($metode) . ')',
                    'tanggal' => $now,
                ]);
            } elseif (DB::getSchemaBuilder()->hasTable('kas')) {
                DB::table('kas')->insert([
                    'id_cabang' => $idCabang,
                    'jenis' => 'masuk',
                    'jumlah' => $bayar,
                    'keterangan' => 'Pembayaran faktur ' . $faktur->no_faktur . ' (' . strtoupper($metode) . ')',
                    'tanggal' => $now,
                ]);
            }

            $totalTerbayar = $sudahDibayar + $bayar;
            $statusBaru = $totalTerbayar >= (float) $faktur->total ? 'lunas' : 'dibayar_sebagian';

            DB::table('faktur')
                ->where('id_faktur', $faktur->id_faktur)
                ->update(['status' => $statusBaru]);
        });

        return redirect('/penjualan?tab=daftar')->with('sukses', 'Pembayaran dicatat & Kas Masuk bertambah otomatis.');
    }

    // =========================================================================
    // 5. BUKU KAS & LAPORAN HARIAN
    // =========================================================================

    public function keuangan(Request $request)
    {
        $data = $this->sharedViewData();
        $idCabang = $data['idCabang'];
        $tab = $request->query('tab', 'kas');
        $sub = $request->query('sub', 'penjualan');
        $today = now()->toDateString();

        $kasList = Kas::where('id_cabang', $idCabang)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_kas')
            ->get();

        $kasMasukHariIni = (float) Kas::where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->where('jenis', 'masuk')
            ->sum('jumlah');

        $kasKeluarHariIni = (float) Kas::where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->where('jenis', 'keluar')
            ->sum('jumlah');

        $setoranHariIni = (float) Kas::where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->where('jenis', 'setoran')
            ->sum('jumlah');

        $saldoKasHariIni = $kasMasukHariIni - $kasKeluarHariIni - $setoranHariIni;

        $lapPenjualan = Faktur::with('pelanggan')
            ->where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->orderByDesc('id_faktur')
            ->get();

        $lapStok = Stok::with('produk')
            ->where('id_cabang', $idCabang)
            ->get();

        $lapKasMasuk = Kas::where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->where('jenis', 'masuk')
            ->get();

        $lapKasKeluar = Kas::where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->whereIn('jenis', ['keluar', 'setoran'])
            ->get();

        $statusLaporan = [];
        if (Schema::hasTable('laporan_harian')) {
            $statusLaporan = DB::table('laporan_harian')
                ->where('id_cabang', $idCabang)
                ->whereDate('tanggal', $today)
                ->pluck('status_kirim', 'jenis_laporan')
                ->toArray();
        }

        return view('pages.kas-laporan', array_merge($data, [
            'tab' => $tab,
            'sub' => $sub,
            'kasList' => $kasList,
            'kasMasukHariIni' => $kasMasukHariIni,
            'kasKeluarHariIni' => $kasKeluarHariIni,
            'setoranHariIni' => $setoranHariIni,
            'saldoKasHariIni' => $saldoKasHariIni,
            'lapPenjualan' => $lapPenjualan,
            'lapStok' => $lapStok,
            'lapKasMasuk' => $lapKasMasuk,
            'lapKasKeluar' => $lapKasKeluar,
            'statusLaporan' => $statusLaporan,
        ]));
    }

    public function storeKas(Request $request)
    {
        if ($resp = $this->denyIfRole(['manajer_cabang'], '/keuangan?tab=kas', 'Manajer Cabang hanya dapat melihat data kas dan laporan.')) {
            return $resp;
        }

        $request->validate([
            'jenis' => ['required', 'in:masuk,keluar,setoran'],
            'jumlah' => ['required', 'numeric', 'min:1'],
            'keterangan' => ['required', 'string', 'max:255'],
        ]);

        $idCabang = $this->currentCabangId();
        $roleKey = $this->currentRoleKey() ?: 'admin_cabang';

        $idKaryawan = DB::table('karyawan')
            ->where('id_cabang', $idCabang)
            ->where('peran', $roleKey)
            ->value('id_karyawan')
            ?? DB::table('karyawan')->where('id_cabang', $idCabang)->value('id_karyawan')
            ?? 1;

        Kas::create([
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'jenis' => $request->input('jenis'),
            'jumlah' => (float) $request->input('jumlah'),
            'keterangan' => $request->input('keterangan'),
            'tanggal' => now(),
        ]);

        return redirect('/keuangan?tab=kas')->with('sukses', 'Transaksi kas berhasil dicatat.');
    }

    public function kirimLaporanHarian()
    {
        return $this->kirimKePusat();
    }

    public function kirimKePusat()
    {
        if ($resp = $this->denyIfRole(['manajer_cabang'], '/keuangan?tab=kirim', 'Manajer Cabang hanya dapat melihat laporan harian.')) {
            return $resp;
        }

        $idCabang = $this->currentCabangId();
        $today = now()->toDateString();

        if (!session('pusat_online', true)) {
            return redirect('/keuangan?tab=kirim')->with('error', 'Koneksi ke Kantor Pusat sedang terputus. Pulihkan koneksi di menu Integrasi Pusat.');
        }

        $totalPenjualan = (float) Faktur::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->sum('total');
        $totalStok = (int) Stok::where('id_cabang', $idCabang)->sum('jumlah');
        $totalMasuk = (float) Kas::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->where('jenis', 'masuk')->sum('jumlah');
        $totalKeluar = (float) Kas::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->whereIn('jenis', ['keluar', 'setoran'])->sum('jumlah');

        $payloads = [
            'penjualan' => ['total_penjualan' => $totalPenjualan],
            'stok' => ['total_unit_stok' => $totalStok],
            'kas_masuk' => ['total_kas_masuk' => $totalMasuk],
            'kas_keluar' => ['total_kas_keluar' => $totalKeluar],
        ];

        if (Schema::hasTable('laporan_harian')) {
            $idKaryawan = DB::table('karyawan')
                ->where('id_cabang', $idCabang)
                ->where('status', 'aktif')
                ->value('id_karyawan') ?? 1;

            foreach ($payloads as $jenis => $isi) {
                $values = [
                    'id_karyawan' => $idKaryawan,
                    'status_kirim' => 'terkirim',
                    'tgl_kirim' => now(),
                ];

                if (Schema::hasColumn('laporan_harian', 'ringkasan_json')) {
                    $values['ringkasan_json'] = json_encode($isi);
                }

                DB::table('laporan_harian')->updateOrInsert(
                    [
                        'id_cabang' => $idCabang,
                        'tanggal' => $today,
                        'jenis_laporan' => $jenis,
                    ],
                    $values
                );
            }
        }

        $this->appendIntegrasiLog('Laporan Harian', '4 laporan harian cabang berhasil dikirim ke Kantor Pusat', 'Berhasil');

        return redirect('/keuangan?tab=kirim')->with('sukses', 'Empat laporan harian berhasil disusun dan dikirim ke Kantor Pusat.');
    }

    // =========================================================================
    // 6. INTEGRASI PUSAT
    // =========================================================================

    public function integrasi()
    {
        $data = $this->sharedViewData();
        $pusatOnline = (bool) session('pusat_online', true);
        $logs = session('integrasi_logs', [
            [
                'waktu' => now()->subMinutes(14)->format('H:i'),
                'endpoint' => 'Katalog Produk',
                'keterangan' => 'Sinkronisasi data katalog produk dari Kantor Pusat',
                'status' => 'Berhasil',
            ],
            [
                'waktu' => now()->subMinutes(12)->format('H:i'),
                'endpoint' => 'Daftar Promo',
                'keterangan' => 'Sinkronisasi daftar promo aktif dari Kantor Pusat',
                'status' => 'Berhasil',
            ],
        ]);

        return view('pages.integrasi-pusat', array_merge($data, [
            'pusatOnline' => $pusatOnline,
            'logs' => $logs,
        ]));
    }

    public function toggleKoneksi()
    {
        return $this->toggleIntegrasi();
    }

    public function toggleIntegrasi()
    {
        $next = !session('pusat_online', true);
        session(['pusat_online' => $next]);

        $msg = $next
            ? 'Koneksi ke Kantor Pusat berhasil dipulihkan.'
            : 'Simulasi koneksi ke Kantor Pusat terputus diaktifkan.';

        return redirect('/integrasi')->with('sukses', $msg);
    }

    public function syncPusat(string $tipe)
    {
        return $this->syncMaster($tipe);
    }

    public function syncMaster(string $jenis)
    {
        if (!session('pusat_online', true)) {
            return redirect('/integrasi')->with('error', 'Sinkronisasi gagal: koneksi ke Kantor Pusat sedang terputus.');
        }

        if ($jenis === 'produk') {
            $this->appendIntegrasiLog('Katalog Produk', 'Data katalog produk terbaru berhasil disinkronkan', 'Berhasil');

            return redirect('/integrasi')->with('sukses', 'Katalog produk berhasil disinkronkan dari Kantor Pusat.');
        }

        $this->appendIntegrasiLog('Daftar Promo', 'Data promo aktif terbaru berhasil disinkronkan', 'Berhasil');

        return redirect('/integrasi')->with('sukses', 'Daftar promo aktif berhasil disinkronkan dari Kantor Pusat.');
    }

    private function appendIntegrasiLog(string $endpoint, string $keterangan, string $status): void
    {
        $logs = session('integrasi_logs', []);
        array_unshift($logs, [
            'waktu' => now()->format('H:i'),
            'endpoint' => $endpoint,
            'keterangan' => $keterangan,
            'status' => $status,
        ]);
        session(['integrasi_logs' => array_slice($logs, 0, 10)]);
    }

    // =========================================================================
    // 7. HALAMAN PANTAU KANTOR PUSAT
    // =========================================================================

    public function pusat()
    {
        return $this->pantauPusat();
    }
    
    public function pantauPusat()
    {
        if ($resp = $this->allowOnlyRoles(['admin_pusat'], '/dashboard', 'Halaman ini khusus Admin Pusat.')) {
            return $resp;
        }

        $data = $this->sharedViewData();

        $pembayaran = Pembayaran::with(['faktur.cabang', 'faktur.pelanggan'])
            ->orderByDesc('id_bayar')
            ->get();

        $produk = Produk::orderBy('kode_produk')->get();

        return view('pages.pantau-pusat', array_merge($data, [
            'pembayaran' => $pembayaran,
            'cabang' => $data['cabangs'],
            'produk' => $produk,
            'promo' => Promo::orderByDesc('id_promo')->get(),
        ]));
    }

    public function tandaiDicekPusat(Request $request, int $idBayar)
    {
        if ($resp = $this->allowOnlyRoles(['admin_pusat'], '/pusat', 'Akses khusus Admin Pusat.')) {
            return $resp;
        }

        $pembayaran = Pembayaran::findOrFail($idBayar);

        $pembayaran->update([
            'status_cek_pusat' => 1,
            'tgl_cek_pusat' => now(),
        ]);

        return redirect('/pusat')->with('sukses', 'Pembayaran berhasil diverifikasi oleh Kantor Pusat.');
    }

    public function pusatKirimBarang(Request $request)
    {
        if ($resp = $this->allowOnlyRoles(['admin_pusat'], '/pusat', 'Akses khusus Admin Pusat.')) {
            return $resp;
        }

        $request->validate([
            'id_cabang' => ['required', 'integer', 'exists:cabang,id_cabang'],
            'id_produk' => ['required', 'integer', 'exists:produk,id_produk'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'no_dokumen_pusat' => ['nullable', 'string', 'max:100'],
        ]);

        $idCabang = (int) $request->input('id_cabang');
        $idProduk = (int) $request->input('id_produk');
        $jumlah = (int) $request->input('jumlah');
        $noDok = trim((string) $request->input('no_dokumen_pusat'))
            ?: ('DOK-PST-' . now()->format('Ymd-His') . '-' . strtoupper(Str::random(3)));
        $now = now();

        if (\Illuminate\Support\Facades\Schema::hasTable('kiriman_pusat')) {
            DB::table('kiriman_pusat')->insert([
                'id_cabang' => $idCabang,
                'id_produk' => $idProduk,
                'no_dokumen_pusat' => $noDok,
                'jumlah' => $jumlah,
                'tanggal_kirim' => $now,
                'status' => 'dikirim',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (method_exists($this, 'appendIntegrasiLog')) {
            $this->appendIntegrasiLog(
                'Kiriman Barang Pusat',
                "Pengiriman {$noDok} (Produk #{$idProduk}, Qty {$jumlah}) ke Cabang #{$idCabang}",
                'Berhasil'
            );
        }

        return redirect('/pusat')->with('sukses', "Kiriman barang {$noDok} berhasil dikirim ke cabang.");
    }

    public function cekPembayaranPusat(int $idBayar)
    {
        if ($resp = $this->allowOnlyRoles(['admin_pusat'], '/pusat', 'Akses khusus Admin Pusat.')) {
            return $resp;
        }

        $bayar = Pembayaran::findOrFail($idBayar);
        $bayar->update([
            'status_cek_pusat' => true,
            'tgl_cek_pusat' => now(),
        ]);

        return redirect('/pusat')->with('sukses', 'Status pembayaran berhasil diverifikasi oleh Kantor Pusat.');
    }

    public function kirimBarangPusat(Request $request)
    {
        $request->validate([
            'id_cabang' => ['required', 'integer', 'exists:cabang,id_cabang'],
            'id_produk' => ['required', 'integer', 'exists:produk,id_produk'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $noDok = 'DOK-PST-' . now()->format('Y') . '-' . rand(100, 999);

        if (Schema::hasTable('kiriman_pusat')) {
            DB::table('kiriman_pusat')->insert([
                'no_dokumen_pusat' => $noDok,
                'id_cabang' => (int) $request->input('id_cabang'),
                'id_produk' => (int) $request->input('id_produk'),
                'jumlah' => (int) $request->input('jumlah'),
                'tanggal_kirim' => now(),
                'status' => 'dikirim',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect('/pusat')->with('sukses', 'Dokumen kiriman pusat ' . $noDok . ' berhasil dibuat.');
    }

    public function storePromo(Request $request)
    {
        if ($resp = $this->allowOnlyRoles(['admin_pusat'], '/pusat', 'Akses khusus Admin Pusat.')) {
            return $resp;
        }

        $jenis = (string) $request->input('jenis_potongan', 'nominal');

        $validated = $request->validate([
            'kode_promo' => ['required', 'string', 'max:50'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'jenis_potongan' => ['required', 'in:persen,nominal'],
            'nilai' => $jenis === 'persen'
                ? ['required', 'numeric', 'min:1', 'max:100']
                : ['required', 'numeric', 'min:1'],
            'tgl_mulai' => ['nullable', 'date'],
            'tgl_selesai' => ['nullable', 'date'],
        ]);

        $kode = strtoupper(trim((string) $validated['kode_promo']));
        $deskripsi = trim((string) $validated['deskripsi']);
        $nilai = $jenis === 'persen'
            ? min(100, max(1, (float) $validated['nilai']))
            : max(1, (float) $validated['nilai']);
        $today = now()->toDateString();

        Promo::updateOrInsert(
            ['kode_promo' => $kode],
            [
                'deskripsi' => $deskripsi,
                'jenis_potongan' => $jenis,
                'nilai' => $nilai,
                'tgl_mulai' => $request->input('tgl_mulai') ?: $today,
                'tgl_selesai' => $request->input('tgl_selesai') ?: now()->addDays(30)->toDateString(),
                'status' => 'aktif',
            ]
        );

        return redirect('/pusat/promo')->with('sukses', "Voucher promo {$kode} berhasil dibuat dan aktif.");
    }

    public function togglePromoStatus(Request $request, int $idPromo)
    {
        if ($resp = $this->allowOnlyRoles(['admin_pusat'], '/pusat', 'Akses khusus Admin Pusat.')) {
            return $resp;
        }

        $promo = Promo::where('id_promo', $idPromo)->firstOrFail();
        $statusBaru = $promo->status === 'aktif' ? 'nonaktif' : 'aktif';

        Promo::where('id_promo', $idPromo)->update([
            'status' => $statusBaru,
        ]);

        $label = $statusBaru === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';

        return redirect('/pusat/promo')->with('sukses', "Kode promo {$promo->kode_promo} berhasil {$label}.");
    }

    public function promoPusat()
    {
        if ($resp = $this->allowOnlyRoles(['admin_pusat'], '/dashboard', 'Halaman ini khusus Admin Pusat.')) {
            return $resp;
        }
        $promo = Promo::orderByDesc('id_promo')->get();

        return view('pages.promo-pusat', [
            'promo' => $promo,
        ]);
    }
    
}