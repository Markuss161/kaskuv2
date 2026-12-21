@php
    $tab = [
        'laporan.laba-rugi' => 'Laba Rugi',
        'laporan.arus-kas'  => 'Arus Kas',
        'laporan.penjualan' => 'Penjualan',
        'laporan.pembelian' => 'Pembelian',
        'laporan.biaya'     => 'Biaya',
    ];
    $query = request()->only(['dari', 'sampai', 'toko']);
@endphp

<div class="no-print">
    <div class="tabs">
        @foreach ($tab as $rute => $label)
            {{-- Dompet Super Admin hanya ada di arus kas, jadi tidak dibawa ke tab lain. --}}
            <a class="btn {{ request()->routeIs($rute) ? '' : 'abu' }}"
               href="{{ route($rute, ($query['toko'] ?? '') === 'pribadi' && $rute !== 'laporan.arus-kas' ? \Illuminate\Support\Arr::except($query, 'toko') : $query) }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($errors->any())
        <div class="alert err">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif

    <form method="GET" action="{{ url()->current() }}" class="filter" style="align-items:end">
        <div>
            <label for="dari"><small>Dari tanggal</small></label><br>
            <input type="date" id="dari" name="dari" value="{{ $f['dari']->toDateString() }}">
        </div>
        <div>
            <label for="sampai"><small>Sampai tanggal</small></label><br>
            <input type="date" id="sampai" name="sampai" value="{{ $f['sampai']->toDateString() }}">
        </div>

        @if (auth()->user()->isSuperadmin())
            <div>
                <label for="toko"><small>Toko</small></label><br>
                <select id="toko" name="toko">
                    <option value="">Semua toko</option>
                    @foreach ($f['tokoList'] as $t)
                        <option value="{{ $t->id_toko }}" @selected($f['toko'] === (string) $t->id_toko)>{{ $t->nama_toko }}</option>
                    @endforeach
                    @if ($f['izinPribadi'])
                        <option value="pribadi" @selected($f['toko'] === 'pribadi')>Dompet Super Admin</option>
                    @endif
                </select>
            </div>
        @endif

        <button class="btn" type="submit">Tampilkan</button>
        <button class="btn abu" type="button" onclick="window.print()">Cetak</button>
    </form>
</div>

<p style="margin:0 0 14px">
    <strong>{{ $f['label'] }}</strong>
    &middot; Periode {{ $f['dari']->format('d/m/Y') }} s/d {{ $f['sampai']->format('d/m/Y') }}
    <small>&middot; dicetak {{ now()->format('d/m/Y H:i') }}</small>
</p>
