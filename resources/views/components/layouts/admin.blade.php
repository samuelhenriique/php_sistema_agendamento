@props(['title' => 'Painel', 'actions' => null, 'back' => null, 'live' => false])
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-128.webp') }}">
    <link rel="manifest" href="/painel.webmanifest">
    <link rel="apple-touch-icon" href="{{ asset('images/icone-app-192.png') }}">
    <meta name="theme-color" content="#0b1120">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Painel FR">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($live)
        {{-- Telas ao vivo: consultam o pulso a cada minuto e avisam quando a agenda muda --}}
        <meta name="admin-pulse" content="{{ route('admin.pulse') }}" data-sig="{{ \App\Models\Agendamento::pulseSignature() }}" data-since="{{ (int) \App\Models\Agendamento::max('id') }}">
    @endif
    <title>{{ $title }} · Painel {{ config('negocio.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-ui min-h-screen bg-zinc-50" x-data="{ nav: false }" @keydown.escape="nav = false" :class="nav && 'max-lg:overflow-hidden'">
    @php
        // [rota, padrão ativo, ícone, rótulo, só dono?] agrupados por seção.
        $sections = [
            'Dia a dia' => [
                ['admin.dashboard', 'admin.dashboard', 'home', 'Visão geral', false],
                ['admin.agenda', 'admin.agenda', 'calendar', 'Agenda', false],
                ['admin.appointments.index', 'admin.appointments.*', 'list', 'Agendamentos', false],
                ['admin.customers.index', 'admin.customers.*', 'users', 'Clientes', false],
                ['admin.blocks.index', 'admin.blocks.*', 'clock', 'Bloqueios', false],
            ],
            'Negócio' => [
                ['admin.insights', 'admin.insights', 'chart', 'Números', true],
                ['admin.expenses.index', 'admin.expenses.*', 'wallet', 'Despesas e lucro', true],
                ['admin.quotes.index', 'admin.quotes.*', 'note', 'Orçamentos', true],
                ['admin.services.index', 'admin.services.*', 'wrench', 'Serviços', true],
                ['admin.zones.index', 'admin.zones.*', 'car', 'Leva e traz', true],
            ],
            'Site' => [
                ['admin.gallery.index', 'admin.gallery.*', 'sparkles', 'Galeria', true],
                ['admin.reviews.index', 'admin.reviews.*', 'star', 'Depoimentos', true],
            ],
            'Ajustes' => [
                ['admin.settings.edit', 'admin.settings.*', 'settings', 'Configurações', true],
                ['admin.users.index', 'admin.users.*', 'lock', 'Usuários', true],
            ],
        ];
        $isOwner = auth()->user()->isOwner();
        $pendingCount = \App\Models\Agendamento::pendingCount();

        // Barra inferior do celular: o que se usa o dia todo + "Mais" (abre o menu completo).
        $tabs = [
            ['admin.dashboard', 'admin.dashboard', 'home', 'Início'],
            ['admin.agenda', 'admin.agenda', 'calendar', 'Agenda'],
            ['admin.appointments.index', 'admin.appointments.*', 'list', 'Agendamentos'],
            ['admin.customers.index', 'admin.customers.*', 'users', 'Clientes'],
        ];
        $inTabs = collect($tabs)->contains(fn ($t) => request()->routeIs($t[1]));

        // Voltar: para a tela anterior do painel (mantém filtros e busca), senão para a lista.
        if ($back) {
            $previous = url()->previous();
            if (str_starts_with($previous, url('/admin')) && strtok($previous, '?') !== url()->current() && ! str_contains($previous, '/login')) {
                $back = $previous;
            }
        }
    @endphp

    {{-- Menu completo (lateral no computador, gaveta no celular) --}}
    <div x-show="nav" x-cloak x-transition.opacity @click="nav = false" class="fixed inset-0 z-40 bg-ink-950/50 lg:hidden"></div>
    <aside :class="nav ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-ink-950 pt-[env(safe-area-inset-top)] pb-[var(--safe-bottom)] text-zinc-400 transition duration-200 lg:w-64 lg:translate-x-0">
        <div class="flex h-16 shrink-0 items-center justify-between px-6">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 text-white">
                <x-logo class="size-9"/>
                <span class="font-display text-sm font-semibold">Painel</span>
            </a>
            <button @click="nav = false" class="-mr-2 grid size-10 place-items-center rounded-lg text-zinc-400 hover:text-white lg:hidden" aria-label="Fechar menu"><x-icone name="x" class="size-5"/></button>
        </div>
        <nav class="flex-1 space-y-5 overflow-y-auto overscroll-contain px-3 py-3 text-[15px] lg:text-sm">
            @foreach ($sections as $section => $links)
                @php $links = array_filter($links, fn ($l) => $isOwner || ! $l[4]); @endphp
                @continue(! $links)
                <div class="space-y-0.5">
                    <p class="px-3 pb-1 text-[10px] font-semibold tracking-wider text-zinc-600 uppercase">{{ $section }}</p>
                    @foreach ($links as [$route, $pattern, $icon, $label])
                        <a href="{{ route($route) }}" @class([
                            'flex items-center gap-3 rounded-lg px-3 py-2.5 transition lg:py-2',
                            'bg-white/10 text-white' => request()->routeIs($pattern),
                            'hover:bg-white/5 hover:text-white' => ! request()->routeIs($pattern),
                        ])>
                            <x-icone :name="$icon" class="size-5"/> {{ $label }}
                            @if ($route === 'admin.appointments.index')
                                <span data-pending-badge @class(['ml-auto min-w-5 rounded-full bg-rose-500 px-1.5 text-center text-[11px] leading-5 font-semibold text-white', 'hidden' => ! $pendingCount])>{{ $pendingCount }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="space-y-1 border-t border-white/5 px-3 py-4 text-sm">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-white/5 hover:text-white"><x-icone name="external" class="size-5"/> Ver site</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-white/5 hover:text-white"><x-icone name="logout" class="size-5"/> Sair</button>
            </form>
            <a href="{{ route('admin.account.edit') }}" @class(['mt-1 flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-white/5', 'bg-white/10' => request()->routeIs('admin.account.*')])>
                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-white/10 text-xs font-semibold text-white">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="min-w-0"><span class="block truncate text-sm text-zinc-200">{{ auth()->user()->name }}</span><span class="block truncate text-[11px] text-zinc-500">Minha conta · {{ auth()->user()->roleLabel() }}</span></span>
            </a>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 border-b border-zinc-200 bg-white/85 pt-[env(safe-area-inset-top)] backdrop-blur-md">
            <div class="flex h-14 items-center gap-2 px-4 sm:h-16 sm:gap-4 sm:px-8">
                @if ($back)
                    <a href="{{ $back }}" class="-ml-2 grid size-10 shrink-0 place-items-center rounded-xl text-zinc-700 hover:bg-zinc-100" aria-label="Voltar"><x-icone name="arrow-left" class="size-5"/></a>
                @endif
                <h1 class="min-w-0 flex-1 truncate font-display text-[17px] font-semibold text-zinc-900 sm:text-lg">{{ $title }}</h1>
                @if ($actions)
                    <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
                @endif
            </div>
        </header>

        <main class="px-4 pt-5 pb-[calc(var(--safe-bottom)+6rem)] sm:px-8 sm:pt-8 lg:pb-10">
            @if (session('status'))
                {{-- No celular vira um aviso flutuante acima da barra inferior --}}
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4500)" x-transition.opacity.duration.300ms @click="show = false"
                     class="z-40 mb-6 flex items-center gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200 max-lg:fixed max-lg:inset-x-4 max-lg:bottom-[calc(var(--safe-bottom)+5rem)] max-lg:mb-0 max-lg:bg-ink-950 max-lg:text-white max-lg:shadow-xl max-lg:ring-0">
                    <x-icone name="check-circle" class="size-5 shrink-0 max-lg:text-emerald-400"/> {{ session('status') }}
                </div>
            @endif

            @if (session('ready_prompt') && ($readyA = \App\Models\Agendamento::with(['customer', 'vehicle'])->find(session('ready_prompt'))))
                {{-- Acabou de concluir: avisar o cliente que o carro está pronto --}}
                <div class="mb-6 flex flex-col gap-3 rounded-2xl bg-ink-950 p-4 text-white sm:flex-row sm:items-center sm:p-5">
                    <div class="flex items-center gap-3 sm:contents">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#25D366]/15 text-[#25D366]"><x-marca name="whatsapp" class="size-6"/></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $readyA->vehicle->model }} de {{ \Illuminate\Support\Str::before($readyA->customer->name, ' ') }} está pronto?</p>
                            <p class="text-sm text-zinc-400">Avise pelo WhatsApp com a mensagem pronta: total de {{ $readyA->totalLabel() }} e forma de pagamento.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.appointments.ready', $readyA) }}" target="_blank" x-data @submit="setTimeout(() => location.reload(), 800)">
                        @csrf
                        <button class="btn h-12 w-full bg-[#25D366] px-5 text-white hover:bg-[#1ebe5b] sm:h-11 sm:w-auto"><x-marca name="whatsapp" class="size-5"/> Avisar que está pronto</button>
                    </form>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    {{-- Barra inferior (celular e tablet) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-zinc-200 bg-white/95 pb-[var(--safe-bottom)] backdrop-blur-md lg:hidden" aria-label="Navegação principal">
        <div class="mx-auto flex max-w-lg">
            @foreach ($tabs as [$route, $pattern, $icon, $label])
                <a href="{{ route($route) }}" class="tabbar-link" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                    <span class="tabbar-pill relative"><x-icone :name="$icon" class="size-5"/>
                        @if ($route === 'admin.appointments.index')
                            <span data-pending-badge @class(['absolute -top-1 right-1 min-w-[18px] rounded-full bg-rose-500 px-1 text-center text-[10.5px] leading-[18px] font-semibold text-white ring-2 ring-white', 'hidden' => ! $pendingCount]) aria-label="{{ $pendingCount }} pendentes">{{ $pendingCount }}</span>
                        @endif
                    </span>{{ $label }}
                </a>
            @endforeach
            <button type="button" @click="nav = true" class="tabbar-link" @if (! $inTabs) aria-current="page" @endif aria-label="Mais opções">
                <span class="tabbar-pill"><x-icone name="menu" class="size-5"/></span>Mais
            </button>
        </div>
    </nav>
</body>
</html>
