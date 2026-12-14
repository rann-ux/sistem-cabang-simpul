@extends('layouts.simpul')

@section('content')
@php
    $currentRole = $roleKey ?? session('role_key');
    $isSales = $currentRole === 'sales_cabang';
@endphp
<section id="page-penjualan">
    <div>
        <h1 class="page-h1">Penjualan &amp; Faktur</h1>
        <p class="page-sub">Catat transaksi satu kali untuk faktur, PO pengantaran, pemotongan stok, lalu pembayaran.</p>
    </div>

    <div class="tab-bar">
        @if($isSales)
            <a href="{{ url('/penjualan?tab=buat') }}" class="tab-btn {{ $tab === 'buat' ? 'active' : '' }}" style="text-decoration:none;">Buat Faktur</a>
        @endif
        <a href="{{ url('/penjualan?tab=daftar') }}" class="tab-btn {{ ($tab === 'daftar' || !$isSales) ? 'active' : '' }}" style="text-decoration:none;">Faktur &amp; Pembayaran</a>
    </div>

    @if($tab === 'buat' && $isSales)
    @php
        $promoData = $promo->mapWithKeys(fn($pr) => [
            strtoupper($pr->kode_promo) => [
                'jenis' => $pr->jenis_potongan,
                'nilai' => (float) $pr->nilai,
                'nama' => $pr->nama_promo,
            ]
        ]);
    @endphp
    <form action="{{ url('/penjualan/faktur') }}" method="POST" id="formBuatFaktur">
        @csrf
        <div class="checkout-grid">
            {{-- Kolom Kiri: Langkah 01 & 02 --}}
            <div style="display:flex; flex-direction:column; gap:16px;">
                <div class="card" style="padding:20px 22px; margin-bottom:0;">
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:4px;">
                        <span style="width:24px; height:24px; border-radius:6px; background:#EFF6FF; color:#2563EB; font-weight:700; font-size:11px; display:inline-flex; align-items:center; justify-content:center;">01</span>
                        <span class="card-title">Informasi Penjualan</span>
                    </div>
                    <div class="card-sub" style="margin-bottom:16px;">Cabang dan tanggal terisi otomatis dari akun dan server.</div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px;">
                        <div>
                            <label style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Cabang</label>
                            <input type="text" class="input input-readonly" style="width:100%;" value="{{ $activeCabang->nama_cabang ?? 'Cabang Jambi' }}" readonly>
                        </div>
                        <div>
                            <label style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Tanggal Transaksi</label>
                            <input type="text" class="input input-readonly" style="width:100%;" value="{{ now()->format('d M Y') }} (otomatis)" readonly>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1.3fr 1fr; gap:14px;">
                        <div>
                            <label style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Pelanggan</label>
                            <select name="id_pelanggan" class="select" style="width:100%;" required>
                                <option value="">-- Pilih pelanggan --</option>
                                @foreach($pelanggan as $pel)
                                    <option value="{{ $pel->id_pelanggan }}" {{ old('id_pelanggan') == $pel->id_pelanggan ? 'selected' : '' }}>
                                        {{ $pel->nama }} ({{ $pel->no_hp }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Skema Pembayaran</label>
                            <select name="skema_pembayaran" class="select" style="width:100%;" required>
                                <option value="" disabled {{ old('skema_pembayaran') ? '' : 'selected' }}>-- Pilih skema --</option>
                                <option value="sekali_bayar" {{ old('skema_pembayaran') === 'sekali_bayar' ? 'selected' : '' }}>Sekali Bayar</option>
                                <option value="cicilan" {{ old('skema_pembayaran') === 'cicilan' ? 'selected' : '' }}>Cicilan</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card" style="padding:20px 22px; margin-bottom:0;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;">
                        <div>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span style="width:24px; height:24px; border-radius:6px; background:#EFF6FF; color:#2563EB; font-weight:700; font-size:11px; display:inline-flex; align-items:center; justify-content:center;">02</span>
                                <span class="card-title">Produk yang Dibeli</span>
                            </div>
                            <div class="card-sub" style="margin-top:3px;">Pilih dari katalog pusat; harga dan subtotal dihitung sistem.</div>
                        </div>
                        <button type="button" onclick="tambahBarisItem()" class="btn btn-outline btn-sm">+ Tambah produk</button>
                    </div>

                    <div class="table-wrap">
                        <table class="simpul-table">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th class="num-col" style="width:80px;">Stok</th>
                                    <th style="width:90px;">Qty</th>
                                    <th class="num-col">Harga</th>
                                    <th class="num-col">Subtotal</th>
                                    <th style="width:40px;"></th>
                                </tr>
                            </thead>
                            <tbody id="keranjangBody">
                                <tr class="item-row">
                                    <td>
                                        <select name="items[0][id_produk]" class="select item-select" style="width:100%;" onchange="hitungRingkasan()" required>
                                            <option value="" data-harga="0" data-stok="0">-- Pilih produk --</option>
                                            @foreach($stok as $s)
                                                <option value="{{ $s->id_produk }}" data-harga="{{ $s->produk->harga ?? 0 }}" data-stok="{{ $s->jumlah }}">
                                                    {{ $s->produk->kode_produk ?? '' }} — {{ $s->produk->nama_produk ?? '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="num-col item-stok" style="color:#71717A;">—</td>
                                    <td class="text-center">
                                        <input type="number" name="items[0][jumlah]" class="input item-qty" style="width:74px; text-align:center;" min="1" placeholder="1" oninput="hitungRingkasan()" required>
                                    </td>
                                    <td class="num-col item-harga">Rp0</td>
                                    <td class="num-col item-sub" style="font-weight:700;">Rp0</td>
                                    <td class="text-center"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Pesanan --}}
            <div class="card" style="padding:20px 22px; position:sticky; top:76px; margin-bottom:0;">
                <div class="card-title">Ringkasan Pesanan</div>
                <div class="card-sub" style="margin-bottom:16px;">Faktur baru &mdash; {{ $activeCabang->nama_cabang ?? 'Cabang Jambi' }}</div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:6px;">Kode promo</label>
                    <div style="display:flex; gap:8px;">
                        <input type="text" name="kode_promo" id="inputKodePromo" class="input" style="flex:1; text-transform:uppercase;" placeholder="MIS. HEMAT10">
                        <button type="button" onclick="hitungRingkasan()" class="btn btn-outline">Gunakan</button>
                    </div>
                    <div id="promoInfoText" style="font-size:11px; color:#15976A; margin-top:5px;"></div>
                </div>

                <div style="border-top:1px solid #F1F1F4; border-bottom:1px solid #F1F1F4; padding:12px 0; display:flex; flex-direction:column; gap:8px; font-size:12.5px; margin-bottom:14px;">
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:#71717A;">Jumlah produk</span>
                        <strong id="ringkasQty">0 item</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:#71717A;">Subtotal</span>
                        <strong id="ringkasSubtotal">Rp0</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:#71717A;">Diskon promo</span>
                        <strong id="ringkasDiskon" style="color:#15976A;">Rp0</strong>
                    </div>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:6px;">
                    <span style="font-weight:700; font-size:13.5px; color:#18181B;">Total Tagihan</span>
                    <span id="ringkasTotal" class="font-heading" style="font-size:20px; font-weight:800; color:#18181B;">Rp0</span>
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center; font-size:11.5px; margin-bottom:16px;">
                    <span style="color:#71717A;">Status awal</span>
                    <span class="badge badge-amber">Belum dibayar</span>
                </div>

                <div style="background:#EFF6FF; border:1px solid #DBEAFE; color:#1E40AF; border-radius:8px; padding:10px 12px; font-size:11.5px; line-height:1.45; margin-bottom:16px;">
                    Satu kali simpan membuat Faktur, Detail Faktur, dan draf PO Pengantaran, lalu memotong stok cabang secara otomatis.
                </div>

                <div style="display:flex; flex-direction:column; gap:8px;">
                    <button type="submit" class="btn btn-primary" style="width:100%; height:40px;">Simpan &amp; Buat Faktur</button>
                    <a href="{{ url('/penjualan?tab=buat') }}" class="btn btn-outline" style="width:100%; text-decoration:none;">Kosongkan</a>
                </div>
            </div>
        </div>
    </form>

    <script>
    const PROMO_MAP = @json($promoData);
    let itemIdx = 1;

    function formatRp(n) {
        return 'Rp' + Math.round(n).toLocaleString('id-ID');
    }

    function tambahBarisItem() {
        const tbody = document.getElementById('keranjangBody');
        const firstRow = tbody.querySelector('.item-row');
        const clone = firstRow.cloneNode(true);
        const sel = clone.querySelector('.item-select');
        const qty = clone.querySelector('.item-qty');
        sel.name = `items[${itemIdx}][id_produk]`;
        sel.value = '';
        qty.name = `items[${itemIdx}][jumlah]`;
        qty.value = '';
        qty.placeholder = '1';
        clone.querySelector('.item-stok').textContent = '—';
        clone.querySelector('.item-harga').textContent = 'Rp0';
        clone.querySelector('.item-sub').textContent = 'Rp0';
        clone.lastElementChild.innerHTML = '<button type="button" onclick="this.closest(\'tr\').remove(); hitungRingkasan();" style="color:#B91C1C; font-weight:700;">&times;</button>';
        tbody.appendChild(clone);
        itemIdx++;
        hitungRingkasan();
    }

    function hitungRingkasan() {
        let totalQty = 0;
        let subtotal = 0;
        document.querySelectorAll('#keranjangBody .item-row').forEach(row => {
            const sel = row.querySelector('.item-select');
            const opt = sel.options[sel.selectedIndex];
            const hasProduct = Boolean(sel.value);
            const harga = hasProduct ? parseFloat(opt?.dataset?.harga || 0) : 0;
            const stok = hasProduct ? parseInt(opt?.dataset?.stok || 0, 10) : null;
            const rawQty = parseInt(row.querySelector('.item-qty').value || '', 10);
            const qty = hasProduct ? Math.max(1, Number.isNaN(rawQty) ? 1 : rawQty) : 0;
            const sub = harga * qty;

            row.querySelector('.item-stok').textContent = hasProduct ? stok : '—';
            row.querySelector('.item-harga').textContent = formatRp(harga);
            row.querySelector('.item-sub').textContent = formatRp(sub);

            totalQty += qty;
            subtotal += sub;
        });

        const kode = (document.getElementById('inputKodePromo')?.value || '').trim().toUpperCase();
        const infoEl = document.getElementById('promoInfoText');
        let diskon = 0;
        if (kode && PROMO_MAP[kode]) {
            const p = PROMO_MAP[kode];
            diskon = p.jenis === 'persen' ? subtotal * (p.nilai / 100) : Math.min(subtotal, p.nilai);
            infoEl.textContent = 'Promo diterapkan: ' + p.nama;
            infoEl.style.color = '#15976A';
        } else if (kode) {
            infoEl.textContent = 'Kode promo tidak ditemukan atau tidak aktif.';
            infoEl.style.color = '#B91C1C';
        } else {
            infoEl.textContent = '';
        }

        const totalAkhir = Math.max(0, subtotal - diskon);
        document.getElementById('ringkasQty').textContent = totalQty + ' item';
        document.getElementById('ringkasSubtotal').textContent = formatRp(subtotal);
        document.getElementById('ringkasDiskon').textContent = formatRp(diskon);
        document.getElementById('ringkasTotal').textContent = formatRp(totalAkhir);
    }

    document.addEventListener('DOMContentLoaded', hitungRingkasan);
    </script>

    @else
    <div class="toolbar">
        <div class="toolbar-left">
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="searchFakturInput" onkeyup="filterFakturTable()" class="input input-search" placeholder="Cari no. faktur atau pelanggan...">
            </div>
            <select id="filterFakturStatus" onchange="filterFakturTable()" class="select">
                <option value="">Semua status</option>
                <option value="Lunas">Lunas</option>
                <option value="Sebagian">Sebagian</option>
                <option value="Belum dibayar">Belum dibayar</option>
            </select>
        </div>
        @if($isSales)
            <a href="{{ url('/penjualan?tab=buat') }}" class="btn btn-primary" style="text-decoration:none;">+ Faktur Baru</a>
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Daftar Faktur &amp; Pembayaran</div>
                <div class="card-sub">{{ $isSales ? 'Catat pembayaran untuk menambah Kas Masuk otomatis.' : 'Mode lihat faktur dan status pembayaran cabang (Read-only).' }}</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ $faktur->count() }} faktur</span>
        </div>
        <div class="table-wrap">
            <table class="simpul-table faktur-pembayaran-table" id="fakturTable">
                <thead>
                    <tr>
                        <th>No. Faktur</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th class="num-col">Total</th>
                        <th class="num-col">Dibayar</th>
                        <th>Status</th>
                        <th>Cek Pusat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($faktur as $f)
                    @php
                        $dibayar = $f->pembayaran->sum('jumlah');
                        $sisa = max(0, $f->total - $dibayar);
                        $cekPusat = $f->pembayaran->contains('status_cek_pusat', true);
                    @endphp
                    <tr>
                        <td class="text-center"><strong style="color:#2563EB;">{{ $f->no_faktur }}</strong></td>
                        <td><strong>{{ $f->pelanggan->nama ?? '-' }}</strong></td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($f->tanggal)->format('d M Y') }}</td>
                        <td class="num-col"><strong>Rp{{ number_format($f->total, 0, ',', '.') }}</strong></td>
                        <td class="num-col">Rp{{ number_format($dibayar, 0, ',', '.') }}</td>
                        <td class="text-center">
                            @if($f->status === 'lunas')
                                <span class="badge badge-green">Lunas</span>
                            @elseif($f->status === 'dibayar_sebagian')
                                <span class="badge badge-amber">Sebagian</span>
                            @else
                                <span class="badge badge-amber">Belum dibayar</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($dibayar <= 0)
                                <span style="color:#A1A1AA;">&mdash;</span>
                            @elseif($cekPusat)
                                <span class="badge badge-green">Sudah dicek pusat</span>
                            @else
                                <span class="badge badge-amber">Belum dicek pusat</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($sisa <= 0)
                                <span style="color:#15976A; font-weight:600; font-size:12px;">&#10003; Lunas</span>
                            @elseif($isSales)
                                <form action="{{ url('/penjualan/pembayaran') }}" method="POST" style="display:flex; gap:6px; align-items:center; justify-content:center; margin:0;">
                                    @csrf
                                    <input type="hidden" name="id_faktur" value="{{ $f->id_faktur }}">
                                    <select name="metode" class="select" style="height:30px; font-size:11.5px; min-width:96px;">
                                        <option value="tunai">Tunai</option>
                                        <option value="transfer">Transfer</option>
                                        <option value="debit">Debit</option>
                                    </select>
                                    <input type="number" name="jumlah" class="input" style="height:30px; width:130px; font-size:11.5px;" placeholder="Nominal bayar" min="1" max="{{ (int)$sisa }}" required>
                                    <button type="submit" class="btn btn-success btn-sm">Bayar</button>
                                </form>
                            @else
                                <span style="color:#71717A; font-size:12px;">Sisa Rp{{ number_format($sisa, 0, ',', '.') }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" style="text-align:center; color:#71717A;">Belum ada faktur penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function filterFakturTable() {
        var q = (document.getElementById('searchFakturInput')?.value || '').toLowerCase();
        var st = (document.getElementById('filterFakturStatus')?.value || '').toLowerCase();
        document.querySelectorAll('#fakturTable tbody tr').forEach(function(row) {
            var txt = row.innerText.toLowerCase();
            row.style.display = ((!q || txt.includes(q)) && (!st || txt.includes(st))) ? '' : 'none';
        });
    }
    </script>
    @endif
</section>
@endsection