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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{
            --navy:#1A2B3C;
            --navy-hover:#263D54;
            --blue:#49678D;
            --amber:#F59E0B;
            --focus:#C9D6E6;
            --active:#DBE7F5;
            --table-head:#EEF2F7;
            --page:#F4F4F4;
            --white:#FFFFFF;
            --border:#CBD0CC;
            --secondary:#5B6475;
            --success-bg:#D9F2E3;
            --success-text:#176B3A;
            --danger-bg:#F8DCDC;
            --danger-text:#9B2226;
            --warning-bg:#FFF3CD;
            --warning-text:#7A5B00;
            --urgent-bg:#FFE8D1;
            --urgent-text:#9A4A00;
        }
        *{box-sizing:border-box}
        body{margin:0;font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--page);color:var(--navy);font-size:14px}
        a{color:var(--blue)}
        header{min-height:64px;background:var(--navy);color:#fff;padding:12px 24px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 10px rgba(26,43,60,.12)}
        header strong{font-size:16px;letter-spacing:.1px}
        .header-user{display:flex;align-items:center;gap:12px;color:#DDE7F2;font-size:13px}
        header form{display:inline}
        header button{background:var(--amber);color:var(--navy);border:0;padding:8px 13px;border-radius:7px;cursor:pointer;font-weight:700}
        header button:hover{filter:brightness(.96)}
        .wrap{display:flex;min-height:calc(100vh - 64px)}
        nav{width:236px;background:var(--white);border-right:1px solid var(--border);padding:18px 12px;flex-shrink:0}
        nav a{display:flex;align-items:center;min-height:42px;margin:2px 0;padding:9px 13px;color:#465367;text-decoration:none;border-radius:7px;font-size:13px;font-weight:600}
        nav a:hover{background:#F3F6FA;color:var(--navy)}
        nav a.on{background:var(--active);color:var(--navy);font-weight:800;border-left:3px solid var(--amber);padding-left:10px}
        main{flex:1;padding:24px 28px 40px;min-width:0;max-width:1440px}
        h1{margin:0 0 18px;font-size:26px;line-height:1.25;letter-spacing:-.35px}
        h2{font-size:17px;margin:18px 0 10px}
        .bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
        .btn,button.btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px;background:var(--navy);color:#fff;border:0;padding:8px 15px;border-radius:7px;text-decoration:none;cursor:pointer;font-size:13px;font-weight:700;box-shadow:0 1px 2px rgba(26,43,60,.12)}
        .btn:hover,button.btn:hover{background:var(--navy-hover)}
        .btn:disabled,button.btn:disabled{opacity:.55;cursor:not-allowed}
        .btn.abu{background:#6B7785}
        .table-wrap{width:100%;overflow-x:auto;border:1px solid var(--border);border-radius:8px;background:var(--white)}
        table{width:100%;border-collapse:collapse;background:var(--white)}
        th,td{padding:11px 12px;border-bottom:1px solid #E5EAF0;text-align:left;vertical-align:middle}
        th{background:var(--table-head);font-size:12px;color:#465367;font-weight:800}
        tbody tr:last-child td{border-bottom:0}
        tbody tr:hover td{background:#FAFBFC}
        small{color:var(--secondary)}
        .filter{display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap}
        input,select,textarea{min-height:38px;padding:8px 10px;border:1px solid var(--border);border-radius:7px;background:#fff;color:var(--navy);font:inherit}
        input:focus,select:focus,textarea:focus{border-color:var(--focus);outline:2px solid var(--focus);outline-offset:1px}
        .card{background:var(--white);padding:18px;border:1px solid #E1E5E8;border-radius:10px;box-shadow:0 2px 8px rgba(26,43,60,.055)}
        .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:18px}
        .cards .card{position:relative;min-height:118px}
        .cards .card div:first-child{color:var(--secondary);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.35px}
        .cards .angka{font-size:24px;line-height:1.15;font-weight:800;margin-top:10px;letter-spacing:-.5px}
        .badge{display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:999px;font-size:12px;font-weight:800}
        .badge.aktif{background:var(--success-bg);color:var(--success-text)}
        .badge.nonaktif{background:var(--danger-bg);color:var(--danger-text)}
        .aksi{white-space:nowrap}
        .aksi form{display:inline}
        .aksi button{background:none;border:0;color:var(--blue);cursor:pointer;padding:0;font:inherit;font-weight:700}
        .aksi a{color:var(--blue);margin-right:10px;text-decoration:none;font-weight:700}
        .alert{padding:12px 14px;border:1px solid transparent;border-radius:8px;margin-bottom:12px;font-weight:600}
        .alert.ok{background:var(--success-bg);border-color:#BADFC8;color:var(--success-text)}
        .alert.warn{background:var(--warning-bg);border-color:#ECDFA9;color:var(--warning-text)}
        .alert.err{background:var(--danger-bg);border-color:#EDC4C4;color:var(--danger-text)}
        .form-row{margin-bottom:12px}
        .form-row label{display:block;font-weight:700;margin-bottom:6px}
        .form-row input,.form-row select,.form-row textarea{width:100%;max-width:420px}
        .tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
        .angka-kanan{text-align:right!important;white-space:nowrap;font-variant-numeric:tabular-nums}
        tr.total td,tr.total th{font-weight:800;background:var(--table-head)}
        @media print{
            header,nav,.no-print,.pagination{display:none !important}
            .wrap{display:block;min-height:0}
            main{padding:0}
            body{background:#fff}
            .card{box-shadow:none;border:1px solid var(--border)}
            table{font-size:12px}
        }
        .pagination{display:flex;flex-wrap:wrap;gap:5px;list-style:none;padding:0;margin:12px 0 0}
        .pagination a,.pagination span{display:block;padding:6px 11px;border:1px solid var(--border);border-radius:7px;background:#fff;color:var(--navy);text-decoration:none;font-weight:700}
        .pagination .active span{background:var(--navy);border-color:var(--navy);color:#fff}
        .pagination .disabled span{color:#98A0AA;background:#F7F7F7}

        @media(max-width:900px){
            header{padding:10px 16px}
            .header-user span{display:none}
            .wrap{display:block}
            nav{width:100%;display:flex;overflow-x:auto;gap:4px;padding:8px;border-right:0;border-bottom:1px solid var(--border)}
            nav a{white-space:nowrap;margin:0;min-height:38px;padding:8px 11px}
            nav a.on{border-left:0;border-bottom:3px solid var(--amber);padding-left:11px}
            main{padding:20px 16px 32px;max-width:none}
            h1{font-size:22px}
        }
        @media(max-width:560px){
            header strong{max-width:150px;line-height:1.2}
            .cards{grid-template-columns:repeat(2,minmax(0,1fr))}
            .cards .angka{font-size:20px}
            main{padding:16px 12px 28px}
            th,td{padding:9px 8px}
        }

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
        /* ===== Sidebar & header diam, hanya konten yang scroll ===== */
    @media screen and (min-width:721px){
        body{
            height:100vh;
            height:100dvh;
            display:flex;
            flex-direction:column;
            overflow:hidden;
        }
            header{flex-shrink:0}
            .wrap{flex:1;min-height:0}
            nav{min-height:0;overflow-y:auto;overscroll-behavior:contain}
            main{min-height:0;overflow-y:auto}
    }
    </style>
</head>
<body>
<header>
    <strong>Kasku <span style="color:#F59E0B">/</span> Minimarket</strong>
    <div class="header-user">
        <span>{{ $u->nama }} · {{ ucfirst($u->role) }}
        @if (! $u->isSuperadmin()) · {{ $tokoSaya->nama_toko ?? '-' }} @endif
        </span>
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
