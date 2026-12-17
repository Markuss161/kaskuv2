@extends('layouts.app')
@section('title', 'Manajemen User')
@section('content')
<div class="bar">
    <h1>{{ auth()->user()->isSuperadmin() ? 'Akun Admin & Kasir' : 'Akun Kasir' }}</h1>
    <a class="btn" href="{{ route('user.create') }}">+ Tambah Akun</a>
</div>

<form method="GET" class="filter">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / username">
    @if (auth()->user()->isSuperadmin())
        <select name="toko">
            <option value="">Semua toko</option>
            @foreach ($tokoList as $t)
                <option value="{{ $t->id_toko }}" @selected(request('toko') == $t->id_toko)>{{ $t->nama_toko }}</option>
            @endforeach
        </select>
    @endif
    <button class="btn">Filter</button>
</form>

<table>
    <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Toko</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($users as $x)
        <tr>
            <td>{{ $x->nama }}</td>
            <td>{{ $x->username }}</td>
            <td>{{ ucfirst($x->role) }}</td>
            <td>{{ $x->toko->nama_toko ?? '-' }}</td>
            <td>{{ $x->last_login_at?->format('d/m/Y H:i') ?? '-' }}</td>
            <td><span class="badge {{ $x->status }}">{{ ucfirst($x->status) }}</span></td>
            <td class="aksi"><a href="{{ route('user.edit', $x) }}">Ubah</a></td>
        </tr>
    @empty
        <tr><td colspan="7">Belum ada akun.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $users->links() }}</div>
@endsection
