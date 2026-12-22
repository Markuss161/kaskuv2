@php
    $u = auth()->user();
    $menu = [
        ['dashboard',       'Dashboard',         ['superadmin', 'admin', 'kasir'], 'dashboard'],
        ['laporan.index',   'Laporan',           ['superadmin', 'admin'],          'book'],
        ['penjualan',       'Penjualan',         ['admin', 'kasir'],                'cart'],
        ['riwayat.index',   'Riwayat Penjualan', ['superadmin', 'admin', 'kasir'], 'history'],
        ['toko.index',      'Toko',              ['superadmin'],                    'store'],
        ['produk.index',    'Produk',            ['superadmin', 'admin'],          'package'],
        ['kategori.index',  'Kategori',          ['superadmin'],                    'tag'],
        ['supplier.index',  'Supplier',          ['superadmin', 'admin'],          'truck'],
        ['stok.index',      'Stok Toko',         ['superadmin', 'admin'],          'boxes'],
        ['pembelian.index', 'Pembelian',         ['admin'],                         'bag'],
        ['dompet.index',    'Dompet',            ['superadmin', 'admin'],          'wallet'],
        ['transfer.index',  'Transfer Dompet',   ['superadmin', 'admin'],          'transfer'],
        ['mutasi.index',    'Mutasi Stok',       ['superadmin', 'admin'],          'arrows'],
        ['biaya.index',     'Biaya Operasional', ['admin'],                         'receipt'],
        ['pegawai.index',   'Pegawai',           ['admin'],                         'users'],
        ['gaji.index',      'Penggajian',        ['admin'],                         'cash'],
        ['user.index',      'User',              ['superadmin', 'admin'],          'user'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Kasku') - Sistem Keuangan Minimarket</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="topbar">
    <button id="mobile-menu-toggle" class="mobile-menu-toggle" type="button" aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka navigasi">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <path d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>
    <a class="brand" href="{{ route('dashboard') }}" aria-label="Kasku, ke Dashboard">
        <span class="brand-mark" aria-hidden="true">K</span>
        <span class="brand-copy"><strong>Kasku</strong><span>Minimarket</span></span>
    </a>
    <div class="header-user">
        <span class="user-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama, 0, 1)) }}</span>
        <div class="user-details">
            <p class="user-name">{{ $u->nama }}</p>
            <p class="user-context">{{ ucfirst($u->role) }}@if (! $u->isSuperadmin()) · {{ $tokoSaya->nama_toko ?? '-' }} @endif</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="logout-button" type="submit" aria-label="Keluar">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                </svg>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</header>
<button id="sidebar-backdrop" class="sidebar-backdrop" type="button" aria-label="Tutup menu" hidden></button>
<svg class="icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <symbol id="menu-icon-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/></symbol>
    <symbol id="menu-icon-book" viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 1 4 17.5z"/><path d="M4 17.5A2.5 2.5 0 0 1 6.5 15H20M8 7h8M8 10h6"/></symbol>
    <symbol id="menu-icon-cart" viewBox="0 0 24 24"><path d="M3 4h2l2.2 11.2A2 2 0 0 0 9.2 17H18a2 2 0 0 0 2-1.6L21 9H6"/><circle cx="10" cy="21" r="1"/><circle cx="18" cy="21" r="1"/></symbol>
    <symbol id="menu-icon-history" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 2.6-6.4L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></symbol>
    <symbol id="menu-icon-store" viewBox="0 0 24 24"><path d="M3 10v10h18V10M2 10l2-6h16l2 6"/><path d="M2 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 20v-6h6v6"/></symbol>
    <symbol id="menu-icon-package" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5zM3 8v9l9 5 9-5V8M12 13v9M7.5 5.5l9 5"/></symbol>
    <symbol id="menu-icon-tag" viewBox="0 0 24 24"><path d="M20.6 13.4 13 21l-10-10V3h8z"/><circle cx="7.5" cy="7.5" r="1"/></symbol>
    <symbol id="menu-icon-truck" viewBox="0 0 24 24"><path d="M3 6h12v12H3zM15 10h4l3 3v5h-7z"/><circle cx="7.5" cy="19" r="2"/><circle cx="18.5" cy="19" r="2"/></symbol>
    <symbol id="menu-icon-boxes" viewBox="0 0 24 24"><path d="m12 3 8 4.5-8 4.5-8-4.5zM4 7.5v9l8 4.5 8-4.5v-9M12 12v9"/><path d="m7 5.8 8 4.6"/></symbol>
    <symbol id="menu-icon-bag" viewBox="0 0 24 24"><path d="M5 8h14l1 13H4zM9 8V6a3 3 0 0 1 6 0v2"/></symbol>
    <symbol id="menu-icon-wallet" viewBox="0 0 24 24"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H21v16H5a2 2 0 0 1-2-2V6.5z"/><path d="M3 7h15a3 3 0 0 0 3-3M16 12h5"/><circle cx="16" cy="12" r=".7"/></symbol>
    <symbol id="menu-icon-transfer" viewBox="0 0 24 24"><path d="M4 7h15l-3-3M20 17H5l3 3"/></symbol>
    <symbol id="menu-icon-arrows" viewBox="0 0 24 24"><path d="M8 3 4 7l4 4M4 7h12a4 4 0 0 1 4 4M16 21l4-4-4-4M20 17H8a4 4 0 0 1-4-4"/></symbol>
    <symbol id="menu-icon-receipt" viewBox="0 0 24 24"><path d="M5 3v18l3-2 4 2 4-2 3 2V3l-3 2-4-2-4 2zM9 9h6M9 13h6"/></symbol>
    <symbol id="menu-icon-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M16 4.5a4 4 0 0 1 0 7.5M18 14a5 5 0 0 1 4 5v2"/></symbol>
    <symbol id="menu-icon-cash" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 9h.01M18 15h.01"/></symbol>
    <symbol id="menu-icon-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0M19 8v6M16 11h6"/></symbol>
</svg>
<div class="app-shell">
    <aside id="app-sidebar" class="sidebar">
        <p class="sidebar-label">NAVIGASI UTAMA</p>
        <label class="menu-search">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
            </svg>
            <input type="search" placeholder="Cari menu..." aria-label="Cari menu navigasi" data-menu-search>
        </label>
        <nav aria-label="Menu utama">
        @foreach ($menu as [$route, $label, $roles, $icon])
            @if (in_array($u->role, $roles, true) && Route::has($route))
                <a data-menu-item href="{{ route($route) }}" class="{{ request()->routeIs(\Illuminate\Support\Str::before($route, '.') . '*') ? 'on' : '' }}">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <use href="#menu-icon-{{ $icon }}"/>
                    </svg>
                    <span>{{ $label }}</span>
                    @if (request()->routeIs(\Illuminate\Support\Str::before($route, '.') . '*'))
                        <svg class="menu-arrow" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m7.5 4 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    @endif
                </a>
            @endif
        @endforeach
            <p class="menu-empty" data-menu-empty hidden>Menu tidak ditemukan.</p>
        </nav>
        <div class="sidebar-footer"><span class="status-dot" aria-hidden="true"></span><span>Sistem siap digunakan</span></div>
    </aside>
    <main class="page-main min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('sukses'))     <div class="alert ok">{{ session('sukses') }}</div> @endif
        @if (session('peringatan')) <div class="alert warn">{{ session('peringatan') }}</div> @endif
        @yield('content')
    </main>
</div>
</body>
</html>
