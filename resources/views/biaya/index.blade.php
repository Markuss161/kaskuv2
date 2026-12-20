@extends('layouts.app')
@section('title', 'Biaya Operasional')
@section('content')
<h1>Biaya Operasional</h1>

@include('biaya._form', [
    'biaya'    => $baru,
    'kategori' => $kategori,
        'dompet'   => $dompet,
    'action'   => route('biaya.store'),
    'method'   => 'POST',
])

<h2 style="margin-top:24px">Riwayat Biaya</h2>

<form method="GET" class="filter">
    <select name="jenis">
        <option value="">Semua jenis</option>
        @foreach ($kategori as $k)
            <option value="{{ $k->id_kategori_biaya }}" @selected(request('jenis') == $k->id_kategori_biaya)>{{ $k->nama_kategori_biaya }}</option>
        @endforeach
    </select>
    <select name="bulan">
        <option value="">Semua bulan</option>
        @foreach (\App\Models\BiayaOperasional::BULAN as $no => $nama)
            <option value="{{ $no }}" @selected(request('bulan') == $no)>{{ $nama }}</option>
        @endforeach
    </select>
    <select name="tahun">
        <option value="">Semua tahun</option>
        @foreach (range(now()->year + 1, now()->year - 5) as $th)
            <option value="{{ $th }}" @selected(request('tahun') == $th)>{{ $th }}</option>
        @endforeach
    </select>
    <button class="btn">Filter</button>
</form>

<div class="cards">
    <div class="card"><div>Total sesuai filter</div><div class="angka">Rp {{ number_format($total, 0, ',', '.') }}</div></div>
</div>

<table>
    <thead>
    <tr><th>Periode</th><th>Jenis</th><th>Nominal</th><th>Dompet</th><th>Tgl bayar</th><th>Tgl bayar</th><th>Keterangan</th><th>Dicatat oleh</th><th></th></tr>
    </thead>
    <tbody>
    @forelse ($biaya as $b)
        <tr>
            <td>{{ \App\Models\BiayaOperasional::BULAN[$b->periode_bulan] }} {{ $b->periode_tahun }}</td>
            <td>{{ $b->kategori->nama_kategori_biaya }}</td>
            <td align="right">{{ number_format($b->jumlah, 0, ',', '.') }}</td>
                        <td>{{ $b->dompet?->label ?? '-' }}</td>
            <td>{{ $b->tanggal_bayar->format('d/m/Y') }}</td>
            <td>
                {{ $b->keterangan ?: '-' }}
                @if ($b->tanggal_mulai)
                    <br><small>Sewa: {{ $b->tanggal_mulai->format('d/m/Y') }} &ndash; {{ $b->tanggal_selesai?->format('d/m/Y') }}</small>
                @endif
            </td>
            <td>{{ $b->user->nama }}</td>
            <td class="aksi">
                <a href="{{ route('biaya.edit', $b) }}">Ubah</a>
                <form method="POST" action="{{ route('biaya.destroy', $b) }}"
                      onsubmit="return confirm('Hapus biaya ini? Saldo dompet akan dikembalikan.')">
                    @csrf @method('DELETE')
                    <button type="submit">Hapus</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="8">Belum ada biaya yang tercatat.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $biaya->links() }}</div>
@endsection
