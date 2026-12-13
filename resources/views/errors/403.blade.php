<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Akses Ditolak</title></head>
<body>
    <h1>403 - Akses Ditolak</h1>
    <p>{{ $exception->getMessage() ?: 'Anda tidak berhak mengakses halaman ini.' }}</p>
    <a href="{{ url('/penjualan') }}">Kembali</a>
</body>
</html>
