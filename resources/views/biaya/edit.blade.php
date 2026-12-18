@extends('layouts.app')
@section('title', 'Ubah Biaya')
@section('content')
<h1>Ubah Biaya Operasional</h1>

@include('biaya._form', [
    'biaya'    => $biaya,
    'kategori' => $kategori,
    'action'   => route('biaya.update', $biaya),
    'method'   => 'PUT',
    'batal'    => route('biaya.index'),
])
@endsection
