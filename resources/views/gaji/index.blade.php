<div>
    <!-- Knowing is not enough; we must apply. Being willing is not enough; we must do. - Leonardo da Vinci -->
</div>
@extends('layouts.app')
@section('title', 'Penggajian')
@section('content')
<h1>Penggajian</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

@if ($pegawaiAktif->isEmpty())
    <div class="alert warn">
        Belum ada pegawai aktif. <a href="{{ route('pegawai.create') }}">Tambah pegawai</a> terlebih dahulu.
    </div>
@endif

<form method="POST" action="{{ route('gaji.store') }}" class="card"
      style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;align-items:end">
    @csrf

    <div class="form-row" style="margin:0">
        <label>Bulan</label>
        <select name="periode_bulan" required>
            @foreach (\App\Models\BiayaOperasional::BULAN as $no => $nama)
                <option value="{{ $no }}" @selected(old('periode_bulan', now()->month) == $no)>{{ $nama }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-row" style="margin:0">
        <label>Tahun</label>
        <input type="number" name="periode_tahun" min="2000" max="2100" value="{{ old('periode_tahun', now()->year) }}" required>
    </div>

    <div class="form-row" style="margin:0">
        <label>Pegawai</label>
        <select name="id_pegawai" id="pegawai" required>
            <option value="">- pilih -</option>
            @foreach ($pegawaiAktif as $p)
                <option value="{{ $p->id_pegawai }}" data-gaji="{{ (float) $p->gaji_pokok }}"
                    @selected(old('id_pegawai') == $p->id_pegawai)>{{ $p->nama }}@if ($p->jabatan) ({{ $p->jabatan }})@endif</option>
            @endforeach
        </select>
    </div>

    <div class="form-row" style="margin:0">
        <label>Gaji pokok (Rp)</label>
        <input type="text" id="gaji_pokok" value="-" readonly>
    </div>

    <div class="form-row" style="margin:0">
        <label>Tunjangan (Rp)</label>
        <input type="number" name="tunjangan" id="tunjangan" min="0" step="any" value="{{ old('tunjangan', 0) }}">
    </div>

    <div class="form-row" style="margin:0">
        <label>Bonus (Rp)</label>
        <input type="number" name="bonus" id="bonus" min="0" step="any" value="{{ old('bonus', 0) }}">
    </div>

    <div class="form-row" style="margin:0">
        <label>Potongan (Rp)</label>
        <input type="number" name="potongan" id="potongan" min="0" step="any" value="{{ old('potongan', 0) }}">
    </div>

    <div class="form-row" style="margin:0">
        <label>Total gaji (Rp)</label>
        <input type="text" id="total" value="-" readonly style="font-weight:bold">
    </div>

    <div class="form-row" style="margin:0">
        <label>Bayar dari dompet</label>
        <select name="id_dompet" required>
            <option value="">- pilih -</option>
            @foreach ($dompet as $d)
                <option value="{{ $d->id_dompet }}" @selected(old('id_dompet') == $d->id_dompet)>
                    {{ $d->label }} (saldo Rp {{ number_format($d->saldo, 0, ',', '.') }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-row" style="margin:0">
        <label>Tanggal bayar</label>
        <input type="date" name="tanggal_bayar" max="{{ now()->toDateString() }}" value="{{ old('tanggal_bayar', now()->toDateString()) }}" required>
    </div>

    <div style="grid-column:1 / -1">
        <button class="btn" type="submit">Simpan &amp; Cetak Slip</button>
    </div>
</form>

<h2 style="margin-top:24px">Riwayat Gaji</h2>

<form method="GET" class="filter">
    <select name="pegawai">
        <option value="">Semua pegawai</option>
        @foreach ($semuaPegawai as $p)
            <option value="{{ $p->id_pegawai }}" @selected(request('pegawai') == $p->id_pegawai)>{{ $p->nama }}</option>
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
    <div class="card"><div>Total gaji sesuai filter</div><div class="angka">Rp {{ number_format($total, 0, ',', '.') }}</div></div>
</div>

<table>
    <thead>
    <tr><th>Periode</th><th>Pegawai</th><th style="text-align:right">Pokok</th><th style="text-align:right">Tunjangan</th>
        <th style="text-align:right">Bonus</th><th style="text-align:right">Potongan</th>
        <th style="text-align:right">Total</th><th>Dompet</th><th>Tgl bayar</th><th></th></tr>
    </thead>
    <tbody>
    @forelse ($gaji as $g)
        <tr>
            <td>{{ $g->nama_bulan }} {{ $g->periode_tahun }}</td>
            <td>{{ $g->pegawai->nama }}</td>
            <td align="right">{{ number_format($g->gaji_pokok, 0, ',', '.') }}</td>
            <td align="right">{{ number_format($g->tunjangan, 0, ',', '.') }}</td>
            <td align="right">{{ number_format($g->bonus, 0, ',', '.') }}</td>
            <td align="right">{{ number_format($g->potongan, 0, ',', '.') }}</td>
            <td align="right"><strong>{{ number_format($g->total_gaji, 0, ',', '.') }}</strong></td>
            <td>{{ $g->dompet?->label ?? '-' }}</td>
            <td>{{ $g->tanggal_bayar->format('d/m/Y') }}</td>
            <td class="aksi">
                <a href="{{ route('gaji.slip', $g) }}">Cetak Slip</a>
                <form method="POST" action="{{ route('gaji.destroy', $g) }}" style="display:inline"
                      onsubmit="return confirm('Hapus gaji {{ $g->pegawai->nama }} {{ $g->nama_bulan }} {{ $g->periode_tahun }}? Saldo dompet akan dikembalikan.')">
                    @csrf @method('DELETE')
                    <button type="submit">Hapus</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="10">Belum ada data gaji.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $gaji->links() }}</div>

<script>
(() => {
    const $ = id => document.getElementById(id);
    const fmt = new Intl.NumberFormat('id-ID');

    // Tampilan saja: total dihitung ulang di server saat disimpan.
    const hitung = () => {
        const opt   = $('pegawai').options[$('pegawai').selectedIndex];
        const pokok = opt && opt.dataset.gaji ? parseFloat(opt.dataset.gaji) : null;

        $('gaji_pokok').value = pokok === null ? '-' : fmt.format(pokok);

        if (pokok === null) { $('total').value = '-'; return; }

        const n = id => parseFloat($(id).value) || 0;
        const total = Math.round((pokok + n('tunjangan') + n('bonus') - n('potongan')) * 100) / 100;

        $('total').value = fmt.format(total);
        $('total').style.color = total <= 0 ? '#b3261e' : '';
    };

    ['pegawai', 'tunjangan', 'bonus', 'potongan'].forEach(id => {
        $(id).addEventListener(id === 'pegawai' ? 'change' : 'input', hitung);
    });
    hitung();
})();
</script>
@endsection
