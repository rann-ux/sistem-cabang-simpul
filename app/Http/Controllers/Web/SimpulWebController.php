<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\{Cabang, DetailFaktur, Faktur, Karyawan, KasTransaksi, LaporanHarian, MutasiStok, Pelanggan, Pembayaran, PenerimaanBarang, POPengantaran, Produk, Promo, Stok};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SimpulWebController extends Controller
{
    private function ensureAuthenticated()
    {
        if (!session('simpul_logged_in')) {
            return redirect('/login')->with('error', 'Silakan masuk terlebih dahulu untuk mengakses sistem.');
        }
        return null;
    }

    private function authorizeRoles(array $allowedRoles)
    {
        if ($redirect = $this->ensureAuthenticated()) {
            return $redirect;
        }
        $currentRole = session('role_key', 'admin_cabang');
        if (!in_array($currentRole, $allowedRoles, true)) {
            $fallback = $currentRole === 'admin_pusat' ? '/pusat' : '/dashboard';
            return redirect($fallback)->with('error', 'Anda tidak memiliki hak akses untuk melakukan aksi atau membuka halaman tersebut.');
        }
        return null;
    }

    private function currentCabangId(): int
    {
        return (int) session('id_cabang', Cabang::value('id_cabang') ?? 1);
    }

    private function currentKaryawanId(): int
    {
        return (int) session('id_karyawan', Karyawan::value('id_karyawan') ?? 1);
    }

    private function baseViewData(): array
    {
        $idCabang = $this->currentCabangId();
        $cabang = Cabang::find($idCabang);
        $allCabang = Cabang::orderBy('id_cabang')->get();

        return [
            'activeCabang' => $cabang,
            'allCabang' => $allCabang,
            'roleKey' => session('role_key', 'admin_cabang'),
            'userName' => session('user_name', 'Admin Cabang'),
            'userRole' => session('user_role', 'Admin Cabang'),
            'userInitials' => session('user_initials', 'AC'),
        ];
    }

    // --- AUTH ---
    public function showLogin()
    {
        if (session('simpul_logged_in')) {
            return redirect(session('role_key') === 'admin_pusat' ? '/pusat' : '/dashboard');
        }
        return view('pages.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Nama pengguna wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $username = strtolower(trim($request->input('username')));
        $password = $request->input('password');

        $acc = null;
        if ($username === 'admin.pusat') {
            $acc = ['role_key' => 'admin_pusat', 'role' => 'Admin Pusat', 'name' => 'Admin Pusat', 'cabang' => 'Cabang Jambi'];
        } elseif ($username === 'admin.cabang') {
            $acc = ['role_key' => 'admin_cabang', 'role' => 'Admin Cabang', 'name' => 'Admin Jambi', 'cabang' => 'Cabang Jambi'];
        } elseif (str_contains($username, '.')) {
            [$prefix, $kota] = explode('.', $username, 2);
            $roleMap = [
                'admin'   => ['role_key' => 'admin_cabang',   'role' => 'Admin Cabang'],
                'sales'   => ['role_key' => 'sales_cabang',   'role' => 'Sales Cabang'],
                'gudang'  => ['role_key' => 'gudang_cabang',  'role' => 'Petugas Gudang'],
                'manajer' => ['role_key' => 'manajer_cabang', 'role' => 'Manajer Cabang'],
            ];
            $cabangMap = [
                'jambi'     => 'Cabang Jambi',
                'palembang' => 'Cabang Palembang',
                'pekanbaru' => 'Cabang Pekanbaru',
                'jakarta'   => 'Cabang Jakarta',
                'bandung'   => 'Cabang Bandung',
            ];
            $namedUsers = [
                'sales.jambi'     => 'Sari Wulandari',
                'gudang.jambi'    => 'Joko Pratama',
                'sales.palembang' => 'Rina Oktaviani',
            ];

            if (isset($roleMap[$prefix], $cabangMap[$kota])) {
                $r = $roleMap[$prefix];
                $acc = [
                    'role_key' => $r['role_key'],
                    'role'     => $r['role'],
                    'name'     => $namedUsers[$username] ?? (ucfirst($prefix) . ' ' . ucfirst($kota)),
                    'cabang'   => $cabangMap[$kota],
                ];
            }
        }

        if ($password !== 'simpul2026' || !$acc) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Nama pengguna atau kata sandi tidak sesuai.');
        }

        $cabang = Cabang::where('nama_cabang', $acc['cabang'])->first() ?? Cabang::first();
        $karyawan = Karyawan::where('id_cabang', $cabang?->id_cabang ?? 1)->first() ?? Karyawan::first();

        session([
            'simpul_logged_in' => true,
            'role_key' => $acc['role_key'],
            'id_cabang' => $cabang?->id_cabang ?? 1,
            'id_karyawan' => $karyawan?->id_karyawan ?? 1,
            'user_name' => $acc['name'],
            'user_role' => $acc['role'],
            'user_initials' => collect(explode(' ', $acc['name']))->filter()->map(fn($w) => strtoupper($w[0]))->take(2)->implode(''),
        ]);

        if ($acc['role_key'] === 'admin_pusat') {
            return redirect('/pusat');
        }

        return redirect('/dashboard');
    }

    public function switchCabang(Request $request)
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang'])) return $redirect;

        $data = $request->validate([
            'id_cabang' => 'required|integer|exists:cabang,id_cabang',
        ]);

        $cabang = Cabang::findOrFail($data['id_cabang']);
        session(['id_cabang' => $cabang->id_cabang]);

        return back()->with('sukses', 'Cabang aktif berhasil diganti ke ' . $cabang->nama_cabang . '.');
    }

    public function logout()
    {
        session()->forget(['simpul_logged_in', 'role_key', 'id_cabang', 'id_karyawan', 'user_name', 'user_role', 'user_initials']);
        return redirect('/login')->with('sukses', 'Anda telah keluar dari sistem.');
    }

    // --- 1. DASHBOARD ---
    public function dashboard()
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang', 'sales_cabang', 'gudang_cabang', 'manajer_cabang'])) return $redirect;

        $idCabang = $this->currentCabangId();
        $today = now()->toDateString();

        $penjualanHariIni = Faktur::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->sum('total');
        $stokTersedia = Stok::where('id_cabang', $idCabang)->sum('jumlah');
        $kategoriCount = Produk::distinct('kategori')->count('kategori');
        $kasMasuk = KasTransaksi::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->where('jenis', 'masuk')->sum('jumlah');
        $kasKeluar = KasTransaksi::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->whereIn('jenis', ['keluar', 'setoran'])->sum('jumlah');

        $faktur = Faktur::with(['pelanggan', 'pembayaran'])
            ->where('id_cabang', $idCabang)
            ->latest('id_faktur')
            ->take(5)
            ->get();

        $tren7Hari = [];
        $hariMap = ['Sun' => 'Min', 'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab'];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $total = Faktur::where('id_cabang', $idCabang)->whereDate('tanggal', $d->toDateString())->sum('total');
            $tren7Hari[] = [
                'hari' => $hariMap[$d->format('D')] ?? $d->format('D'),
                'tanggal' => $d->format('d M'),
                'total' => (float) $total,
            ];
        }
        $total7Hari = collect($tren7Hari)->sum('total');

        $aktivitas = [];
        if ($faktur->first()) {
            $aktivitas[] = [
                'judul' => 'Transaksi penjualan berhasil',
                'sub' => 'Faktur ' . $faktur->first()->no_faktur . ' · ' . \Carbon\Carbon::parse($faktur->first()->tanggal)->format('H:i'),
                'nilai' => 'Rp ' . number_format($faktur->first()->total, 0, ',', '.'),
                'warna' => 'emerald',
            ];
        }
        $lastTerima = PenerimaanBarang::where('id_cabang', $idCabang)->latest('id_penerimaan')->first();
        if ($lastTerima) {
            $aktivitas[] = [
                'judul' => 'Penerimaan stok dari pusat',
                'sub' => 'Kiriman ' . $lastTerima->no_dokumen_pusat . ' · ' . \Carbon\Carbon::parse($lastTerima->tanggal)->format('H:i'),
                'nilai' => '+' . $lastTerima->jumlah . ' item',
                'warna' => 'red',
            ];
        }
        $lastLap = LaporanHarian::where('id_cabang', $idCabang)->where('status_kirim', 'terkirim')->latest('id_laporan')->first();
        if ($lastLap) {
            $aktivitas[] = [
                'judul' => 'Laporan harian dikirim',
                'sub' => 'Integrasi pusat · ' . \Carbon\Carbon::parse($lastLap->tgl_kirim ?? now())->format('H:i'),
                'nilai' => 'Berhasil',
                'warna' => 'indigo',
            ];
        }
        $lastPelanggan = Pelanggan::latest('id_pelanggan')->first();
        if ($lastPelanggan) {
            $aktivitas[] = [
                'judul' => 'Pelanggan baru ditambahkan',
                'sub' => $lastPelanggan->nama,
                'nilai' => 'Data baru',
                'warna' => 'amber',
            ];
        }

        return view('pages.dashboard', array_merge($this->baseViewData(), compact(
            'penjualanHariIni',
            'stokTersedia',
            'kategoriCount',
            'kasMasuk',
            'kasKeluar',
            'faktur',
            'tren7Hari',
            'total7Hari',
            'aktivitas'
        )));
    }

    // --- 2. PRODUK, PROMO & PELANGGAN (US-01 & US-02) ---
    public function master(Request $request)
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang', 'sales_cabang', 'gudang_cabang', 'manajer_cabang'])) return $redirect;

        $roleKey = session('role_key', 'admin_cabang');
        $tab = $request->query('tab', 'produk');
        if ($roleKey === 'gudang_cabang' && $tab === 'cabang') {
            $tab = 'produk';
        }

        $today = now()->toDateString();
        $produk = Produk::orderBy('kode_produk')->get();
        $kategoris = Produk::distinct('kategori')->pluck('kategori');

        // US-01 Kriteria #2: Hanya promo aktif & berada dalam rentang tgl_mulai s.d. tgl_selesai
        $promo = Promo::where('status', 'aktif')
            ->whereDate('tgl_mulai', '<=', $today)
            ->whereDate('tgl_selesai', '>=', $today)
            ->orderBy('kode_promo')
            ->get();

        $pelanggan = Pelanggan::orderBy('id_pelanggan')->get();
        $cabang = Cabang::orderBy('id_cabang')->get();

        return view('pages.produk-promo-pelanggan', array_merge($this->baseViewData(), compact(
            'tab',
            'produk',
            'kategoris',
            'promo',
            'pelanggan',
            'cabang'
        )));
    }

    public function storePelanggan(Request $request)
    {
        // US-02 Kriteria #4: Hanya Admin Cabang yang boleh menambah pelanggan (Sales ditolak)
        if ($redirect = $this->authorizeRoles(['admin_cabang'])) return $redirect;

        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'alamat' => 'required|string',
            'no_hp' => 'required|string|max:20',
        ]);

        Pelanggan::create($data);

        return redirect('/master?tab=pelanggan')->with('sukses', 'Pelanggan baru berhasil ditambahkan ke database.');
    }

    // --- 3. STOK & GUDANG (US-03 & US-04) ---
    public function stok(Request $request)
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang', 'sales_cabang', 'gudang_cabang', 'manajer_cabang'])) return $redirect;

        $roleKey = session('role_key', 'admin_cabang');
        $tab = $request->query('tab', 'saldo');
        if ($roleKey === 'sales_cabang' && in_array($tab, ['kiriman', 'mutasi'], true)) {
            $tab = 'saldo';
        }

        $idCabang = $this->currentCabangId();
        $selectedProdukId = (int) $request->query('id_produk', Produk::value('id_produk') ?? 1);

        $stok = Stok::with('produk')->where('id_cabang', $idCabang)->get();
        $totalStok = $stok->sum('jumlah');
        $stokMinimumCount = $stok->filter(fn($s) => $s->jumlah <= $s->batas_minimum)->count();

        $kirimanPusat = [
            ['no_dokumen_pusat' => 'KRM-0261', 'id_produk' => 7, 'jumlah' => 6, 'tanggal_kirim' => now()->format('d M Y')],
            ['no_dokumen_pusat' => 'KRM-0262', 'id_produk' => 6, 'jumlah' => 5, 'tanggal_kirim' => now()->format('d M Y')],
            ['no_dokumen_pusat' => 'KRM-0263', 'id_produk' => 1, 'jumlah' => 2, 'tanggal_kirim' => now()->format('d M Y')],
        ];

        $extraKiriman = session('pusat_kiriman_baru', []);
        foreach ($extraKiriman as $ek) {
            if ((int) ($ek['id_cabang'] ?? $idCabang) === $idCabang) {
                $kirimanPusat[] = [
                    'no_dokumen_pusat' => $ek['no_dokumen'],
                    'id_produk' => $ek['id_produk'],
                    'jumlah' => $ek['jumlah'],
                    'tanggal_kirim' => $ek['waktu'] ?? now()->format('d M Y'),
                ];
            }
        }

        $diterimaDocs = PenerimaanBarang::where('id_cabang', $idCabang)->pluck('no_dokumen_pusat')->toArray();
        $produkById = Produk::all()->keyBy('id_produk');

        foreach ($kirimanPusat as &$k) {
            $k['sudah_diterima'] = in_array($k['no_dokumen_pusat'], $diterimaDocs);
            $prod = $produkById->get($k['id_produk']);
            $k['nama_produk'] = $prod?->nama_produk ?? ('Produk #' . $k['id_produk']);
            $k['kode_produk'] = $prod?->kode_produk ?? 'PRD';
            $k['tanggal_kirim'] = $k['tanggal_kirim'] ?? now()->format('d M Y');
        }
        unset($k);

        $menungguCount = collect($kirimanPusat)->where('sudah_diterima', false)->count();

        $stokAntarCabang = Cabang::all()->map(function ($c) use ($selectedProdukId) {
            $s = Stok::where('id_cabang', $c->id_cabang)->where('id_produk', $selectedProdukId)->first();
            return [
                'id_cabang' => $c->id_cabang,
                'nama_cabang' => $c->nama_cabang,
                'jumlah' => $s?->jumlah ?? 0,
            ];
        })->toArray();

        $mutasis = MutasiStok::with(['stok.produk', 'karyawan'])
            ->whereHas('stok', fn($q) => $q->where('id_cabang', $idCabang))
            ->latest('id_mutasi')
            ->take(30)
            ->get();

        $produk = Produk::orderBy('kode_produk')->get();
        $selectedProduk = $produkById->get($selectedProdukId);

        return view('pages.stok-gudang', array_merge($this->baseViewData(), compact(
            'tab',
            'stok',
            'totalStok',
            'stokMinimumCount',
            'kirimanPusat',
            'menungguCount',
            'stokAntarCabang',
            'selectedProdukId',
            'selectedProduk',
            'produk',
            'mutasis',
            'idCabang'
        )));
    }

    public function konfirmasiTerima(Request $request)
    {
        // US-03: Hanya Petugas Gudang yang berhak mengonfirmasi penerimaan barang
        if ($redirect = $this->authorizeRoles(['gudang_cabang'])) return $redirect;

        $data = $request->validate([
            'no_dokumen_pusat' => 'required|string|max:30',
            'id_produk' => 'required|integer',
            'jumlah' => 'required|integer|min:1',
        ]);

        if (!Produk::where('id_produk', $data['id_produk'])->exists()) {
            $data['id_produk'] = Produk::value('id_produk') ?? 1;
        }

        $idCabang = $this->currentCabangId();
        $idKaryawan = $this->currentKaryawanId();

        // US-03 Kriteria #5: Dokumen kiriman yang sama tidak bisa dikonfirmasi dua kali
        $sudahAda = PenerimaanBarang::where('no_dokumen_pusat', $data['no_dokumen_pusat'])
            ->where('id_cabang', $idCabang)
            ->exists();

        if ($sudahAda) {
            return redirect()->to('/stok?tab=kiriman')->with('error', 'Dokumen kiriman ' . $data['no_dokumen_pusat'] . ' sudah pernah dikonfirmasi sebelumnya.');
        }

        DB::transaction(function () use ($data, $idCabang, $idKaryawan) {
            PenerimaanBarang::create([
                'no_dokumen_pusat' => $data['no_dokumen_pusat'],
                'id_cabang' => $idCabang,
                'id_produk' => $data['id_produk'],
                'id_karyawan' => $idKaryawan,
                'jumlah' => $data['jumlah'],
                'tanggal' => now(),
            ]);

            $stok = Stok::firstOrCreate(
                ['id_cabang' => $idCabang, 'id_produk' => $data['id_produk']],
                ['jumlah' => 0, 'batas_minimum' => 3, 'tgl_update' => now()]
            );

            $stok->increment('jumlah', $data['jumlah']);
            $stok->update(['tgl_update' => now()]);

            MutasiStok::create([
                'id_stok' => $stok->id_stok,
                'id_karyawan' => $idKaryawan,
                'jenis' => 'masuk',
                'jumlah' => $data['jumlah'],
                'tanggal' => now(),
                'referensi_dokumen' => $data['no_dokumen_pusat'],
            ]);
        });

        return redirect()->to('/stok?tab=kiriman')->with('sukses', 'Penerimaan dokumen ' . $data['no_dokumen_pusat'] . ' berhasil dikonfirmasi dan stok diperbarui.');
    }

    // --- 4. PENJUALAN & FAKTUR (US-05 & US-06) ---
    public function penjualan(Request $request)
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang', 'sales_cabang', 'manajer_cabang'])) return $redirect;

        $roleKey = session('role_key', 'admin_cabang');
        // US-05 Kriteria #7: Admin & Manajer hanya dapat melihat daftar faktur
        $defaultTab = $roleKey === 'sales_cabang' ? 'buat' : 'daftar';
        $tab = $request->query('tab', $defaultTab);
        if ($roleKey !== 'sales_cabang' && $tab === 'buat') {
            $tab = 'daftar';
        }

        $idCabang = $this->currentCabangId();
        $today = now()->toDateString();

        $pelanggan = Pelanggan::orderBy('nama')->get();
        $stok = Stok::with('produk')->where('id_cabang', $idCabang)->get();
        $promo = Promo::where('status', 'aktif')
            ->whereDate('tgl_mulai', '<=', $today)
            ->whereDate('tgl_selesai', '>=', $today)
            ->get();
        $faktur = Faktur::with(['pelanggan', 'details.produk', 'pembayaran', 'poPengantaran'])
            ->where('id_cabang', $idCabang)
            ->latest('id_faktur')
            ->get();

        return view('pages.penjualan-faktur', array_merge($this->baseViewData(), compact(
            'tab',
            'pelanggan',
            'stok',
            'promo',
            'faktur'
        )));
    }

    public function storeFaktur(Request $request)
    {
        // US-05 Kriteria #7: Hanya Sales Cabang yang dapat membuat faktur
        if ($redirect = $this->authorizeRoles(['sales_cabang'])) return $redirect;

        $request->validate([
            'id_pelanggan' => 'required|integer|exists:pelanggan,id_pelanggan',
            'skema_pembayaran' => 'required|in:sekali_bayar,cicilan',
            'kode_promo' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.id_produk' => 'required|integer|exists:produk,id_produk',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        $idCabang = $this->currentCabangId();
        $idKaryawan = $this->currentKaryawanId();
        $today = now()->toDateString();

        try {
            $noFaktur = DB::transaction(function () use ($request, $idCabang, $idKaryawan, $today) {
                $subtotalAll = 0;
                $preparedItems = [];

                foreach ($request->items as $item) {
                    $stok = Stok::where('id_cabang', $idCabang)
                        ->where('id_produk', $item['id_produk'])
                        ->lockForUpdate()
                        ->first();

                    $produk = Produk::findOrFail($item['id_produk']);

                    if (!$stok || $stok->jumlah < $item['jumlah']) {
                        throw new \Exception("Stok {$produk->nama_produk} tidak mencukupi (tersedia: " . ($stok->jumlah ?? 0) . ").");
                    }

                    $sub = $produk->harga * $item['jumlah'];
                    $subtotalAll += $sub;
                    $preparedItems[] = compact('stok', 'produk', 'sub') + ['jumlah' => (int) $item['jumlah']];
                }

                $promo = null;
                $diskon = 0;
                if ($request->filled('kode_promo')) {
                    $promo = Promo::where('kode_promo', strtoupper(trim($request->kode_promo)))
                        ->where('status', 'aktif')
                        ->whereDate('tgl_mulai', '<=', $today)
                        ->whereDate('tgl_selesai', '>=', $today)
                        ->first();
                    if ($promo) {
                        $diskon = $promo->jenis_potongan === 'persen'
                            ? ($subtotalAll * ($promo->nilai / 100))
                            : min($subtotalAll, $promo->nilai);
                    }
                }

                $totalAkhir = max(0, $subtotalAll - $diskon);
                $noFaktur = 'INV-' . now()->format('Y') . '-' . str_pad((string) (Faktur::max('id_faktur') + 1), 4, '0', STR_PAD_LEFT);

                $faktur = Faktur::create([
                    'no_faktur' => $noFaktur,
                    'id_cabang' => $idCabang,
                    'id_pelanggan' => $request->id_pelanggan,
                    'id_karyawan' => $idKaryawan,
                    'id_promo' => $promo?->id_promo,
                    'tanggal' => now(),
                    'total' => $totalAkhir,
                    'skema_pembayaran' => $request->skema_pembayaran,
                    'status' => 'belum_dibayar',
                ]);

                foreach ($preparedItems as $pi) {
                    DetailFaktur::create([
                        'id_faktur' => $faktur->id_faktur,
                        'id_produk' => $pi['produk']->id_produk,
                        'jumlah' => $pi['jumlah'],
                        'harga_satuan' => $pi['produk']->harga,
                        'subtotal' => $pi['sub'],
                    ]);

                    $pi['stok']->decrement('jumlah', $pi['jumlah']);
                    $pi['stok']->update(['tgl_update' => now()]);

                    MutasiStok::create([
                        'id_stok' => $pi['stok']->id_stok,
                        'id_karyawan' => $idKaryawan,
                        'jenis' => 'keluar',
                        'jumlah' => $pi['jumlah'],
                        'tanggal' => now(),
                        'referensi_dokumen' => $noFaktur,
                    ]);
                }

                POPengantaran::create([
                    'id_faktur' => $faktur->id_faktur,
                    'tanggal' => now()->toDateString(),
                    'status' => 'baru',
                ]);

                return $noFaktur;
            });

            return redirect('/penjualan?tab=daftar')->with('sukses', "Faktur {$noFaktur} berhasil disimpan.");
        } catch (\Throwable $e) {
            return redirect('/penjualan?tab=buat')->with('error', $e->getMessage());
        }
    }

    public function storePembayaran(Request $request)
    {
        // US-06 Kriteria #5: Hanya Sales Cabang yang dapat mencatat pembayaran (Admin & Manajer hanya melihat)
        if ($redirect = $this->authorizeRoles(['sales_cabang'])) return $redirect;

        $request->validate([
            'id_faktur' => 'required|integer|exists:faktur,id_faktur',
            'metode' => 'required|in:tunai,debit,transfer,cicilan',
            'jumlah' => 'required|numeric|min:1',
        ]);

        $idKaryawan = $this->currentKaryawanId();

        try {
            DB::transaction(function () use ($request, $idKaryawan) {
                $faktur = Faktur::lockForUpdate()->findOrFail($request->id_faktur);
                $sudahDibayar = Pembayaran::where('id_faktur', $faktur->id_faktur)->sum('jumlah');
                $sisa = $faktur->total - $sudahDibayar;

                if ($request->jumlah > $sisa) {
                    throw new \Exception('Nominal pembayaran melebihi sisa tagihan (Rp ' . number_format($sisa, 0, ',', '.') . ').');
                }

                if ($faktur->skema_pembayaran === 'sekali_bayar' && (float) $request->jumlah < (float) $sisa) {
                    throw new \Exception('Faktur sekali bayar harus dilunasi penuh.');
                }

                Pembayaran::create([
                    'id_faktur' => $faktur->id_faktur,
                    'metode' => $request->metode,
                    'jumlah' => $request->jumlah,
                    'tanggal' => now(),
                    'status_verifikasi_sales' => true,
                    'status_cek_pusat' => false,
                ]);

                KasTransaksi::create([
                    'id_cabang' => $faktur->id_cabang,
                    'id_karyawan' => $idKaryawan,
                    'id_faktur' => $faktur->id_faktur,
                    'tanggal' => now(),
                    'jenis' => 'masuk',
                    'jumlah' => $request->jumlah,
                    'keterangan' => 'Pembayaran faktur ' . $faktur->no_faktur,
                ]);

                $totalBaru = $sudahDibayar + $request->jumlah;
                $faktur->update([
                    'status' => $totalBaru >= $faktur->total ? 'lunas' : 'dibayar_sebagian',
                ]);
            });

            return redirect('/penjualan?tab=daftar')->with('sukses', 'Pembayaran berhasil dicatat dan Kas Masuk otomatis bertambah.');
        } catch (\Throwable $e) {
            return redirect('/penjualan?tab=daftar')->with('error', $e->getMessage());
        }
    }

    // --- 5. BUKU KAS & LAPORAN (US-07) ---
    public function keuangan(Request $request)
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang', 'manajer_cabang'])) return $redirect;

        $tab = $request->query('tab', 'kas');
        $sub = $request->query('sub', 'penjualan');
        $idCabang = $this->currentCabangId();
        $today = now()->toDateString();

        $kasList = KasTransaksi::where('id_cabang', $idCabang)->latest('id_kas')->get();
        $kasMasukHariIni = KasTransaksi::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->where('jenis', 'masuk')->sum('jumlah');
        $kasKeluarHariIni = KasTransaksi::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->where('jenis', 'keluar')->sum('jumlah');
        $setoranHariIni = KasTransaksi::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->where('jenis', 'setoran')->sum('jumlah');
        $saldoKasHariIni = $kasMasukHariIni - ($kasKeluarHariIni + $setoranHariIni);

        $lapPenjualan = Faktur::with('pelanggan')->where('id_cabang', $idCabang)->whereDate('tanggal', $today)->get();
        $lapStok = Stok::with('produk')->where('id_cabang', $idCabang)->get();
        $lapKasMasuk = KasTransaksi::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->where('jenis', 'masuk')->get();
        $lapKasKeluar = KasTransaksi::where('id_cabang', $idCabang)->whereDate('tanggal', $today)->whereIn('jenis', ['keluar', 'setoran'])->get();

        $statusLaporan = LaporanHarian::where('id_cabang', $idCabang)
            ->whereDate('tanggal', $today)
            ->pluck('status_kirim', 'jenis_laporan')
            ->toArray();

        return view('pages.kas-laporan', array_merge($this->baseViewData(), compact(
            'tab',
            'sub',
            'kasList',
            'kasMasukHariIni',
            'kasKeluarHariIni',
            'setoranHariIni',
            'saldoKasHariIni',
            'lapPenjualan',
            'lapStok',
            'lapKasMasuk',
            'lapKasKeluar',
            'statusLaporan'
        )));
    }

    public function storeKas(Request $request)
    {
        // US-07 Kriteria #1: Hanya Admin Cabang yang dapat mencatat kas keluar/setoran
        if ($redirect = $this->authorizeRoles(['admin_cabang'])) return $redirect;

        $data = $request->validate([
            'jenis' => 'required|in:keluar,setoran',
            'jumlah' => 'required|numeric|min:1',
            'keterangan' => 'required|string|max:255',
        ]);

        $idCabang = $this->currentCabangId();
        $idKaryawan = $this->currentKaryawanId();

        KasTransaksi::create([
            'id_cabang' => $idCabang,
            'id_karyawan' => $idKaryawan,
            'tanggal' => now(),
            'jenis' => $data['jenis'],
            'jumlah' => $data['jumlah'],
            'keterangan' => $data['keterangan'],
        ]);

        return redirect('/keuangan?tab=kas')->with('sukses', 'Transaksi kas berhasil dicatat.');
    }

    public function kirimLaporanHarian()
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang'])) return $redirect;

        $idCabang = $this->currentCabangId();
        $idKaryawan = $this->currentKaryawanId();
        $today = now()->toDateString();

        if (session('simulasi_putus', false)) {
            return redirect('/keuangan?tab=kirim')->with('error', 'Simulasi koneksi putus aktif: pengiriman laporan ditunda.');
        }

        $jenisList = ['penjualan', 'stok', 'kas_masuk', 'kas_keluar'];
        foreach ($jenisList as $jenis) {
            $lap = LaporanHarian::firstOrCreate(
                ['id_cabang' => $idCabang, 'tanggal' => $today, 'jenis_laporan' => $jenis],
                ['id_karyawan' => $idKaryawan, 'status_kirim' => 'belum_kirim']
            );
            $lap->update(['status_kirim' => 'terkirim', 'tgl_kirim' => now()]);
        }

        return redirect('/keuangan?tab=kirim')->with('sukses', '4/4 laporan harian berhasil disusun dan dikirim ke kantor pusat.');
    }

    // --- 6. INTEGRASI PUSAT ---
    public function integrasi()
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang'])) return $redirect;

        $simulasiPutus = (bool) session('simulasi_putus', false);
        $pusatOnline = !$simulasiPutus;

        $logs = session('integrasi_logs', [
            ['waktu' => now()->format('H:i'), 'endpoint' => 'Sinkronisasi Produk', 'keterangan' => 'Pembaruan katalog produk pusat', 'status' => 200],
            ['waktu' => now()->format('H:i'), 'endpoint' => 'Sinkronisasi Promo', 'keterangan' => 'Pembaruan daftar promo pusat', 'status' => 200],
        ]);

        return view('pages.integrasi-pusat', array_merge($this->baseViewData(), compact('pusatOnline', 'simulasiPutus', 'logs')));
    }

    public function toggleKoneksi()
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang'])) return $redirect;

        $current = (bool) session('simulasi_putus', false);
        session(['simulasi_putus' => !$current]);
        return redirect('/integrasi');
    }

    public function syncPusat(string $tipe)
    {
        if ($redirect = $this->authorizeRoles(['admin_cabang'])) return $redirect;

        if (session('simulasi_putus', false)) {
            return redirect('/integrasi')->with('error', 'Simulasi koneksi terputus aktif: sinkronisasi ditunda.');
        }

        $logs = session('integrasi_logs', []);
        if ($tipe === 'produk') {
            array_unshift($logs, ['waktu' => now()->format('H:i'), 'endpoint' => 'Sinkronisasi Produk', 'keterangan' => 'Pembaruan katalog produk pusat', 'status' => 200]);
        } elseif ($tipe === 'promo') {
            array_unshift($logs, ['waktu' => now()->format('H:i'), 'endpoint' => 'Sinkronisasi Promo', 'keterangan' => 'Pembaruan daftar promo pusat', 'status' => 200]);
        }

        session(['integrasi_logs' => array_slice($logs, 0, 6)]);
        return redirect('/integrasi')->with('sukses', 'Sinkronisasi data referensi dari kantor pusat berhasil (HTTP 200).');
    }

    // --- 7. SISTEM PUSAT TIRUAN (US-08) ---
    public function pusat()
    {
        if ($redirect = $this->authorizeRoles(['admin_pusat'])) return $redirect;

        $pembayaran = Pembayaran::with('faktur.cabang')
            ->where('status_verifikasi_sales', true)
            ->latest('id_bayar')
            ->get();

        $cabang = Cabang::all();
        $today = now()->toDateString();

        $rekapLaporan = $cabang->map(function ($c) use ($today) {
            $count = LaporanHarian::where('id_cabang', $c->id_cabang)
                ->whereDate('tanggal', $today)
                ->where('status_kirim', 'terkirim')
                ->count();
            return [
                'nama_cabang' => $c->nama_cabang,
                'diterima' => $count,
            ];
        });

        $produk = Produk::orderBy('kode_produk')->get();
        $kirimanBaru = session('pusat_kiriman_baru', []);

        return view('pages.pantau-pusat', array_merge($this->baseViewData(), compact(
            'pembayaran',
            'cabang',
            'rekapLaporan',
            'produk',
            'kirimanBaru'
        )));
    }

    public function tandaiDicekPusat(int $idBayar)
    {
        if ($redirect = $this->authorizeRoles(['admin_pusat'])) return $redirect;

        $bayar = Pembayaran::findOrFail($idBayar);
        $bayar->update([
            'status_cek_pusat' => true,
            'tgl_cek_pusat' => now(),
        ]);

        return redirect('/pusat')->with('sukses', 'Status pembayaran diperbarui menjadi Sudah dicek pusat.');
    }

    public function pusatKirimBarang(Request $request)
    {
        if ($redirect = $this->authorizeRoles(['admin_pusat'])) return $redirect;

        $data = $request->validate([
            'id_cabang' => 'required|integer|exists:cabang,id_cabang',
            'id_produk' => 'required|integer|exists:produk,id_produk',
            'jumlah' => 'required|integer|min:1',
        ]);

        $cabang = Cabang::find($data['id_cabang']);
        $produk = Produk::find($data['id_produk']);
        $noDok = 'KRM-' . rand(1000, 9999);

        $list = session('pusat_kiriman_baru', []);
        array_unshift($list, [
            'no_dokumen' => $noDok,
            'id_cabang' => (int) $data['id_cabang'],
            'id_produk' => (int) $data['id_produk'],
            'cabang' => $cabang->nama_cabang,
            'produk' => $produk->nama_produk,
            'jumlah' => (int) $data['jumlah'],
            'waktu' => now()->format('d M Y'),
        ]);
        session(['pusat_kiriman_baru' => $list]);

        return redirect('/pusat')->with('sukses', "Dokumen kiriman {$noDok} ({$produk->nama_produk} x {$data['jumlah']}) dibuat untuk {$cabang->nama_cabang}.");
    }
}