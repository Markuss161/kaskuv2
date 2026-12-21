<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // PENGAMAN: RefreshDatabase menjalankan migrate:fresh (menghapus SEMUA tabel dan datanya).
        // Hentikan test sebelum menyentuh database bila yang aktif bukan database khusus test,
        // misalnya karena config:cache / optimize, atau variabel environment Windows yang menimpa phpunit.xml.
        $koneksi  = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$koneksi}.database");

        if ($app->environment() !== 'testing' || $koneksi !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "TES DIHENTIKAN agar database asli tidak terhapus.\n"
                . "Environment={$app->environment()}, koneksi={$koneksi}, database={$database} "
                . "(seharusnya testing / sqlite / :memory:).\n"
                . "Jalankan: php artisan config:clear  lalu ulangi test."
            );
        }

        return $app;
    }
}
