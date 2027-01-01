<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\PastikanAkunTerverifikasi;
use App\Http\Middleware\SecurityHeaders;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di Vercel, HTTPS di-terminasi oleh proxy; percayai header X-Forwarded-* agar URL aset (CSS/JS) bukan http://
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => CheckRole::class,
        ]);

        // Cek ulang status akun di setiap request (E2)
        $middleware->web(append: [
            PastikanAkunTerverifikasi::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // SEMENTARA: tampilkan error pertama jika URL diberi ?cek=ppk32
        $exceptions->report(function (\Throwable $e) {
            if (($_GET['cek'] ?? '') === 'ppk32') {
                header('Content-Type: text/plain; charset=utf-8');
                echo get_class($e)."\n".mb_substr($e->getMessage(), 0, 600)."\n";
                echo $e->getFile().':'.$e->getLine();
                exit;
            }
        });
    })->create();
