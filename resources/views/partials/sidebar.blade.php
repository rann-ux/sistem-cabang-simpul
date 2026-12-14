@php
    $curRole = $roleKey ?? session('role_key', 'admin_cabang');
    $isPusat = $curRole === 'admin_pusat' || request()->is('pusat*') || request()->is('pantau-pusat*');
@endphp
<aside class="sidebar" id="appSidebar" style="display:flex; flex-direction:column; justify-content:space-between; height:100vh; overflow-y:auto; padding:14px 14px 12px;">
    <svg class="sidebar-motif-top" viewBox="0 0 114 122" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="96" cy="24" r="78" stroke="rgba(255,248,240,0.08)" stroke-width="1.5"/>
        <circle cx="96" cy="24" r="52" stroke="rgba(255,248,240,0.08)" stroke-width="1.5"/>
    </svg>
    <svg class="sidebar-motif-bot" viewBox="0 0 82 43" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0 43C18 18 48 6 82 6V43H0Z" fill="rgba(255,213,89,0.12)"/>
    </svg>

    <div class="sidebar-inner" style="flex:1 1 auto; min-height:0; overflow-y:auto; padding-bottom:6px;">
        <div class="sidebar-brand" style="padding: 4px 4px 12px;">
            @if(file_exists(public_path('images/simpul-logo.png')))
                <img src="{{ asset('images/simpul-logo.png') }}" alt="SIMPUL">
            @else
                <div style="text-align:center;">
                    <div class="sidebar-brand-title">simpul</div>
                    <div class="sidebar-brand-sub">Satu simpul yang mengikat seluruh cabang</div>
                </div>
            @endif
        </div>

        @if($isPusat)
            <div class="env-pill" style="justify-content:center; margin-bottom:16px;">
                <span class="env-dot"></span>
                <span style="font-weight:600;">Kantor Pusat SIMPUL</span>
            </div>

            <div class="nav-section-label">
                <span>MENU PUSAT</span>
                <span class="nav-section-line"></span>
            </div>
            <nav class="nav-list">
                <a href="{{ url('/pusat') }}"
                   class="nav-item {{ (request()->is('pusat') || request()->is('pantau-pusat')) ? 'active' : '' }}"
                   style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 22 12 12 22 2 12 12 2"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>Pantau Cabang</span>
                </a>
                <a href="{{ url('/pusat/promo') }}"
                   class="nav-item {{ (request()->is('pusat/promo') || request()->is('pantau-pusat/promo')) ? 'active' : '' }}"
                   style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                        <line x1="7" y1="7" x2="7.01" y2="7"/>
                    </svg>
                    <span>Voucher Promo</span>
                </a>
            </nav>
        @else
            <div class="env-pill" style="justify-content:center; margin-bottom:14px;">
                <span class="env-dot"></span>
                <span style="font-weight:600;">Lingkungan Cabang</span>
            </div>

            <div class="nav-section-label">
                <span>MENU UTAMA</span>
                <span class="nav-section-line"></span>
            </div>
            <nav class="nav-list">
                <a href="{{ url('/dashboard') }}" class="nav-item {{ request()->is('/') || request()->is('dashboard*') ? 'active' : '' }}" style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                    <span>Dashboard</span>
                </a>

                <a href="{{ url('/master') }}" class="nav-item {{ request()->is('master*') || request()->is('produk-promo-pelanggan*') ? 'active' : '' }}" style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="3" width="16" height="18" rx="2"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="16" x2="13" y2="16"/></svg>
                    <span>{{ $curRole === 'gudang_cabang' ? 'Katalog Produk & Promo' : 'Produk, Promo & Pelanggan' }}</span>
                </a>

                <a href="{{ url('/stok') }}" class="nav-item {{ request()->is('stok*') ? 'active' : '' }}" style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                    <span>Stok &amp; Gudang</span>
                </a>

                @if(in_array($curRole, ['admin_cabang', 'sales_cabang', 'manajer_cabang'], true))
                <a href="{{ url('/penjualan') }}" class="nav-item {{ request()->is('penjualan*') ? 'active' : '' }}" style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
                    <span>Penjualan &amp; Faktur</span>
                </a>
                @endif
            </nav>

            @if(in_array($curRole, ['admin_cabang', 'manajer_cabang'], true))
            <div class="nav-section-label" style="margin-top:6px;">
                <span>KEUANGAN &amp; INTEGRASI</span>
                <span class="nav-section-line"></span>
            </div>
            <nav class="nav-list">
                <a href="{{ url('/keuangan') }}" class="nav-item {{ request()->is('keuangan*') || request()->is('kas-laporan*') ? 'active' : '' }}" style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    <span>Buku Kas &amp; Laporan</span>
                </a>

                @if($curRole === 'admin_cabang')
                <a href="{{ url('/integrasi') }}" class="nav-item {{ request()->is('integrasi*') ? 'active' : '' }}" style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 22 12 12 22 2 12 12 2"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>Integrasi Pusat</span>
                </a>
                @endif
            </nav>
            @endif
        @endif
    </div>

    <div class="sidebar-inner" style="flex-shrink:0; margin-top:auto; padding-top:4px; padding-bottom:0;">
        <div class="help-card" style="padding:10px 12px; margin-bottom:8px;">
            <div class="help-badge" style="margin-bottom:5px;">?</div>
            <div style="font-size:12px; font-weight:700; color:#FFF8F0; margin-bottom:3px;">Butuh bantuan?</div>
            <div style="font-size:10.5px; color:#F0DCDC; line-height:1.4; margin-bottom:8px;">
                Hubungi administrator sistem jika mengalami kendala.
            </div>
            <button type="button" onclick="openHelpModal()" style="width:100%; padding:6px 10px; border-radius:8px; background:rgba(255,248,240,0.14); border:1px solid rgba(255,248,240,0.22); color:#FFF8F0; font-size:11px; font-weight:600; text-align:center;">
                Pusat bantuan
            </button>
        </div>

        <div class="sidebar-user" style="padding-top:9px; padding-bottom:2px;">
            <div style="display:flex; align-items:center; gap:9px; min-width:0;">
                <div class="avatar-circle">{{ $userInitials ?? 'AC' }}</div>
                <div style="min-width:0;">
                    <div style="font-size:11.5px; font-weight:700; color:#FFF8F0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        {{ $userName ?? session('user_name', 'Admin Cabang') }}
                    </div>
                    <div style="font-size:10px; color:#F0DCDC;">
                        {{ $userRole ?? session('user_role', 'Admin Cabang') }}
                    </div>
                </div>
            </div>
            <form action="{{ url('/logout') }}" method="POST" style="margin:0; flex-shrink:0;">
                @csrf
                <button type="submit" title="Keluar" style="color:#FFF8F0; opacity:0.95; padding:5px 9px; font-size:11px; font-weight:600; background:rgba(255,255,255,0.14); border:1px solid rgba(255,255,255,0.2); border-radius:6px; cursor:pointer;">Keluar</button>
            </form>
        </div>
    </div>
</aside>