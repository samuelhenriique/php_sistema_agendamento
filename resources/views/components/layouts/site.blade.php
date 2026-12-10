@props(['title' => null])
<!DOCTYPE html>
<html lang="pt-BR" class="bg-ink-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('business.name') }}</title>
    <meta name="description" content="Lavação e estética automotiva: lavagem, higienização, polimento e vitrificação. Agende online em poucos cliques.">
    <meta name="theme-color" content="#0a0d11">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.jpg') }}">
    <meta property="og:title" content="{{ config('business.name') }}">
    <meta property="og:description" content="Lavação e estética automotiva. Agende online em poucos cliques.">
    <meta property="og:image" content="{{ asset('images/logo.jpg') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white">
    @php($whats = 'https://wa.me/'.config('business.whatsapp'))
    @php($insta = 'https://www.instagram.com/'.config('business.instagram').'/')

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
                <a href="{{ route('home') }}#como-funciona" class="hover:text-white">Como funciona</a>
                <a href="{{ route('home') }}#pagamento" class="hover:text-white">Pagamento</a>
                <a href="{{ route('home') }}#contato" class="hover:text-white">Contato</a>
                <a href="{{ route('home') }}#agendar" class="btn-primary btn-sm">Agendar agora</a>
            </nav>

            <button @click="open = !open" class="rounded-lg p-2 text-white md:hidden" aria-label="Abrir menu">
                <x-icon name="menu" x-show="!open"/>
                <x-icon name="x" x-show="open" x-cloak/>
            </button>
        </div>

        <nav x-show="open" x-collapse x-cloak class="border-t border-white/5 md:hidden" @click="open = false">
            <div class="flex flex-col gap-1 px-5 py-4 text-zinc-200">
                <a href="{{ route('home') }}#servicos" class="rounded-lg px-3 py-2.5 hover:bg-white/5">Serviços</a>
                <a href="{{ route('home') }}#como-funciona" class="rounded-lg px-3 py-2.5 hover:bg-white/5">Como funciona</a>
                <a href="{{ route('home') }}#pagamento" class="rounded-lg px-3 py-2.5 hover:bg-white/5">Pagamento</a>
                <a href="{{ route('home') }}#contato" class="rounded-lg px-3 py-2.5 hover:bg-white/5">Contato</a>
                <a href="{{ route('home') }}#agendar" class="btn-primary mt-2">Agendar agora</a>
            </div>
        </nav>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer id="contato" class="bg-ink-950 text-zinc-400">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 py-16 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <div class="flex items-center gap-2.5 text-white">
                    <x-logo class="size-11"/>
                    <span class="font-display font-semibold">{{ config('business.name') }}</span>
                </div>
                <p class="mt-4 max-w-sm text-sm leading-relaxed">Lavação e estética automotiva. {{ config('business.tagline') }}.</p>
                <div class="mt-6 flex gap-3">
                    <a href="{{ $whats }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-xl bg-white/5 text-white hover:bg-white/10" aria-label="WhatsApp"><x-icon name="whatsapp"/></a>
                    <a href="{{ $insta }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-xl bg-white/5 text-white hover:bg-white/10" aria-label="Instagram"><x-icon name="instagram"/></a>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-white">Contato</h3>
                <ul class="mt-4 space-y-3 text-sm">
                    <li><a href="{{ $whats }}" target="_blank" rel="noopener" class="flex items-center gap-2 hover:text-white"><x-icon name="phone" class="size-4"/> {{ preg_replace('/^55(\d{2})(\d{5})(\d{4})$/', '($1) $2-$3', config('business.whatsapp')) }}</a></li>
                    <li><a href="{{ $insta }}" target="_blank" rel="noopener" class="flex items-center gap-2 hover:text-white"><x-icon name="instagram" class="size-4"/> {{ '@'.config('business.instagram') }}</a></li>
                    @if (config('business.address'))
                        <li class="flex items-start gap-2"><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0"/> {{ config('business.address') }}{{ config('business.city') ? ' · '.config('business.city') : '' }}</li>
                    @endif
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-white">Horários</h3>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ([1 => 'Segunda a sexta', 6 => 'Sábado', 0 => 'Domingo'] as $day => $label)
                        @php($h = config('business.hours')[$day])
                        <li class="flex justify-between gap-4"><span>{{ $label }}</span><span class="text-zinc-300">{{ $h ? str_replace(':00', 'h', $h[0]).' às '.str_replace(':00', 'h', $h[1]) : 'Fechado' }}</span></li>
                    @endforeach
                </ul>
                <h3 class="mt-8 text-sm font-semibold text-white">Pagamento</h3>
                <ul class="mt-4 flex flex-wrap gap-2 text-sm">
                    @foreach (config('business.payment_methods') as $method)
                        <li class="flex items-center gap-1.5 rounded-lg bg-white/5 px-3 py-1.5 text-zinc-300"><x-icon :name="$method['icon']" class="size-4 text-brand-400"/> {{ $method['label'] }}</li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs">{{ config('business.payment_note') }}</p>
            </div>
        </div>
        <div class="border-t border-white/5">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-5 py-6 text-xs sm:flex-row sm:justify-between">
                <p>© {{ date('Y') }} {{ config('business.name') }}. Todos os direitos reservados.</p>
                <a href="{{ route('login') }}" class="hover:text-white">Área do administrador</a>
            </div>
        </div>
    </footer>

    {{-- Desktop: WhatsApp flutuante --}}
    <a href="{{ $whats }}" target="_blank" rel="noopener" aria-label="Falar no WhatsApp"
       class="fixed right-5 bottom-5 z-40 hidden size-14 place-items-center rounded-full bg-emerald-500 text-white shadow-xl shadow-emerald-500/30 transition hover:scale-105 lg:grid">
        <x-icon name="whatsapp" class="size-7"/>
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
                   class="grid size-12 shrink-0 place-items-center rounded-xl bg-emerald-500 text-white"><x-icon name="whatsapp" class="size-6"/></a>
                <a href="{{ route('home') }}#agendar" class="btn-primary h-12 flex-1 text-base"><x-icon name="calendar" class="size-5"/> Agendar horário</a>
            </div>
        </div>
    @else
        <a href="{{ $whats }}" target="_blank" rel="noopener" aria-label="Falar no WhatsApp"
           class="fixed right-4 bottom-4 z-40 grid size-14 place-items-center rounded-full bg-emerald-500 text-white shadow-xl shadow-emerald-500/30 lg:hidden">
            <x-icon name="whatsapp" class="size-7"/>
        </a>
    @endif
</body>
</html>
