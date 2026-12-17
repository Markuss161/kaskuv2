@extends('layouts.app')
@section('title', 'Riwayat Pembelian')
@section('content')
<div class="bar">
    <h1>Riwayat Pembelian</h1>
    <a class="btn" href="{{ route('pembelian.create') }}">+ Catat Pembelian</a>
</div>

<form method="GET" action="{{ route('pembelian.index') }}" class="filter">
    Dari <input type="date" name="dari" value="{{ request('dari') }}">
    Sampai <input type="date" name="sampai" value="{{ request('sampai') }}">
    <button class="btn" type="submit">Filter</button>
</form>

<table>
    <thead>
    <tr><th>Tanggal</th><th>No. Faktur</th><th>Supplier</th>
        <th>Total</th><th>Dicatat oleh</th><th></th></tr>
    </thead>
    <tbody>
    @forelse ($pembelian as $p)
        <tr>
            <td>{{ $p->tanggal->format('d/m/Y') }}</td>
            <td>{{ $p->no_faktur }}</td>
            <td>{{ $p->supplier->nama_supplier }}</td>
            <td align="right">{{ number_format($p->total, 0, ',', '.') }}</td>
            <td>{{ $p->user->nama }}</td>
            <td class="aksi"><a href="{{ route('pembelian.show', $p) }}">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="6">Belum ada pembelian.</td></tr>
    @endforelse
    </tbody>
</table>

<div style="margin-top:12px">{{ $pembelian->links() }}</div>
@endsection
