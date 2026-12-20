<div>


    <!-- Waste no more time arguing what a good man should be, be one. - Marcus Aurelius -->


    dari biaya operasional dan seterusnya
</div>
@extends('layouts.app')
@section('title', 'Dompet')
@section('content')
@php
    $superadmin = auth()->user()->isSuperadmin();
    $rp = fn ($n) => number_format($n, 0, ',', '.');
@endphp

<h1>Dompet
    <small>&mdash; {{ $toko ? $toko->nama_toko : 'Super Admin' }}</small>
</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

@if ($superadmin)
    <form method="GET" class="filter">
        <select name="toko" onchange="this.form.submit()">
            <option value="">Dompet saya (Super Admin)</option>
            @foreach ($tokoList as $t)
                <option value="{{ $t->id_toko }}" @selected($toko && $toko->id_toko === $t->id_toko)>{{ $t->nama_toko }}</option>
            @endforeach
        </select>
    </form>
@endif

<div class="cards">
    @foreach ($dompet as $d)
        <div class="card">
            <div>Dompet {{ $d->label }}</div>
            <div class="angka">Rp {{ $rp($d->saldo) }}</div>

            @if ($superadmin)
                <form method="POST" action="{{ route('dompet.sesuaikan', $d) }}" style="margin-top:12px;display:grid;gap:6px">
                    @csrf
                    <small>Penyesuaian saldo (saldo awal / koreksi)</small>
                    <select name="arah">
                        <option value="tambah">Tambah saldo</option>
                        <option value="kurangi">Kurangi saldo</option>
                    </select>
                    <input type="number" name="jumlah" min="1" step="any" placeholder="Jumlah (Rp)" required>
                    <input type="text" name="keterangan" maxlength="255" placeholder="Keterangan (wajib)" required>
                    <button class="btn" type="submit">Terapkan</button>
                </form>
            @endif
        </div>
    @endforeach
</div>

<h2>Riwayat Saldo</h2>

<form method="GET" class="filter">
    @if ($toko) <input type="hidden" name="toko" value="{{ $toko->id_toko }}"> @endif
    <select name="dompet">
        <option value="">Semua dompet</option>
        @foreach ($dompet as $d)
            <option value="{{ $d->id_dompet }}" @selected(request('dompet') == $d->id_dompet)>{{ $d->label }}</option>
        @endforeach
    </select>
    <select name="jenis">
        <option value="">Semua jenis</option>
        @foreach (\App\Models\TransaksiDompet::LABEL as $k => $label)
            <option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $label }}</option>
        @endforeach
    </select>
    <input type="date" name="dari" value="{{ request('dari') }}">
    <input type="date" name="sampai" value="{{ request('sampai') }}">
    <button class="btn">Filter</button>
</form>

<table>
    <thead>
    <tr><th>Tanggal</th><th>Dompet</th><th>Jenis</th><th>Keterangan</th>
        <th style="text-align:right">Masuk</th><th style="text-align:right">Keluar</th>
        <th style="text-align:right">Saldo</th><th>Oleh</th></tr>
    </thead>
    <tbody>
    @forelse ($riwayat as $r)
        <tr>
            <td>{{ $r->tanggal->format('d/m/Y H:i') }}</td>
            <td>{{ $r->dompet->label }}</td>
            <td>{{ $r->label }}</td>
            <td>{{ $r->keterangan ?: '-' }}</td>
            <td align="right">{{ $r->jumlah > 0 ? $rp($r->jumlah) : '' }}</td>
            <td align="right">{{ $r->jumlah < 0 ? $rp(abs($r->jumlah)) : '' }}</td>
            <td align="right">{{ $rp($r->saldo_sesudah) }}</td>
            <td>{{ $r->user->nama }}</td>
        </tr>
    @empty
        <tr><td colspan="8">Belum ada transaksi dompet.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $riwayat->links() }}</div>
@endsection
