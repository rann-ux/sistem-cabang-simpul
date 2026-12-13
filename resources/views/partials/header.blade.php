@php
    $curRole = $roleKey ?? session('role_key', 'admin_cabang');
    $isPusat = $curRole === 'admin_pusat' || request()->is('pusat*') || request()->is('pantau-pusat*');
    $pageMap = [
        'dashboard' => 'Dashboard',
        'master' => 'Produk, Promo & Pelanggan',
        'produk-promo-pelanggan' => 'Produk, Promo & Pelanggan',
        'stok' => 'Stok & Gudang',
        'stok-gudang' => 'Stok & Gudang',
        'penjualan' => 'Penjualan & Faktur',
        'penjualan-faktur' => 'Penjualan & Faktur',
        'keuangan' => 'Buku Kas & Laporan',
        'kas-laporan' => 'Buku Kas & Laporan',
        'integrasi' => 'Integrasi Pusat',
        'integrasi-pusat' => 'Integrasi Pusat',
    ];
    $seg = request()->segment(1) ?: 'dashboard';
    $currentLabel = $isPusat ? 'Pantau Cabang' : ($pageMap[$seg] ?? 'Dashboard');
@endphp
<header class="topbar" data-active-page="{{ $currentLabel }}">
    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
        <button type="button" class="mobile-menu-btn" onclick="toggleMobileSidebar()" aria-label="Buka menu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; min-width: 0;">
            <span id="headerBreadcrumbRoot" style="color: #71717A;">{{ $isPusat ? 'Kantor Pusat' : 'SIMPUL' }}</span>
            <span style="color: #D4D4D8; font-weight: 700;">/</span>
            <span id="headerBreadcrumbPage" data-locked="true" style="color: #18181B; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $currentLabel }}</span>
        </div>
    </div>

    <div style="display: flex; align-items: center; gap: 18px;">
        @if(!$isPusat)
            <div style="height: 32px; background: #F8F9FA; border: 1px solid #E4E4E7; border-radius: 8px; padding: 0 12px; display: inline-flex; align-items: center; gap: 8px; font-size: 11.5px; font-weight: 600; color: #27272A;">
                <span>{{ $activeCabang->nama_cabang ?? 'Cabang Jambi' }}</span>
            </div>
        @endif

        <div style="display: flex; align-items: center; gap: 10px;">
            <div class="avatar-circle" id="headerAvatar">{{ $userInitials ?? 'AC' }}</div>
            <div style="line-height: 1.25;">
                <div id="headerUserName" style="font-size: 11.5px; font-weight: 700; color: #18181B;">{{ $userName ?? session('user_name', 'Admin Cabang') }}</div>
                <div id="headerUserRole" style="font-size: 10.5px; color: #71717A;">{{ $userRole ?? session('user_role', 'Admin Cabang') }}</div>
            </div>
        </div>
    </div>
</header>