<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $supplier->exists ? 'Edit' : 'Tambah' }} Supplier</title></head>
<body>
    <h1>{{ $supplier->exists ? 'Edit' : 'Tambah' }} Supplier</h1>
    <p><a href="{{ route('supplier.index') }}">&laquo; Kembali</a></p>

    @if ($errors->any())
        <ul style="color:red">
            @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    @endif

    <form method="POST"
          action="{{ $supplier->exists ? route('supplier.update', $supplier) : route('supplier.store') }}">
        @csrf
        @if ($supplier->exists) @method('PUT') @endif

        <p>Nama supplier<br>
           <input name="nama_supplier" value="{{ old('nama_supplier', $supplier->nama_supplier) }}"></p>

        <p>Alamat<br>
           <input name="alamat" size="50" value="{{ old('alamat', $supplier->alamat) }}"></p>

        <p>Telepon<br>
           <input name="telepon" value="{{ old('telepon', $supplier->telepon) }}"></p>

        <button type="submit">Simpan</button>
    </form>
</body>
</html>
