@extends('layouts.simpul')

@php
    $currentRole = $roleKey ?? session('role_key');
    $isManajer = $currentRole === 'manajer_cabang';
@endphp

@section('content')
<section id="page-kas">
    <div>
        <h1 class="page-h1">Buku Kas &amp; Laporan</h1>
        <p class="page-sub">Pantau arus kas, susun empat laporan harian otomatis, dan kirim ke kantor pusat.</p>
    </div>

    <div class="tab-bar">
        <a href="{{ url('/keuangan?tab=kas') }}" class="tab-btn {{ $tab === 'kas' ? 'active' : '' }}" style="text-decoration:none;">Buku Kas</a>
        <a href="{{ url('/keuangan?tab=laporan&sub=penjualan') }}" class="tab-btn {{ $tab === 'laporan' ? 'active' : '' }}" style="text-decoration:none;">Laporan Harian</a>
        <a href="{{ url('/keuangan?tab=kirim') }}" class="tab-btn {{ $tab === 'kirim' ? 'active' : '' }}" style="text-decoration:none;">Kirim ke Pusat</a>
    </div>

    {{-- TAB 1: BUKU KAS --}}
    @if($tab === 'kas')
    <div class="kpi-grid-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Kas Masuk</span>
                <span class="kpi-icon" style="background:#ECFDF5; color:#15976A;">+</span>
            </div>
            <div class="kpi-val">Rp{{ number_format($kasMasukHariIni, 0, ',', '.') }}</div>
            <div class="kpi-foot">Hari ini</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Kas Keluar</span>
                <span class="kpi-icon" style="background:#FEF3C7; color:#D97706;">&minus;</span>
            </div>
            <div class="kpi-val">Rp{{ number_format($kasKeluarHariIni, 0, ',', '.') }}</div>
            <div class="kpi-foot">Setoran: Rp{{ number_format($setoranHariIni, 0, ',', '.') }}</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Saldo Kas Hari Ini</span>
                <span class="kpi-icon" style="background:#EFF6FF; color:#2563EB;">&#9783;</span>
            </div>
            <div class="kpi-val">Rp{{ number_format($saldoKasHariIni, 0, ',', '.') }}</div>
            <div class="kpi-foot">Masuk &minus; keluar &minus; setoran</div>
        </div>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:18px; flex-wrap:wrap;">
        <div style="display:flex; gap:12px; flex:1; max-width:540px;">
            <div style="position:relative; flex:1; display:flex; align-items:center;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#9CA3AF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position:absolute; left:12px; pointer-events:none;">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" id="cariKasInput" onkeyup="filterTabelKas()" class="input" style="width:100%; padding-left:34px;" placeholder="Cari keterangan atau kode kas...">
            </div>
            <select id="filterJenisKas" onchange="filterTabelKas()" class="select" style="min-width:155px;">
                <option value="">Semua jenis</option>
                <option value="Kas Masuk">Kas Masuk</option>
                <option value="Kas Keluar">Kas Keluar</option>
                <option value="Setoran">Setoran</option>
            </select>
        </div>
        @unless($isManajer)
            <button type="button" onclick="var f=document.getElementById('formCatatKasBox'); f.style.display=(f.style.display==='none'?'block':'none');" class="btn btn-primary" style="background:#2563EB; border-color:#2563EB;">
                + Catat Kas
            </button>
        @endunless
    </div>

    @unless($isManajer)
    <div id="formCatatKasBox" class="card" style="display:none; padding: 20px 22px; margin-bottom: 18px; border: 1px solid #DBEAFE;">
        <div class="card-title" style="margin-bottom: 4px;">Catat Pengeluaran / Setoran Kas</div>
        <div class="card-sub" style="margin-bottom: 14px;">Kas masuk otomatis tercatat dari pembayaran faktur; gunakan formulir ini untuk mencatat pengeluaran operasional atau setoran ke pusat.</div>
        <form action="{{ url('/keuangan/kas') }}" method="POST" style="display: grid; grid-template-columns: 1fr 1fr 2fr auto; gap: 12px; align-items: end;">
            @csrf
            <div>
                <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:5px;">Jenis Transaksi</label>
                <select name="jenis" class="select" style="width:100%;" required>
                    <option value="keluar">Kas Keluar (Operasional)</option>
                    <option value="setoran">Setoran Kas ke Pusat</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:5px;">Nominal (Rp)</label>
                <input type="number" name="jumlah" class="input" style="width:100%;" min="1000" placeholder="150000" required>
            </div>
            <div>
                <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:5px;">Keterangan</label>
                <input type="text" name="keterangan" class="input" style="width:100%;" placeholder="Contoh: Pembelian perlengkapan operasional" required>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Kas</button>
        </form>
    </div>
    @endunless

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Riwayat Transaksi Kas</div>
                <div class="card-sub">Kas masuk, kas keluar, dan setoran {{ $activeCabang->nama_cabang ?? 'Cabang' }}</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ $kasList->count() }} transaksi</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table" id="tabelRiwayatKas">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kode</th>
                        <th>Keterangan</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kasList as $ks)
                    <tr>
                        <td class="text-center">{{ \Carbon\Carbon::parse($ks->tanggal)->format('d M Y') }}</td>
                        <td class="text-center"><strong>KAS-{{ str_pad((string)$ks->id_kas, 4, '0', STR_PAD_LEFT) }}</strong></td>
                        <td>{{ $ks->keterangan }}</td>
                        <td class="text-center">
                            @if($ks->jenis === 'masuk')
                                <span class="badge badge-green">Kas Masuk</span>
                            @elseif($ks->jenis === 'setoran')
                                <span class="badge badge-amber">Setoran</span>
                            @else
                                <span class="badge badge-red">Kas keluar</span>
                            @endif
                        </td>
                        <td class="num-col" style="font-weight:600; color:{{ $ks->jenis === 'masuk' ? '#15976A' : '#18181B' }};">
                            {{ $ks->jenis === 'masuk' ? '+' : '-' }} Rp{{ number_format($ks->jumlah, 0, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="text-align:center; color:#71717A;">Belum ada transaksi kas tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function filterTabelKas() {
        var q = document.getElementById('cariKasInput').value.toLowerCase();
        var jenis = document.getElementById('filterJenisKas').value.toLowerCase();
        var rows = document.querySelectorAll('#tabelRiwayatKas tbody tr');
        rows.forEach(function(r) {
            var txt = r.innerText.toLowerCase();
            var matchQ = !q || txt.includes(q);
            var matchJ = !jenis || txt.includes(jenis);
            r.style.display = (matchQ && matchJ) ? '' : 'none';
        });
    }
    </script>

    {{-- TAB 2: LAPORAN HARIAN --}}
    @elseif($tab === 'laporan')
    <div style="display:inline-flex; gap:6px; background:#F4F4F5; padding:5px; border-radius:10px; margin-bottom:20px; flex-wrap:wrap;">
        <a href="{{ url('/keuangan?tab=laporan&sub=penjualan') }}" style="padding:7px 14px; border-radius:7px; font-size:12.5px; font-weight:600; text-decoration:none; {{ $sub === 'penjualan' ? 'background:#FFFFFF; color:#2563EB; box-shadow:0 1px 3px rgba(0,0,0,0.08);' : 'color:#52525B;' }}">Laporan Penjualan</a>
        <a href="{{ url('/keuangan?tab=laporan&sub=stok') }}" style="padding:7px 14px; border-radius:7px; font-size:12.5px; font-weight:600; text-decoration:none; {{ $sub === 'stok' ? 'background:#FFFFFF; color:#2563EB; box-shadow:0 1px 3px rgba(0,0,0,0.08);' : 'color:#52525B;' }}">Laporan Stok Barang</a>
        <a href="{{ url('/keuangan?tab=laporan&sub=kas_masuk') }}" style="padding:7px 14px; border-radius:7px; font-size:12.5px; font-weight:600; text-decoration:none; {{ $sub === 'kas_masuk' ? 'background:#FFFFFF; color:#2563EB; box-shadow:0 1px 3px rgba(0,0,0,0.08);' : 'color:#52525B;' }}">Laporan Kas Masuk</a>
        <a href="{{ url('/keuangan?tab=laporan&sub=kas_keluar') }}" style="padding:7px 14px; border-radius:7px; font-size:12.5px; font-weight:600; text-decoration:none; {{ $sub === 'kas_keluar' ? 'background:#FFFFFF; color:#2563EB; box-shadow:0 1px 3px rgba(0,0,0,0.08);' : 'color:#52525B;' }}">Laporan Kas Keluar</a>
    </div>

    @if($sub === 'penjualan')
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Laporan Penjualan</div>
                <div class="card-sub">Tanggal laporan: {{ now()->translatedFormat('d F Y') }} &middot; disusun dari data transaksi tanpa input ulang.</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>No. Faktur</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lapPenjualan as $fp)
                    <tr>
                        <td class="text-center"><strong style="color:#2563EB;">{{ $fp->no_faktur }}</strong></td>
                        <td>{{ $fp->pelanggan->nama ?? '-' }}</td>
                        <td class="num-col"><strong>Rp{{ number_format($fp->total, 0, ',', '.') }}</strong></td>
                        <td class="text-center">
                            @if($fp->status === 'lunas')
                                <span class="badge badge-green">Lunas</span>
                            @elseif($fp->status === 'dibayar_sebagian')
                                <span class="badge badge-amber">Dibayar sebagian</span>
                            @else
                                <span class="badge badge-amber">Belum dibayar</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="text-align:center; color:#71717A;">Belum ada faktur penjualan hari ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:14px 22px; border-top:1px solid #F1F1F4; display:flex; justify-content:space-between; align-items:center; font-size:12.5px;">
            <span style="color:#71717A;">{{ $lapPenjualan->count() }} faktur hari ini</span>
            <strong>Total penjualan: Rp{{ number_format($lapPenjualan->sum('total'), 0, ',', '.') }}</strong>
        </div>
    </div>

    @elseif($sub === 'stok')
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Laporan Stok Barang</div>
                <div class="card-sub">Tanggal laporan: {{ now()->translatedFormat('d F Y') }} &middot; disusun dari data transaksi tanpa input ulang.</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Saldo</th>
                        <th>Batas Minimum</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lapStok as $st)
                    <tr>
                        <td><strong>{{ $st->produk->nama_produk ?? '-' }}</strong></td>
                        <td class="text-center"><strong>{{ $st->jumlah }}</strong></td>
                        <td class="text-center">{{ $st->batas_minimum }}</td>
                        <td class="text-center">
                            @if($st->jumlah <= 0)
                                <span class="badge badge-red">Habis</span>
                            @elseif($st->jumlah <= $st->batas_minimum)
                                <span class="badge badge-amber">Stok Minimum</span>
                            @else
                                <span class="badge badge-green">Aman</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="text-align:center; color:#71717A;">Belum ada data stok cabang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @elseif($sub === 'kas_masuk')
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Laporan Kas Masuk</div>
                <div class="card-sub">Tanggal laporan: {{ now()->translatedFormat('d F Y') }} &middot; disusun dari data transaksi tanpa input ulang.</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kode</th>
                        <th>Keterangan</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lapKasMasuk as $km)
                    <tr>
                        <td class="text-center">{{ \Carbon\Carbon::parse($km->tanggal)->format('d M Y') }}</td>
                        <td class="text-center"><strong>KAS-{{ str_pad((string)$km->id_kas, 4, '0', STR_PAD_LEFT) }}</strong></td>
                        <td>{{ $km->keterangan }}</td>
                        <td class="text-center"><span class="badge badge-green">Kas Masuk</span></td>
                        <td class="num-col" style="font-weight:600; color:#15976A;">+ Rp{{ number_format($km->jumlah, 0, ',', '.') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="text-align:center; color:#71717A;">Belum ada transaksi kas masuk hari ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @else
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Laporan Kas Keluar</div>
                <div class="card-sub">Tanggal laporan: {{ now()->translatedFormat('d F Y') }} &middot; disusun dari data transaksi tanpa input ulang.</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kode</th>
                        <th>Keterangan</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lapKasKeluar as $kk)
                    <tr>
                        <td class="text-center">{{ \Carbon\Carbon::parse($kk->tanggal)->format('d M Y') }}</td>
                        <td class="text-center"><strong>KAS-{{ str_pad((string)$kk->id_kas, 4, '0', STR_PAD_LEFT) }}</strong></td>
                        <td>{{ $kk->keterangan }}</td>
                        <td class="text-center">
                            @if($kk->jenis === 'setoran')
                                <span class="badge badge-amber">Setoran</span>
                            @else
                                <span class="badge badge-red">Kas keluar</span>
                            @endif
                        </td>
                        <td class="num-col" style="font-weight:600;">- Rp{{ number_format($kk->jumlah, 0, ',', '.') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="text-align:center; color:#71717A;">Belum ada transaksi kas keluar atau setoran hari ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- TAB 3: KIRIM KE PUSAT --}}
    @else
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Pengiriman Empat Laporan Harian ke Pusat</div>
                <div class="card-sub">Dikirim secara otomatis ke sistem Kantor Pusat. Tanggal laporan: {{ now()->translatedFormat('d F Y') }}.</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>Laporan</th>
                        <th>Isi</th>
                        <th>Tujuan</th>
                        <th>Status Kirim</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $daftarLap = [
                            ['key' => 'penjualan', 'nama' => 'Laporan Penjualan', 'isi' => 'Rp' . number_format($lapPenjualan->sum('total'), 0, ',', '.')],
                            ['key' => 'stok', 'nama' => 'Laporan Stok Barang', 'isi' => $lapStok->sum('jumlah') . ' unit'],
                            ['key' => 'kas_masuk', 'nama' => 'Laporan Kas Masuk', 'isi' => 'Rp' . number_format($kasMasukHariIni, 0, ',', '.')],
                            ['key' => 'kas_keluar', 'nama' => 'Laporan Kas Keluar (termasuk setoran)', 'isi' => 'Rp' . number_format($kasKeluarHariIni + $setoranHariIni, 0, ',', '.')],
                        ];
                        $belumCount = collect($daftarLap)->filter(fn($d) => ($statusLaporan[$d['key']] ?? '') !== 'terkirim')->count();
                    @endphp
                    @foreach($daftarLap as $dl)
                    <tr>
                        <td><strong>{{ $dl['nama'] }}</strong></td>
                        <td class="num-col">{{ $dl['isi'] }}</td>
                        <td class="text-center">Kantor Pusat</td>
                        <td class="text-center">
                            @if(($statusLaporan[$dl['key']] ?? '') === 'terkirim')
                                <span class="badge badge-green">&#10003; Terkirim</span>
                            @else
                                <span class="badge badge-amber">Belum dikirim</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="padding:16px 22px; border-top:1px solid #F1F1F4; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <span style="font-size:12px; color:#71717A;">Antrean kirim ulang: {{ $belumCount }} data</span>
            @if(!$isManajer)
                <form action="{{ url('/keuangan/kirim-pusat') }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn btn-primary" style="background:#2563EB; border-color:#2563EB; padding:10px 18px; font-weight:600;">
                        &#8679; Buat &amp; Kirim 4 Laporan
                    </button>
                </form>
            @else
                <span style="font-size:12px; color:#71717A;">Mode pantau (hanya dapat melihat laporan harian)</span>
            @endif
        </div>
    </div>
    @endif
</section>
@endsection