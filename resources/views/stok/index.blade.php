@extends('layouts.app')
@section('title', 'Stok Toko')
@section('content')
<div class="bar"><h1>Stok Toko</h1></div>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<form method="GET" class="filter">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode / nama produk">
    @if (auth()->user()->isSuperadmin())
        <select name="toko">
            <option value="">Semua toko (berdampingan)</option>
            @foreach ($semuaToko as $t)
                <option value="{{ $t->id_toko }}" @selected((string) $tokoId === (string) $t->id_toko)>{{ $t->nama_toko }}</option>
            @endforeach
        </select>
    @endif
    <label style="display:flex;align-items:center;gap:4px">
        <input type="checkbox" name="menipis" value="1" @checked(request()->boolean('menipis'))> Hanya stok menipis
    </label>
    <button class="btn">Filter</button>
</form>

<table>
    <thead>
    <tr>
        <th>Kode</th><th>Produk</th><th>Satuan</th>
        @if ($tokoId)
            <th>Stok</th><th>Stok minimum</th><th>Status</th>
        @else
            @foreach ($kolomToko as $t)<th>{{ $t->kode_toko }}<br><small>stok / min</small></th>@endforeach
        @endif
    </tr>
    </thead>
    <tbody>
    @forelse ($produk as $p)
        <tr>
            <td>{{ $p->kode_produk }}</td>
            <td>{{ $p->nama_produk }}<br><small>{{ $p->kategori->nama_kategori ?? '-' }}</small></td>
            <td>{{ $p->satuan }}</td>

            @if ($tokoId)
                @php
                    $s   = $stok->get($p->id_produk)?->get((int) $tokoId);
                    $qty = $s->stok ?? 0;
                    $min = $s->stok_minimum ?? 0;
                @endphp
                <td>{{ $qty }}</td>
                <td>
                    <form method="POST" action="{{ route('stok.minimum', $p) }}" style="display:flex;gap:4px">
                        @csrf @method('PATCH')
                        <input type="hidden" name="id_toko" value="{{ $tokoId }}">
                        <input type="number" name="stok_minimum" min="0" value="{{ $min }}" style="width:90px">
                        <button class="btn">Simpan</button>
                    </form>
                </td>
                <td>
                    @if ($min > 0 && $qty <= $min)
                        <span class="badge nonaktif">Menipis</span>
                    @else
                        <span class="badge aktif">Aman</span>
                    @endif
                </td>
            @else
                @foreach ($kolomToko as $t)
                    @php
                        $s   = $stok->get($p->id_produk)?->get($t->id_toko);
                        $qty = $s->stok ?? 0;
                        $min = $s->stok_minimum ?? 0;
                    @endphp
                    <td style="{{ $min > 0 && $qty <= $min ? 'color:#9b2226;font-weight:600' : '' }}">
                        {{ $qty }} / {{ $min }}
                    </td>
                @endforeach
            @endif
        </tr>
    @empty
        <tr><td colspan="{{ $tokoId ? 6 : 3 + $kolomToko->count() }}">Tidak ada produk.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $produk->links() }}</div>
@endsection
