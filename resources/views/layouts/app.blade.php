@php
    $u = auth()->user();
    $menu = [
        ['dashboard',       'Dashboard',         ['superadmin', 'admin', 'kasir']],
        ['laporan.index',   'Laporan',           ['superadmin', 'admin']],
        ['penjualan',       'Penjualan',         ['admin', 'kasir']],
        ['riwayat.index',   'Riwayat Penjualan', ['superadmin', 'admin', 'kasir']],
        ['toko.index',      'Toko',              ['superadmin']],
        ['produk.index',    'Produk',            ['superadmin', 'admin']],
        ['kategori.index',  'Kategori',          ['superadmin']],
        ['supplier.index',  'Supplier',          ['superadmin', 'admin']],
        ['stok.index',      'Stok Toko',         ['superadmin', 'admin']],
        ['pembelian.index', 'Pembelian',         ['admin']],
        ['dompet.index',    'Dompet',            ['superadmin', 'admin']],
        ['transfer.index',  'Transfer Dompet',   ['superadmin', 'admin']],
        ['mutasi.index',    'Mutasi Stok',       ['superadmin', 'admin']],
        ['biaya.index',     'Biaya Operasional', ['admin']],
        ['pegawai.index',   'Pegawai',           ['admin']],
        ['gaji.index',      'Penggajian',        ['admin']],
        ['user.index',      'User',              ['superadmin', 'admin']],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Kasku') - Sistem Keuangan Minimarket</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:system-ui,sans-serif;background:#f4f6f8;color:#1f2933}
        header{background:#1f3a5f;color:#fff;padding:10px 20px;display:flex;justify-content:space-between;align-items:center}
        header form{display:inline}
        header button{background:#fff;color:#1f3a5f;border:0;padding:5px 12px;border-radius:4px;cursor:pointer}
        .wrap{display:flex;min-height:calc(100vh - 48px)}
        nav{width:210px;background:#fff;border-right:1px solid #dde3ea;padding:12px 0;flex-shrink:0}
        nav a{display:block;padding:9px 20px;color:#1f2933;text-decoration:none}
        nav a:hover{background:#eef2f7}
        nav a.on{background:#dbe7f5;font-weight:600;border-left:3px solid #1f3a5f}
        main{flex:1;padding:20px;min-width:0}
        h1{margin:0 0 14px;font-size:22px}
        .bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
        .btn,button.btn{background:#1f3a5f;color:#fff;border:0;padding:7px 14px;border-radius:4px;text-decoration:none;cursor:pointer;font-size:14px}
        .btn.abu{background:#6b7785}
        table{width:100%;border-collapse:collapse;background:#fff}
        th,td{padding:9px 10px;border-bottom:1px solid #e5eaf0;text-align:left;vertical-align:top}
        th{background:#eef2f7;font-size:13px}
        small{color:#6b7785}
        .filter{display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap}
        input,select,textarea{padding:7px;border:1px solid #c5ced8;border-radius:4px;font:inherit}
        .card{background:#fff;padding:16px;border-radius:6px;box-shadow:0 1px 2px rgba(0,0,0,.06)}
        .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px}
        .cards .angka{font-size:26px;font-weight:700}
        .badge{padding:2px 8px;border-radius:10px;font-size:12px}
        .badge.aktif{background:#d9f2e3;color:#176b3a}
        .badge.nonaktif{background:#f8dcdc;color:#9b2226}
        .aksi{white-space:nowrap}
        .aksi form{display:inline}
        .aksi button{background:none;border:0;color:#1f5fa8;cursor:pointer;padding:0;font:inherit}
        .aksi a{color:#1f5fa8;margin-right:8px}
        .alert{padding:10px 14px;border-radius:4px;margin-bottom:12px}
        .alert.ok{background:#d9f2e3;color:#176b3a}
        .alert.warn{background:#fff3cd;color:#7a5b00}
        .alert.err{background:#f8dcdc;color:#9b2226}
        .form-row{margin-bottom:12px}
        .form-row label{display:block;font-weight:600;margin-bottom:4px}
        .form-row input,.form-row select,.form-row textarea{width:100%;max-width:420px}
        @media(max-width:720px){.wrap{flex-direction:column}nav{width:100%;display:flex;flex-wrap:wrap}}

        .tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
        .angka-kanan{text-align:right;white-space:nowrap}
        tr.total td,tr.total th{font-weight:700;background:#eef2f7}
        @media print{
            header,nav,.no-print,.pagination{display:none !important}
            .wrap{display:block;min-height:0}
            main{padding:0}
            body{background:#fff}
            .card{box-shadow:none;border:1px solid #ccc}
            table{font-size:12px}
        }
        .pagination{display:flex;flex-wrap:wrap;gap:4px;list-style:none;padding:0;margin:0}
        .pagination a,.pagination span{display:block;padding:5px 11px;border:1px solid #c5ced8;border-radius:4px;background:#fff;color:#1f3a5f;text-decoration:none}
        .pagination .active span{background:#1f3a5f;border-color:#1f3a5f;color:#fff}
        .pagination .disabled span{color:#9aa5b1;background:#f4f6f8}

            /* ===== Efek pop saat diklik ===== */
            nav a, .btn, header button, .aksi a, .aksi button, .pagination a{
            transition:transform .12s ease-out, background-color .12s;
            }
            /* transform tidak berlaku pada elemen inline, jadi perlu inline-block */
            .btn, .aksi a, .aksi button{display:inline-block}

            /* membesar selama ditekan */
            .btn:active, header button:active, .aksi a:active,
            .aksi button:active, .pagination a:active{transform:scale(1.08)}
            nav a:active{transform:scale(1.15);background:#dbe7f5}

            /* "pop" sekali pada menu/tab yang baru dibuka */
            nav a.on, .tabs a.btn:not(.abu){animation:pop .35s ease-out}
            @keyframes pop{
                50%{transform:scale(1.07)}
            }

            button:disabled:active{transform:none}

            @media (prefers-reduced-motion:reduce){
                nav a, .btn, header button, .aksi a, .aksi button, .pagination a{
                transition:none;animation:none !important;transform:none !important;
            }
        }
    </style>
</head>
<body>
<header>
    <strong>Sistem Keuangan Minimarket</strong>
    <div>
        {{ $u->nama }} ({{ $u->role }})
        @if (! $u->isSuperadmin()) | {{ $tokoSaya->nama_toko ?? '-' }} @endif
        &nbsp;
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form>
    </div>
</header>
<div class="wrap">
    <nav>
        @foreach ($menu as [$route, $label, $roles])
            @if (in_array($u->role, $roles, true) && Route::has($route))
                <a href="{{ route($route) }}"
                   class="{{ request()->routeIs(\Illuminate\Support\Str::before($route, '.') . '*') ? 'on' : '' }}">{{ $label }}</a>
            @endif
        @endforeach
    </nav>
    <main>
        @if (session('sukses'))     <div class="alert ok">{{ session('sukses') }}</div> @endif
        @if (session('peringatan')) <div class="alert warn">{{ session('peringatan') }}</div> @endif
        @yield('content')
    </main>
</div>
<script>document.addEventListener('touchstart', function () {}, {passive: true});</script>
</body>
</html>
