<div>
    <!-- You must be the change you wish to see in the world. - Mahatma Gandhi -->
</div>
@extends('layouts.app')
@section('title', 'Transfer Dompet')
@section('content')
@php $rp = fn ($n) => number_format($n, 0, ',', '.'); @endphp

<h1>Transfer Dompet</h1>

<form method="GET" class="filter">
    <select name="status" onchange="this.form.submit()">
        <option value="">Semua status</option>
        @foreach (\App\Models\TransferDompet::STATUS as $k => $label)
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
        @endforeach
    </select>
    <a class="btn" href="{{ route('transfer.create') }}">Buat Transfer</a>
</form>

<table>
    <thead>
    <tr><th>No. Transfer</th><th>Tanggal</th><th>Dari</th><th>Ke</th>
        <th style="text-align:right">Jumlah</th><th>Pengaju</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
    @forelse ($transfer as $t)
        <tr>
            <td>{{ $t->no_transfer }}</td>
            <td>{{ $t->tanggal->format('d/m/Y H:i') }}</td>
            <td>{{ $t->dompetAsal->nama }}</td>
            <td>{{ $t->dompetTujuan->nama }}</td>
            <td align="right">{{ $rp($t->jumlah) }}</td>
            <td>{{ $t->pengaju->nama }}</td>
            <td>
                <span class="badge {{ $t->status === 'disetujui' ? 'aktif' : ($t->status === 'ditolak' ? 'nonaktif' : '') }}"
                      @if ($t->menunggu()) style="background:#fff3cd;color:#7a5b00" @endif>{{ $t->status_label }}</span>
            </td>
            <td class="aksi"><a href="{{ route('transfer.show', $t) }}">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="8">Belum ada transfer.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $transfer->links() }}</div>
@endsection
