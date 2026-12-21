@extends('layouts.app')
@section('title', 'Laporan Arus Kas')
@section('content')
@php $rp = fn ($v) => \App\Services\LaporanService::rupiah($v); @endphp

<h1>Laporan Arus Kas</h1>
@include('laporan._filter')

@if (empty($ak['dompet']))
    <div class="alert warn">Tidak ada dompet pada pilihan ini.</div>
@else
    <h2 style="font-size:17px">Ringkasan per dompet</h2>
    <table>
        <thead>
        <tr><th>Dompet</th><th class="angka-kanan">Saldo awal</th><th class="angka-kanan">Uang masuk</th>
            <th class="angka-kanan">Uang keluar</th><th class="angka-kanan">Saldo akhir</th></tr>
        </thead>
        <tbody>
        @foreach ($ak['dompet'] as $d)
            <tr>
                <td>{{ $d['nama'] }}</td>
                <td class="angka-kanan">{{ $rp($d['awal']) }}</td>
                <td class="angka-kanan">{{ $rp($d['masuk']) }}</td>
                <td class="angka-kanan">{{ $rp($d['keluar']) }}</td>
                <td class="angka-kanan">{{ $rp($d['akhir']) }}</td>
            </tr>
        @endforeach
        @if (count($ak['dompet']) > 1)
            <tr class="total">
                <td>Total</td>
                <td class="angka-kanan">{{ $rp($ak['total']['awal']) }}</td>
                <td class="angka-kanan">{{ $rp($ak['total']['masuk']) }}</td>
                <td class="angka-kanan">{{ $rp($ak['total']['keluar']) }}</td>
                <td class="angka-kanan">{{ $rp($ak['total']['akhir']) }}</td>
            </tr>
        @endif
        </tbody>
    </table>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-top:20px">
        <div>
            <h2 style="font-size:17px">Rincian uang masuk</h2>
            <table>
                <tbody>
                @forelse ($ak['masuk'] as $label => $nilai)
                    <tr><td>{{ $label }}</td><td class="angka-kanan">{{ $rp($nilai) }}</td></tr>
                @empty
                    <tr><td colspan="2"><small>Tidak ada uang masuk pada periode ini.</small></td></tr>
                @endforelse
                <tr class="total"><td>Total uang masuk</td><td class="angka-kanan">{{ $rp($ak['total']['masuk']) }}</td></tr>
                </tbody>
            </table>
        </div>
        <div>
            <h2 style="font-size:17px">Rincian uang keluar</h2>
            <table>
                <tbody>
                @forelse ($ak['keluar'] as $label => $nilai)
                    <tr><td>{{ $label }}</td><td class="angka-kanan">{{ $rp($nilai) }}</td></tr>
                @empty
                    <tr><td colspan="2"><small>Tidak ada uang keluar pada periode ini.</small></td></tr>
                @endforelse
                <tr class="total"><td>Total uang keluar</td><td class="angka-kanan">{{ $rp($ak['total']['keluar']) }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <p><small>
        Saldo akhir = saldo awal + uang masuk - uang keluar. Transfer antar dompet yang sama-sama termasuk
        dalam pilihan tampil di kedua sisi dan saling menghapus pada baris Total.
    </small></p>
@endif
@endsection
