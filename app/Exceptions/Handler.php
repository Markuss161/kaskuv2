<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
{
    $this->reportable(function (Throwable $e) {
        //
    });

    // Token CSRF basi saat logout: anggap saja sudah keluar, kembali ke halaman login.
        $this->renderable(function (HttpException $e, $request) {
        if ($e->getStatusCode() === 419 && $request->routeIs('logout')) {
            return redirect()->route('login');
        }
        });
    }
}
