<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            display: grid;
            min-height: 100vh;
            margin: 0;
            padding: 24px;
            place-items: center;
            background: #1A2B3C;
            color: #1A2B3C;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .login-frame {
            width: min(100%, 420px);
            padding: 40px;
            border-radius: 16px;
            background: #F4F4F4;
            box-shadow: 0 10px 25px #49678D;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 1.8rem;
        }

        .intro {
            margin: 0 0 28px;
            color: #5b6475;
        }

        .field {
            margin-bottom: 18px;
        }

        .field label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
        }

        .field input {
            width: 100%;
            min-height: 46px;
            padding: 10px 12px;
            border: 1px solid #cbd0d5;
            border-radius: 8px;
            background: #fff;
            color: #1A2B3C;
            font: inherit;
        }

        .field input:focus-visible {
            border-color: #1A2B3C;
            outline: 2px solid #1A2B3C;
            outline-offset: 2px;
        }

        .error {
            margin: 7px 0 0;
            color: #b42318;
            font-size: 0.9rem;
        }

        .form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-top: 24px;
        }

        .remember {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
        }

        button {
            min-height: 44px;
            padding: 10px 22px;
            border: 0;
            border-radius: 8px;
            background: #1A2B3C;
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-weight: 600;
        }

        button:hover {
            background: #263d54;
        }

        button:focus-visible {
            outline: 2px solid #1A2B3C;
            outline-offset: 3px;
        }

        @media (max-width: 420px) {
            .login-frame {
                padding: 28px 22px;
            }

            .form-footer {
                align-items: stretch;
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <main class="login-frame">
        <h1>Login</h1>
        <p class="intro">Masuk untuk melanjutkan ke akun Anda.</p>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" autofocus>
                @error('username') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password">
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="form-footer">
                <label class="remember"><input type="checkbox" name="remember"> Ingat saya</label>
                <button type="submit">Masuk</button>
            </div>
        </form>
    </main>
</body>
</html>
