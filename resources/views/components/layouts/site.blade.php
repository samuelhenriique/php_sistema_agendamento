@props(['title' => null])
<!DOCTYPE html>
<html lang="pt-BR" class="bg-ink-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $cidade = trim(explode(' - ', (string) config('negocio.city'))[0]);
        $emCidade = $cidade !== '' ? ' em '.$cidade : '';
        $pageTitle = isset($title) ? $title.' · '.config('negocio.name') : config('negocio.name').' · Lavação e estética automotiva'.$emCidade;
        $pageDescription = 'Lavação e estética automotiva'.$emCidade.': lavagem, higienização interna, polimento e vitrificação. Agende online em 1 minuto e pague só na entrega.';
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="theme-color" content="#0a0d11">
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-128.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.jpg') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:site_name" content="{{ config('negocio.name') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ asset('images/logo.jpg') }}">
    <meta name="twitter:card" content="summary">
    @if (request()->routeIs('home'))
        {!! \App\Support\DadosEstruturados::script() !!}
    @endif
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white">
    @php $whats = 'https://wa.me/'.config('negocio.whatsapp').'?text='.rawurlencode(config('negocio.whatsapp_greeting')); @endphp
    @php $insta = 'https://www.instagram.com/'.config('negocio.instagram').'/'; @endphp

    <header x-data="{ open: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 20"
            :class="scrolled || open ? 'bg-ink-950/90 backdrop-blur-lg ring-1 ring-white/5' : 'bg-transparent'"
            class="fixed inset-x-0 top-0 z-50 transition">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-white">
                <x-logo class="size-11"/>
                <span class="leading-tight"><span class="block font-display font-bold tracking-wide italic">FR <span class="text-brand-400">ESTÉTICA</span></span><span class="block text-[11px] text-zinc-400">Lavação e estética</span></span>
            </a>

            <nav class="hidden items-center gap-8 text-sm text-zinc-300 md:flex">
                <a href="{{ route('home') }}#servicos" class="hover:text-white">Serviços</a>
                <a href="{{ route('home') }}#avaliacoes" class="hover:text-white">Avaliações</a>
                <a href="{{ route('home') }}#pagamento" class="hover:text-white">Pagamento</a>
                @if (config('negocio.address'))<a href="{{ route('home') }}#localizacao" class="hover:text-white">Localização</a>@endif
                <a href="{{ route('home') }}#contato" class="hover:text-white">Contato</a>
                <a href="{{ route('home') }}#agendar" class="btn-primary btn-brilho btn-sm">Agendar agora</a>
            </nav>

            <button @click="open = !open" class="rounded-lg p-2 text-white md:hidden" aria-label="Abrir menu">
                <x-icone name="menu" x-show="!open"/>
                <x-icone name="x" x-show="open" x-cloak/>
            </button>
        </div>

        <nav x-show="open" x-collapse x-cloak class="border-t border-white/5 md:hidden" @click="open = false">
            <div class="flex flex-col gap-1 px-5 py-4 text-zinc-200">
                <a href="{{ route('home') }}#servicos" class="rounded-lg px-3 py-2.5 hover:bg-white/5">Serviços</a>
                <a href="{{ route('home') }}#avaliacoes" class="rounded-lg px-3 py-2.5 hover:bg-white/5">Avaliações</a>
                <a href="{{ route('home') }}#pagamento" class="rounded-lg px-3 py-2.5 hover:bg-white/5">Pagamento</a>
                @if (config('negocio.address'))<a href="{{ route('home') }}#localizacao" class="rounded-lg px-3 py-2.5 hover:bg-white/5">Localização</a>@endif
                <a href="{{ route('home') }}#contato" class="rounded-lg px-3 py-2.5 hover:bg-white/5">Contato</a>
                <a href="{{ route('home') }}#agendar" class="btn-primary mt-2">Agendar agora</a>
            </div>
        </nav>

        @if (request()->routeIs('home'))
            {{-- Celular: atalhos das seções, aparecem depois do topo e somem dentro do agendamento --}}
            <nav x-data="sectionNav" x-show="visible && ! open && ! $store.ui.bookingVisible" x-cloak
                 x-transition:enter="transition duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0"
                 class="border-t border-white/5 md:hidden" aria-label="Seções da página">
                <div class="flex gap-1 overflow-x-auto px-3 py-2 [scrollbar-width:none]">
                    <template x-for="item in items" :key="item.id">
                        <a :href="'#' + item.id" x-text="item.label"
                           class="shrink-0 rounded-full px-3.5 py-1.5 text-[13px] font-medium transition"
                           :class="active === item.id ? 'bg-white text-ink-950' : 'text-zinc-300 hover:text-white'"></a>
                    </template>
                </div>
            </nav>
        @endif
    </header>

    <main>
        {{ $slot }}
    </main>

    @php
        $status = app(\App\Services\Disponibilidade::class)->openStatus();
        $today = now()->dayOfWeek;
        $todayRow = $today === 0 ? 0 : ($today === 6 ? 6 : 1);
        $phoneLabel = preg_replace('/^55(\d{2})(\d{5})(\d{4})$/', '($1) $2-$3', config('negocio.whatsapp'));
    @endphp
    <footer id="contato" class="relative overflow-hidden bg-ink-950 text-zinc-400">
        <div class="pointer-events-none absolute -top-40 left-1/2 h-80 w-[48rem] -translate-x-1/2 rounded-full bg-brand-600/10 blur-3xl"></div>

        <div class="relative mx-auto max-w-6xl px-5 pt-12 sm:pt-20">
            {{-- Chamada --}}
            <div class="flex flex-col gap-6 rounded-3xl bg-gradient-to-br from-brand-600 to-brand-800 p-6 text-white shadow-2xl shadow-brand-900/40 sm:p-10 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-semibold sm:text-3xl">Bora deixar seu carro brilhando?</h2>
                    <p class="mt-2 text-brand-100">Agende online em poucos cliques ou chame a gente no WhatsApp.</p>
                    <a href="{{ $insta }}" target="_blank" rel="noopener" class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-white/90 underline-offset-4 hover:text-white hover:underline"><x-icone name="instagram" class="size-4"/> Veja o antes e depois no {{ '@'.config('negocio.instagram') }}</a>
                </div>
                <div class="grid grid-cols-[1fr_auto] gap-3 sm:flex">
                    <a href="{{ route('home') }}#agendar" class="btn bg-white whitespace-nowrap text-ink-950 hover:bg-brand-50"><x-icone name="calendar" class="size-4"/> Agendar horário</a>
                    <a href="{{ $whats }}" target="_blank" rel="noopener" class="btn bg-white/10 text-white ring-1 ring-white/25 ring-inset hover:bg-white/15"><x-marca name="whatsapp" class="size-4"/> WhatsApp</a>
                </div>
            </div>

            <div class="grid gap-10 py-12 sm:grid-cols-2 sm:gap-12 sm:py-16 lg:grid-cols-12 lg:gap-8">
                {{-- Marca --}}
                <div class="lg:col-span-3">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 text-white">
                        <x-logo class="size-12"/>
                        <span class="leading-tight"><span class="block font-display font-bold tracking-wide italic">FR <span class="text-brand-400">ESTÉTICA</span></span><span class="block text-xs text-zinc-500">Lavação e estética automotiva</span></span>
                    </a>
                    <p class="mt-5 max-w-xs text-sm leading-relaxed">{{ config('negocio.tagline') }}. Produtos profissionais e atenção em cada etapa.</p>
                    <div class="mt-6 flex gap-2">
                        <a href="{{ $whats }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-full bg-white/5 text-zinc-300 ring-1 ring-white/10 transition hover:bg-[#25D366] hover:text-white hover:ring-transparent" aria-label="WhatsApp"><x-marca name="whatsapp" class="size-[18px]"/></a>
                        <a href="{{ $insta }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-full bg-white/5 text-zinc-300 ring-1 ring-white/10 transition hover:bg-gradient-to-tr hover:from-amber-500 hover:via-pink-500 hover:to-purple-600 hover:text-white hover:ring-transparent" aria-label="Instagram"><x-icone name="instagram" class="size-[18px]"/></a>
                    </div>
                </div>

                {{-- Contato --}}
                <div class="lg:col-span-3">
                    <h3 class="text-xs font-semibold tracking-[0.15em] text-zinc-500 uppercase">Fale com a gente</h3>
                    <ul class="mt-5 space-y-4 text-sm">
                        <li>
                            <a href="{{ $whats }}" target="_blank" rel="noopener" class="group flex items-center gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white/5 text-[#25D366]"><x-marca name="whatsapp" class="size-4"/></span>
                                <span><span class="block text-xs text-zinc-500">WhatsApp</span><span class="text-zinc-200 group-hover:text-white">{{ $phoneLabel }}</span></span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ $insta }}" target="_blank" rel="noopener" class="group flex items-center gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white/5 text-pink-400"><x-icone name="instagram" class="size-4"/></span>
                                <span><span class="block text-xs text-zinc-500">Instagram</span><span class="text-zinc-200 group-hover:text-white">{{ '@'.config('negocio.instagram') }}</span></span>
                            </a>
                        </li>
                        @if (config('negocio.address'))
                            <li>
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode(config('negocio.address').', '.config('negocio.city')) }}" target="_blank" rel="noopener" class="group flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white/5 text-brand-400"><x-icone name="map-pin" class="size-4"/></span>
                                    <span><span class="block text-xs text-zinc-500">Endereço · abrir no mapa</span><span class="text-zinc-200 group-hover:text-white">{{ config('negocio.address') }}{{ config('negocio.city') ? ' · '.config('negocio.city') : '' }}</span></span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>

                {{-- Horários --}}
                <div class="lg:col-span-3">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-xs font-semibold tracking-[0.15em] text-zinc-500 uppercase">Horários</h3>
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold',
                            'bg-emerald-500/10 text-emerald-400' => $status['open'],
                            'bg-rose-500/10 text-rose-300' => ! $status['open'],
                        ])>
                            <span class="relative flex size-1.5">
                                <span @class(['absolute inline-flex size-full animate-ping rounded-full opacity-60', 'bg-emerald-400' => $status['open'], 'bg-rose-400' => ! $status['open']])></span>
                                <span @class(['relative inline-flex size-1.5 rounded-full', 'bg-emerald-400' => $status['open'], 'bg-rose-400' => ! $status['open']])></span>
                            </span>
                            {{ $status['open'] ? 'Aberto' : 'Fechado' }}
                        </span>
                    </div>
                    @php
                        // 08:30 → 8h30, 17:00 → 17h
                        $hora = fn (string $t) => preg_replace(['/^0/', '/:00$/', '/:/'], ['', 'h', 'h'], $t);
                    @endphp
                    <ul class="mt-5 space-y-1 text-sm">
                        @foreach ([1 => 'Segunda a sexta', 6 => 'Sábado', 0 => 'Domingo'] as $day => $label)
                            @php $h = config('negocio.hours')[$day]; @endphp
                            <li @class(['flex justify-between gap-4 rounded-lg px-3 py-2', 'bg-white/5 text-white' => $day === $todayRow])>
                                <span>{{ $label }}</span>
                                <span @class(['tabular-nums', 'text-zinc-200' => $h, 'text-zinc-500' => ! $h])>{{ $h ? $hora($h[0]).' – '.$hora($h[1]) : 'Fechado' }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($ultimo = config('negocio.last_start'))
                        <p class="mt-3 px-3 text-xs text-zinc-400">Recebemos o carro até as {{ $hora($ultimo) }}.</p>
                    @endif
                </div>

                {{-- Pagamento --}}
                <div class="lg:col-span-3">
                    <h3 class="text-xs font-semibold tracking-[0.15em] text-zinc-500 uppercase">Pagamento</h3>
                    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-3">
                        @foreach (config('negocio.payment_methods') as $value => $method)
                            <x-logo-pagamento :method="$value" size="sm" tone="dark"/>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs leading-relaxed text-zinc-500">{{ config('negocio.payment_note') }}</p>
                </div>
            </div>
        </div>

        <div class="relative border-t border-white/5">
            {{-- Na página inicial, o celular tem a barra fixa (WhatsApp + Agendar): sobra espaço embaixo para ela não cobrir o texto. --}}
            <div @class([
                'mx-auto flex max-w-6xl flex-col gap-2 px-5 py-6 text-xs text-zinc-500 sm:flex-row sm:items-center sm:justify-between',
                'pb-[calc(6.5rem+env(safe-area-inset-bottom))] lg:pb-6' => request()->routeIs('home'),
            ])>
                <p>© {{ date('Y') }} {{ config('negocio.name') }}. Todos os direitos reservados.</p>
                <a href="{{ route('privacy') }}" class="hover:text-zinc-300">Política de privacidade</a>
            </div>
        </div>
    </footer>

    {{-- Desktop: WhatsApp flutuante --}}
    <a href="{{ $whats }}" target="_blank" rel="noopener" aria-label="Falar no WhatsApp"
       class="group fixed right-6 bottom-6 z-40 hidden items-center lg:flex">
        <span class="pointer-events-none mr-3 translate-x-2 rounded-full bg-white px-4 py-2 text-sm font-semibold text-zinc-800 opacity-0 shadow-lg ring-1 ring-zinc-200 transition group-hover:translate-x-0 group-hover:opacity-100">Fale com a gente</span>
        <span class="relative grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-lg shadow-black/20 transition group-hover:scale-105">
            <span class="absolute inset-0 animate-ping rounded-full bg-[#25D366] opacity-20 [animation-duration:2.5s]"></span>
            <x-marca name="whatsapp" class="relative size-7"/>
        </span>
    </a>

    {{-- Celular: barra fixa com WhatsApp + Agendar (some dentro do agendamento, que tem a própria barra) --}}
    @if (request()->routeIs('home'))
        <div x-data="{ scrolled: false }" @scroll.window.throttle.100ms="scrolled = window.scrollY > 420"
             x-show="scrolled && ! $store.ui.bookingVisible" x-cloak
             x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition duration-150" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             class="fixed inset-x-0 bottom-0 z-40 border-t border-white/10 bg-ink-950/95 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur lg:hidden">
            <div class="mx-auto flex max-w-xl gap-3">
                <a href="{{ $whats }}" target="_blank" rel="noopener" aria-label="Falar no WhatsApp"
                   class="grid size-12 shrink-0 place-items-center rounded-xl bg-[#25D366] text-white"><x-marca name="whatsapp" class="size-6"/></a>
                <a href="{{ route('home') }}#agendar" class="btn-primary btn-brilho h-12 flex-1 text-base"><x-icone name="calendar" class="size-5"/> Agendar horário</a>
            </div>
        </div>
    @else
        <a href="{{ $whats }}" target="_blank" rel="noopener" aria-label="Falar no WhatsApp"
           class="fixed right-4 bottom-4 z-40 grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-lg shadow-black/20 lg:hidden">
            <x-marca name="whatsapp" class="size-7"/>
        </a>
    @endif
</body>
</html>
