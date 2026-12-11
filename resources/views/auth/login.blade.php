<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Login</title></head>
<body>
    <h1>Login</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <input name="username" value="{{ old('username') }}" placeholder="Username" autofocus>
        <br>
        <br>
        @error('username') <p style="color:red">{{ $message }}</p> @enderror
        <input type="password" name="password" placeholder="Password">
        @error('password') <p style="color:red">{{ $message }}</p> @enderror
        <br>
        <br>
        <label><input type="checkbox" name="remember"> Ingat saya</label>
        <button type="submit">Masuk</button>
    </form>
</body>
</html>
