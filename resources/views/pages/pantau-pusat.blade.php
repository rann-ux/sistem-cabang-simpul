@extends('layouts.simpul')

@section('content')
<section id="page-pantau-pusat">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 class="page-h1">Halaman Pantau Kantor Pusat</h1>
            <p class="page-sub" style="margin-bottom:0 !important;">Memantau transaksi, laporan harian, dan pengiriman barang seluruh cabang.</p>
        </div>
        <div style="display:inline-flex; align-items:center; gap:8px; background:#ECFDF5; border:1px solid #A7F3D0; color:#047857; padding:7px 14px; border-radius:9px; font-size:12px; font-weight:600;">
            <span style="width:7px; height:7px; border-radius:99px; background:#10B981;"></span>
            <span>Pemantauan Terpusat Aktif</span>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Verifikasi Transaksi &amp; Pembayaran Cabang</div>
                <div class="card-sub">Pembayaran yang diterima dari cabang. Lakukan verifikasi untuk memperbarui status dan tanggal pengecekan di cabang secara otomatis.</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ $pembayaran->count() }} pembayaran</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>Faktur</th>
                        <th>Cabang</th>
                        <th>Jumlah Bayar</th>
                        <th>Status Cek</th>
                        <th>Tgl Cek Pusat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pembayaran as $pb)
                    <tr id="row-bayar-{{ $pb->id_bayar }}">
                        <td class="text-center"><strong style="color:#2563EB;">{{ $pb->faktur->no_faktur ?? '-' }}</strong></td>
                        <td><strong>{{ $pb->faktur->cabang->nama_cabang ?? '-' }}</strong></td>
                        <td class="num-col"><strong>Rp{{ number_format($pb->jumlah, 0, ',', '.') }}</strong></td>
                        <td class="col-status-cek text-center">
                            @if($pb->status_cek_pusat)
                                <span class="badge badge-green">Sudah dicek</span>
                            @else
                                <span class="badge badge-amber">Belum dicek</span>
                            @endif
                        </td>
                        <td class="col-tgl-cek text-center" style="font-size:12px; color:#52525B;">
                            {{ $pb->tgl_cek_pusat ? \Carbon\Carbon::parse($pb->tgl_cek_pusat)->format('d M Y H:i') : '—' }}
                        </td>
                        <td class="col-aksi-cek text-center">
                            @if($pb->status_cek_pusat)
                                <span style="color:#15976A; font-weight:600; font-size:12px;">&#10003; Terverifikasi</span>
                            @else
                                <form action="{{ url('/pusat/cek-pembayaran/' . $pb->id_bayar) }}" method="POST" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm" style="background:#2563EB; border-color:#2563EB;">
                                        Verifikasi Pusat
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" style="text-align:center; color:#71717A;">Belum ada pembayaran masuk dari cabang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="pantau-bot-grid">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Laporan Harian Cabang</div>
                    <div class="card-sub">Rekapitulasi empat laporan harian yang dikirim oleh masing-masing cabang.</div>
                </div>
            </div>
            <div class="table-wrap">
                <table class="simpul-table">
                    <thead>
                        <tr>
                            <th>Cabang</th>
                            <th>Diterima</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cabang as $cb)
                        @php
                            $jmlLap = \Illuminate\Support\Facades\Schema::hasTable('laporan_harian')
                                ? \Illuminate\Support\Facades\DB::table('laporan_harian')
                                    ->where('id_cabang', $cb->id_cabang)
                                    ->whereDate('tanggal', now()->toDateString())
                                    ->where('status_kirim', 'terkirim')
                                    ->count()
                                : 0;
                            $jmlLap = min($jmlLap, 4);
                        @endphp
                        <tr>
                            <td><strong>{{ $cb->nama_cabang }}</strong></td>
                            <td class="text-center" style="color:#52525B;">{{ $jmlLap }} / 4 laporan</td>
                            <td class="text-center">
                                @if($jmlLap >= 4)
                                    <span class="badge badge-green">Lengkap</span>
                                @else
                                    <span class="badge badge-amber">Belum lengkap</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3" style="text-align:center; color:#71717A;">Belum ada data cabang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="padding: 20px 22px;">
            <div class="card-title" style="margin-bottom: 4px;">Kirim Barang ke Cabang</div>
            <div class="card-sub" style="margin-bottom: 16px;">Stok akan bertambah setelah dikonfirmasi oleh petugas gudang cabang.</div>

            <form action="{{ url('/pusat/kirim-barang') }}" method="POST">
                @csrf
                <div style="display:grid; grid-template-columns: 1fr 1.2fr 0.65fr; gap:10px; margin-bottom:14px;">
                    <div>
                        <label style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Cabang</label>
                        <select name="id_cabang" class="select" style="width:100%;" required>
                            <option value="" disabled selected>Pilih cabang</option>
                            @foreach($cabang as $c)
                                <option value="{{ $c->id_cabang }}">{{ $c->nama_cabang }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Produk</label>
                        <select name="id_produk" class="select" style="width:100%;" required>
                            <option value="" disabled selected>Pilih produk</option>
                            @foreach($produk as $p)
                                <option value="{{ $p->id_produk }}">{{ $p->nama_produk }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Jumlah</label>
                        <input type="number" name="jumlah" class="input" style="width:100%;" min="1" placeholder="Jumlah" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="background:#2563EB; border-color:#2563EB; font-weight:600;">
                    + Kirim Barang
                </button>
            </form>

            <div style="margin-top:14px; font-size:11.5px; color:#71717A;">
                @if(session('sukses'))
                    <span style="color:#047857; font-weight:600;">&#10003; {{ session('sukses') }}</span>
                @else
                    Belum ada kiriman baru dibuat dari sesi halaman ini.
                @endif
            </div>
        </div>
    </div>
</section>
@endsection