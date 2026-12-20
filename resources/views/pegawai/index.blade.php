@extends('layouts.app')
@section('title', 'Pegawai')
@section('content')
<h1>Pegawai</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<form method="GET" class="filter">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau jabatan">
    <select name="status">
        <option value="">Semua status</option>
        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
    </select>
    <button class="btn">Cari</button>
    <a class="btn" href="{{ route('pegawai.create') }}">+ Tambah Pegawai</a>
</form>

<table>
    <thead>
    <tr><th>Nama</th><th>Jabatan</th><th>No. HP</th><th style="text-align:right">Gaji pokok</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
    @forelse ($pegawai as $p)
        <tr>
            <td>{{ $p->nama }}</td>
            <td>{{ $p->jabatan ?: '-' }}</td>
            <td>{{ $p->no_hp ?: '-' }}</td>
            <td align="right">{{ number_format($p->gaji_pokok, 0, ',', '.') }}</td>
            <td><span class="badge {{ $p->aktif() ? 'aktif' : 'nonaktif' }}">{{ $p->aktif() ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="aksi">
                <a href="{{ route('pegawai.edit', $p) }}">Ubah</a>

                <form method="POST" action="{{ route('pegawai.status', $p) }}" style="display:inline">
                    @csrf @method('PATCH')
                    <button type="submit">{{ $p->aktif() ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>

                @if ($p->penggajian_count === 0)
                    <form method="POST" action="{{ route('pegawai.destroy', $p) }}" style="display:inline"
                          onsubmit="return confirm('Hapus pegawai {{ $p->nama }}?')">
                        @csrf @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6">Belum ada pegawai.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $pegawai->links() }}</div>
@endsection
