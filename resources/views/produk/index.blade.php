@extends('layouts.app')
@section('title', 'Produk')
@section('content')

<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Produk</title></head>
<body>
    <h1>Produk</h1>
    <p><a href="{{ route('dashboard') }}">
         <button class="btn">Dashboard</button>
    </a>
        @if (auth()->user()->isSuperadmin())
          <a href="{{ route('kategori.index') }}">
            <button class="btn">Kategori</button>
          </a>
          <a href="{{ route('produk.create') }}">
            <button class="btn">+ Tambah Produk</button>
          </a>
        @endif
    </p>


    @if (session('sukses')) <p style="color:green">{{ session('sukses') }}</p> @endif

    <form method="GET" action="{{ route('produk.index') }}">
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode">
        <select name="kategori">
            <option value="">Semua kategori</option>
            @foreach ($kategori as $k)
                <option value="{{ $k->id_kategori }}" @selected(request('kategori') == $k->id_kategori)>
                    {{ $k->nama_kategori }}
                </option>
            @endforeach
        </select>
        <button type="submit">Cari</button>
    </form>

    <table border="1" cellpadding="6" style="margin-top:12px">
        <tr>
            <th>Kode</th><th>Nama</th><th>Kategori</th>
            <th>Harga Beli</th><th>Harga Jual</th><th>Satuan</th><th>Status</th><th>Aksi</th>
        </tr>
        @forelse ($produk as $p)
            <tr>
                <td>{{ $p->kode_produk }}</td>
                <td>{{ $p->nama_produk }}</td>
                <td>{{ $p->kategori->nama_kategori }}</td>
                <td align="right">{{ number_format($p->harga_beli, 0, ',', '.') }}</td>
                <td align="right">{{ number_format($p->harga_jual, 0, ',', '.') }}</td>
                <td>{{ $p->satuan }}</td>
                <td>{{ $p->status }}</td>
                <td>
                    @if (auth()->user()->isSuperadmin())
                    <a href="{{ route('produk.edit', $p) }}">Edit</a>
                    <form method="POST" action="{{ route('produk.status', $p) }}" style="display:inline">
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
    </table>

    <p>
        @if ($produk->previousPageUrl()) <a href="{{ $produk->previousPageUrl() }}">&laquo; Sebelumnya</a> @endif
        Halaman {{ $produk->currentPage() }} dari {{ $produk->lastPage() }}
        @if ($produk->nextPageUrl()) <a href="{{ $produk->nextPageUrl() }}">Berikutnya &raquo;</a> @endif
    </p>
</body>
</html>
@endsection
