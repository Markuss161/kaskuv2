<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .login-frame {
            width: min(100%, 420px);
            padding: 40px;
            border-radius: 16px;
            border-top: 5px solid #F59E0B;
            background: #FFFFFF;
            box-shadow: 0 16px 40px rgba(0, 0, 0, .22);
        }

        .login-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
        }

        .login-brand-mark {
            display: grid;
            width: 56px;
            height: 56px;
            flex: 0 0 auto;
            place-items: center;
            border-radius: 16px;
            background: linear-gradient(145deg, #f8b840, #f59e0b);
            color: #1A2B3C;
            font-size: 24px;
            font-weight: 800;
            box-shadow: 0 5px 12px rgba(245, 158, 11, .22);
        }

        .login-brand-copy {
            display: flex;
            flex-direction: column;
            gap: 2px;
            line-height: 1.15;
        }

        .login-brand-copy strong {
            font-size: 19px;
            letter-spacing: -.3px;
        }

        .login-brand-copy span {
            color: #778398;
            font-size: 14px;
            font-weight: 600;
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
            border: 1px solid #CBD0CC;
            border-radius: 8px;
            background: #fff;
            color: #1A2B3C;
            font: inherit;
        }

        .field input:focus-visible {
            border-color: #C9D6E6;
            outline: 2px solid #C9D6E6;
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
        <div class="login-brand" aria-label="Kasku Minimarket">
            <span class="login-brand-mark" aria-hidden="true">K</span>
            <span class="login-brand-copy"><strong>Kasku</strong><span>Minimarket</span></span>
        </div>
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
