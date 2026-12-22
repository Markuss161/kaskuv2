@extends('layouts.app')
@section('title', 'Produk')
@section('content')
<div class="bar">
    <h1>Produk</h1>
    @if (auth()->user()->isSuperadmin())
        <a href="{{ route('produk.create') }}" class="btn">+ Tambah Produk</a>
    @endif
</div>

@if (session('sukses'))
    <div class="alert ok">{{ session('sukses') }}</div>
@endif

<form method="GET" action="{{ route('produk.index') }}" class="filter">
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode">
        <select name="kategori">
            <option value="">Semua kategori</option>
            @foreach ($kategori as $k)
                <option value="{{ $k->id_kategori }}" @selected(request('kategori') == $k->id_kategori)>
                    {{ $k->nama_kategori }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn">Cari</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Kode</th><th>Nama</th><th>Kategori</th>
                <th class="angka-kanan">Harga Beli</th><th class="angka-kanan">Harga Jual</th><th>Satuan</th><th>Status</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($produk as $p)
            <tr>
                <td>{{ $p->kode_produk }}</td>
                <td>{{ $p->nama_produk }}</td>
                <td>{{ $p->kategori->nama_kategori }}</td>
                <td class="angka-kanan">Rp {{ number_format($p->harga_beli, 0, ',', '.') }}</td>
                <td class="angka-kanan">Rp {{ number_format($p->harga_jual, 0, ',', '.') }}</td>
                <td>{{ $p->satuan }}</td>
                <td><span class="badge {{ $p->status === 'aktif' ? 'aktif' : 'nonaktif' }}">{{ ucfirst($p->status) }}</span></td>
                <td class="aksi">
                    @if (auth()->user()->isSuperadmin())
                    <a href="{{ route('produk.edit', $p) }}">Edit</a>
                    <form method="POST" action="{{ route('produk.status', $p) }}">
                        @csrf @method('PATCH')
                        <button type="submit">{{ $p->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                    @else
                        -
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada produk.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="bar" style="margin-top:12px">
    <small>Halaman {{ $produk->currentPage() }} dari {{ $produk->lastPage() }}</small>
    <div class="pagination">
        @if ($produk->previousPageUrl()) <a href="{{ $produk->previousPageUrl() }}">&laquo; Sebelumnya</a> @endif
        @if ($produk->nextPageUrl()) <a href="{{ $produk->nextPageUrl() }}">Berikutnya &raquo;</a> @endif
    </div>
</div>
@endsection
