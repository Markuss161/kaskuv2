<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Kategori</title></head>
<body>
    <h1>Kategori Produk</h1>
    <p><a href="{{ route('dashboard') }}">&laquo; Dashboard</a></p>

    @if (session('sukses')) <p style="color:green">{{ session('sukses') }}</p> @endif
    @error('hapus') <p style="color:red">{{ $message }}</p> @enderror

    <form method="POST" action="{{ route('kategori.store') }}">
        @csrf
        <input name="nama_kategori" value="{{ old('nama_kategori') }}" placeholder="Nama kategori baru">
        <button type="submit">Tambah</button>
        @error('nama_kategori') <span style="color:red">{{ $message }}</span> @enderror
    </form>

    <table border="1" cellpadding="6" style="margin-top:12px">
        <tr><th>Nama</th><th>Jumlah Produk</th><th>Aksi</th></tr>
        @forelse ($kategori as $k)
            <tr>
                <td>
                    <form method="POST" action="{{ route('kategori.update', $k) }}" style="display:inline">
                        @csrf @method('PUT')
                        <input name="nama_kategori" value="{{ $k->nama_kategori }}">
                        <button type="submit">Simpan</button>
                    </form>
                </td>
                <td>{{ $k->produk_count }}</td>
                <td>
                    <form method="POST" action="{{ route('kategori.destroy', $k) }}"
                          onsubmit="return confirm('Hapus kategori ini?')">
                        @csrf @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3">Belum ada kategori.</td></tr>
        @endforelse
    </table>
</body>
</html>
