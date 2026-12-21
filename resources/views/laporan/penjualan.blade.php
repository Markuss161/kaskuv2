@extends('layouts.app')
@section('title', 'Laporan Penjualan')
@section('content')
@php $rp = fn ($v) => \App\Services\LaporanService::rupiah($v); @endphp

<h1>Laporan Penjualan</h1>
@include('laporan._filter')

<div class="cards">
    <div class="card"><div>Jumlah transaksi</div><div class="angka">{{ number_format($ringkasan['jumlah'], 0, ',', '.') }}</div></div>
    <div class="card"><div>Penjualan kotor</div><div class="angka" style="font-size:20px">{{ $rp($ringkasan['kotor']) }}</div></div>
    <div class="card"><div>Diskon</div><div class="angka" style="font-size:20px">{{ $rp($ringkasan['diskon']) }}</div></div>
    <div class="card"><div>Penjualan bersih</div><div class="angka" style="font-size:20px">{{ $rp($ringkasan['total']) }}</div></div>
    <div class="card"><div>Tunai</div><div class="angka" style="font-size:20px">{{ $rp($ringkasan['tunai']) }}</div></div>
    <div class="card"><div>Non-tunai</div><div class="angka" style="font-size:20px">{{ $rp($ringkasan['nontunai']) }}</div></div>
</div>

@if ($f['toko'] === '' && $perToko->count() > 1)
    <h2 style="font-size:17px">Per toko</h2>
    <table>
        <thead>
        <tr><th>Toko</th><th class="angka-kanan">Transaksi</th><th class="angka-kanan">Diskon</th>
            <th class="angka-kanan">Penjualan bersih</th></tr>
        </thead>
        <tbody>
        @foreach ($perToko as $t)
            <tr><td>{{ $t->nama_toko }}</td><td class="angka-kanan">{{ $t->jumlah }}</td>
                <td class="angka-kanan">{{ $rp($t->diskon) }}</td><td class="angka-kanan">{{ $rp($t->total) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <br>
@endif

<h2 style="font-size:17px">Rekap per hari</h2>
<table>
    <thead>
    <tr><th>Tanggal</th><th class="angka-kanan">Transaksi</th><th class="angka-kanan">Tunai</th>
        <th class="angka-kanan">Non-tunai</th><th class="angka-kanan">Diskon</th><th class="angka-kanan">Penjualan bersih</th></tr>
    </thead>
    <tbody>
    @forelse ($harian as $h)
        <tr>
            <td>{{ \Carbon\Carbon::parse($h->hari)->format('d/m/Y') }}</td>
            <td class="angka-kanan">{{ $h->jumlah }}</td>
            <td class="angka-kanan">{{ $rp($h->tunai) }}</td>
            <td class="angka-kanan">{{ $rp($h->nontunai) }}</td>
            <td class="angka-kanan">{{ $rp($h->diskon) }}</td>
            <td class="angka-kanan">{{ $rp($h->total) }}</td>
        </tr>
    @empty
        <tr><td colspan="6">Tidak ada penjualan pada periode ini.</td></tr>
    @endforelse
    @if ($harian->count())
        <tr class="total">
            <td>Total</td><td class="angka-kanan">{{ $ringkasan['jumlah'] }}</td>
            <td class="angka-kanan">{{ $rp($ringkasan['tunai']) }}</td>
            <td class="angka-kanan">{{ $rp($ringkasan['nontunai']) }}</td>
            <td class="angka-kanan">{{ $rp($ringkasan['diskon']) }}</td>
            <td class="angka-kanan">{{ $rp($ringkasan['total']) }}</td>
        </tr>
    @endif
    </tbody>
</table>
<p><small>Rincian per transaksi ada di menu Riwayat Penjualan.</small></p>
@endsection
