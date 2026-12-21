@extends('layouts.app')
@section('title', 'Mutasi Stok')
@section('content')
@php $superadmin = auth()->user()->isSuperadmin(); @endphp

<h1>Mutasi Stok</h1>

<form method="GET" class="filter">
    <select name="status" onchange="this.form.submit()">
        <option value="">Semua status</option>
        @foreach (\App\Models\MutasiStok::STATUS as $k => $label)
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
        @endforeach
    </select>

    @if ($superadmin)
        <select name="toko" onchange="this.form.submit()">
            <option value="">Semua toko</option>
            @foreach ($tokoList as $t)
                <option value="{{ $t->id_toko }}" @selected((string) request('toko') === (string) $t->id_toko)>{{ $t->nama_toko }}</option>
            @endforeach
        </select>
    @endif

    <a class="btn" href="{{ route('mutasi.create') }}">{{ $superadmin ? 'Buat Mutasi' : 'Buat Permintaan' }}</a>
</form>

<table>
    <thead>
    <tr><th>No. Mutasi</th><th>Tanggal</th><th>Toko Asal</th><th>Toko Tujuan</th><th>Pengaju</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
    @forelse ($mutasi as $m)
        <tr>
            <td>{{ $m->no_mutasi }}</td>
            <td>{{ $m->tanggal->format('d/m/Y H:i') }}</td>
            <td>{{ $m->tokoAsal->nama_toko }}</td>
            <td>{{ $m->tokoTujuan->nama_toko }}</td>
            <td>{{ $m->pengaju->nama }}</td>
            <td>
                <span class="badge {{ $m->status === 'disetujui' ? 'aktif' : ($m->status === 'ditolak' ? 'nonaktif' : '') }}"
                      @if ($m->menunggu()) style="background:#fff3cd;color:#7a5b00" @endif>{{ $m->status_label }}</span>
            </td>
            <td class="aksi"><a href="{{ route('mutasi.show', $m) }}">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="7">Belum ada mutasi stok.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $mutasi->links() }}</div>
@endsection

