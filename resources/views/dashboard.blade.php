@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="dashboard-heading">
    <div>
        <p class="dashboard-eyebrow">RINGKASAN USAHA</p>
        <h1>Dashboard</h1>
        <p class="dashboard-subtitle">
            Halo, {{ auth()->user()->nama }}.
            Login terakhir: {{ auth()->user()->last_login_at ?? '-' }}
        </p>
    </div>

    @if (auth()->user()->isSuperadmin())
        <form method="GET" class="dashboard-filter">
            <label for="dashboard-toko">Tampilkan toko</label>
            <select id="dashboard-toko" name="toko" onchange="this.form.submit()">
                <option value="">Semua toko</option>
                @foreach ($tokoList as $t)
                    <option value="{{ $t->id_toko }}" @selected((string) $tokoId === (string) $t->id_toko)>{{ $t->nama_toko }}</option>
                @endforeach
            </select>
        </form>
    @endif
</div>

@if (auth()->user()->isKasir())
    <section class="dashboard-kasir card">
        <span class="dashboard-kasir-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 4h2l2.2 11.2A2 2 0 0 0 9.2 17H18a2 2 0 0 0 2-1.6L21 9H6"/>
                <circle cx="10" cy="21" r="1"/><circle cx="18" cy="21" r="1"/>
            </svg>
        </span>
        <div>
            <p class="dashboard-eyebrow">SIAP MELAYANI</p>
            <h2>Mulai transaksi</h2>
            <p>Tambahkan produk ke keranjang dan selesaikan pembayaran pelanggan.</p>
        </div>
        <a class="btn" href="{{ route('penjualan') }}">
            Mulai Transaksi
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
    </section>
