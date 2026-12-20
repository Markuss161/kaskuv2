<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $penjualan->no_transaksi }}</title>
    <style>
        body{font-family:'Courier New',monospace;font-size:13px;margin:0;padding:12px;background:#f4f6f8;color:#000}
        .struk{width:300px;margin:0 auto;background:#fff;padding:14px}
        .c{text-align:center} .r{text-align:right}
        hr{border:0;border-top:1px dashed #333;margin:8px 0}
        table{width:100%;border-collapse:collapse}
        td{padding:2px 0;vertical-align:top}
        .aksi{text-align:center;margin-top:14px;font-family:system-ui,sans-serif}
        .aksi a,.aksi button{display:inline-block;padding:7px 14px;margin:0 3px;border:0;border-radius:4px;
            background:#1f3a5f;color:#fff;text-decoration:none;cursor:pointer;font-size:14px}
        .aksi a.abu{background:#6b7785}
        .ok{max-width:300px;margin:0 auto 10px;padding:8px 12px;background:#d9f2e3;color:#176b3a;
            border-radius:4px;font-family:system-ui,sans-serif}
        @page{margin:4mm}
        @media print{
            body{background:#fff;padding:0}
            .struk{width:100%;padding:0}
            .no-print{display:none !important}
        }
    </style>
</head>
<body>
    @if (session('sukses')) <div class="ok no-print">{{ session('sukses') }}</div> @endif

    <div class="struk">
        <div class="c">
            <strong>{{ $penjualan->toko->nama_toko }}</strong><br>
            @if ($penjualan->toko->alamat) {{ $penjualan->toko->alamat }}<br> @endif
            @if ($penjualan->toko->telepon) Telp. {{ $penjualan->toko->telepon }}<br> @endif
        </div>
        <hr>
        <table>
            <tr><td>No</td><td class="r">{{ $penjualan->no_transaksi }}</td></tr>
            <tr><td>Tanggal</td><td class="r">{{ $penjualan->tanggal->format('d/m/Y H:i') }}</td></tr>
            <tr><td>Kasir</td><td class="r">{{ $penjualan->user->nama }}</td></tr>
            <tr><td>Metode</td><td class="r">{{ $penjualan->metode_bayar === 'nontunai' ? 'Non-tunai' : 'Tunai' }}</td></tr>
        </table>
        <hr>
        <table>
            @foreach ($penjualan->detail as $d)
                <tr><td colspan="2">{{ $d->produk->nama_produk }}</td></tr>
                <tr>
                    <td>{{ $d->jumlah }} x {{ number_format($d->harga_jual, 0, ',', '.') }}</td>
                    <td class="r">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </table>
        <hr>
        <table>
            <tr><td>Subtotal</td><td class="r">{{ number_format($penjualan->total + $penjualan->diskon, 0, ',', '.') }}</td></tr>
            @if ($penjualan->diskon > 0)
                <tr><td>Diskon</td><td class="r">-{{ number_format($penjualan->diskon, 0, ',', '.') }}</td></tr>
            @endif
            <tr><td><strong>Total</strong></td><td class="r"><strong>{{ number_format($penjualan->total, 0, ',', '.') }}</strong></td></tr>
            <tr><td>Bayar</td><td class="r">{{ number_format($penjualan->bayar, 0, ',', '.') }}</td></tr>
            <tr><td>Kembalian</td><td class="r">{{ number_format($penjualan->kembalian, 0, ',', '.') }}</td></tr>
        </table>
        <hr>
        <div class="c">Terima kasih atas kunjungan Anda</div>
    </div>

    <div class="aksi no-print">
        <button type="button" onclick="window.print()">Cetak</button>
        @if (auth()->user()->isSuperadmin())
            <a class="abu" href="{{ route('riwayat.index') }}">Kembali ke Riwayat</a>
        @else
            <a href="{{ route('penjualan') }}">Transaksi Baru</a>
            <a class="abu" href="{{ route('riwayat.index') }}">Riwayat</a>
        @endif
    </div>
</body>
</html>
