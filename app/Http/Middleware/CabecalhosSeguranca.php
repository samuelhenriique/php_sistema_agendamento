<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeçalhos de segurança em todas as respostas:
 * - impede o site de ser aberto dentro de outro site (clickjacking);
 * - não deixa o link secreto do agendamento vazar para WhatsApp, Google etc. (Referrer-Policy);
 * - limita de onde podem vir scripts, imagens e envios de formulário (CSP);
 * - pede ao Google para não indexar o painel e as páginas de agendamento.
 */
class CabecalhosSeguranca
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $h->remove('X-Powered-By');
        header_remove('X-Powered-By');

        if ($request->is('admin', 'admin/*', 'agendamento/*')) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure() && app()->isProduction()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Com o servidor do Vite ligado (desenvolvimento) os arquivos vêm de outra porta: aí não aplica a CSP.
        if (! Vite::isRunningHot() && ! $h->has('Content-Security-Policy')) {
            $h->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                // Alpine.js avalia as expressões do HTML, por isso 'unsafe-eval'.
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline'",
                // Fotos de perfil das avaliações vêm do Google.
                "img-src 'self' data: blob: https:",
                "font-src 'self' data:",
                "connect-src 'self'",
                "worker-src 'self'",
                "manifest-src 'self'",
                // Mapa do Google na seção "Onde estamos".
                "frame-src https://maps.google.com https://www.google.com",
                "frame-ancestors 'self'",
                // Os botões "Lembrar", "Avisar que está pronto" e "Chamar" enviam o formulário e seguem para o WhatsApp.
                "form-action 'self' https://wa.me https://api.whatsapp.com",
                "base-uri 'self'",
                "object-src 'none'",
            ]));
        }

        return $response;
    }
}
