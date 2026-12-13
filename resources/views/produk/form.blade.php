<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $produk->exists ? 'Edit' : 'Tambah' }} Produk</title></head>
<body>
    <h1>{{ $produk->exists ? 'Edit' : 'Tambah' }} Produk</h1>
    <p><a href="{{ route('produk.index') }}">&laquo; Kembali</a></p>

    @if ($errors->any())
        <ul style="color:red">
            @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    @endif

    <form method="POST"
          action="{{ $produk->exists ? route('produk.update', $produk) : route('produk.store') }}">
        @csrf
        @if ($produk->exists) @method('PUT') @endif

        <p>Kode produk<br>
           <input name="kode_produk" value="{{ old('kode_produk', $produk->kode_produk) }}"></p>

        <p>Nama produk<br>
           <input name="nama_produk" value="{{ old('nama_produk', $produk->nama_produk) }}"></p>

        <p>Kategori<br>
           <select name="id_kategori">
               <option value="">-- pilih --</option>
               @foreach ($kategori as $k)
                   <option value="{{ $k->id_kategori }}"
                       @selected(old('id_kategori', $produk->id_kategori) == $k->id_kategori)>
                       {{ $k->nama_kategori }}
                   </option>
               @endforeach
           </select></p>

        <p>Harga beli<br>
           <input type="number" step="0.01" min="0" name="harga_beli"
                  value="{{ old('harga_beli', $produk->harga_beli) }}"></p>

        <p>Harga jual<br>
           <input type="number" step="0.01" min="0" name="harga_jual"
                  value="{{ old('harga_jual', $produk->harga_jual) }}"></p>

        <p>Satuan (pcs, dus, kg, dst.)<br>
           <input name="satuan" value="{{ old('satuan', $produk->satuan) }}"></p>

        <p>Status<br>
           <select name="status">
               <option value="aktif" @selected(old('status', $produk->status) === 'aktif')>aktif</option>
               <option value="nonaktif" @selected(old('status', $produk->status) === 'nonaktif')>nonaktif</option>
           </select></p>

        <button type="submit">Simpan</button>
    </form>
</body>
</html>
