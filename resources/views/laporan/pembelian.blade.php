@extends('layouts.app')
@section('title', 'Laporan Pembelian')
@section('content')
@php $rp = fn ($v) => \App\Services\LaporanService::rupiah($v); @endphp

<h1>Laporan Pembelian</h1>
@include('laporan._filter')

<table>
    <thead>
    <tr><th>Tanggal</th><th>No. Faktur</th><th>Toko</th><th>Supplier</th><th class="angka-kanan">Total</th></tr>
    </thead>
    <tbody>
    @forelse ($baris as $b)
        <tr>
            <td>{{ \Carbon\Carbon::parse($b->tanggal)->format('d/m/Y') }}</td>
            <td>{{ $b->no_faktur }}</td>
            <td>{{ $b->nama_toko }}</td>
            <td>{{ $b->nama_supplier }}</td>
            <td class="angka-kanan">{{ $rp($b->total) }}</td>
        </tr>
    @empty
        <tr><td colspan="5">Tidak ada pembelian pada periode ini.</td></tr>
    @endforelse
    @if ($baris->count())
        <tr class="total"><td colspan="4">Total pembelian ({{ $baris->count() }} faktur)</td><td class="angka-kanan">{{ $rp($total) }}</td></tr>
    @endif
    </tbody>
</table>

<p><small>Pembelian barang bukan biaya operasional dan tidak mengurangi laba bersih secara langsung. Modalnya masuk lewat HPP saat barang terjual.</small></p>
@endsection
