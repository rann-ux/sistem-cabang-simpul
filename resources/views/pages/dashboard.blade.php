@extends('layouts.simpul')

@section('content')
<section id="page-dashboard">
    <div>
        <h1 class="page-h1">Dashboard Cabang</h1>
        <p class="page-sub">Selamat datang kembali, {{ $userName }}. Berikut ringkasan operasional {{ $activeCabang->nama_cabang ?? 'Cabang' }} hari ini.</p>
    </div>

    <div class="kpi-grid-4">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Penjualan Hari Ini</span>
                <span class="kpi-icon" style="background:#ECFDF5; color:#16A34A;">&#8599;</span>
            </div>
            <div class="kpi-val">Rp{{ number_format($penjualanHariIni, 0, ',', '.') }}</div>
            <div class="kpi-foot"><span style="color:#15976A; font-weight:600;">Transaksi aktual</span> <span style="color:#A1A1AA;">hari ini</span></div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Stok Tersedia</span>
                <span class="kpi-icon" style="background:#FEF3C7; color:#B45309;">&#9635;</span>
            </div>
            <div class="kpi-val">{{ number_format($stokTersedia, 0, ',', '.') }} <span style="font-size:11.5px; font-weight:500; color:#71717A;">unit</span></div>
            <div class="kpi-foot">{{ $kategoriCount }} kategori produk</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Kas Masuk</span>
                <span class="kpi-icon" style="background:#ECFDF5; color:#15976A;">+</span>
            </div>
            <div class="kpi-val">Rp{{ number_format($kasMasuk, 0, ',', '.') }}</div>
            <div class="kpi-foot">Hari ini</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Kas Keluar &amp; Setoran</span>
                <span class="kpi-icon" style="background:#FFF7ED; color:#D97706;">&minus;</span>
            </div>
            <div class="kpi-val">Rp{{ number_format($kasKeluar, 0, ',', '.') }}</div>
            <div class="kpi-foot">Hari ini</div>
        </div>
    </div>

    @php
        $rawMax = collect($tren7Hari)->max('total');
        $scaleMax = $rawMax > 0 ? (ceil($rawMax / 3000000) * 3000000) : 15000000;
        $stepVal = $scaleMax / 3;
        $yTicks = [$scaleMax, $stepVal * 2, $stepVal, 0];
        $fmtShort = fn($v) => $v >= 1000000
            ? rtrim(rtrim(number_format($v / 1000000, 1, ',', '.'), '0'), ',') . ' jt'
            : ($v >= 1000 ? round($v / 1000) . ' rb' : '0');
    @endphp
    <div class="dash-mid-grid">
        <div class="card" style="padding:20px 22px; display:flex; flex-direction:column; justify-content:space-between;">
            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:18px;">
                <div>
                    <div class="card-title">Tren Penjualan</div>
                    <div class="card-sub">Performa penjualan 7 hari terakhir</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:11px; color:#71717A;">Total penjualan</div>
                    <strong style="color:#18181B; font-size:15px;">Rp{{ number_format($total7Hari, 0, ',', '.') }}</strong>
                </div>
            </div>

            {{-- Grafik Batang dengan Sumbu Y & Garis Kisi --}}
            <div style="display:grid; grid-template-columns:46px 1fr; gap:10px; align-items:stretch;">
                {{-- Label Sumbu Y --}}
                <div style="display:flex; flex-direction:column; justify-content:space-between; height:170px; text-align:right; padding-right:4px; font-size:10.5px; color:#A1A1AA;">
                    @foreach($yTicks as $yt)
                        <span>{{ $fmtShort($yt) }}</span>
                    @endforeach
                </div>

                {{-- Area Plot & Batang --}}
                <div>
                    <div style="position:relative; height:170px; display:grid; grid-template-columns:repeat(7, 1fr); gap:10px; align-items:end; padding:0 6px; border-bottom:1px solid #E4E4E7;">
                        {{-- Garis kisi horizontal --}}
                        <div style="position:absolute; inset:0; display:flex; flex-direction:column; justify-content:space-between; pointer-events:none;">
                            <div style="border-top:1px dashed #F1F1F4; width:100%;"></div>
                            <div style="border-top:1px dashed #F1F1F4; width:100%;"></div>
                            <div style="border-top:1px dashed #F1F1F4; width:100%;"></div>
                            <div></div>
                        </div>

                        @foreach($tren7Hari as $idx => $t)
                            @php
                                $pct = $t['total'] > 0 ? max(8, min(100, round(($t['total'] / $scaleMax) * 100))) : 4;
                                $isToday = $idx === count($tren7Hari) - 1;
                            @endphp
                            <div style="position:relative; z-index:2; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; height:100%;" title="{{ $t['hari'] }}, {{ $t['tanggal'] }}: Rp{{ number_format($t['total'], 0, ',', '.') }}">
                                <div style="width:100%; max-width:30px; height:{{ $pct }}%; border-radius:6px 6px 2px 2px; background:{{ $isToday ? '#B91C1C' : ($t['total'] > 0 ? '#2563EB' : '#E4E4E7') }}; transition:height 0.25s;"></div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Label Sumbu X (Hari & Tanggal) --}}
                    <div style="display:grid; grid-template-columns:repeat(7, 1fr); gap:10px; padding:8px 6px 0; text-align:center;">
                        @foreach($tren7Hari as $idx => $t)
                            <div>
                                <div style="font-size:11px; font-weight:{{ $idx === count($tren7Hari) - 1 ? '700' : '500' }}; color:{{ $idx === count($tren7Hari) - 1 ? '#18181B' : '#71717A' }};">{{ $t['hari'] }}</div>
                                <div style="font-size:9.5px; color:#A1A1AA;">{{ $t['tanggal'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="padding:20px 22px;">
            <div style="display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:16px;">
                <div>
                    <div class="card-title">Aktivitas Terbaru</div>
                    <div class="card-sub">Aktivitas operasional cabang</div>
                </div>
                @if(($roleKey ?? session('role_key')) !== 'gudang_cabang')
                    <a href="{{ url('/penjualan?tab=daftar') }}" style="font-size:11.5px; font-weight:600; color:#2563EB; text-decoration:none;">Lihat semua &rarr;</a>
                @endif
            </div>
            <div style="display:flex; flex-direction:column; gap:12px;">
                @forelse($aktivitas as $akt)
                    @php
                        $bgMap = ['emerald' => '#ECFDF5', 'red' => '#FEE2E2', 'indigo' => '#EFF6FF', 'amber' => '#FEF3C7'];
                        $fgMap = ['emerald' => '#15976A', 'red' => '#B91C1C', 'indigo' => '#2563EB', 'amber' => '#B45309'];
                        $w = $akt['warna'] ?? 'emerald';
                    @endphp
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding-bottom:11px; border-bottom:1px solid #F1F1F4;">
                        <div style="display:flex; align-items:center; gap:11px; min-width:0;">
                            <div style="width:32px; height:32px; border-radius:99px; background:{{ $bgMap[$w] ?? '#ECFDF5' }}; color:{{ $fgMap[$w] ?? '#15976A' }}; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:12px; flex-shrink:0;">
                                &#9679;
                            </div>
                            <div style="min-width:0;">
                                <div style="font-weight:600; color:#18181B; font-size:12.5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $akt['judul'] }}</div>
                                <div style="font-size:11px; color:#71717A; margin-top:2px;">{{ $akt['sub'] }}</div>
                            </div>
                        </div>
                        <span class="badge badge-gray" style="flex-shrink:0;">{{ str_replace('Rp ', 'Rp', $akt['nilai']) }}</span>
                    </div>
                @empty
                    <div style="color:#71717A; font-size:12px; padding:16px 0; text-align:center;">Belum ada aktivitas tercatat hari ini.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:16px;">
        <div class="card-header">
            <div>
                <div class="card-title">Transaksi Penjualan Terbaru</div>
                <div class="card-sub">Daftar transaksi yang tercatat pada cabang ini</div>
            </div>
            @if(($roleKey ?? session('role_key')) === 'sales_cabang')
                <a href="{{ url('/penjualan?tab=buat') }}" class="btn btn-primary btn-sm" style="text-decoration:none;">+ Buat Faktur</a>
            @endif
        </div>
        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>No. Faktur</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th class="num-col">Total</th>
                        <th>Status Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($faktur as $f)
                    <tr>
                        <td class="text-center"><strong style="color:#2563EB;">{{ $f->no_faktur }}</strong></td>
                        <td>{{ $f->pelanggan->nama ?? '-' }}</td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($f->tanggal)->format('d M Y H:i') }}</td>
                        <td class="num-col"><strong>Rp{{ number_format($f->total, 0, ',', '.') }}</strong></td>
                        <td class="text-center">
                            @if($f->status === 'lunas')
                                <span class="badge badge-green">Lunas</span>
                            @elseif($f->status === 'dibayar_sebagian')
                                <span class="badge badge-amber">Dibayar Sebagian</span>
                            @else
                                <span class="badge badge-amber">Menunggu verifikasi</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="text-align:center; color:#71717A;">Belum ada transaksi penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection