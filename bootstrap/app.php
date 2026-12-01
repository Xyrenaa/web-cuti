<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use App\Http\Middleware\KepalaAtauPlh;
use App\Http\Middleware\WajibGantiKredensial;
use App\Http\Middleware\SecurityHeaders;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role'               => RoleMiddleware::class,
            'permission'         => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'kepala.atau.plh'    => KepalaAtauPlh::class,
        ]);

        // Jalan di SEMUA route web setelah session aktif, jadi pegawai yang belum
        // ganti kredensial awal tidak bisa menembus ke halaman/aksi lain.
        $middleware->web(append: [WajibGantiKredensial::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
    
$middleware->web(append: [WajibGantiKredensial::class, SecurityHeaders::class]);
$middleware->trustProxies(at: '*');   // hanya kalau server di belakang proxy/Cloudflare