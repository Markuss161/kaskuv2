<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Supplier</title></head>
<body>
    <h1>Supplier</h1>

    <p><a href="{{ route('dashboard') }}">&laquo; Dashboard</a>
    @if (auth()->user()->isSuperadmin())
       |<a href="{{ route('supplier.create') }}">+ Tambah Supplier</a>
    @endif
    </p>

    @if (session('sukses')) <p style="color:green">{{ session('sukses') }}</p> @endif
    @error('hapus') <p style="color:red">{{ $message }}</p> @enderror

    <form method="GET" action="{{ route('supplier.index') }}">
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama supplier">
        <button type="submit">Cari</button>
    </form>

    <table border="1" cellpadding="6" style="margin-top:12px">
        <tr><th>Nama</th><th>Alamat</th><th>Telepon</th><th>Aksi</th></tr>
        @forelse ($supplier as $s)
            <tr>
                <td>{{ $s->nama_supplier }}</td>
                <td>{{ $s->alamat }}</td>
                <td>{{ $s->telepon }}</td>
                <td>
                @if (auth()->user()->isSuperadmin())
                    <a href="{{ route('supplier.edit', $s) }}">Edit</a>
                    <form method="POST" action="{{ route('supplier.destroy', $s) }}" style="display:inline"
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
            <tr><td colspan="4">Belum ada supplier.</td></tr>
        @endforelse
    </table>

    <p>
        @if ($supplier->previousPageUrl()) <a href="{{ $supplier->previousPageUrl() }}">&laquo; Sebelumnya</a> @endif
        Halaman {{ $supplier->currentPage() }} dari {{ $supplier->lastPage() }}
        @if ($supplier->nextPageUrl()) <a href="{{ $supplier->nextPageUrl() }}">Berikutnya &raquo;</a> @endif
    </p>
</body>
</html>
