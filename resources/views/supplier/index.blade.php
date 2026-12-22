@extends('layouts.app')
@section('title', 'Supplier')
@section('content')
<div class="bar">
    <h1>Supplier</h1>
    @if (auth()->user()->isSuperadmin())
        <a href="{{ route('supplier.create') }}" class="btn">+ Tambah Supplier</a>
    @endif
</div>

@if (session('sukses'))
    <div class="alert ok">{{ session('sukses') }}</div>
@endif
@error('hapus')
    <div class="alert err">{{ $message }}</div>
@enderror

<form method="GET" action="{{ route('supplier.index') }}" class="filter">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama supplier">
    <button type="submit" class="btn">Cari</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Nama</th><th>Alamat</th><th>Telepon</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        @forelse ($supplier as $s)
            <tr>
                <td><strong>{{ $s->nama_supplier }}</strong></td>
                <td>{{ $s->alamat ?: '-' }}</td>
                <td>{{ $s->telepon ?: '-' }}</td>
                <td class="aksi">
                @if (auth()->user()->isSuperadmin())
                    <a href="{{ route('supplier.edit', $s) }}">Edit</a>
                    <form method="POST" action="{{ route('supplier.destroy', $s) }}"
                          onsubmit="return confirm('Hapus supplier ini?')">
                        @csrf @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                @else
                    -
                @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><small>Belum ada supplier.</small></td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($supplier->hasPages())
    <div class="pagination">
        {!! $supplier->links() !!}
    </div>
@endif
@endsection
