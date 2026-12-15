{{-- Página de erro no visual da loja. Feita para não depender do banco: funciona até quando o servidor está com problema. --}}
@props(['code', 'title', 'message', 'reload' => false])
@php
    $whats = 'https://wa.me/'.config('negocio.whatsapp').'?text='.rawurlencode(config('negocio.whatsapp_greeting'));
    $painel = false;
    try { $painel = request()->is('admin', 'admin/*') && auth()->check(); } catch (\Throwable) {}
    // Depois de um envio (POST), "tentar de novo" volta para a página do formulário.
    $retry = request()->isMethod('GET') ? url()->full() : url()->previous(route('home'));
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="bg-ink-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ config('negocio.name') }}</title>
    <meta name="theme-color" content="#0a0d11">
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-128.webp') }}">
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="relative min-h-screen overflow-hidden bg-ink-950 text-white">
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="absolute -top-40 left-1/2 size-[36rem] -translate-x-1/2 rounded-full bg-brand-500/15 blur-3xl"></div>
    </div>

    <main class="relative mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center px-6 py-16 text-center">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="Ir para o início">
            <x-logo class="size-14"/>
            <span class="text-left leading-tight"><span class="block font-display font-bold tracking-wide italic">FR <span class="text-brand-400">ESTÉTICA</span></span><span class="block text-xs text-zinc-400">Lavação e estética</span></span>
        </a>

        <p class="mt-12 font-display text-7xl font-bold tracking-tight text-brand-400 sm:text-8xl">{{ $code }}</p>
        <h1 class="mt-4 font-display text-2xl font-semibold sm:text-3xl">{{ $title }}</h1>
        <p class="mt-3 text-pretty text-zinc-400">{{ $message }}</p>

        <div class="mt-9 flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:justify-center">
            @if ($reload)
                <a href="{{ $retry }}" class="btn-primary">Tentar de novo</a>
            @elseif ($painel)
                <a href="{{ route('admin.dashboard') }}" class="btn-primary">Voltar ao painel</a>
            @else
                <a href="{{ route('home') }}" class="btn-primary">Voltar ao início</a>
            @endif
            <a href="{{ $whats }}" target="_blank" rel="noopener" class="btn bg-white/10 text-white ring-1 ring-white/20 ring-inset hover:bg-white/15">
                <x-marca name="whatsapp" class="size-4 text-[#25D366]"/> Chamar no WhatsApp
            </a>
        </div>

        @if ($reload)
            <a href="{{ route('home') }}" class="mt-6 text-sm text-zinc-400 underline-offset-4 hover:text-white hover:underline">Voltar ao início</a>
        @endif
    </main>
</body>
</html>