@else
    @if (auth()->user()->isSuperadmin())
        <section class="dashboard-section">
            <div class="dashboard-section-heading">
                <div>
                    <h2>Operasional</h2>
                    <p>Ringkasan toko, pengguna, dan persediaan.</p>
                </div>
            </div>
            <div class="cards dashboard-stats">
                <div class="card dashboard-stat dashboard-stat--blue">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10v10h18V10M2 10l2-6h16l2 6"/><path d="M2 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Toko aktif</div>
                    <div class="angka">{{ $jumlahToko }}</div>
                </div>
                <div class="card dashboard-stat dashboard-stat--violet">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M16 4.5a4 4 0 0 1 0 7.5"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Admin aktif</div>
                    <div class="angka">{{ $jumlahAdmin }}</div>
                </div>
                <div class="card dashboard-stat dashboard-stat--teal">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5zM3 8v9l9 5 9-5V8M12 13v9"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Produk aktif</div>
                    <div class="angka">{{ $jumlahProduk }}</div>
                </div>
                <a class="card dashboard-stat dashboard-stat--amber dashboard-stat-link" href="{{ route('stok.index') }}">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2.8 20h18.4L12 3z"/><path d="M12 9v5m0 3h.01"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Stok menipis</div>
                    <div class="angka">{{ $jumlahMenipis }}</div>
                    <span class="dashboard-stat-hint">Lihat stok <span aria-hidden="true">→</span></span>
                </a>
            </div>
        </section>

        <section class="dashboard-section">
            <div class="dashboard-section-heading">
                <div>
                    <h2>Keuangan &amp; persetujuan</h2>
                    <p>Penjualan, saldo, dan hal yang perlu ditinjau.</p>
                </div>
            </div>
            <div class="cards dashboard-stats">
                <div class="card dashboard-stat dashboard-stat--green">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18M7 14l4-4 4 3 6-7"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Penjualan hari ini</div>
                    <div class="angka">Rp {{ number_format($penjualanHariIni, 0, ',', '.') }}</div>
                    <p class="dashboard-stat-meta">{{ number_format($jumlahTransaksi, 0, ',', '.') }} transaksi</p>
                </div>
                <div class="card dashboard-stat dashboard-stat--rose">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Biaya bulan ini</div>
                    <div class="angka">Rp {{ number_format($biayaBulanIni, 0, ',', '.') }}</div>
                </div>
                <div class="card dashboard-stat dashboard-stat--blue">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H21v16H5a2 2 0 0 1-2-2V6.5z"/><path d="M3 7h15"/><circle cx="16" cy="13" r="1"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Saldo toko</div>
                    <div class="dashboard-finance-values">
                        <div><span>Tunai</span><strong>Rp {{ number_format($saldoTokoTunai, 0, ',', '.') }}</strong></div>
                        <div><span>Non-tunai</span><strong>Rp {{ number_format($saldoTokoNontunai, 0, ',', '.') }}</strong></div>
                    </div>
                </div>
                <div class="card dashboard-stat dashboard-stat--violet">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Dompet saya</div>
                    <div class="dashboard-finance-values">
                        <div><span>Tunai</span><strong>Rp {{ number_format($saldoSayaTunai, 0, ',', '.') }}</strong></div>
                        <div><span>Non-tunai</span><strong>Rp {{ number_format($saldoSayaNontunai, 0, ',', '.') }}</strong></div>
                    </div>
                </div>
                <div class="card dashboard-stat dashboard-stat--amber dashboard-approvals">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Menunggu persetujuan</div>
                    <div class="dashboard-approval-links">
                        <a href="{{ route('transfer.index', ['status' => 'menunggu']) }}">
                            <span>Setoran menunggu</span><strong>{{ $setoranMenunggu }}</strong>
                        </a>
                        <a href="{{ route('mutasi.index', ['status' => 'menunggu']) }}">
                            <span>Mutasi stok menunggu</span><strong>{{ $mutasiMenunggu }}</strong>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    @else
        <section class="dashboard-section">
            <div class="dashboard-section-heading">
                <div>
                    <h2>Ringkasan hari ini</h2>
                    <p>Performa penjualan dan kondisi toko.</p>
                </div>
            </div>
            <div class="cards dashboard-stats">
                <div class="card dashboard-stat dashboard-stat--green">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18M7 14l4-4 4 3 6-7"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Penjualan hari ini</div>
                    <div class="angka">Rp {{ number_format($penjualanHariIni, 0, ',', '.') }}</div>
                    <p class="dashboard-stat-meta">{{ number_format($jumlahTransaksi, 0, ',', '.') }} transaksi</p>
                </div>
                <div class="card dashboard-stat dashboard-stat--amber">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2.8 20h18.4L12 3z"/><path d="M12 9v5m0 3h.01"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Stok menipis</div>
                    <div class="angka">{{ $jumlahMenipis }}</div>
                </div>
                <div class="card dashboard-stat dashboard-stat--rose">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Biaya bulan ini</div>
                    <div class="angka">Rp {{ number_format($biayaBulanIni, 0, ',', '.') }}</div>
                </div>
                <div class="card dashboard-stat dashboard-stat--blue">
                    <span class="dashboard-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H21v16H5a2 2 0 0 1-2-2V6.5z"/><path d="M3 7h15"/><circle cx="16" cy="13" r="1"/></svg>
                    </span>
                    <div class="dashboard-stat-label">Saldo dompet toko</div>
                    <div class="dashboard-finance-values">
                        <div><span>Tunai</span><strong>Rp {{ number_format($saldoTokoTunai, 0, ',', '.') }}</strong></div>
                        <div><span>Non-tunai</span><strong>Rp {{ number_format($saldoTokoNontunai, 0, ',', '.') }}</strong></div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <section class="dashboard-section">
        <div class="dashboard-section-heading">
            <div>
                <h2>Penjualan 7 hari terakhir</h2>
                <p>Perbandingan omzet harian.</p>
            </div>
        </div>
        @php($maks = max($grafik->max('total'), 1))
        <div class="card dashboard-chart">
            <div class="dashboard-chart-inner">
                @foreach ($grafik as $g)
                    <div class="dashboard-chart-column">
                        <div class="dashboard-chart-value">Rp {{ number_format($g['total'], 0, ',', '.') }}</div>
                        <div class="dashboard-chart-track">
                            <div class="dashboard-chart-bar" style="height:{{ round($g['total'] / $maks * 150) }}px"></div>
                        </div>
                        <div class="dashboard-chart-label">{{ $g['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="dashboard-section">
        <div class="dashboard-section-heading">
            <div>
                <h2>Produk dengan stok di bawah minimum</h2>
                <p>Periksa ketersediaan produk di toko.</p>
            </div>
        </div>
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
    </section>
@endif
@endsection
