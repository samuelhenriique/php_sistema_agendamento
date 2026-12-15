<x-layouts.site>
    @php
        $googleReviews = $google['reviews'] ?? [];
        $hasReviews = $googleReviews !== [] || $reviews->isNotEmpty();
        $ratingValue = $google['rating'] ?? ($reviews->isNotEmpty() ? $reviews->avg('rating') : null);
        $googleUrl = $google['url'] ?? config('negocio.google_url');
    @endphp

    {{-- Hero: no celular ocupa a tela toda (sem faixa clara aparecendo embaixo) --}}
    <section class="relative isolate flex min-h-svh flex-col overflow-hidden bg-ink-950 text-white lg:block lg:min-h-0">
        <div class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute -top-32 -right-32 size-[36rem] rounded-full bg-brand-600/25 blur-3xl lg:right-0 lg:size-[48rem]"></div>
            <div class="absolute -bottom-40 -left-40 size-[28rem] rounded-full bg-brand-800/30 blur-3xl"></div>
            <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-brand-500/40 to-transparent"></div>
        </div>

        <div class="mx-auto grid w-full max-w-6xl flex-1 items-center gap-12 px-5 pt-20 pb-8 sm:pt-28 sm:pb-10 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:pt-36 lg:pb-24">
            <div class="min-w-0">
                @if ($myAppointment)
                    {{-- Quem já agendou por este aparelho vê o próximo horário logo de cara --}}
                    <a href="{{ route('booking.show', $myAppointment) }}" class="entrada group mb-5 flex items-center gap-3 rounded-2xl bg-white/[0.06] p-3 pr-4 ring-1 ring-white/10 transition hover:bg-white/10 sm:mb-6 sm:max-w-md">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-brand-600 text-center leading-none text-white">
                            <span>
                                <span class="block font-display text-lg font-semibold">{{ $myAppointment->starts_at->format('d') }}</span>
                                <span class="mt-0.5 block text-[9px] font-medium tracking-wider text-brand-100 uppercase">{{ str_replace('.', '', $myAppointment->starts_at->translatedFormat('M')) }}</span>
                            </span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[11px] font-semibold tracking-wider text-brand-300 uppercase">Seu próximo horário</span>
                            <span class="block font-semibold text-white first-letter:uppercase">{{ $myAppointment->starts_at->isToday() ? 'hoje' : ($myAppointment->starts_at->isTomorrow() ? 'amanhã' : $myAppointment->starts_at->translatedFormat('l')) }}, às {{ $myAppointment->starts_at->format('H:i') }}</span>
                            <span class="block truncate text-xs text-zinc-400">{{ $myAppointment->services->pluck('name')->join(', ', ' e ') }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-1 text-sm font-medium text-brand-300 group-hover:text-white">Ver <x-icone name="arrow-right" class="size-4"/></span>
                    </a>
                @endif
                <div class="entrada flex flex-wrap items-center gap-2">
                    <p @class([
                        'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ring-1',
                        'bg-emerald-500/10 text-emerald-300 ring-emerald-400/20' => $openStatus['open'],
                        'bg-rose-500/10 text-rose-300 ring-rose-400/20' => ! $openStatus['open'],
                    ])>
                        <span class="relative flex size-2">
                            <span @class(['absolute inline-flex size-full animate-ping rounded-full opacity-60', 'bg-emerald-400' => $openStatus['open'], 'bg-rose-400' => ! $openStatus['open']])></span>
                            <span @class(['relative inline-flex size-2 rounded-full', 'bg-emerald-400' => $openStatus['open'], 'bg-rose-400' => ! $openStatus['open']])></span>
                        </span>
                        {{ $openStatus['text'] }}
                    </p>
                    @if ($ratingValue)
                        <a href="#avaliacoes" class="inline-flex items-center gap-1.5 rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium text-zinc-200 ring-1 ring-white/10 hover:bg-white/10">
                            <x-icone name="star" class="size-3.5 fill-current text-amber-400"/>
                            <strong class="text-white" data-contar="{{ $ratingValue }}" data-casas="1">{{ number_format($ratingValue, 1, ',', '') }}</strong>
                            @if ($google)<span class="text-zinc-400">· <span data-contar="{{ $google['total'] }}">{{ $google['total'] }}</span> no Google</span>@endif
                        </a>
                    @endif
                    @if ($place = config('negocio.city') ?: config('negocio.address'))
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium text-zinc-300 ring-1 ring-white/10">
                            <x-icone name="map-pin" class="size-3.5 text-brand-400"/> {{ $place }}
                        </span>
                    @endif
                </div>

                <h1 style="--i: 1" class="entrada mt-4 font-display text-[2.125rem] leading-[1.05] sm:mt-5 font-bold tracking-tight sm:text-6xl">
                    Cuidado em cada <span class="text-brand-400">detalhe</span> do seu carro.
                </h1>
                <p style="--i: 2" class="entrada mt-4 max-w-lg text-[15px] leading-relaxed text-zinc-400 sm:mt-5 sm:text-lg">
                    Lavação, higienização, polimento e vitrificação. Agende pelo celular em 1 minuto e pague só na entrega: Pix, cartão ou dinheiro.
                </p>

                <div style="--i: 3" class="entrada mt-7 flex gap-3 sm:mt-8">
                    <a href="#agendar" class="btn-primary btn-brilho h-14 flex-1 px-7 text-base sm:flex-none">
                        <x-icone name="calendar" class="size-5"/> Agendar horário
                    </a>
                    <a href="https://wa.me/{{ config('negocio.whatsapp') }}?text={{ rawurlencode(config('negocio.whatsapp_greeting')) }}" target="_blank" rel="noopener" aria-label="Chamar no WhatsApp" class="btn h-14 w-14 shrink-0 px-0 text-base text-white ring-1 ring-white/15 ring-inset hover:bg-white/5 sm:w-auto sm:px-7">
                        <x-marca name="whatsapp" class="size-6 text-emerald-400 sm:size-5"/> <span class="hidden sm:inline">Chamar no WhatsApp</span>
                    </a>
                </div>

                {{-- Atalhos: já abrem o agendamento com o serviço marcado. No celular correm em loop; no desktop viram grade. --}}
                <div style="--i: 4" class="entrada mt-8 sm:mt-10" x-data>
                    <p class="text-xs font-semibold tracking-[0.18em] text-zinc-500 uppercase">Mais procurados</p>
                    <div class="-mx-5 mt-2 overflow-hidden pt-1 pb-2 [mask-image:linear-gradient(to_right,transparent,black_1.25rem,black_calc(100%-1.25rem),transparent)] motion-reduce:overflow-x-auto sm:mx-0 sm:overflow-visible sm:[mask-image:none]">
                        <div class="flex w-max animate-marquee hover:[animation-play-state:paused] motion-reduce:animate-none motion-reduce:px-5 sm:grid sm:w-auto sm:animate-none sm:grid-cols-2 sm:gap-3">
                            @foreach ([false, true] as $clone)
                                @foreach ($popular as $service)
                                    <a href="#agendar" @click="$dispatch('book-service', { id: {{ $service->id }} })"
                                       @if ($clone) aria-hidden="true" tabindex="-1" @endif
                                       @class([
                                           'group mr-3 flex w-[17rem] shrink-0 items-center gap-3 rounded-2xl bg-white/[0.04] p-3.5 ring-1 ring-white/10 transition hover:bg-white/[0.07] hover:ring-brand-500/50 active:scale-[0.98] sm:mr-0 sm:w-auto',
                                           'motion-reduce:hidden sm:hidden' => $clone,
                                       ])>
                                        <span class="grid size-8 shrink-0 place-items-center text-brand-300"><x-icone :name="$service->icon" class="size-6"/></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-semibold">{{ $service->name }}</span>
                                            <span class="block text-xs text-zinc-400">{{ $service->priceLabel() }} · {{ $service->durationLabel() }}</span>
                                        </span>
                                        <x-icone name="arrow-right" class="size-4 shrink-0 text-zinc-500 transition group-hover:translate-x-0.5 group-hover:text-brand-300"/>
                                    </a>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Visual (desktop) --}}
            <div style="--i: 2" class="entrada relative hidden lg:block">
                <div class="absolute inset-10 rounded-full bg-brand-600/40 blur-3xl"></div>
                <x-emblema class="mx-auto my-6 size-[420px] drop-shadow-[0_25px_40px_rgba(0,0,0,0.55)]"/>

                <div class="absolute top-0 left-0 flex items-center gap-3 rounded-2xl bg-ink-900/90 px-4 py-3 shadow-xl ring-1 ring-white/10 backdrop-blur">
                    <span class="grid size-9 place-items-center rounded-lg bg-[#32BCAD]/15 text-[#32BCAD]"><x-marca name="pix" class="size-5"/></span>
                    <span class="text-sm leading-tight"><span class="block font-semibold">{{ config('negocio.payment_summary') }}</span><span class="text-xs text-zinc-400">pague só na entrega</span></span>
                </div>
                <div class="absolute right-0 bottom-0 flex items-center gap-3 rounded-2xl bg-ink-900/90 px-4 py-3 shadow-xl ring-1 ring-white/10 backdrop-blur">
                    <span class="grid size-9 place-items-center rounded-lg bg-emerald-500 text-white"><x-icone name="clock" class="size-5"/></span>
                    <span class="text-sm leading-tight"><span class="block font-semibold">Horários em tempo real</span><span class="text-xs text-zinc-400">sem esperar resposta</span></span>
                </div>
            </div>
        </div>

        {{-- Faixa de confiança --}}
        <div class="border-t border-white/5 bg-white/[0.02]">
            <ul class="mx-auto grid max-w-6xl grid-cols-3 gap-2 px-5 py-4 text-center text-[11px] leading-tight text-zinc-400 sm:text-sm">
                <li class="flex flex-col items-center gap-1.5 sm:flex-row sm:justify-center sm:gap-2"><x-icone name="money" class="size-5 text-brand-400"/> Paga só na entrega</li>
                <li class="flex flex-col items-center gap-1.5 sm:flex-row sm:justify-center sm:gap-2"><x-icone name="shield" class="size-5 text-brand-400"/> Produtos profissionais</li>
                @if ($zones->isNotEmpty())
                <li class="flex flex-col items-center gap-1.5 sm:flex-row sm:justify-center sm:gap-2"><x-icone name="car" class="size-5 text-brand-400"/> Leva e traz</li>
                @else
                <li class="flex flex-col items-center gap-1.5 sm:flex-row sm:justify-center sm:gap-2"><x-icone name="check-circle" class="size-5 text-brand-400"/> Confirmação no WhatsApp</li>
                @endif
            </ul>
        </div>
    </section>

    {{-- Serviços --}}
    @php
        $categoryBlurbs = [
            'lavagem' => 'O cuidado do dia a dia, por fora e por dentro.',
            'estetica' => 'Brilho de carro novo e proteção que dura.',
            'higienizacao' => 'Bancos, carpetes e teto limpos de verdade.',
            'adicionais' => 'Complementos para somar ao seu serviço.',
            'motos' => 'Lavação e polimento para a sua moto.',
        ];
        // Nomes curtos para as abas do celular.
        $categoryShort = ['lavagem' => 'Lavação', 'estetica' => 'Estética', 'higienizacao' => 'Higienização', 'adicionais' => 'Extras', 'motos' => 'Motos'];
    @endphp
    <section id="servicos" class="bg-zinc-50 pt-10 pb-12 sm:py-24" x-data="{ size: 'small', tab: @js($servicesByCategory->keys()->first()) }">
        <div class="mx-auto max-w-6xl px-5">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl" data-revelar>
                    <p class="eyebrow">Serviços</p>
                    <h2 class="mt-2 font-display text-[1.625rem] leading-tight font-semibold tracking-tight text-zinc-900 sm:mt-3 sm:text-4xl">Do dia a dia ao acabamento de vitrine</h2>
                    <p class="mt-4 hidden text-zinc-600 sm:block">Escolha o porte do carro para ver o preço. Dá para combinar vários serviços no mesmo agendamento.</p>
                </div>

                {{-- Porte: no desktop fica ao lado do título --}}
                <div class="hidden shrink-0 lg:block">
                    <p class="mb-2 text-xs font-medium text-zinc-500">Porte do carro</p>
                    <div class="grid grid-cols-3 gap-1 rounded-2xl bg-white p-1 ring-1 ring-zinc-200" role="radiogroup" aria-label="Porte do carro">
                        @foreach (\App\Models\Servico::carSizes() as $value => $s)
                            <button type="button" role="radio" @click="size = '{{ $value }}'; $dispatch('pick-size', '{{ $value }}')" :aria-checked="size === '{{ $value }}'"
                                    :class="size === '{{ $value }}' ? 'bg-ink-950 text-white shadow-sm' : 'text-zinc-600 hover:bg-zinc-100'"
                                    class="flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                                <x-icone name="car" class="{{ ['small' => 'size-4', 'medium' => 'size-[18px]', 'large' => 'size-5'][$value] ?? 'size-4' }}"/>
                                {{ $s['short'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Celular e tablet: porte e categorias ficam presos no topo enquanto a lista rola --}}
            <div class="sticky top-28 z-20 -mx-5 mt-5 bg-zinc-50/95 px-5 pt-2 pb-3 backdrop-blur md:top-16 lg:hidden">
                <div class="grid grid-cols-3 gap-1 rounded-xl bg-white p-1 ring-1 ring-zinc-200" role="radiogroup" aria-label="Porte do carro">
                    @foreach (\App\Models\Servico::carSizes() as $value => $s)
                        <button type="button" role="radio" @click="size = '{{ $value }}'; $dispatch('pick-size', '{{ $value }}')" :aria-checked="size === '{{ $value }}'"
                                :class="size === '{{ $value }}' ? 'bg-ink-950 text-white shadow-sm' : 'text-zinc-600'"
                                class="flex items-center justify-center gap-1.5 rounded-lg py-2 text-[13px] font-semibold transition">
                            <x-icone name="car" class="{{ ['small' => 'size-3.5', 'medium' => 'size-4', 'large' => 'size-[18px]'][$value] ?? 'size-4' }}"/>
                            {{ $s['short'] }}
                        </button>
                    @endforeach
                </div>
                <div class="-mx-5 mt-2.5 overflow-x-auto px-5 [mask-image:linear-gradient(to_right,black_85%,transparent)] [scrollbar-width:none]">
                    <div class="flex w-max gap-1.5" role="tablist" aria-label="Categorias de serviço">
                        @foreach ($servicesByCategory as $category => $items)
                            <button type="button" role="tab" @click="tab = '{{ $category }}'; $nextTick(() => { const top = $refs.list.getBoundingClientRect().top; if (top < 230) window.scrollBy({ top: top - 230 }) })" :aria-selected="tab === '{{ $category }}'"
                                    :class="tab === '{{ $category }}' ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-zinc-700 ring-zinc-200'"
                                    class="flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[13px] font-semibold whitespace-nowrap ring-1 transition">
                                {{ $categoryShort[$category] ?? (\App\Models\Servico::CATEGORIES[$category] ?? $category) }}
                                <span class="text-[11px] opacity-70">{{ $items->count() }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div x-ref="list" class="mt-1 lg:mt-16 lg:space-y-16">
                @foreach ($servicesByCategory as $category => $items)
                    <div x-show="tab === '{{ $category }}'" @if (! $loop->first) x-cloak @endif class="grid gap-3 lg:!grid lg:grid-cols-12 lg:gap-10">
                        <div class="lg:col-span-4 lg:pt-2">
                            <p class="hidden font-display text-sm font-semibold text-brand-600 lg:block">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</p>
                            <h3 class="sr-only lg:not-sr-only lg:mt-1 font-display text-xl font-semibold text-zinc-900 sm:text-2xl">{{ \App\Models\Servico::CATEGORIES[$category] ?? $category }}</h3>
                            @isset($categoryBlurbs[$category])
                                <p class="text-[13px] text-zinc-500 lg:mt-2 lg:text-sm">{{ $categoryBlurbs[$category] }}</p>
                            @endisset
                        </div>

                        <ul data-revelar-grupo class="divide-y divide-zinc-100 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-zinc-200/80 lg:col-span-8 lg:rounded-3xl">
                            @foreach ($items as $service)
                                <li x-data="{ info: false }" class="group relative transition hover:bg-zinc-50/80">
                                    <div class="flex items-center gap-3 py-3.5 pr-3 pl-4 sm:items-start sm:gap-5 sm:p-6 sm:pr-24">
                                        <span class="grid size-8 shrink-0 place-items-center text-brand-600 sm:mt-0.5">
                                            <x-icone :name="$service->icon" class="size-6 sm:size-7"/>
                                        </span>

                                        {{-- Celular: tocar no nome mostra a descrição --}}
                                        <button type="button" @click="info = ! info" :aria-expanded="info" class="min-w-0 flex-1 text-left sm:pointer-events-none">
                                            <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                                <span class="font-display text-[15px] leading-snug font-semibold text-zinc-900 sm:text-lg">{{ $service->name }}</span>
                                                @if ($category === 'estetica')
                                                    <span class="rounded-full bg-amber-50 px-1.5 py-px text-[10px] font-semibold text-amber-700 ring-1 ring-amber-200 sm:px-2 sm:py-0.5 sm:text-[11px]">Premium</span>
                                                @endif
                                            </span>
                                            <span class="mt-1 hidden text-sm leading-relaxed text-zinc-500 sm:block">{{ $service->description }}</span>
                                            <span class="mt-1 flex items-center gap-1 text-xs whitespace-nowrap text-zinc-400 sm:mt-2 sm:font-medium">
                                                <x-icone name="clock" class="size-3.5"/> {{ $service->durationLabel() }}
                                                <x-icone name="chevron-down" class="ml-0.5 size-3.5 text-brand-600 transition sm:hidden" ::class="info && 'rotate-180'"/>
                                                {{-- Celular: preço na mesma linha da duração, para o nome usar a largura toda --}}
                                                <span class="ml-auto pl-2 font-display text-[15px] font-semibold text-zinc-900 sm:hidden">
                                                    @if ($service->hasSizePricing())
                                                        @foreach ($service->priceTable() as $sz => $price)
                                                            <span x-show="size === '{{ $sz }}'" @if (! $loop->first) x-cloak @endif>{{ $price === null ? 'Sob consulta' : \App\Support\Dinheiro::format($price) }}</span>
                                                        @endforeach
                                                    @else
                                                        {{ $service->priceLabel() }}
                                                    @endif
                                                </span>
                                            </span>
                                        </button>

                                        <div class="hidden shrink-0 text-right sm:block sm:self-center">
                                            @if ($service->hasSizePricing())
                                                @foreach ($service->priceTable() as $sz => $price)
                                                    <p x-show="size === '{{ $sz }}'" @if (! $loop->first) x-cloak @endif
                                                       class="font-display text-base font-semibold whitespace-nowrap text-zinc-900 sm:text-xl">
                                                        {{ $price === null ? 'Sob consulta' : \App\Support\Dinheiro::format($price) }}
                                                    </p>
                                                @endforeach
                                                <p class="hidden text-[11px] text-zinc-400 lg:block" x-text="'carro ' + { small: 'pequeno', medium: 'médio', large: 'camionete' }[size]">carro pequeno</p>
                                            @else
                                                <p class="font-display text-base font-semibold whitespace-nowrap text-zinc-900 sm:text-xl">{{ $service->priceLabel() }}</p>
                                                <p class="hidden text-[11px] text-zinc-400 lg:block">qualquer porte</p>
                                            @endif
                                        </div>

                                        {{-- Agendar: botão redondo no celular; no desktop a linha inteira é clicável --}}
                                        <a href="#agendar" @click="$dispatch('book-service', { id: {{ $service->id }}, size: size })" aria-label="Agendar {{ mb_strtolower($service->name) }}"
                                           class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-600 text-white shadow-sm shadow-brand-600/30 active:scale-95 sm:absolute sm:inset-0 sm:size-auto sm:place-items-center sm:justify-end sm:rounded-none sm:bg-transparent sm:pr-6 sm:shadow-none">
                                            <x-icone name="plus" class="size-5 sm:hidden"/>
                                            <span class="hidden size-10 place-items-center rounded-full bg-zinc-100 text-zinc-500 transition group-hover:bg-brand-600 group-hover:text-white sm:grid"><x-icone name="arrow-right" class="size-4"/></span>
                                        </a>
                                    </div>
                                    <p x-show="info" x-collapse x-cloak class="pr-4 pb-4 pl-15 text-[13px] leading-relaxed text-zinc-500 sm:hidden">{{ $service->description }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($gallery->isNotEmpty())
        {{-- Antes e depois --}}
        <section id="resultados" class="bg-white py-12 sm:py-24" x-data="{ all: false }">
            <div class="mx-auto max-w-6xl px-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div data-revelar>
                        <p class="eyebrow">Resultados</p>
                        <h2 class="mt-2 font-display text-[1.625rem] font-semibold tracking-tight text-zinc-900 sm:mt-3 sm:text-4xl">Antes e depois</h2>
                        <p class="mt-3 max-w-xl text-zinc-600">Arraste para comparar. Carros de clientes, fotos reais.</p>
                    </div>
                    <a href="https://www.instagram.com/{{ config('negocio.instagram') }}/" target="_blank" rel="noopener" class="btn-ghost btn-sm"><x-icone name="instagram" class="size-4"/> Mais no Instagram</a>
                </div>

                <div data-revelar-grupo class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($gallery as $item)
                        <figure @if ($loop->index >= 4) x-show="all" x-cloak class="sm:!block" @endif>
                            <div class="relative aspect-[4/3] touch-pan-y overflow-hidden rounded-2xl bg-zinc-100 ring-1 ring-zinc-200 select-none" x-data="{ pos: 50 }">
                                <img src="{{ $item->afterUrl() }}" alt="{{ $item->title }}, depois" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
                                <img src="{{ $item->beforeUrl() }}" alt="{{ $item->title }}, antes" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover" :style="`clip-path: inset(0 ${100 - pos}% 0 0)`">
                                <span class="absolute top-3 left-3 rounded-md bg-black/60 px-2 py-0.5 text-xs font-medium text-white">Antes</span>
                                <span class="absolute top-3 right-3 rounded-md bg-brand-600 px-2 py-0.5 text-xs font-medium text-white">Depois</span>
                                <div class="pointer-events-none absolute inset-y-0 w-0.5 -translate-x-1/2 bg-white shadow" :style="`left: ${pos}%`">
                                    <span class="absolute top-1/2 left-1/2 grid size-9 -translate-1/2 place-items-center rounded-full bg-white text-zinc-700 shadow-lg">
                                        <x-icone name="arrow-left" class="size-3.5 -mr-1"/><x-icone name="arrow-right" class="size-3.5 -ml-1"/>
                                    </span>
                                </div>
                                <input type="range" min="0" max="100" x-model.number="pos" aria-label="Comparar antes e depois: {{ $item->title }}"
                                       class="absolute inset-0 size-full cursor-ew-resize opacity-0">
                            </div>
                            <figcaption class="mt-3 flex items-baseline justify-between gap-3">
                                <span class="font-medium text-zinc-900">{{ $item->title }}</span>
                                @if ($item->service)
                                    <a href="#agendar" @click="$dispatch('book-service', { id: {{ $item->service->id }} })" class="shrink-0 text-sm font-medium text-brand-700 hover:underline">Agendar {{ mb_strtolower($item->service->name) }}</a>
                                @endif
                            </figcaption>
                        </figure>
                    @endforeach
                </div>

                @if ($gallery->count() > 4)
                    <div class="mt-8 text-center sm:hidden" x-show="!all">
                        <button type="button" @click="all = true" class="btn-ghost">Ver mais resultados ({{ $gallery->count() - 4 }})</button>
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if ($hasReviews || $googleUrl)
        {{-- Avaliações: as do Google (via API) primeiro, depois as cadastradas no painel --}}
        <section id="avaliacoes" class="overflow-hidden bg-zinc-50 py-12 sm:py-24">
            <div class="mx-auto max-w-6xl px-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div data-revelar>
                        <p class="eyebrow">Avaliações</p>
                        <h2 class="mt-2 font-display text-[1.625rem] leading-tight font-semibold tracking-tight text-zinc-900 sm:mt-3 sm:text-4xl">Quem já cuidou do carro com a gente</h2>
                        @if ($ratingValue)
                            <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-zinc-600">
                                <span class="flex text-amber-400">@for ($i = 1; $i <= 5; $i++)<x-icone name="star" :class="$i <= round($ratingValue) ? 'size-5 fill-current' : 'size-5 text-zinc-300'"/>@endfor</span>
                                <span><strong class="text-zinc-900" data-contar="{{ $ratingValue }}" data-casas="1">{{ number_format($ratingValue, 1, ',', '') }}</strong>
                                    @if ($google) · <span data-contar="{{ $google['total'] }}">{{ $google['total'] }}</span> {{ $google['total'] === 1 ? 'avaliação' : 'avaliações' }} no Google @else de média @endif</span>
                            </p>
                        @endif
                    </div>
                    @if ($googleUrl)
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ $googleUrl }}" target="_blank" rel="noopener" class="btn-ghost btn-sm bg-white"><x-icone name="external" class="size-4"/> Ver todas no Google</a>
                            <a href="{{ \App\Services\AvaliacoesGoogle::reviewUrl() }}" target="_blank" rel="noopener" class="btn-dark btn-sm"><x-icone name="star" class="size-4"/> Avaliar no Google</a>
                        </div>
                    @endif
                </div>

                @if ($hasReviews)
                    <div data-revelar x-data="reviewCarousel" @mouseenter="pause()" @mouseleave="resume()" @touchstart.passive="pause()" @touchend.passive="resume(6000)" @focusin="pause()" @focusout="resume()"
                         x-ref="track" class="-mx-5 mt-6 sm:mt-10 flex snap-x snap-mandatory scroll-px-5 gap-4 overflow-x-auto px-5 pb-4 [scrollbar-width:none] sm:mx-0 sm:scroll-px-0 sm:px-0">
                        @foreach ($googleReviews as $r)
                            <figure class="card flex w-[85%] shrink-0 snap-start flex-col p-6 sm:w-[calc(50%-0.5rem)] lg:w-[calc((100%-2rem)/3)]">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="flex text-amber-400">@for ($i = 1; $i <= 5; $i++)<x-icone name="star" :class="$i <= $r['rating'] ? 'size-4 fill-current' : 'size-4 text-zinc-300'"/>@endfor</span>
                                    <span class="text-xs text-zinc-400">{{ $r['when'] }}</span>
                                </div>
                                <blockquote class="mt-4 line-clamp-6 flex-1 leading-relaxed text-zinc-700">“{{ $r['text'] }}”</blockquote>
                                <figcaption class="mt-5 flex items-center gap-3 border-t border-zinc-100 pt-4">
                                    @if ($r['photo'])
                                        <img src="{{ $r['photo'] }}" alt="" referrerpolicy="no-referrer" loading="lazy" class="size-9 rounded-full object-cover">
                                    @else
                                        <span class="grid size-9 place-items-center rounded-full bg-ink-950 font-display text-sm font-semibold text-brand-400">{{ mb_strtoupper(mb_substr($r['author'], 0, 1)) }}</span>
                                    @endif
                                    <span class="min-w-0">
                                        @if ($r['profile'])
                                            <a href="{{ $r['profile'] }}" target="_blank" rel="noopener nofollow" class="block truncate font-medium text-zinc-900 hover:underline">{{ $r['author'] }}</a>
                                        @else
                                            <span class="block truncate font-medium text-zinc-900">{{ $r['author'] }}</span>
                                        @endif
                                        <span class="block text-xs text-zinc-500">via Google</span>
                                    </span>
                                </figcaption>
                            </figure>
                        @endforeach
                        @foreach ($reviews as $review)
                            <figure class="card flex w-[85%] shrink-0 snap-start flex-col p-6 sm:w-[calc(50%-0.5rem)] lg:w-[calc((100%-2rem)/3)]">
                                <span class="flex text-amber-400">
                                    @for ($i = 1; $i <= 5; $i++)<x-icone name="star" :class="$i <= $review->rating ? 'size-4 fill-current' : 'size-4 text-zinc-300'"/>@endfor
                                </span>
                                <blockquote class="mt-4 flex-1 leading-relaxed text-zinc-700">“{{ $review->body }}”</blockquote>
                                <figcaption class="mt-5 flex items-center gap-3 border-t border-zinc-100 pt-4">
                                    <span class="grid size-9 place-items-center rounded-full bg-ink-950 font-display text-sm font-semibold text-brand-400">{{ mb_strtoupper(mb_substr($review->author, 0, 1)) }}</span>
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-zinc-900">{{ $review->author }}</span>
                                        <span class="block text-xs text-zinc-500">via {{ $review->sourceLabel() }}</span>
                                    </span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                    @if ($googleReviews !== [])
                        <p class="mt-2 text-right text-xs text-zinc-400">Avaliações do Google, exibidas como publicadas.</p>
                    @endif
                @else
                    <div class="mt-10 flex flex-col items-center gap-4 rounded-2xl bg-white p-8 text-center ring-1 ring-zinc-200 sm:flex-row sm:text-left">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-500"><x-icone name="star" class="size-6 fill-current"/></span>
                        <div class="flex-1">
                            <p class="font-semibold text-zinc-900">Já cuidou do carro com a gente?</p>
                            <p class="mt-1 text-sm text-zinc-600">Conta como foi no Google. Sua avaliação ajuda muito quem está escolhendo onde levar o carro.</p>
                        </div>
                        <a href="{{ \App\Services\AvaliacoesGoogle::reviewUrl() }}" target="_blank" rel="noopener" class="btn-dark shrink-0"><x-icone name="star" class="size-4"/> Deixar minha avaliação</a>
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if (config('negocio.address'))
        @include('partials.localizacao')
    @endif

    {{-- Como funciona + pagamento, resumidos logo antes do agendamento --}}
    <section id="pagamento" class="bg-ink-950 py-10 text-white sm:py-14">
        <div class="mx-auto max-w-6xl px-5">
            <ul data-revelar-grupo class="grid gap-6 sm:grid-cols-2 sm:gap-8 xl:grid-cols-3">
                <li class="flex gap-4">
                    <span class="shrink-0 -mt-0.5 text-brand-400"><x-icone name="calendar" class="size-6"/></span>
                    <div>
                        <p class="font-semibold">Agende em 1 minuto</p>
                        <p class="mt-1 text-sm leading-relaxed text-zinc-400">Só aparecem os horários em que dá tempo de fazer tudo o que você escolheu.</p>
                    </div>
                </li>
                <li class="flex gap-4">
                    <span class="shrink-0 -mt-0.5 text-emerald-400"><x-marca name="whatsapp" class="size-6"/></span>
                    <div>
                        <p class="font-semibold">Confirmação no WhatsApp</p>
                        <p class="mt-1 text-sm leading-relaxed text-zinc-400">Você recebe um código e fala direto com a gente se precisar mudar algo.</p>
                    </div>
                </li>
                <li class="flex gap-4 sm:col-span-2 xl:col-span-1">
                    <span class="shrink-0 -mt-0.5 text-zinc-200"><x-icone name="money" class="size-6"/></span>
                    <div>
                        <p class="font-semibold">Paga só na entrega</p>
                        <p class="mt-1 text-sm leading-relaxed text-zinc-400">Nada é cobrado agora. Na entrega do carro:</p>
                        <div class="mt-3 flex flex-nowrap items-center gap-x-4">
                            @foreach (config('negocio.payment_methods') as $value => $method)
                                <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-medium whitespace-nowrap text-zinc-200">
                                    <x-logo-pagamento :method="$value" size="sm" tone="dark"/> {{ $method['label'] }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </section>

    {{-- Agendamento --}}
    @php
        $step = 1;
        if ($errors->any()) {
            $step = $errors->has('vehicle_size') || $errors->has('services') || $errors->has('services.*') || $errors->has('delivery_zone_id') ? 1 : ($errors->hasAny(['date', 'time']) ? 2 : 3);
        }
        $bookingConfig = [
            'services' => $bookingServices,
            'hours' => config('negocio.hours'),
            'maxDaysAhead' => config('negocio.max_days_ahead'),
            'today' => today()->toDateString(),
            // Hora da loja agora (minutos desde 0h): apaga "hoje" quando não cabe mais nenhum serviço.
            'nowMinutes' => now()->hour * 60 + now()->minute,
            'minNotice' => config('negocio.min_notice'),
            'slotInterval' => config('negocio.slot_interval'),
            'closedDates' => $closedDates,
            'sizes' => config('negocio.vehicle_sizes'),
            'availabilityUrl' => route('availability'),
            'step' => $step,
            'old' => [
                'services' => old('services', []),
                'vehicle_size' => old('vehicle_size'),
                'date' => old('date'),
                'time' => old('time'),
                'phone' => old('phone'),
                'plate' => old('plate'),
                'payment_method' => old('payment_method'),
                'pickup' => old('pickup'),
                'delivery_zone_id' => old('delivery_zone_id'),
            ],
            'paymentMethods' => collect(config('negocio.payment_methods'))->map(fn ($m) => $m['label']),
            'zones' => $bookingZones,
            'pickupBuffer' => config('negocio.pickup_buffer'),
        ];
    @endphp
    <section id="agendar" class="bg-white pt-8 pb-28 sm:bg-zinc-50 sm:py-24">
        <div class="mx-auto max-w-6xl px-5" x-data="booking(@js($bookingConfig))"
             @book-service.window="preselect($event.detail.id, $event.detail.size)"
             @pick-size.window="size = $event.detail"
             x-intersect:enter.margin.-20%="inView = true; $store.ui.bookingVisible = true"
             x-intersect:leave.margin.-20%="inView = false; $store.ui.bookingVisible = false">
            <div class="mx-auto max-w-2xl text-center" data-revelar>
                <p class="eyebrow">Agendamento online</p>
                <h2 class="mt-2 font-display text-[1.625rem] font-semibold sm:mt-3 sm:text-3xl tracking-tight text-zinc-900 sm:text-4xl">Agende seu horário</h2>
            </div>

            {{-- Passos --}}
            <ol x-ref="top" class="sticky top-16 z-20 -mx-5 mt-4 flex items-center justify-between gap-2 bg-white/95 px-5 py-3 text-sm backdrop-blur sm:static sm:mx-auto sm:mt-10 sm:max-w-xl sm:bg-transparent sm:p-0 sm:backdrop-blur-none">
                @foreach (['Serviços', 'Data e horário', 'Seus dados'] as $i => $label)
                    <li class="flex flex-1 items-center gap-2 {{ $i < 2 ? 'after:h-px after:flex-1 after:bg-zinc-200' : '' }}">
                        <button type="button" @click="goTo({{ $i + 1 }})" class="flex items-center gap-2"
                                :class="step > {{ $i + 1 }} ? 'cursor-pointer' : 'cursor-default'">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full text-xs font-semibold transition"
                                  :class="step > {{ $i + 1 }} ? 'bg-brand-600 text-white' : (step === {{ $i + 1 }} ? 'bg-ink-950 text-white' : 'bg-white text-zinc-400 ring-1 ring-zinc-200')">
                                <template x-if="step > {{ $i + 1 }}"><x-icone name="check" class="animar-check size-4"/></template>
                                <template x-if="step <= {{ $i + 1 }}"><span>{{ $i + 1 }}</span></template>
                            </span>
                            <span class="text-[13px] font-semibold whitespace-nowrap sm:inline sm:text-sm sm:font-medium" :class="[step === {{ $i + 1 }} ? 'inline' : 'hidden', step >= {{ $i + 1 }} ? 'text-zinc-900' : 'text-zinc-400']">{{ $label }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>

            <form x-ref="form" method="POST" action="{{ route('booking.store') }}" @submit="submit($event)" class="mt-2 grid grid-cols-1 gap-6 sm:mt-10 lg:grid-cols-[minmax(0,1fr)_340px]">
                @csrf
                <template x-for="id in selected" :key="id"><input type="hidden" name="services[]" :value="id"></template>
                <input type="hidden" name="vehicle_size" :value="size">
                <input type="hidden" name="date" :value="date">
                <input type="hidden" name="time" :value="time">
                <input type="hidden" name="pickup" :value="pickup ? 1 : 0">
                <input type="hidden" name="delivery_zone_id" :value="pickup ? zoneId : ''">

                <div class="min-w-0 sm:rounded-2xl sm:bg-white sm:p-8 sm:ring-1 sm:ring-zinc-200/80" :data-direcao="direcao">
                    @if ($errors->any())
                        <div class="mb-6 rounded-xl bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-rose-200">
                            <p class="font-semibold">Confira os dados abaixo:</p>
                            <ul class="mt-1 list-inside list-disc">
                                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Passo 1: serviços --}}
                    <div x-show="step === 1" x-transition:enter="passo-transicao" x-transition:enter-start="passo-inicio">
                        <h3 class="font-display text-lg font-semibold text-zinc-900">Qual o seu veículo?</h3>
                        <p class="mt-1 text-sm text-zinc-500">O preço de alguns serviços muda conforme o tamanho.</p>
                        <div class="mt-4 grid grid-cols-4 gap-1.5 sm:gap-3">
                            @foreach (config('negocio.vehicle_sizes') as $value => $s)
                                <button type="button" @click="size = '{{ $value }}'"
                                        class="flex flex-col items-center gap-1 rounded-xl px-2 py-3 text-center ring-1 transition sm:py-4"
                                        :class="size === '{{ $value }}' ? 'bg-brand-50/60 ring-2 ring-brand-600' : 'ring-zinc-200 hover:ring-zinc-300'">
                                    <x-icone :name="$value === 'moto' ? 'moto' : 'car'" class="{{ ['small' => 'size-5', 'medium' => 'size-6', 'large' => 'size-7'][$value] ?? 'size-6' }}" ::class="size === '{{ $value }}' ? 'text-brand-600' : 'text-zinc-400'"/>
                                    <span class="text-sm leading-tight font-semibold text-zinc-900"><span class="sm:hidden">{{ $s['short'] }}</span><span class="hidden sm:inline">{{ $s['label'] }}</span></span>
                                    <span class="hidden text-xs text-zinc-500 sm:block">{{ $s['hint'] }}</span>
                                </button>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-zinc-500 sm:hidden" x-show="size" x-text="sizes[size]?.hint"></p>

                        <h3 class="mt-8 font-display text-lg font-semibold text-zinc-900">Quais serviços você quer?</h3>
                        <p class="mt-1 text-sm text-zinc-500">Pode escolher mais de um.</p>

                        <div class="mt-4 grid gap-2.5 sm:mt-6 sm:grid-cols-2 sm:gap-3">
                            <template x-for="service in visibleServices" :key="service.id">
                                <button type="button" @click="toggle(service.id)" :aria-pressed="isSelected(service.id)"
                                        class="flex items-start gap-3 rounded-2xl p-4 text-left ring-1 transition active:scale-[0.99]"
                                        :class="isSelected(service.id) ? 'bg-brand-50/60 ring-2 ring-brand-500' : 'bg-white ring-zinc-200 hover:ring-zinc-300'">
                                    {{-- Ícone do serviço, sem fundo (mesmo estilo da lista de serviços) --}}
                                    <svg class="mt-0.5 size-6 shrink-0 transition" :class="isSelected(service.id) ? 'text-brand-600' : 'text-zinc-400'"
                                         xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                                         x-html="service.iconPaths"></svg>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-start justify-between gap-3">
                                            <span class="font-semibold leading-snug text-zinc-900" x-text="service.name"></span>
                                            <span class="grid size-5 shrink-0 place-items-center rounded-full ring-1 transition"
                                                  :class="isSelected(service.id) ? 'bg-brand-600 text-white ring-brand-600' : 'ring-zinc-300'">
                                                <x-icone name="check" class="animar-check size-3.5" x-show="isSelected(service.id)"/>
                                            </span>
                                        </span>
                                        <span x-show="service.description" class="mt-1 line-clamp-2 block text-xs leading-relaxed text-zinc-500" x-text="service.description"></span>
                                        <span class="mt-2.5 flex items-end justify-between gap-3">
                                            <span class="inline-flex items-center gap-1 rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium text-zinc-600">
                                                <x-icone name="clock" class="size-3"/> <span x-text="minutes(service.duration)"></span>
                                            </span>
                                            <span class="text-right leading-tight"><span x-show="fromPrice(service)" class="block text-[11px] text-zinc-500">a partir de</span><span class="font-display font-semibold text-zinc-900" x-text="priceText(service)" :class="priceOf(service) === null && 'text-sm font-medium text-zinc-400'"></span></span>
                                        </span>
                                    </span>
                                </button>
                            </template>
                        </div>

                        @if ($zones->isNotEmpty())
                            {{-- Leva e traz --}}
                            <div class="mt-5 rounded-xl ring-1 transition" :class="pickup ? 'bg-brand-50/60 ring-2 ring-brand-500' : 'ring-zinc-200'">
                                <label class="flex cursor-pointer items-center gap-4 p-4">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-lg transition" :class="pickup ? 'bg-brand-600 text-white' : 'bg-zinc-100 text-zinc-500'">
                                        <x-icone name="car" class="size-5"/>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-zinc-900">Leva e traz</span>
                                        <span class="block text-xs text-zinc-500">A gente busca e devolve o carro no seu endereço. A partir de {{ \App\Support\Dinheiro::format($zones->min('fee_cents')) }}.</span>
                                    </span>
                                    <input type="checkbox" x-model="pickup" class="peer sr-only">
                                    <span class="relative h-7 w-12 shrink-0 rounded-full transition" :class="pickup ? 'bg-brand-600' : 'bg-zinc-300'">
                                        <span class="absolute top-1 left-1 size-5 rounded-full bg-white shadow transition" :class="pickup && 'translate-x-5'"></span>
                                    </span>
                                </label>
                                <div x-show="pickup" x-collapse x-cloak class="px-4 pb-4">
                                    <label for="delivery_zone_id" class="field-label">Seu bairro</label>
                                    <select id="delivery_zone_id" x-model="zoneId" class="field">
                                        <option value="">Escolha o bairro</option>
                                        <template x-for="z in zones" :key="z.id">
                                            <option :value="z.id" x-text="`${z.name} · ${z.fee ? '+ ' + money(z.fee) : 'grátis'}`"></option>
                                        </template>
                                    </select>
                                    <p class="mt-2 text-xs text-zinc-500">Seu bairro não está na lista? <a href="https://wa.me/{{ config('negocio.whatsapp') }}?text={{ rawurlencode('Olá! Vocês fazem leva e traz no meu bairro?') }}" target="_blank" rel="noopener" class="font-medium text-brand-700 underline">Pergunte no WhatsApp</a>.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Passo 2: data e horário --}}
                    <div x-show="step === 2" x-cloak x-transition:enter="passo-transicao" x-transition:enter-start="passo-inicio">
                        <h3 class="font-display text-lg font-semibold text-zinc-900">Quando fica bom para você?</h3>
                        <p class="mt-1 text-sm text-zinc-500">Mostramos só os horários em que dá tempo de fazer <span x-text="minutes(duration)"></span> de serviço.</p>

                        {{-- Dia: título + calendário do mês; embaixo, a semana (seg a dom) com setas --}}
                        <div class="mt-5 flex items-center justify-between gap-3 sm:mt-6">
                            <p class="text-sm font-semibold text-zinc-900">Escolha o dia</p>
                            <button type="button" @click="toggleCalendar()" class="flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium ring-1 transition sm:text-sm"
                                    :class="calOpen ? 'bg-ink-950 text-white ring-ink-950' : 'text-zinc-700 ring-zinc-200 hover:ring-zinc-400'">
                                <x-icone name="calendar" class="size-4"/> <span x-text="calOpen ? 'Ver semana' : 'Ver mês'"></span>
                            </button>
                        </div>

                        <div x-show="!calOpen" class="mt-3 hidden items-center justify-between rounded-xl bg-zinc-50 p-1 ring-1 ring-zinc-100 sm:flex">
                            <button type="button" @click="shiftWeek(-1)" :disabled="!canPrevWeek" class="grid size-9 place-items-center rounded-lg text-zinc-600 transition hover:bg-white hover:shadow-xs disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:shadow-none" aria-label="Semana anterior"><x-icone name="arrow-left" class="size-4"/></button>
                            <p class="text-center leading-tight">
                                <span class="block text-sm font-semibold text-zinc-900" x-text="weekLabel"></span>
                                <span class="block text-[11px] text-zinc-500" x-show="weekLabel !== weekRange" x-text="weekRange"></span>
                            </p>
                            <button type="button" @click="shiftWeek(1)" :disabled="!canNextWeek" class="grid size-9 place-items-center rounded-lg text-zinc-600 transition hover:bg-white hover:shadow-xs disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:shadow-none" aria-label="Próxima semana"><x-icone name="arrow-right" class="size-4"/></button>
                        </div>

                        {{-- Celular: faixa com todos os dias para deslizar --}}
                        <div x-show="!calOpen" x-ref="strip" class="-mx-5 mt-3 overflow-x-auto px-5 pt-1 pb-2 [mask-image:linear-gradient(to_right,black_85%,transparent)] [scrollbar-width:none] sm:hidden"
                             x-effect="date && $nextTick(() => centerDay($refs.strip, date))">
                            <div class="flex w-max gap-2">
                                <template x-for="day in stripDays" :key="day.iso">
                                    <button type="button" @click="pickDate(day.iso)" :disabled="!day.pickable" :data-iso="day.iso" :title="day.reason"
                                            class="relative flex w-[3.75rem] shrink-0 flex-col items-center rounded-2xl py-2.5 ring-1 transition"
                                            :class="date === day.iso ? 'bg-ink-950 text-white ring-ink-950' : (day.pickable ? 'bg-white text-zinc-900 ring-zinc-200' : 'text-zinc-300 ring-zinc-100')">
                                        <span class="text-[11px] font-medium capitalize" :class="date === day.iso ? 'text-zinc-400' : (day.pickable ? 'text-zinc-500' : '')" x-text="day.today ? 'Hoje' : day.weekday"></span>
                                        <span class="text-lg leading-tight font-semibold" x-text="day.num"></span>
                                        <span class="text-[10px] uppercase" :class="date === day.iso ? 'text-zinc-400' : 'text-zinc-400'" x-text="day.month"></span>
                                        <span x-show="day.reason" class="absolute top-1.5 right-1.5 size-1.5 rounded-full bg-rose-400"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div x-show="!calOpen" class="mt-2 hidden grid-cols-7 gap-1 sm:grid sm:gap-2">
                            <template x-for="day in week" :key="day.iso">
                                <button type="button" @click="pickDate(day.iso)" :disabled="!day.pickable"
                                        :title="day.past ? 'Data passada' : (day.reason || (day.today && !day.pickable && hours[today.getDay()] ? 'Não dá mais tempo hoje' : (!day.pickable ? 'Fechado' : '')))"
                                        class="relative flex flex-col items-center rounded-xl py-2.5 ring-1 transition sm:py-3"
                                        :class="date === day.iso ? 'bg-ink-950 text-white ring-ink-950' : (day.pickable ? 'ring-zinc-200 hover:ring-brand-500' : 'cursor-not-allowed text-zinc-300 ring-zinc-100')">
                                    <span class="text-[11px] capitalize" :class="date === day.iso ? 'text-zinc-400' : (day.pickable ? 'text-zinc-500' : '')" x-text="day.weekday"></span>
                                    <span class="mt-0.5 text-base font-semibold" :class="day.past && 'line-through'" x-text="day.num"></span>
                                    <span x-show="day.reason && !day.past" class="absolute top-1 right-1 size-1.5 rounded-full bg-rose-400"></span>
                                    <span x-show="day.today" class="absolute bottom-1 size-1 rounded-full" :class="date === day.iso ? 'bg-brand-400' : 'bg-brand-600'"></span>
                                </button>
                            </template>
                        </div>

                        <div x-show="calOpen" x-collapse x-cloak>
                            <div class="mt-3 rounded-2xl p-3 ring-1 ring-zinc-200 sm:p-4">
                                <div class="flex items-center justify-between">
                                    <button type="button" @click="shiftMonth(-1)" :disabled="!canPrevMonth" class="grid size-9 place-items-center rounded-lg text-zinc-600 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-30" aria-label="Mês anterior"><x-icone name="arrow-left" class="size-4"/></button>
                                    <p class="text-sm font-semibold text-zinc-900 first-letter:uppercase" x-text="calTitle"></p>
                                    <button type="button" @click="shiftMonth(1)" :disabled="!canNextMonth" class="grid size-9 place-items-center rounded-lg text-zinc-600 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-30" aria-label="Próximo mês"><x-icone name="arrow-right" class="size-4"/></button>
                                </div>
                                <div class="mt-2 grid grid-cols-7 text-center text-[11px] font-medium text-zinc-400 uppercase">
                                    @foreach (['S', 'T', 'Q', 'Q', 'S', 'S', 'D'] as $d)<span class="py-1">{{ $d }}</span>@endforeach
                                </div>
                                <div class="grid grid-cols-7 gap-1">
                                    <template x-for="(cell, i) in calCells" :key="i">
                                        <div class="aspect-square">
                                            <button type="button" x-show="cell" @click="pickDate(cell.iso)" :disabled="!cell?.pickable" :title="cell?.reason ?? ''"
                                                    class="relative size-full rounded-lg text-sm transition"
                                                    :class="cell && date === cell.iso ? 'bg-ink-950 font-semibold text-white' : (cell?.pickable ? 'font-medium text-zinc-900 hover:bg-brand-50' : 'cursor-not-allowed text-zinc-300')">
                                                <span x-text="cell?.num"></span>
                                                <span x-show="cell?.today" class="absolute bottom-1 left-1/2 size-1 -translate-x-1/2 rounded-full bg-brand-600"></span>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <p class="mt-3 text-center text-xs text-zinc-500">Agendamos até {{ config('negocio.max_days_ahead') }} dias à frente. Dias apagados: passados, feriados ou folgas.</p>
                            </div>
                        </div>


                        <div class="mt-5 sm:mt-6">
                            <p x-show="!date" class="rounded-xl bg-zinc-50 p-6 text-center text-sm text-zinc-500">Escolha um dia para ver os horários.</p>
                            <div x-show="date && (loadingSlots || autoPicking)" class="grid grid-cols-4 gap-2 sm:grid-cols-5">
                                <template x-for="i in 12"><div class="h-11 animate-pulse rounded-xl bg-zinc-100 sm:h-12"></div></template>
                            </div>
                            <p x-show="slotsError" x-text="slotsError" class="text-sm text-rose-600"></p>
                            <template x-if="date && !loadingSlots && !autoPicking && !slotsError">
                                <div>
                                    <p class="mb-3 text-sm font-medium text-zinc-700 first-letter:uppercase" x-text="dateLabel"></p>
                                    <p x-show="closed" class="rounded-xl bg-zinc-50 p-6 text-center text-sm text-zinc-500" x-text="closedReason ? closedReason + '. Não abrimos nesse dia.' : 'Não abrimos nesse dia.'"></p>
                                    <p x-show="!closed && availableCount === 0" class="rounded-xl bg-amber-50 p-6 text-center text-sm text-amber-800">Sem horários livres para esse dia. Tente outra data.</p>
                                    <div x-show="!closed && availableCount > 0" class="space-y-4">
                                        <template x-for="[period, list] in slotGroups" :key="period">
                                            <div>
                                                <p class="mb-2 flex items-center gap-2 text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">
                                                    <span x-text="period"></span>
                                                    <span class="h-px flex-1 bg-zinc-100"></span>
                                                    <span class="font-medium tracking-normal normal-case" x-text="list.filter((s) => s.available).length + ' livres'"></span>
                                                </p>
                                                <div class="grid grid-cols-4 gap-2 sm:grid-cols-5">
                                                    <template x-for="slot in list" :key="slot.time">
                                                        <button type="button" @click="time = slot.time; stepError = ''" :disabled="!slot.available"
                                                                class="h-11 rounded-xl text-sm font-medium tabular-nums ring-1 transition active:scale-95 sm:h-12"
                                                                :class="time === slot.time ? 'bg-brand-600 text-white shadow-md shadow-brand-600/25 ring-brand-600' : (slot.available ? 'bg-white text-zinc-900 ring-zinc-200 hover:ring-brand-500' : 'cursor-not-allowed text-zinc-300 line-through ring-zinc-100')"
                                                                x-text="slot.time"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Passo 3: dados --}}
                    <div x-show="step === 3" x-cloak x-transition:enter="passo-transicao" x-transition:enter-start="passo-inicio">
                        {{-- Resumo do que está sendo agendado (celular; no desktop fica na lateral) --}}
                        <div class="mb-7 overflow-hidden rounded-2xl bg-ink-950 text-white lg:hidden">
                            <div class="p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white/10 text-center leading-none">
                                            <span>
                                                <span class="block font-display text-lg font-semibold" x-text="date ? date.slice(8, 10) : ''"></span>
                                                <span class="block text-[9px] font-medium tracking-wider text-zinc-400 uppercase" x-text="date ? new Date(date + 'T12:00').toLocaleDateString('pt-BR', { month: 'short' }).replace('.', '') : ''"></span>
                                            </span>
                                        </span>
                                        <div class="leading-tight">
                                            <p class="text-[11px] font-semibold tracking-wider text-brand-300 uppercase">Seu horário</p>
                                            <p class="mt-1 font-semibold first-letter:uppercase" x-text="dateLabel"></p>
                                            <p class="mt-0.5 text-sm text-zinc-400"><span x-text="time"></span> · <span x-text="minutes(duration)"></span></p>
                                        </div>
                                    </div>
                                    <button type="button" @click="goTo(2)" class="shrink-0 rounded-lg px-2 py-1 text-xs font-medium text-brand-300 ring-1 ring-white/15">Alterar</button>
                                </div>
                                <div class="mt-4 border-t border-white/10 pt-3">
                                    <div class="flex items-center justify-between">
                                        <p class="text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">Serviços</p>
                                        <button type="button" @click="goTo(1)" class="text-xs font-medium text-brand-300">Alterar</button>
                                    </div>
                                    <ul class="mt-2 space-y-1.5 text-sm">
                                        <template x-for="s in chosen" :key="s.id">
                                            <li class="flex justify-between gap-3"><span class="truncate text-zinc-300" x-text="s.name"></span><span class="shrink-0 tabular-nums" x-text="money(priceOf(s))"></span></li>
                                        </template>
                                        <li class="flex justify-between gap-3" x-show="zone" x-cloak><span class="truncate text-zinc-300" x-text="'Leva e traz · ' + (zone?.name ?? '')"></span><span class="shrink-0" x-text="fee ? money(fee) : 'grátis'"></span></li>
                                    </ul>
                                </div>
                            </div>
                            <div class="flex items-baseline justify-between bg-white/5 px-4 py-3">
                                <span class="text-sm text-zinc-400">Total <span class="text-xs">· pago na entrega</span></span>
                                <span class="font-display text-xl font-semibold" data-total x-text="money(total)"></span>
                            </div>
                        </div>

                        <h3 class="font-display text-lg font-semibold text-zinc-900">Seus dados</h3>
                        <p class="mt-1 text-sm text-zinc-500">Usamos só para confirmar o agendamento. <a href="{{ route('privacy') }}" target="_blank" class="font-medium text-brand-600 underline underline-offset-2 hover:text-brand-500">Ver política de privacidade</a></p>
                        <div class="mt-6 grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="name" class="field-label">Nome completo</label>
                                <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" autocapitalize="words" enterkeyhint="next" class="field" placeholder="Como podemos te chamar?" :required="step === 3">
                                @error('name')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="phone" class="field-label">WhatsApp</label>
                                <input id="phone" type="tel" name="phone" x-model="phone" @input="maskPhone()" @blur="phoneTouched = true" :aria-invalid="phoneError ? 'true' : 'false'" :class="phoneError && '!ring-2 !ring-rose-400'" inputmode="tel" autocomplete="tel-national" enterkeyhint="next" class="field" placeholder="(48) 99999-9999" :required="step === 3">
                                <p x-show="phoneError" x-cloak x-text="phoneError" class="field-error" role="alert"></p>
                                @error('phone')<p x-show="!phoneError" class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="vehicle_model" class="field-label">Modelo do carro</label>
                                <input id="vehicle_model" name="vehicle_model" value="{{ old('vehicle_model') }}" autocapitalize="words" enterkeyhint="next" class="field" placeholder="Ex.: Honda Civic 2020" :required="step === 3">
                                @error('vehicle_model')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="plate" class="field-label">Placa <span class="font-normal text-zinc-400">(opcional)</span></label>
                                <input id="plate" name="plate" x-model="plate" @input="maskPlate()" autocapitalize="characters" autocomplete="off" enterkeyhint="done" class="field uppercase" placeholder="ABC1D23">
                                @error('plate')<p class="field-error">{{ $message }}</p>@enderror
                            </div>

                            <fieldset id="pagamento-escolha" class="sm:col-span-2">
                                <legend class="field-label">Como prefere pagar? <span class="font-normal text-zinc-400">(na hora, na entrega)</span></legend>
                                <div class="grid grid-cols-3 gap-2 sm:gap-3">
                                    @foreach (config('negocio.payment_methods') as $value => $method)
                                        <label class="flex cursor-pointer flex-col items-center gap-2 rounded-xl p-3 text-center ring-1 transition sm:flex-row sm:gap-3 sm:p-4 sm:text-left"
                                               :class="paymentMethod === '{{ $value }}' ? 'bg-brand-50/60 ring-2 ring-brand-600' : (paymentError ? 'ring-rose-300 hover:ring-rose-400' : 'ring-zinc-200 hover:ring-zinc-300')">
                                            <input type="radio" name="payment_method" value="{{ $value }}" x-model="paymentMethod" @change="paymentError = false" class="sr-only">
                                            <x-logo-pagamento :method="$value" size="sm"/>
                                            <span class="min-w-0">
                                                <span class="block font-semibold text-zinc-900">{{ $method['label'] }}</span>
                                                <span class="hidden text-xs text-zinc-500 sm:block">{{ $method['hint'] }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('payment_method')<p class="field-error" x-show="!paymentMethod">{{ $message }}</p>@enderror
                                <p class="field-error" x-show="paymentError && !paymentMethod" x-cloak>Escolha como prefere pagar.</p>
                            </fieldset>

                            {{-- Endereço: obrigatório só no leva e traz --}}
                            <div class="sm:col-span-2" x-show="pickup" x-cloak>
                                <label for="address" class="field-label">Endereço para buscar o carro</label>
                                <input id="address" name="address" value="{{ old('address') }}" :required="pickup" :disabled="!pickup" autocomplete="street-address" class="field" placeholder="Rua, número e complemento">
                                <p class="mt-1.5 text-xs text-zinc-500" x-show="zone" x-text="'Bairro: ' + (zone?.name ?? '') + ' · taxa ' + (fee ? money(fee) : 'grátis')"></p>
                                @error('address')<p class="field-error">{{ $message }}</p>@enderror
                            </div>

                            {{-- Opcionais: recolhidos para o formulário ficar curto no celular --}}
                            <div class="sm:col-span-2" x-data="{ more: {{ old('email') || old('notes') || $errors->hasAny(['email', 'notes']) ? 'true' : 'false' }} }">
                                <button type="button" @click="more = !more" x-show="!more"
                                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-zinc-300 py-3 text-sm font-medium text-zinc-600 hover:border-zinc-400 hover:text-zinc-900">
                                    <x-icone name="plus" class="size-4"/> Adicionar e-mail ou observação
                                </button>
                                <div x-show="more" x-collapse class="grid gap-5 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label for="email" class="field-label">E-mail <span class="font-normal text-zinc-400">(opcional)</span></label>
                                        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" inputmode="email" class="field" placeholder="voce@email.com">
                                        @error('email')<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="notes" class="field-label">Observações</label>
                                        <textarea id="notes" name="notes" rows="3" class="field" placeholder="Algo que a gente precise saber sobre o carro?">{{ old('notes') }}</textarea>
                                        @error('notes')<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p x-show="stepError" x-text="stepError" x-cloak class="mt-6 text-sm font-medium text-rose-600"></p>

                    {{-- Navegação (desktop) --}}
                    <div class="mt-8 hidden items-center justify-between gap-3 border-t border-zinc-100 pt-6 lg:flex">
                        <button type="button" @click="back()" x-show="step > 1" x-cloak class="btn-ghost"><x-icone name="arrow-left" class="size-4"/> Voltar</button>
                        <span x-show="step === 1"></span>
                        <button type="button" @click="next()" x-show="step < 3" class="btn-dark">Continuar <x-icone name="arrow-right" class="size-4"/></button>
                        <button type="submit" x-show="step === 3" x-cloak :disabled="submitting" class="btn-primary">
                            <span x-show="!submitting">Confirmar agendamento</span>
                            <span x-show="submitting">Enviando…</span>
                        </button>
                    </div>
                </div>

                {{-- Barra fixa (celular): total + próximo passo sempre ao alcance do polegar --}}
                <div x-show="inView" x-cloak
                     x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
                     class="fixed inset-x-0 bottom-0 z-40 border-t border-zinc-200 bg-white/95 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-8px_30px_rgba(0,0,0,0.08)] backdrop-blur lg:hidden">
                    <div class="mx-auto flex max-w-xl items-center gap-3">
                        <button type="button" @click="back()" x-show="step > 1" class="grid size-12 shrink-0 place-items-center rounded-xl text-zinc-700 ring-1 ring-zinc-200" aria-label="Voltar">
                            <x-icone name="arrow-left" class="size-5"/>
                        </button>
                        <div class="min-w-0 flex-1 leading-tight">
                            <p class="font-display text-lg font-semibold text-zinc-900"><span data-total x-text="money(total)"></span></p>
                            <p class="truncate text-xs" :class="stepError ? 'font-medium text-rose-600' : 'text-zinc-500'"
                               x-text="stepError ? stepError : !size ? 'Escolha o porte do carro' : !chosen.length ? 'Escolha um serviço' : (time ? dateShort + ' · ' + time : chosen.length + (chosen.length > 1 ? ' serviços · ' : ' serviço · ') + minutes(duration))"></p>
                        </div>
                        <button type="button" @click="next()" x-show="step < 3" class="btn-dark h-12 px-6 text-base" :class="(step === 1 && !chosen.length) || (step === 2 && !time) ? 'opacity-50' : ''">
                            Continuar
                        </button>
                        <button type="submit" x-show="step === 3" :disabled="submitting" class="btn-primary h-12 px-6 text-base">
                            <span x-show="!submitting">Confirmar</span>
                            <span x-show="submitting">Enviando…</span>
                        </button>
                    </div>
                </div>

                {{-- Resumo (desktop) --}}
                <aside class="hidden lg:sticky lg:top-24 lg:block lg:self-start">
                    <div class="overflow-hidden rounded-2xl bg-ink-950 text-white">
                        <div class="p-6">
                            <h3 class="font-display font-semibold">Resumo</h3>
                            <ul class="mt-4 space-y-2.5 text-sm" x-show="chosen.length">
                                <template x-for="s in chosen" :key="s.id">
                                    <li class="flex justify-between gap-3"><span class="text-zinc-300" x-text="s.name"></span><span x-text="money(priceOf(s))"></span></li>
                                </template>
                                <li class="flex justify-between gap-3" x-show="zone" x-cloak><span class="text-zinc-300" x-text="'Leva e traz · ' + (zone?.name ?? '')"></span><span x-text="fee ? money(fee) : 'grátis'"></span></li>
                            </ul>
                            <p class="mt-4 text-sm text-zinc-500" x-show="!chosen.length">Nenhum serviço escolhido ainda.</p>

                            <div class="mt-5 space-y-2 border-t border-white/10 pt-5 text-sm" x-show="date || duration">
                                <p class="flex items-center gap-2 text-zinc-300" x-show="duration"><x-icone name="clock" class="size-4 text-brand-400"/> <span x-text="minutes(duration) + (pickup ? ' reservados' : ' de serviço')"></span></p>
                                <p class="flex items-center gap-2 text-zinc-300 first-letter:uppercase" x-show="date"><x-icone name="calendar" class="size-4 text-brand-400"/> <span><span x-text="dateLabel"></span><span x-show="time" x-text="' às ' + time"></span></span></p>
                            </div>
                            <p class="mt-5 flex items-center gap-2 border-t border-white/10 pt-5 text-sm text-zinc-300" x-show="step === 3 && paymentMethod" x-cloak>
                                <x-icone name="money" class="size-4 text-brand-400"/> <span x-text="paymentLabel + ', na hora'"></span>
                            </p>
                        </div>
                        <div class="flex items-baseline justify-between bg-white/5 px-6 py-5">
                            <span class="text-sm text-zinc-400">Total</span>
                            <span class="font-display text-2xl font-semibold" data-total x-text="money(total)"></span>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-2xl bg-white p-4 ring-1 ring-zinc-200">
                        @foreach (config('negocio.payment_methods') as $value => $method)
                            <x-logo-pagamento :method="$value" size="sm"/>
                        @endforeach
                        <span class="ml-auto text-xs text-zinc-500">pago na hora</span>
                    </div>
                    <p class="mt-3 px-2 text-xs leading-relaxed text-zinc-500">Nada é cobrado no agendamento. Valores de polimento e vitrificação podem variar conforme o estado da pintura.</p>
                </aside>
            </form>
        </div>
    </section>

</x-layouts.site>
