<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai HANYA CIDR Cloudflare sebagai proxy. Tanpa ini Laravel
        // melihat semua pengunjung sebagai satu IP edge Cloudflare, sehingga
        // rate limiter login (throttle) menghitung seluruh sekolah sebagai
        // satu IP — beberapa salah password bisa mengunci semua orang — dan
        // audit log mencatat IP yang salah.
        //
        // Daftar ini HARUS sama dengan `set_real_ip_from` di vhost nginx
        // (/etc/nginx/sites-enabled/koprasi). Rentang yang dipercaya Laravel
        // tapi tidak dibersihkan nginx berarti header IP dari rentang itu
        // diterima apa adanya — justru celah yang mau ditutup di sini.
        // Kalau nanti nginx ditambah, tambahkan juga di daftar ini.
        //
        // REMOTE_ADDR hanya bisa dipalsukan bila penyerang menyentuh origin
        // langsung; itu ditutup di lapisan jaringan (UFW + Cloudflare).
        $middleware->trustProxies(at: [
            '103.21.244.0/22',
            '103.22.200.0/22',
            '103.31.4.0/22',
            '104.16.0.0/13',
            '104.24.0.0/14',
            '131.0.72.0/22',
            '172.64.0.0/13',
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();