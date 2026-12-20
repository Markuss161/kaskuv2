<div>
    <!-- An unexamined life is not worth living. - Socrates -->
</div>
@extends('layouts.app')
@section('title', 'Buat Transfer')
@section('content')
@php $rp = fn ($n) => number_format($n, 0, ',', '.'); @endphp

<h1>Buat Transfer Dompet</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

@unless (auth()->user()->isSuperadmin())
    <div class="alert warn">
        Transfer antar dompet toko Anda langsung berhasil. Transfer ke dompet Super Admin diajukan sebagai
        <strong>setoran</strong> dan baru memindahkan saldo setelah disetujui Super Admin.
    </div>
@endunless

<form method="POST" action="{{ route('transfer.store') }}" class="card">
    @csrf

    <div class="form-row">
        <label>Dari dompet</label>
        <select name="id_dompet_asal" required>
            <option value="">- pilih -</option>
            @foreach ($asal as $d)
                <option value="{{ $d->id_dompet }}" @selected(old('id_dompet_asal') == $d->id_dompet)>
                    {{ $d->nama }} (saldo Rp {{ $rp($d->saldo) }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-row">
        <label>Ke dompet</label>
        <select name="id_dompet_tujuan" required>
            <option value="">- pilih -</option>
            @foreach ($tujuan as $d)
                <option value="{{ $d->id_dompet }}" @selected(old('id_dompet_tujuan') == $d->id_dompet)>
                    {{ $d->nama }} (saldo Rp {{ $rp($d->saldo) }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-row">
        <label>Jumlah (Rp)</label>
        <input type="number" name="jumlah" min="1" step="any" value="{{ old('jumlah') }}" required>
    </div>

    <div class="form-row">
        <label>Keterangan</label>
        <input type="text" name="keterangan" maxlength="255" value="{{ old('keterangan') }}" placeholder="Opsional, contoh: modal awal / setoran Desember">
    </div>

    <button class="btn" type="submit">Kirim</button>
    <a class="btn abu" href="{{ route('transfer.index') }}">Batal</a>
</form>
@endsection
