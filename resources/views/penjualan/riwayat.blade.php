@extends('layouts.app')
@section('title', 'Riwayat Penjualan')
@section('content')
<h1>Riwayat Penjualan</h1>

@if ($errors->any())
    <div class="alert err">@foreach ($errors->all() as $e){{ $e }} @endforeach</div>
@endif

<form method="GET" class="filter">
    <input type="text" name="no" value="{{ request('no') }}" placeholder="No. transaksi">
    @if (auth()->user()->isSuperadmin())
        <select name="toko">
            <option value="">Semua toko</option>
            @foreach ($tokoList as $t)
                <option value="{{ $t->id_toko }}" @selected(request('toko') == $t->id_toko)>{{ $t->nama_toko }}</option>
            @endforeach
        </select>
    @endif
    Dari <input type="date" name="dari" value="{{ request('dari') }}">
    Sampai <input type="date" name="sampai" value="{{ request('sampai') }}">
    <button class="btn">Filter</button>
</form>

<div class="cards">
    <div class="card"><div>Jumlah transaksi</div><div class="angka">{{ $ringkasan->jumlah }}</div></div>
    <div class="card"><div>Total penjualan</div><div class="angka">Rp {{ number_format($ringkasan->omzet, 0, ',', '.') }}</div></div>
</div>

<table>
    <thead>
    <tr>
        <th>Tanggal</th><th>No. Transaksi</th>
        @if (auth()->user()->isSuperadmin()) <th>Toko</th> @endif
        <th>Kasir</th><th>Metode</th><th>Total</th><th></th>
    </tr>
    </thead>
    <tbody>
    @forelse ($penjualan as $p)
        <tr>
            <td>{{ $p->tanggal->format('d/m/Y H:i') }}</td>
            <td>{{ $p->no_transaksi }}</td>
            @if (auth()->user()->isSuperadmin()) <td>{{ $p->toko->nama_toko }}</td> @endif
            <td>{{ $p->user->nama }}</td>
                <td>{{ $p->metode_bayar === 'nontunai' ? 'Non-tunai' : 'Tunai' }}</td>
            <td align="right">{{ number_format($p->total, 0, ',', '.') }}</td>
            <td class="aksi"><a href="{{ route('penjualan.struk', $p) }}">Struk</a></td>
        </tr>
    @empty
        <tr><td colspan="{{ auth()->user()->isSuperadmin() ? 7 : 6 }}">Belum ada transaksi.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $penjualan->links() }}</div>
@endsection
