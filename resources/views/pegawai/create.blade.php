@extends('layouts.app')
@section('title', 'Tambah Pegawai')
@section('content')
<h1>Tambah Pegawai</h1>

@include('pegawai._form', [
    'pegawai' => $pegawai,
    'action'  => route('pegawai.store'),
    'method'  => 'POST',
    'batal'   => route('pegawai.index'),
])
@endsection
