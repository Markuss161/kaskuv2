<div>
    <!-- Happiness is not something readymade. It comes from your own actions. - Dalai Lama -->
</div>
@extends('layouts.app')
@section('title', 'Detail Transfer')
@section('content')
@php
    $rp = fn ($n) => number_format($n, 0, ',', '.');
    $superadmin = auth()->user()->isSuperadmin();
@endphp

<h1>Transfer {{ $transfer->no_transfer }}</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<div class="card" style="margin-bottom:12px">
    <table>
        <tr><th style="width:180px">Status</th>
            <td><span class="badge {{ $transfer->status === 'disetujui' ? 'aktif' : ($transfer->status === 'ditolak' ? 'nonaktif' : '') }}"
                      @if ($transfer->menunggu()) style="background:#fff3cd;color:#7a5b00" @endif>{{ $transfer->status_label }}</span></td></tr>
        <tr><th>Tanggal</th><td>{{ $transfer->tanggal->format('d/m/Y H:i') }}</td></tr>
        <tr><th>Dari dompet</th><td>{{ $transfer->dompetAsal->nama }} (saldo Rp {{ $rp($transfer->dompetAsal->saldo) }})</td></tr>
        <tr><th>Ke dompet</th><td>{{ $transfer->dompetTujuan->nama }} (saldo Rp {{ $rp($transfer->dompetTujuan->saldo) }})</td></tr>
        <tr><th>Jumlah</th><td><strong>Rp {{ $rp($transfer->jumlah) }}</strong></td></tr>
        <tr><th>Diajukan oleh</th><td>{{ $transfer->pengaju->nama }}</td></tr>
        <tr><th>Keterangan</th><td>{{ $transfer->keterangan ?: '-' }}</td></tr>
        @if ($transfer->tanggal_proses)
            <tr><th>Diproses</th>
                <td>{{ $transfer->tanggal_proses->format('d/m/Y H:i') }}@if ($transfer->penyetuju) oleh {{ $transfer->penyetuju->nama }}@endif</td></tr>
        @endif
        @if ($transfer->alasan_penolakan)
            <tr><th>Alasan penolakan</th><td>{{ $transfer->alasan_penolakan }}</td></tr>
        @endif
    </table>
</div>

@if ($superadmin && $transfer->menunggu())
    <div class="alert warn">
        Saldo belum dipindahkan. Saldo dompet asal diperiksa ulang saat Anda menyetujui; bila sudah tidak cukup,
        persetujuan gagal dan permintaan tetap Menunggu.
    </div>

    <div style="display:flex;gap:12px;flex-wrap:wrap">
        <form method="POST" action="{{ route('transfer.setujui', $transfer) }}"
              onsubmit="return confirm('Setujui dan pindahkan Rp {{ $rp($transfer->jumlah) }}?')">
            @csrf
            <button class="btn" type="submit">Setujui</button>
        </form>

        <form method="POST" action="{{ route('transfer.tolak', $transfer) }}" style="display:flex;gap:6px;flex-wrap:wrap">
            @csrf
            <input type="text" name="alasan_penolakan" maxlength="255" placeholder="Alasan penolakan (wajib)" required style="min-width:260px">
            <button class="btn abu" type="submit">Tolak</button>
        </form>
    </div>
@endif

<p style="margin-top:16px"><a href="{{ route('transfer.index') }}">&laquo; Kembali ke daftar</a></p>
@endsection
