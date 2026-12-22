@extends('layouts.app')
@section('title', 'Data Toko')
@section('content')
<div class="bar">
    <h1>Data Toko</h1>
    <a class="btn" href="{{ route('toko.create') }}">+ Tambah Toko</a>
</div>

@if ($errors->any())
    <div class="alert err">{{ $errors->first() }}</div>
@endif
<form method="GET" class="filter">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode / nama toko">
    <button class="btn">Cari</button>
</form>

<table>
    <thead><tr><th>Kode</th><th>Toko</th><th>Telepon</th><th>Akun</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($toko as $t)
        <tr>
            <td>{{ $t->kode_toko }}</td>
            <td>{{ $t->nama_toko }}@if ($t->alamat)<br><small>{{ $t->alamat }}</small>@endif</td>
            <td>{{ $t->telepon ?: '-' }}</td>
            <td>{{ $t->users_count }}</td>
            <td><span class="badge {{ $t->status }}">{{ ucfirst($t->status) }}</span></td>
            <td class="aksi">
                <a href="{{ route('toko.edit', $t) }}">Ubah</a>
                <form method="POST" action="{{ route('toko.status', $t) }}"
                      onsubmit="return confirm('{{ $t->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }} toko ini?')">
                    @csrf @method('PATCH')
                    <button class="status">{{ $t->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
                <form method="POST" action="{{ route('toko.destroy', $t) }}"
                    onsubmit="return confirm(@js('Hapus toko ' . $t->nama_toko . ' secara permanen? ' . $t->users_count . ' akun di toko ini juga akan dihapus.'))">
                @csrf @method('DELETE')
                 <button class="hapus">Hapus</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6">Belum ada toko.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $toko->links() }}</div>
@endsection
