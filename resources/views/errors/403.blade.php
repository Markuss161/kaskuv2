<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Akses Ditolak</title></head>
<body>

    <h1>403 - Akses Ditolak</h1>
    <p>{{ $exception->getMessage() ?: 'Anda tidak berhak mengakses halaman ini.' }}</p>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}">
        {{ auth()->check() ? 'Kembali ke Dashboard' : 'Ke halaman login' }}
    </a>
</body>
</html>
