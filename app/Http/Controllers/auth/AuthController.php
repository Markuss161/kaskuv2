<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $ok = Auth::attempt(
            ['username' => $data['username'], 'password' => $data['password'], 'status' => 'aktif'],
            $request->boolean('remember')
        );

        // Kasir ditolak bila tokonya nonaktif
        if ($ok && Auth::user()->role === 'kasir' && Auth::user()->toko?->status !== 'aktif') {
            Auth::logout();
            $ok = false;
        }

        if (! $ok) {
            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        $request->session()->regenerate();
        Auth::user()->forceFill(['last_login_at' => now()])->save();

        return Auth::user()->role === 'admin'
            ? redirect()->intended(route('dashboard'))
            : redirect()->route('penjualan');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

