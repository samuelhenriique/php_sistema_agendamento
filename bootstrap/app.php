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
        // Atrás de proxy HTTPS: confia só no aviso de "é https", que não dá vantagem a ninguém.
        // O IP do visitante (usado no limite de tentativas do login e do agendamento) vem da conexão,
        // para ninguém fugir do limite inventando outro IP. Com CDN na frente, informe os IPs dela em TRUSTED_PROXIES.
        $proxies = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES'))));
        $proxies
            ? $middleware->trustProxies(at: $proxies)
            : $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(\App\Http\Middleware\CabecalhosSeguranca::class);
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        $middleware->alias(['owner' => \App\Http\Middleware\SomenteDono::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
