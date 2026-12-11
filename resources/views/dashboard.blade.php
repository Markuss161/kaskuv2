<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Dashboard</title></head>
<body>
    <h1>Dashboard</h1>
    <p>Halo, {{ auth()->user()->nama }} ({{ auth()->user()->role }})</p>
    <p>Login terakhir: {{ auth()->user()->last_login_at }}</p>
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form>
</body>
</html>
