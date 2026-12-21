@extends('layouts.app')
@section('title', 'Laporan Biaya')
@section('content')
@php
    $rp    = fn ($v) => \App\Services\LaporanService::rupiah($v);
    $bulan = \App\Models\BiayaOperasional::BULAN;
@endphp

<h1>Laporan Biaya</h1>
@include('laporan._filter')

<h2 style="font-size:17px">Ringkasan</h2>
<table>
    <tbody>
    @foreach ($ringkasan as $nama => $nilai)
        <tr><td>{{ $nama }}</td><td class="angka-kanan">{{ $rp($nilai) }}</td></tr>
    @endforeach
    <tr class="total"><td>Total biaya</td><td class="angka-kanan">{{ $rp($total) }}</td></tr>
    </tbody>
</table>

<h2 style="font-size:17px;margin-top:20px">Biaya operasional</h2>
<table>
    <thead>
    <tr><th>Tgl bayar</th><th>Toko</th><th>Jenis</th><th>Periode</th><th>Keterangan</th><th class="angka-kanan">Jumlah</th></tr>
    </thead>
    <tbody>
    @forelse ($operasional as $b)
        <tr>
            <td>{{ \Carbon\Carbon::parse($b->tanggal_bayar)->format('d/m/Y') }}</td>
            <td>{{ $b->nama_toko }}</td>
            <td>{{ $b->nama_kategori_biaya }}</td>
            <td>{{ $bulan[(int) $b->periode_bulan] ?? $b->periode_bulan }} {{ $b->periode_tahun }}</td>
            <td>{{ $b->keterangan ?: '-' }}</td>
            <td class="angka-kanan">{{ $rp($b->jumlah) }}</td>
        </tr>
    @empty
        <tr><td colspan="6">Tidak ada biaya operasional pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table>

<h2 style="font-size:17px;margin-top:20px">Gaji pegawai</h2>
<table>
    <thead>
    <tr><th>Tgl bayar</th><th>Toko</th><th>Pegawai</th><th>Periode</th><th class="angka-kanan">Total gaji</th></tr>
    </thead>
    <tbody>
    @forelse ($gaji as $g)
        <tr>
            <td>{{ \Carbon\Carbon::parse($g->tanggal_bayar)->format('d/m/Y') }}</td>
            <td>{{ $g->nama_toko }}</td>
            <td>{{ $g->nama }}</td>
            <td>{{ $bulan[(int) $g->periode_bulan] ?? $g->periode_bulan }} {{ $g->periode_tahun }}</td>
            <td class="angka-kanan">{{ $rp($g->total_gaji) }}</td>
        </tr>
    @empty
        <tr><td colspan="5">Tidak ada pembayaran gaji pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table>

<p><small>Biaya dan gaji dihitung berdasarkan tanggal bayar, bukan bulan tagihan.</small></p>
@endsection
