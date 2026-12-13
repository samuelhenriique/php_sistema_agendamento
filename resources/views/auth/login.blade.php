<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-128.webp') }}">
    <title>Entrar · {{ config('business.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-ink-950 px-5">
    <div class="pointer-events-none fixed -top-40 left-1/2 size-[40rem] -translate-x-1/2 rounded-full bg-brand-500/15 blur-3xl"></div>

    <div class="relative w-full max-w-sm">
        <a href="{{ route('home') }}" class="mb-8 flex flex-col items-center justify-center gap-3 text-white">
            <x-logo class="size-24"/>
            <span class="font-display font-semibold">Painel administrativo</span>
        </a>

        <form method="POST" action="{{ route('login') }}" class="card space-y-5 p-8 shadow-2xl">
            @csrf
            <div>
                <h1 class="font-display text-xl font-semibold text-zinc-900">Entrar</h1>
                <p class="mt-1 text-sm text-zinc-500">Acesse a agenda e os agendamentos.</p>
            </div>
            <div>
                <label for="email" class="field-label">E-mail</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="field-label">Senha</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="field">
            </div>
            <label class="flex items-center gap-2 text-sm text-zinc-600">
                <input type="checkbox" name="remember" class="size-4 rounded border-zinc-300 text-brand-600 accent-brand-500"> Manter conectado
            </label>
            <button class="btn-dark w-full">Entrar</button>
        </form>

        <p class="mt-6 text-center text-sm"><a href="{{ route('home') }}" class="text-zinc-400 hover:text-white">← Voltar ao site</a></p>
    </div>
</body>
</html>
