@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
<h1>Kategori Produk</h1>

@if (session('sukses'))
    <div class="alert ok">{{ session('sukses') }}</div>
@endif

@error('hapus')
    <div class="alert err">{{ $message }}</div>
@enderror

<form method="POST" action="{{ route('kategori.store') }}" class="card" style="margin-bottom:16px">
    @csrf
    <div class="form-row">
        <label for="nama_kategori">Nama kategori</label>
        <input id="nama_kategori" name="nama_kategori" value="{{ old('nama_kategori') }}" placeholder="Masukkan nama kategori baru">
        @error('nama_kategori')
            <small style="color:#9B2226">{{ $message }}</small>
        @enderror
    </div>
    <button type="submit" class="btn">+ Tambah Kategori</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Nama</th><th>Jumlah Produk</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        @forelse ($kategori as $k)
            <tr>
                <td>
                    <form method="POST" action="{{ route('kategori.update', $k) }}" class="filter" style="margin:0">
                        @csrf @method('PUT')
                        <input name="nama_kategori" value="{{ $k->nama_kategori }}" aria-label="Nama kategori">
                        <button type="submit" class="btn">Simpan</button>
                    </form>
                </td>
                <td>{{ $k->produk_count }}</td>
                <td class="aksi">
                    <form method="POST" action="{{ route('kategori.destroy', $k) }}"
                          onsubmit="return confirm('Hapus kategori ini?')">
                        @csrf @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3"><small>Belum ada kategori.</small></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
