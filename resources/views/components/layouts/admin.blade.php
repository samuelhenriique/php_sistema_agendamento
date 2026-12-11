@props(['title' => 'Painel', 'actions' => null])
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-128.webp') }}">
    <title>{{ $title }} · Painel {{ config('business.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-50" x-data="{ nav: false }">
    @php
        $links = [
            ['admin.dashboard', 'admin.dashboard', 'home', 'Visão geral'],
            ['admin.insights', 'admin.insights', 'chart', 'Números'],
            ['admin.appointments.index', 'admin.appointments.*', 'calendar', 'Agendamentos'],
            ['admin.customers.index', 'admin.customers.*', 'users', 'Clientes'],
            ['admin.blocks.index', 'admin.blocks.*', 'calendar', 'Bloqueios'],
            ['admin.services.index', 'admin.services.*', 'wrench', 'Serviços'],
            ['admin.gallery.index', 'admin.gallery.*', 'sparkles', 'Galeria'],
            ['admin.reviews.index', 'admin.reviews.*', 'star', 'Depoimentos'],
            ['admin.zones.index', 'admin.zones.*', 'car', 'Leva e traz'],
        ];
    @endphp

    {{-- Sidebar --}}
    <div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-40 bg-ink-950/50 lg:hidden"></div>
    <aside :class="nav ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-ink-950 text-zinc-400 transition lg:translate-x-0">
        <a href="{{ route('admin.dashboard') }}" class="flex h-16 items-center gap-2.5 px-6 text-white">
            <x-logo class="size-9"/>
            <span class="font-display text-sm font-semibold">Painel</span>
        </a>
        <nav class="flex-1 space-y-1 px-3 py-4 text-sm">
            @foreach ($links as [$route, $pattern, $icon, $label])
                <a href="{{ route($route) }}" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2.5 transition',
                    'bg-white/10 text-white' => request()->routeIs($pattern),
                    'hover:bg-white/5 hover:text-white' => ! request()->routeIs($pattern),
                ])>
                    <x-icon :name="$icon" class="size-5"/> {{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="space-y-1 border-t border-white/5 px-3 py-4 text-sm">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-white/5 hover:text-white"><x-icon name="external" class="size-5"/> Ver site</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-white/5 hover:text-white"><x-icon name="logout" class="size-5"/> Sair</button>
            </form>
            <p class="truncate px-3 pt-2 text-xs text-zinc-600">{{ auth()->user()->email }}</p>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-zinc-200 bg-white/80 px-5 backdrop-blur sm:px-8">
            <button @click="nav = true" class="-ml-2 rounded-lg p-2 text-zinc-600 lg:hidden" aria-label="Abrir menu"><x-icon name="menu"/></button>
            <h1 class="flex-1 truncate font-display text-lg font-semibold text-zinc-900">{{ $title }}</h1>
            {{ $actions }}
        </header>

        <main class="px-5 py-8 sm:px-8">
            @if (session('status'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
                     class="mb-6 flex items-center gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200">
                    <x-icon name="check-circle" class="size-5"/> {{ session('status') }}
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</body>
</html>
