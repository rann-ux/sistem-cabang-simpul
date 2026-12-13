@extends('layouts.simpul')

@section('content')
@php
    $currentRole = $roleKey ?? session('role_key');
@endphp
<section id="page-stok">
    <div>
        <h1 class="page-h1">Stok &amp; Gudang</h1>
        <p class="page-sub">Pantau saldo stok, kiriman pusat, mutasi otomatis, dan stok cabang lain.</p>
    </div>

    <div class="kpi-grid-3" style="margin-top:18px;">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Total Stok</span>
                <span class="kpi-icon" style="background:#EFF6FF; color:#2563EB;">&#9635;</span>
            </div>
            <div class="kpi-val">{{ number_format($totalStok, 0, ',', '.') }} <span style="font-size:12px; font-weight:500; color:#71717A;">unit</span></div>
            <div class="kpi-foot">{{ $stok->count() }} produk</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Stok Minimum</span>
                <span class="kpi-icon" style="background:#FEF3C7; color:#D97706;">!</span>
            </div>
            <div class="kpi-val" style="color:{{ $stokMinimumCount > 0 ? '#B91C1C' : '#18181B' }};">{{ $stokMinimumCount }} <span style="font-size:12px; font-weight:500; color:#71717A;">produk</span></div>
            <div class="kpi-foot">Mencapai atau di bawah batas</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Kiriman Menunggu</span>
                <span class="kpi-icon" style="background:#ECFDF5; color:#15976A;">&#8675;</span>
            </div>
            <div class="kpi-val">{{ $menungguCount }} <span style="font-size:12px; font-weight:500; color:#71717A;">kiriman</span></div>
            <div class="kpi-foot">Dari kantor pusat</div>
        </div>
    </div>

    <div class="tab-bar">
        <a href="{{ url('/stok?tab=saldo') }}" class="tab-btn {{ $tab === 'saldo' ? 'active' : '' }}" style="text-decoration:none;">Saldo Stok</a>
        <a href="{{ url('/stok?tab=antarcabang') }}" class="tab-btn {{ $tab === 'antarcabang' ? 'active' : '' }}" style="text-decoration:none;">Stok Cabang Lain</a>
        @if($currentRole !== 'sales_cabang')
            <a href="{{ url('/stok?tab=kiriman') }}" class="tab-btn {{ $tab === 'kiriman' ? 'active' : '' }}" style="text-decoration:none;">Kiriman Pusat</a>
            <a href="{{ url('/stok?tab=mutasi') }}" class="tab-btn {{ $tab === 'mutasi' ? 'active' : '' }}" style="text-decoration:none;">Mutasi Stok</a>
        @endif
    </div>

    @if($tab === 'saldo')
    <div class="toolbar">
        <div class="toolbar-left">
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="searchStokInput" onkeyup="filterStokTable()" class="input input-search" placeholder="Cari nama atau kode produk...">
            </div>
            <select id="filterStokStatus" onchange="filterStokTable()" class="select">
                <option value="">Semua status</option>
                <option value="Aman">Aman</option>
                <option value="Stok minimum">Stok minimum</option>
                <option value="Habis">Habis</option>
            </select>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Saldo Stok Gudang</div>
                <div class="card-sub">Saldo sudah memperhitungkan penjualan dan penerimaan barang.</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="simpul-table" id="stokTable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Produk</th>
                        <th class="num-col">Stok Saat Ini</th>
                        <th class="num-col">Stok Minimum</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stok as $s)
                    <tr>
                        <td class="text-center"><strong>{{ $s->produk->kode_produk ?? '-' }}</strong></td>
                        <td>{{ $s->produk->nama_produk ?? '-' }}</td>
                        <td class="num-col"><strong>{{ $s->jumlah }}</strong></td>
                        <td class="num-col">{{ $s->batas_minimum }}</td>
                        <td class="text-center">
                            @if($s->jumlah <= 0)
                                <span class="badge badge-red">Habis</span>
                            @elseif($s->jumlah <= $s->batas_minimum)
                                <span class="badge badge-amber">Stok minimum</span>
                            @else
                                <span class="badge badge-green">Aman</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($s->jumlah <= 0)
                                <a href="{{ url('/stok?tab=antarcabang&id_produk=' . $s->id_produk) }}" class="btn btn-primary btn-sm" style="text-decoration:none;">
                                    Cek Stok Cabang Lain
                                </a>
                            @else
                                <a href="{{ url('/stok?tab=antarcabang&id_produk=' . $s->id_produk) }}" class="btn btn-outline btn-sm" style="text-decoration:none;">
                                    Cek Cabang
                                </a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @elseif($tab === 'kiriman')
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Kiriman Barang dari Pusat</div>
                <div class="card-sub">Konfirmasi penerimaan setelah petugas gudang memeriksa barang fisik.</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ $menungguCount }} menunggu</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>No. Dokumen Pusat</th>
                        <th>Produk</th>
                        <th class="num-col">Jumlah</th>
                        <th>Tanggal Kirim</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($kirimanPusat as $k)
                    <tr>
                        <td class="text-center"><strong>{{ $k['no_dokumen_pusat'] }}</strong></td>
                        <td>
                            <div style="font-weight:600; color:#18181B;">{{ $k['nama_produk'] }}</div>
                            <div style="font-size:11px; color:#71717A;">{{ $k['kode_produk'] }}</div>
                        </td>
                        <td class="num-col"><strong>{{ $k['jumlah'] }} unit</strong></td>
                        <td class="text-center">{{ $k['tanggal_kirim'] }}</td>
                        <td class="text-center">
                            @if($k['sudah_diterima'])
                                <span class="badge badge-green">Diterima</span>
                            @else
                                <span class="badge badge-amber">Menunggu konfirmasi</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($k['sudah_diterima'])
                                <span style="color:#A1A1AA;">&mdash;</span>
                            @elseif($currentRole === 'gudang_cabang')
                                <form action="{{ url('/stok/terima') }}" method="POST" style="display:inline-block; margin:0;">
                                    @csrf
                                    <input type="hidden" name="no_dokumen_pusat" value="{{ $k['no_dokumen_pusat'] }}">
                                    <input type="hidden" name="id_produk" value="{{ $k['id_produk'] }}">
                                    <input type="hidden" name="jumlah" value="{{ $k['jumlah'] }}">
                                    <button type="submit" class="btn btn-primary btn-sm">Konfirmasi Terima</button>
                                </form>
                            @else
                                <span style="color:#71717A; font-size:12px;">Khusus Petugas Gudang</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @elseif($tab === 'antarcabang')
    <div class="toolbar">
        <form method="GET" action="{{ url('/stok') }}" style="display:flex; gap:10px; align-items:center;">
            <input type="hidden" name="tab" value="antarcabang">
            <select name="id_produk" class="select" onchange="this.form.submit()" style="min-width:280px;">
                @foreach($produk as $p)
                    <option value="{{ $p->id_produk }}" {{ $selectedProdukId == $p->id_produk ? 'selected' : '' }}>
                        {{ $p->kode_produk }} &mdash; {{ $p->nama_produk }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Stok Produk di Cabang Lain</div>
                <div class="card-sub">Ketersediaan produk {{ $selectedProduk->nama_produk ?? '' }} di setiap cabang.</div>
            </div>
            <span class="badge badge-gray">{{ $selectedProduk->nama_produk ?? '-' }}</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>Cabang</th>
                        <th>ID Cabang</th>
                        <th class="num-col">Stok</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stokAntarCabang as $ac)
                    <tr>
                        <td><strong>{{ $ac['nama_cabang'] }}{{ $ac['id_cabang'] == $idCabang ? ' (cabang Anda)' : '' }}</strong></td>
                        <td class="text-center">{{ $ac['id_cabang'] }}</td>
                        <td class="num-col"><strong>{{ $ac['jumlah'] }} unit</strong></td>
                        <td class="text-center">
                            @if($ac['jumlah'] > 0)
                                <span class="badge badge-green">Tersedia</span>
                            @else
                                <span class="badge badge-red">Kosong</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @else
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Riwayat Mutasi Stok</div>
                <div class="card-sub">Setiap barang masuk dan keluar tercatat otomatis beserta dokumen sumbernya.</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ $mutasis->count() }} mutasi</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Jenis</th>
                        <th>Produk</th>
                        <th class="num-col">Jumlah</th>
                        <th>Dokumen Sumber</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mutasis as $m)
                    <tr>
                        <td class="text-center">{{ \Carbon\Carbon::parse($m->tanggal)->format('d M Y H:i') }}</td>
                        <td class="text-center">
                            @if($m->jenis === 'masuk')
                                <span class="badge badge-green">Masuk</span>
                            @else
                                <span class="badge badge-amber">Keluar</span>
                            @endif
                        </td>
                        <td><strong>{{ $m->stok->produk->nama_produk ?? '-' }}</strong></td>
                        <td class="num-col" style="font-weight:700; color:{{ $m->jenis === 'masuk' ? '#15976A' : '#B91C1C' }};">
                            {{ $m->jenis === 'masuk' ? '+' : '-' }}{{ $m->jumlah }}
                        </td>
                        <td class="text-center"><strong>{{ $m->referensi_dokumen }}</strong></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="text-align:center; color:#71717A;">Belum ada riwayat mutasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <script>
    function filterStokTable() {
        var q = (document.getElementById('searchStokInput')?.value || '').toLowerCase();
        var st = (document.getElementById('filterStokStatus')?.value || '').toLowerCase();
        document.querySelectorAll('#stokTable tbody tr').forEach(function(row) {
            var txt = row.innerText.toLowerCase();
            row.style.display = ((!q || txt.includes(q)) && (!st || txt.includes(st))) ? '' : 'none';
        });
    }
    </script>
</section>
@endsection