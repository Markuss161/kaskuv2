<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Pembelian {{ $pembelian->no_faktur }}</title></head>
<body>
    <h1>Pembelian {{ $pembelian->no_faktur }}</h1>
    <p><a href="{{ route('pembelian.index') }}">&laquo; Riwayat</a></p>

    @if (session('sukses')) <p style="color:green">{{ session('sukses') }}</p> @endif
    @if (session('peringatan')) <p style="color:#b45f06">{{ session('peringatan') }}</p> @endif

    <p>
        Tanggal: {{ $pembelian->tanggal->format('d/m/Y') }}<br>
        Toko: {{ $pembelian->toko->nama_toko }}<br>
        Supplier: {{ $pembelian->supplier->nama_supplier }}<br>
        Dicatat oleh: {{ $pembelian->user->nama }}<br>
        Dibayar dari: {{ $pembelian->dompet ? 'Dompet ' . $pembelian->dompet->label : '-' }}
    </p>

    <table border="1" cellpadding="6">
        <tr><th>Produk</th><th>Jumlah</th><th>Harga beli</th><th>Subtotal</th></tr>
        @foreach ($pembelian->detail as $d)
            <tr>
                <td>{{ $d->produk->nama_produk }}</td>
                <td align="right">{{ $d->jumlah }}</td>
                <td align="right">{{ number_format($d->harga_beli, 0, ',', '.') }}</td>
                <td align="right">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr>
            <th colspan="3" align="right">Total</th>
            <th align="right">{{ number_format($pembelian->total, 0, ',', '.') }}</th>
        </tr>
    </table>
</body>
</html>
