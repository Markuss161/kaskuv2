@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h1>Dashboard</h1>
<p>Halo, {{ auth()->user()->nama }}. Login terakhir: {{ auth()->user()->last_login_at ?? '-' }}</p>

@if (auth()->user()->isKasir())
    <div class="card">
        <p>Gunakan tombol di bawah untuk melayani transaksi.</p>
        <a class="btn" href="{{ route('penjualan') }}">Mulai Transaksi</a>
    </div>
@else
    @if (auth()->user()->isSuperadmin())
        <form method="GET" class="filter">
            <select name="toko" onchange="this.form.submit()">
                <option value="">Semua toko</option>
                @foreach ($tokoList as $t)
                    <option value="{{ $t->id_toko }}" @selected((string) $tokoId === (string) $t->id_toko)>{{ $t->nama_toko }}</option>
                @endforeach
            </select>
        </form>

        <div class="cards">
            <div class="card"><div>Toko aktif</div><div class="angka">{{ $jumlahToko }}</div></div>
            <div class="card"><div>Admin aktif</div><div class="angka">{{ $jumlahAdmin }}</div></div>
            <div class="card"><div>Produk aktif</div><div class="angka">{{ $jumlahProduk }}</div></div>
            <div class="card"><div>Stok menipis</div><div class="angka">{{ $jumlahMenipis }}</div></div>
            <div class="card"><div>Penjualan hari ini</div><div class="angka">Rp {{ number_format($penjualanHariIni, 0, ',', '.') }}</div></div>
            <div class="card"><div>Jumlah transaksi</div><div class="angka">{{ $jumlahTransaksi }}</div></div>
            <div class="card"><div>Biaya bulan ini</div><div class="angka">Rp {{ number_format($biayaBulanIni, 0, ',', '.') }}</div></div>
            <div class="card"><div>Saldo toko - tunai</div><div class="angka">Rp {{ number_format($saldoTokoTunai, 0, ',', '.') }}</div></div>
            <div class="card"><div>Saldo toko - non-tunai</div><div class="angka">Rp {{ number_format($saldoTokoNontunai, 0, ',', '.') }}</div></div>
            <div class="card"><div>Dompet saya - tunai</div><div class="angka">Rp {{ number_format($saldoSayaTunai, 0, ',', '.') }}</div></div>
            <div class="card"><div>Dompet saya - non-tunai</div><div class="angka">Rp {{ number_format($saldoSayaNontunai, 0, ',', '.') }}</div></div>
            <a class="card" href="{{ route('transfer.index', ['status' => 'menunggu']) }}" style="text-decoration:none;color:inherit"><div>Setoran menunggu</div><div class="angka">{{ $setoranMenunggu }}</div></a>
            <a class="card" href="{{ route('mutasi.index', ['status' => 'menunggu']) }}" style="text-decoration:none;color:inherit"><div>Mutasi stok menunggu</div><div class="angka">{{ $mutasiMenunggu }}</div></a>
        </div>
    @else
        <div class="cards">
            <div class="card"><div>Penjualan hari ini</div><div class="angka">Rp {{ number_format($penjualanHariIni, 0, ',', '.') }}</div></div>
            <div class="card"><div>Jumlah transaksi</div><div class="angka">{{ $jumlahTransaksi }}</div></div>
            <div class="card"><div>Stok menipis</div><div class="angka">{{ $jumlahMenipis }}</div></div>
            <div class="card"><div>Biaya bulan ini</div><div class="angka">Rp {{ number_format($biayaBulanIni, 0, ',', '.') }}</div></div>
            <div class="card"><div>Saldo dompet tunai</div><div class="angka">Rp {{ number_format($saldoTokoTunai, 0, ',', '.') }}</div></div>
            <div class="card"><div>Saldo dompet non-tunai</div><div class="angka">Rp {{ number_format($saldoTokoNontunai, 0, ',', '.') }}</div></div>
        </div>
    @endif

    <h2>Penjualan 7 hari terakhir</h2>
    @php($maks = max($grafik->max('total'), 1))
    <div class="card" style="margin-bottom:16px;overflow-x:auto">
        <div style="display:flex;gap:8px;min-width:560px">
            @foreach ($grafik as $g)
                <div style="flex:1;text-align:center;font-size:12px">
                    <div style="height:180px;display:flex;flex-direction:column;justify-content:flex-end">
                        <div>Rp {{ number_format($g['total'], 0, ',', '.') }}</div>
                        <div style="height:{{ round($g['total'] / $maks * 150) }}px;background:#2563eb;border-radius:4px 4px 0 0"></div>
                    </div>
                    <div style="border-top:1px solid #ccc;padding-top:4px">{{ $g['label'] }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <h2>Produk dengan stok di bawah minimum</h2>
    <table>
        <thead><tr><th>Toko</th><th>Kode</th><th>Produk</th><th>Stok</th><th>Minimum</th></tr></thead>
        <tbody>
        @forelse ($stokMenipis as $s)
            <tr>
                <td>{{ $s->toko->nama_toko }}</td>
                <td>{{ $s->produk->kode_produk }}</td>
                <td>{{ $s->produk->nama_produk }}</td>
                <td>{{ $s->stok }}</td>
                <td>{{ $s->stok_minimum }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Tidak ada stok yang menipis.</td></tr>
        @endforelse
        </tbody>
    </table>
@endif
@endsection
