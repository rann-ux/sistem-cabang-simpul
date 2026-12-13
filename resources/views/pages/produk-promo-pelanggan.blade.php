@extends('layouts.simpul')

@section('content')
@php
    $currentRole = $roleKey ?? session('role_key');
@endphp
<section id="page-master">
    <div>
        <h1 class="page-h1">Produk, Promo &amp; Pelanggan</h1>
        <p class="page-sub">Kelola data pelanggan dan lihat katalog produk serta promo dari kantor pusat.</p>
    </div>

    <div class="tab-bar">
        <a href="{{ url('/master?tab=produk') }}" class="tab-btn {{ $tab === 'produk' ? 'active' : '' }}" style="text-decoration:none;">Katalog Produk</a>
        <a href="{{ url('/master?tab=promo') }}" class="tab-btn {{ $tab === 'promo' ? 'active' : '' }}" style="text-decoration:none;">Promo Aktif</a>
        @if($currentRole !== 'gudang_cabang')
            <a href="{{ url('/master?tab=pelanggan') }}" class="tab-btn {{ $tab === 'pelanggan' ? 'active' : '' }}" style="text-decoration:none;">Data Pelanggan</a>
            <a href="{{ url('/master?tab=cabang') }}" class="tab-btn {{ $tab === 'cabang' ? 'active' : '' }}" style="text-decoration:none;">Data Cabang</a>
        @endif
    </div>

    @if($tab === 'produk')
    <div class="toolbar">
        <div class="toolbar-left">
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="searchMasterInput" onkeyup="filterMasterTable()" class="input input-search" placeholder="Cari nama atau kode produk...">
            </div>
            <select id="filterKategoriSelect" onchange="filterMasterTable()" class="select">
                <option value="">Semua kategori</option>
                @foreach($kategoris as $kat)
                    <option value="{{ $kat }}">{{ $kat }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Katalog Produk</div>
                <div class="card-sub">Kode produk, harga jual, dan masa garansi dari kantor pusat.</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ $produk->count() }} produk</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table" id="masterTable">
                <thead>
                    <tr>
                        <th>Kode Produk</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th class="num-col">Harga Jual</th>
                        <th>Masa Garansi</th>
                        <th>Satuan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($produk as $p)
                    <tr>
                        <td class="text-center"><strong>{{ $p->kode_produk }}</strong></td>
                        <td>{{ $p->nama_produk }}</td>
                        <td class="text-center"><span class="badge badge-gray">{{ $p->kategori }}</span></td>
                        <td class="num-col"><strong>Rp{{ number_format($p->harga, 0, ',', '.') }}</strong></td>
                        <td class="text-center">{{ $p->masa_garansi ?? '-' }}</td>
                        <td class="text-center">{{ $p->satuan }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            <span>Menampilkan {{ $produk->count() }} data produk</span>
            <span>Read-only dari kantor pusat</span>
        </div>
    </div>

    @elseif($tab === 'promo')
    <div class="toolbar">
        <div class="toolbar-left">
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="searchMasterInput" onkeyup="filterMasterTable()" class="input input-search" placeholder="Cari kode atau deskripsi promo...">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Promo Aktif</div>
                <div class="card-sub">Kode promo resmi pusat yang berstatus aktif dan masih dalam periode berlaku.</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ $promo->count() }} promo</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table" id="masterTable">
                <thead>
                    <tr>
                        <th>Kode Promo</th>
                        <th>Deskripsi</th>
                        <th>Potongan</th>
                        <th>Periode Berlaku</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($promo as $pr)
                    <tr>
                        <td class="text-center"><strong>{{ $pr->kode_promo }}</strong></td>
                        <td>{{ $pr->nama_promo }}</td>
                        <td class="text-center"><strong>{{ $pr->jenis_potongan === 'persen' ? $pr->nilai . '%' : 'Rp' . number_format($pr->nilai, 0, ',', '.') }}</strong></td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($pr->tgl_mulai)->format('d M Y') }} – {{ \Carbon\Carbon::parse($pr->tgl_selesai)->format('d M Y') }}</td>
                        <td class="text-center"><span class="badge badge-green">Aktif</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="text-align:center; color:#71717A;">Tidak ada promo aktif pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @elseif($tab === 'pelanggan')
    <div class="toolbar">
        <div class="toolbar-left">
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="searchMasterInput" onkeyup="filterMasterTable()" class="input input-search" placeholder="Cari nama, alamat, atau no. HP...">
            </div>
        </div>
        @if($currentRole === 'admin_cabang')
            <button type="button" onclick="var b=document.getElementById('boxTambahPelanggan'); b.style.display=(b.style.display==='none'?'block':'none');" class="btn btn-primary">
                + Tambah Pelanggan
            </button>
        @endif
    </div>

    @if($currentRole === 'admin_cabang')
    <div id="boxTambahPelanggan" class="card" style="display:none; padding:20px 22px; margin-bottom:16px;">
        <div class="card-title" style="margin-bottom:4px;">Tambah Pelanggan Baru</div>
        <div class="card-sub" style="margin-bottom:14px;">Pelanggan showroom yang dikelola cabang dan dipakai oleh semua faktur penjualan.</div>
        <form action="{{ url('/master/pelanggan') }}" method="POST" style="display:grid; grid-template-columns:1fr 1.5fr 1fr auto; gap:12px; align-items:end;">
            @csrf
            <div>
                <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:5px;">Nama Pelanggan</label>
                <input type="text" name="nama" class="input" style="width:100%;" placeholder="Contoh: Hendra Wijaya" required>
            </div>
            <div>
                <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:5px;">Alamat Lengkap</label>
                <input type="text" name="alamat" class="input" style="width:100%;" placeholder="Jl. Melati No. 18" required>
            </div>
            <div>
                <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:5px;">No. HP</label>
                <input type="text" name="no_hp" class="input" style="width:100%;" placeholder="0812-7000-8899" required>
            </div>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </form>
    </div>
    @endif

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Data Pelanggan</div>
                <div class="card-sub">Pelanggan showroom yang dikelola cabang dan dipakai oleh semua faktur penjualan.</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ $pelanggan->count() }} pelanggan</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table" id="masterTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Pelanggan</th>
                        <th>Alamat</th>
                        <th>No. HP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pelanggan as $pel)
                    <tr>
                        <td class="text-center">{{ $pel->id_pelanggan }}</td>
                        <td><strong>{{ $pel->nama }}</strong></td>
                        <td>{{ $pel->alamat }}</td>
                        <td class="text-center">{{ $pel->no_hp }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="text-align:center; color:#71717A;">Belum ada data pelanggan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            <span>Menampilkan {{ $pelanggan->count() }} data pelanggan</span>
            <span>{{ $currentRole === 'admin_cabang' ? 'Dapat ditambah oleh Admin Cabang' : 'Mode lihat (Read-only)' }}</span>
        </div>
    </div>

    @else
    <div class="toolbar">
        <div class="toolbar-left">
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="searchMasterInput" onkeyup="filterMasterTable()" class="input input-search" placeholder="Cari nama, alamat cabang...">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Data Cabang</div>
                <div class="card-sub">Daftar cabang dan lokasi operasional SIMPUL.</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ $cabang->count() }} cabang</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table" id="masterTable">
                <thead>
                    <tr>
                        <th>ID Cabang</th>
                        <th>Kode Cabang</th>
                        <th>Nama Cabang</th>
                        <th>Alamat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cabang as $c)
                    <tr>
                        <td class="text-center">{{ $c->id_cabang }}</td>
                        <td class="text-center"><strong>{{ $c->kode_cabang ?? 'CBG-' . $c->id_cabang }}</strong></td>
                        <td><strong>{{ $c->nama_cabang }}</strong></td>
                        <td>{{ $c->alamat ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <script>
    function filterMasterTable() {
        var q = (document.getElementById('searchMasterInput')?.value || '').toLowerCase();
        var kat = (document.getElementById('filterKategoriSelect')?.value || '').toLowerCase();
        document.querySelectorAll('#masterTable tbody tr').forEach(function(row) {
            var txt = row.innerText.toLowerCase();
            row.style.display = ((!q || txt.includes(q)) && (!kat || txt.includes(kat))) ? '' : 'none';
        });
    }
    </script>
</section>
@endsection