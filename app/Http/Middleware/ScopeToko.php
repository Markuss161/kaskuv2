<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ScopeToko
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isSuperadmin()) {
            $toko = $user->toko;

            // Admin/Kasir wajib punya toko yang aktif.
            if (! $toko || $toko->status !== 'aktif') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['username' => 'Toko akun Anda tidak aktif. Hubungi pemilik.']);
            }

            View::share('tokoSaya', $toko);
        }

        return $next($request);
    }
}
