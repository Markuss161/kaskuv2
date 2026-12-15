@extends('layouts.app')
@section('title', $toko->exists ? 'Ubah Toko' : 'Tambah Toko')
@section('content')
<h1>{{ $toko->exists ? 'Ubah Toko' : 'Tambah Toko' }}</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<form method="POST" class="card"
      action="{{ $toko->exists ? route('toko.update', $toko) : route('toko.store') }}">
    @csrf
    @if ($toko->exists) @method('PUT') @endif

    <div class="form-row"><label>Kode Toko</label>
        <input name="kode_toko" maxlength="10" value="{{ old('kode_toko', $toko->kode_toko) }}" placeholder="TK01" required></div>
    <div class="form-row"><label>Nama Toko</label>
        <input name="nama_toko" maxlength="120" value="{{ old('nama_toko', $toko->nama_toko) }}" required></div>
    <div class="form-row"><label>Alamat</label>
        <textarea name="alamat" rows="2" maxlength="255">{{ old('alamat', $toko->alamat) }}</textarea></div>
    <div class="form-row"><label>Telepon</label>
        <input name="telepon" maxlength="20" value="{{ old('telepon', $toko->telepon) }}"></div>

    <button class="btn">Simpan</button>
    <a class="btn abu" href="{{ route('toko.index') }}">Batal</a>
</form>
@endsection
