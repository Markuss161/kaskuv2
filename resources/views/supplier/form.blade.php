@extends('layouts.app')
@section('title', ($supplier->exists ? 'Edit' : 'Tambah') . ' Supplier')
@section('content')
<h1>{{ $supplier->exists ? 'Edit' : 'Tambah' }} Supplier</h1>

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
      action="{{ $supplier->exists ? route('supplier.update', $supplier) : route('supplier.store') }}">
    @csrf
    @if ($supplier->exists) @method('PUT') @endif

    <div class="form-row">
        <label for="nama_supplier">Nama Supplier</label>
        <input id="nama_supplier" name="nama_supplier" value="{{ old('nama_supplier', $supplier->nama_supplier) }}" required>
    </div>
    <div class="form-row">
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" rows="3">{{ old('alamat', $supplier->alamat) }}</textarea>
    </div>
    <div class="form-row">
        <label for="telepon">Telepon</label>
        <input id="telepon" name="telepon" value="{{ old('telepon', $supplier->telepon) }}">
    </div>

    <button type="submit" class="btn">Simpan</button>
    <a class="btn abu" href="{{ route('supplier.index') }}">Batal</a>
</form>
@endsection
