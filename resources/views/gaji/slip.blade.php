<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slip Gaji {{ $gaji->pegawai->nama }} - {{ $gaji->nama_bulan }} {{ $gaji->periode_tahun }}</title>
    <style>
        body{font-family:system-ui,Arial,sans-serif;font-size:14px;margin:0;padding:16px;background:#f4f6f8;color:#111}
        .slip{max-width:640px;margin:0 auto;background:#fff;padding:28px;border:1px solid #d5dbe1}
        .c{text-align:center} .r{text-align:right}
        h1{font-size:20px;margin:0 0 2px} h2{font-size:15px;margin:18px 0 6px}
        hr{border:0;border-top:2px solid #111;margin:12px 0}
        table{width:100%;border-collapse:collapse}
        td{padding:4px 0;vertical-align:top}
        .info td:first-child{width:150px;color:#444}
        .rincian td{border-bottom:1px solid #e3e7eb}
        .total td{border-top:2px solid #111;border-bottom:0;font-size:16px;padding-top:8px}
        .ttd{display:flex;justify-content:space-between;margin-top:42px;text-align:center}
        .ttd div{width:44%} .ttd .garis{margin-top:56px;border-top:1px solid #111;padding-top:4px}
        .aksi{text-align:center;margin-top:16px}
        .aksi a,.aksi button{display:inline-block;padding:8px 16px;margin:0 3px;border:0;border-radius:4px;
            background:#1f3a5f;color:#fff;text-decoration:none;cursor:pointer;font-size:14px}
        .aksi a.abu{background:#6b7785}
        .ok{max-width:640px;margin:0 auto 10px;padding:8px 12px;background:#d9f2e3;color:#176b3a;border-radius:4px}
        @page{margin:12mm}
        @media print{
            body{background:#fff;padding:0}
            .slip{border:0;padding:0;max-width:none}
            .no-print{display:none !important}
        }
    </style>
</head>
<body>
    @if (session('sukses')) <div class="ok no-print">{{ session('sukses') }}</div> @endif

    <div class="slip">
        <div class="c">
            <h1>{{ $gaji->toko->nama_toko }}</h1>
            @if ($gaji->toko->alamat) {{ $gaji->toko->alamat }}<br> @endif
            @if ($gaji->toko->telepon) Telp. {{ $gaji->toko->telepon }} @endif
        </div>
        <hr>
        <div class="c"><strong style="font-size:17px">SLIP GAJI</strong><br>Periode {{ $gaji->nama_bulan }} {{ $gaji->periode_tahun }}</div>

        <h2>Data pegawai</h2>
        <table class="info">
            <tr><td>Nama</td><td>: {{ $gaji->pegawai->nama }}</td></tr>
            <tr><td>Jabatan</td><td>: {{ $gaji->pegawai->jabatan ?: '-' }}</td></tr>
            <tr><td>Tanggal bayar</td><td>: {{ $gaji->tanggal_bayar->format('d/m/Y') }}</td></tr>
            <tr><td>Dibayar dari</td><td>: Dompet {{ $gaji->dompet?->label ?? '-' }}</td></tr>
        </table>

        <h2>Rincian</h2>
        <table class="rincian">
            <tr><td>Gaji pokok</td><td class="r">Rp {{ number_format($gaji->gaji_pokok, 0, ',', '.') }}</td></tr>
            <tr><td>Tunjangan</td><td class="r">Rp {{ number_format($gaji->tunjangan, 0, ',', '.') }}</td></tr>
            <tr><td>Bonus</td><td class="r">Rp {{ number_format($gaji->bonus, 0, ',', '.') }}</td></tr>
            <tr><td>Potongan</td><td class="r">- Rp {{ number_format($gaji->potongan, 0, ',', '.') }}</td></tr>
            <tr class="total"><td><strong>Total gaji diterima</strong></td><td class="r"><strong>Rp {{ number_format($gaji->total_gaji, 0, ',', '.') }}</strong></td></tr>
        </table>

        <div class="ttd">
            <div>Penerima<div class="garis">{{ $gaji->pegawai->nama }}</div></div>
            <div>Admin<div class="garis">{{ $gaji->user->nama }}</div></div>
        </div>
    </div>

    <div class="aksi no-print">
        <button type="button" onclick="window.print()">Cetak</button>
        <a class="abu" href="{{ route('gaji.index') }}">Kembali ke Penggajian</a>
    </div>
</body>
</html>
