@extends('layouts.app')
@section('title', $user->exists ? 'Ubah Akun' : 'Tambah Akun')
@section('content')
<h1>{{ $user->exists ? 'Ubah Akun' : 'Tambah Akun' }}</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<form method="POST" class="card" autocomplete="off"
      action="{{ $user->exists ? route('user.update', $user) : route('user.store') }}">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div class="form-row"><label>Nama</label>
        <input name="nama" value="{{ old('nama', $user->nama) }}" required></div>
    <div class="form-row"><label>Username</label>
        <input name="username" value="{{ old('username', $user->username) }}" required></div>

    @if (auth()->user()->isSuperadmin())
        <div class="form-row"><label>Role</label>
            <select name="role">
                @foreach (['admin' => 'Admin', 'kasir' => 'Kasir'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('role', $user->role) === $v)>{{ $l }}</option>
                @endforeach
            </select></div>
        <div class="form-row"><label>Toko</label>
            <select name="id_toko" required>
                <option value="">- pilih toko -</option>
                @foreach ($tokoList as $t)
                    <option value="{{ $t->id_toko }}" @selected(old('id_toko', $user->id_toko) == $t->id_toko)>{{ $t->nama_toko }}</option>
                @endforeach
            </select></div>
    @else
        <p><small>Akun dibuat sebagai Kasir di toko {{ $tokoSaya->nama_toko }}.</small></p>
    @endif

    <div class="form-row"><label>Status</label>
        <select name="status">
            @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $v => $l)
                <option value="{{ $v }}" @selected(old('status', $user->status) === $v)>{{ $l }}</option>
            @endforeach
        </select></div>

    <div class="form-row"><label>Password {{ $user->exists ? '(kosongkan bila tidak diubah)' : '' }}</label>
        <input type="password" name="password" {{ $user->exists ? '' : 'required' }}></div>
    <div class="form-row"><label>Konfirmasi Password</label>
        <input type="password" name="password_confirmation"></div>

    <button class="btn">Simpan</button>
    <a class="btn abu" href="{{ route('user.index') }}">Batal</a>
</form>
@endsection
