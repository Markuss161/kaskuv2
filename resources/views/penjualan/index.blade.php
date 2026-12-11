<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Penjualan</title></head>
<body>
    <h1>Penjualan</h1>
    <p>Kasir: {{ auth()->user()->nama }} | Toko: {{ auth()->user()->toko?->nama_toko }}</p>
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form>
</body>
</html>
