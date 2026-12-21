@extends('layouts.app')
@section('title', 'Laporan Laba Rugi')
@section('content')
@php
    $rp    = fn ($v) => \App\Services\LaporanService::rupiah($v);
    $kolom = $lr['kolom'];
    $banyak = count($kolom) > 1;      // beberapa toko -> satu kolom per toko + kolom Total
@endphp

<h1>Laporan Laba Rugi</h1>
@include('laporan._filter')

<table>
    <thead>
    <tr>
        <th>Keterangan</th>
        @foreach ($kolom as $k)<th class="angka-kanan">{{ $k['nama'] }}</th>@endforeach
        @if ($banyak)<th class="angka-kanan">Total</th>@endif
    </tr>
    </thead>
    <tbody>
    @php
        // [label, fungsi pengambil nilai, kelas baris]
        $baris = [
            ['Pendapatan penjualan (setelah diskon)', fn ($d) => $d['pendapatan'], ''],
            ['Harga pokok penjualan (HPP)',            fn ($d) => $d['hpp'], ''],
            ['Laba kotor',                             fn ($d) => $d['laba_kotor'], 'total'],
        ];
    @endphp

    @foreach ($baris as [$label, $ambil, $kelas])
        <tr class="{{ $kelas }}">
            <td>{{ $label }}</td>
            @foreach ($kolom as $k)<td class="angka-kanan">{{ $rp($ambil($lr['data'][$k['id']])) }}</td>@endforeach
            @if ($banyak)<td class="angka-kanan">{{ $rp($ambil($lr['total'])) }}</td>@endif
        </tr>
    @endforeach

    <tr><td colspan="{{ count($kolom) + ($banyak ? 2 : 1) }}"><strong>Biaya</strong></td></tr>
    @foreach ($lr['kategori'] as $nama)
        <tr>
            <td style="padding-left:24px">{{ $nama }}</td>
            @foreach ($kolom as $k)<td class="angka-kanan">{{ $rp($lr['data'][$k['id']]['biaya'][$nama]) }}</td>@endforeach
            @if ($banyak)<td class="angka-kanan">{{ $rp($lr['total']['biaya'][$nama]) }}</td>@endif
        </tr>
    @endforeach
    <tr>
        <td style="padding-left:24px">Gaji pegawai</td>
        @foreach ($kolom as $k)<td class="angka-kanan">{{ $rp($lr['data'][$k['id']]['gaji']) }}</td>@endforeach
        @if ($banyak)<td class="angka-kanan">{{ $rp($lr['total']['gaji']) }}</td>@endif
    </tr>
    <tr class="total">
        <td>Total biaya</td>
        @foreach ($kolom as $k)<td class="angka-kanan">{{ $rp($lr['data'][$k['id']]['total_biaya']) }}</td>@endforeach
        @if ($banyak)<td class="angka-kanan">{{ $rp($lr['total']['total_biaya']) }}</td>@endif
    </tr>

    <tr class="total">
        <td>LABA BERSIH</td>
        @foreach ($kolom as $k)
            @php $v = $lr['data'][$k['id']]['laba_bersih']; @endphp
            <td class="angka-kanan" style="{{ $v < 0 ? 'color:#9b2226' : '' }}">{{ $rp($v) }}</td>
        @endforeach
        @if ($banyak)
            @php $v = $lr['total']['laba_bersih']; @endphp
            <td class="angka-kanan" style="{{ $v < 0 ? 'color:#9b2226' : '' }}">{{ $rp($v) }}</td>
        @endif
    </tr>
    </tbody>
</table>

<p><small>
    Pendapatan dan HPP dihitung dari tanggal transaksi penjualan. Biaya dan gaji dihitung dari tanggal bayar.
    Pembelian barang bukan biaya: modalnya masuk laba rugi lewat HPP saat barang terjual.
</small></p>
@endsection
