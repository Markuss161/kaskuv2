<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Pembelian</title></head>
<body>
    <h1>Riwayat Pembelian</h1>
    <p><a href="{{ route('dashboard') }}">&laquo; Dashboard</a> |
       <a href="{{ route('pembelian.create') }}">+ Catat Pembelian</a></p>

    @if (session('sukses')) <p style="color:green">{{ session('sukses') }}</p> @endif

    <form method="GET" action="{{ route('pembelian.index') }}">
        <select name="toko">
            <option value="">Semua toko</option>
            @foreach ($toko as $t)
                <option value="{{ $t->id_toko }}" @selected(request('toko') == $t->id_toko)>{{ $t->nama_toko }}</option>
            @endforeach
        </select>
        Dari <input type="date" name="dari" value="{{ request('dari') }}">
        Sampai <input type="date" name="sampai" value="{{ request('sampai') }}">
        <button type="submit">Filter</button>
    </form>

    <table border="1" cellpadding="6" style="margin-top:12px">
        <tr><th>Tanggal</th><th>No. Faktur</th><th>Toko</th><th>Supplier</th>
            <th>Total</th><th>Dicatat oleh</th><th></th></tr>
        @forelse ($pembelian as $p)
            <tr>
                <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                <td>{{ $p->no_faktur }}</td>
                <td>{{ $p->toko->nama_toko }}</td>
                <td>{{ $p->supplier->nama_supplier }}</td>
                <td align="right">{{ number_format($p->total, 0, ',', '.') }}</td>
                <td>{{ $p->user->nama }}</td>
                <td><a href="{{ route('pembelian.show', $p) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada pembelian.</td></tr>
        @endforelse
    </table>

    <p>
        @if ($pembelian->previousPageUrl()) <a href="{{ $pembelian->previousPageUrl() }}">&laquo; Sebelumnya</a> @endif
        Halaman {{ $pembelian->currentPage() }} dari {{ $pembelian->lastPage() }}
        @if ($pembelian->nextPageUrl()) <a href="{{ $pembelian->nextPageUrl() }}">Berikutnya &raquo;</a> @endif
    </p>
</body>
</html>
