@extends('layouts.app')
@section('title', 'Detail Mutasi Stok')
@section('content')
@php $superadmin = auth()->user()->isSuperadmin(); @endphp

<h1>Mutasi {{ $mutasi->no_mutasi }}</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<div class="card" style="margin-bottom:12px">
    <table>
        <tr><th style="width:180px">Status</th>
            <td><span class="badge {{ $mutasi->status === 'disetujui' ? 'aktif' : ($mutasi->status === 'ditolak' ? 'nonaktif' : '') }}"
                      @if ($mutasi->menunggu()) style="background:#fff3cd;color:#7a5b00" @endif>{{ $mutasi->status_label }}</span></td></tr>
        <tr><th>Tanggal</th><td>{{ $mutasi->tanggal->format('d/m/Y H:i') }}</td></tr>
        <tr><th>Toko asal</th><td>{{ $mutasi->tokoAsal->nama_toko }}</td></tr>
        <tr><th>Toko tujuan</th><td>{{ $mutasi->tokoTujuan->nama_toko }}</td></tr>
        <tr><th>Diajukan oleh</th><td>{{ $mutasi->pengaju->nama }}</td></tr>
        <tr><th>Keterangan</th><td>{{ $mutasi->keterangan ?: '-' }}</td></tr>
        @if ($mutasi->tanggal_proses)
            <tr><th>Diproses</th>
                <td>{{ $mutasi->tanggal_proses->format('d/m/Y H:i') }}@if ($mutasi->penyetuju) oleh {{ $mutasi->penyetuju->nama }}@endif</td></tr>
        @endif
        @if ($mutasi->alasan_penolakan)
            <tr><th>Alasan penolakan</th><td>{{ $mutasi->alasan_penolakan }}</td></tr>
        @endif
    </table>
</div>

<h2>Barang</h2>
<table>
    <thead>
    <tr><th>Kode</th><th>Produk</th><th style="text-align:right">Jumlah</th>
        <th style="text-align:right">Stok asal saat ini</th><th style="text-align:right">Stok tujuan saat ini</th></tr>
    </thead>
    <tbody>
    @foreach ($mutasi->detail as $d)
        @php $sa = (int) ($stokAsal[$d->id_produk] ?? 0); @endphp
        <tr>
            <td>{{ $d->produk->kode_produk }}</td>
            <td>{{ $d->produk->nama_produk }} ({{ $d->produk->satuan }})</td>
            <td align="right">{{ number_format($d->jumlah, 0, ',', '.') }}</td>
            <td align="right" @if ($mutasi->menunggu() && $sa < $d->jumlah) style="color:#9b2226;font-weight:600" @endif>{{ number_format($sa, 0, ',', '.') }}</td>
            <td align="right">{{ number_format((int) ($stokTujuan[$d->id_produk] ?? 0), 0, ',', '.') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@if ($mutasi->status === 'disetujui')
    <p><small>Kolom stok menunjukkan stok saat ini, sudah termasuk perpindahan barang ini.</small></p>
@endif

@if ($superadmin && $mutasi->menunggu())
    <div class="alert warn" style="margin-top:12px">
        Stok belum dipindahkan. Stok toko asal diperiksa ulang saat Anda menyetujui; bila sudah tidak cukup,
        persetujuan gagal dan permintaan tetap Menunggu.
    </div>

    <div style="display:flex;gap:12px;flex-wrap:wrap">
        @php $pesan = "Setujui dan pindahkan stok dari {$mutasi->tokoAsal->nama_toko} ke {$mutasi->tokoTujuan->nama_toko}?"; @endphp
        <form method="POST" action="{{ route('mutasi.setujui', $mutasi) }}"
              onsubmit="return confirm(@js($pesan))">
            @csrf
            <button class="btn" type="submit">Setujui</button>
        </form>

        <form method="POST" action="{{ route('mutasi.tolak', $mutasi) }}" style="display:flex;gap:6px;flex-wrap:wrap">
            @csrf
            <input type="text" name="alasan_penolakan" maxlength="255" placeholder="Alasan penolakan (wajib)" required style="min-width:260px">
            <button class="btn abu" type="submit">Tolak</button>
        </form>
    </div>
@endif

<p style="margin-top:16px"><a href="{{ route('mutasi.index') }}">&laquo; Kembali ke daftar</a></p>
@endsection
