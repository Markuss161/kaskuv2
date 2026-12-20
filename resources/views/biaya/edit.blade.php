@extends('layouts.app')
@section('title', 'Ubah Biaya')
@section('content')
<h1>Ubah Biaya Operasional</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<div class="alert warn">
    Hanya keterangan dan tanggal bayar yang bisa diubah, karena data lain sudah memengaruhi saldo dompet.
    Jika jenis, periode, nominal, atau dompet salah, hapus biaya ini (saldo dikembalikan) lalu catat ulang.
</div>

<div class="card" style="margin-bottom:12px">
    <table>
        <tr><th style="width:180px">Jenis</th><td>{{ $biaya->kategori->nama_kategori_biaya }}</td></tr>
        <tr><th>Periode</th><td>{{ \App\Models\BiayaOperasional::BULAN[$biaya->periode_bulan] }} {{ $biaya->periode_tahun }}</td></tr>
        <tr><th>Nominal</th><td>Rp {{ number_format($biaya->jumlah, 0, ',', '.') }}</td></tr>
        <tr><th>Dibayar dari</th><td>{{ $biaya->dompet ? 'Dompet ' . $biaya->dompet->label : '-' }}</td></tr>
        @if ($biaya->tanggal_mulai)
            <tr><th>Masa sewa</th><td>{{ $biaya->tanggal_mulai->format('d/m/Y') }} &ndash; {{ $biaya->tanggal_selesai?->format('d/m/Y') }}</td></tr>
        @endif
    </table>
</div>

<form method="POST" action="{{ route('biaya.update', $biaya) }}" class="card">
    @csrf @method('PUT')

    <div class="form-row">
        <label>Tanggal bayar</label>
        <input type="date" name="tanggal_bayar" max="{{ now()->toDateString() }}"
               value="{{ old('tanggal_bayar', $biaya->tanggal_bayar?->format('Y-m-d')) }}" required>
    </div>
    <div class="form-row">
        <label>Keterangan</label>
        <input type="text" name="keterangan" maxlength="255" value="{{ old('keterangan', $biaya->keterangan) }}">
    </div>

    <button class="btn" type="submit">Simpan</button>
    <a class="btn abu" href="{{ route('biaya.index') }}">Batal</a>
</form>
@endsection
