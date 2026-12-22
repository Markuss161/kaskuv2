@extends('layouts.app')
@section('title', 'Pembelian ' . $pembelian->no_faktur)
@section('content')
<div class="bar">
    <h1>Pembelian {{ $pembelian->no_faktur }}</h1>
    <a class="btn abu" href="{{ route('pembelian.index') }}">&laquo; Riwayat Pembelian</a>
</div>

<div class="card" style="margin-bottom:16px">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px">
        <div><small>Tanggal</small><br><strong>{{ $pembelian->tanggal->format('d/m/Y') }}</strong></div>
        <div><small>Toko</small><br><strong>{{ $pembelian->toko->nama_toko }}</strong></div>
        <div><small>Supplier</small><br><strong>{{ $pembelian->supplier->nama_supplier }}</strong></div>
        <div><small>Dicatat oleh</small><br><strong>{{ $pembelian->user->nama }}</strong></div>
        <div><small>Dibayar dari</small><br><strong>{{ $pembelian->dompet ? 'Dompet ' . $pembelian->dompet->label : '-' }}</strong></div>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Produk</th><th class="angka-kanan">Jumlah</th><th class="angka-kanan">Harga beli</th><th class="angka-kanan">Subtotal</th></tr>
        </thead>
        <tbody>
        @foreach ($pembelian->detail as $d)
            <tr>
                <td>{{ $d->produk->nama_produk }}</td>
                <td class="angka-kanan">{{ $d->jumlah }}</td>
                <td class="angka-kanan">Rp {{ number_format($d->harga_beli, 0, ',', '.') }}</td>
                <td class="angka-kanan">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
            <tr class="total">
                <th colspan="3" class="angka-kanan">Total</th>
                <th class="angka-kanan">Rp {{ number_format($pembelian->total, 0, ',', '.') }}</th>
            </tr>
        </tbody>
    </table>
</div>
@endsection
