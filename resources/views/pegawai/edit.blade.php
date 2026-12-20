@extends('layouts.app')
@section('title', 'Ubah Pegawai')
@section('content')
<h1>Ubah Pegawai</h1>

<div class="alert warn">
    Mengubah gaji pokok hanya berlaku untuk penggajian berikutnya. Gaji yang sudah dibayar tidak berubah.
</div>

@include('pegawai._form', [
    'pegawai' => $pegawai,
    'action'  => route('pegawai.update', $pegawai),
    'method'  => 'PUT',
    'batal'   => route('pegawai.index'),
])
@endsection
