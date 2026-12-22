@extends('layouts.app')
@section('title', ($produk->exists ? 'Edit' : 'Tambah') . ' Produk')
@section('content')
<div class="bar">
    <h1>{{ $produk->exists ? 'Edit' : 'Tambah' }} Produk</h1>
    <a class="btn abu" href="{{ route('produk.index') }}">&laquo; Kembali</a>
</div>

@if ($errors->any())
    <div class="alert err">
        <ul style="margin:0;padding-left:18px">
            @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" class="card"
      action="{{ $produk->exists ? route('produk.update', $produk) : route('produk.store') }}">
    @csrf
    @if ($produk->exists) @method('PUT') @endif

    <div class="form-row">
        <label for="kode_produk">Kode produk</label>
        <input id="kode_produk" name="kode_produk" value="{{ old('kode_produk', $produk->kode_produk) }}">
    </div>
    <div class="form-row">
        <label for="nama_produk">Nama produk</label>
        <input id="nama_produk" name="nama_produk" value="{{ old('nama_produk', $produk->nama_produk) }}">
    </div>
    <div class="form-row">
        <label for="id_kategori">Kategori</label>
        <select id="id_kategori" name="id_kategori">
            <option value="">-- pilih --</option>
            @foreach ($kategori as $k)
                <option value="{{ $k->id_kategori }}"
                    @selected(old('id_kategori', $produk->id_kategori) == $k->id_kategori)>
                    {{ $k->nama_kategori }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="form-row">
        <label for="harga_beli">Harga beli</label>
        <input id="harga_beli" type="number" step="0.01" min="0" name="harga_beli"
               value="{{ old('harga_beli', $produk->harga_beli) }}">
    </div>
    <div class="form-row">
        <label for="harga_jual">Harga jual</label>
        <input id="harga_jual" type="number" step="0.01" min="0" name="harga_jual"
               value="{{ old('harga_jual', $produk->harga_jual) }}">
    </div>
    <div class="form-row">
        <label for="satuan">Satuan (pcs, dus, kg, dst.)</label>
        <input id="satuan" name="satuan" value="{{ old('satuan', $produk->satuan) }}">
    </div>
    <div class="form-row">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="aktif" @selected(old('status', $produk->status) === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status', $produk->status) === 'nonaktif')>Nonaktif</option>
        </select>
    </div>

    <button type="submit" class="btn">Simpan</button>
</form>
@endsection
