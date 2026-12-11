<x-layouts.site>
    {{-- Hero --}}
    <section class="relative isolate overflow-hidden bg-ink-950 text-white">
        <div class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute -top-32 -right-32 size-[36rem] rounded-full bg-brand-600/25 blur-3xl lg:right-0 lg:size-[48rem]"></div>
            <div class="absolute -bottom-40 -left-40 size-[28rem] rounded-full bg-brand-800/30 blur-3xl"></div>
            <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-brand-500/40 to-transparent"></div>
        </div>

        <div class="mx-auto grid max-w-6xl items-center gap-12 px-5 pt-24 pb-10 sm:pt-28 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:pt-36 lg:pb-24">
            <div class="min-w-0">
                <p @class([
                    'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ring-1',
                    'bg-emerald-500/10 text-emerald-300 ring-emerald-400/20' => $openStatus['open'],
                    'bg-white/5 text-zinc-300 ring-white/10' => ! $openStatus['open'],
                ])>
                    <span class="relative flex size-2">
                        @if ($openStatus['open'])<span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>@endif
                        <span @class(['relative inline-flex size-2 rounded-full', 'bg-emerald-400' => $openStatus['open'], 'bg-zinc-500' => ! $openStatus['open']])></span>
                    </span>
                    {{ $openStatus['text'] }}
                </p>

                <h1 class="mt-5 font-display text-[2.5rem] leading-[1.05] font-bold tracking-tight sm:text-6xl">
                    Cuidado em cada <span class="text-brand-400">detalhe</span> do seu carro.
                </h1>
                <p class="mt-5 max-w-lg text-base leading-relaxed text-zinc-400 sm:text-lg">
                    Lavação, higienização, polimento e vitrificação. Agende pelo celular em 1 minuto e pague só na entrega: Pix, cartão ou dinheiro.
                </p>

                <div class="mt-8 grid gap-3 sm:flex">
                    <a href="#agendar" class="btn-primary h-14 px-7 text-base">
                        <x-icon name="calendar" class="size-5"/> Agendar horário
                    </a>
                    <a href="https://wa.me/{{ config('business.whatsapp') }}" target="_blank" rel="noopener" class="btn h-14 px-7 text-base text-white ring-1 ring-white/15 ring-inset hover:bg-white/5">
                        <x-brand name="whatsapp" class="size-5 text-emerald-400"/> Chamar no WhatsApp
                    </a>
                </div>

                {{-- Atalhos: já abrem o agendamento com o serviço marcado. No celular correm em loop; no desktop viram grade. --}}
                <div class="mt-10" x-data>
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
                                        <span class="grid size-8 shrink-0 place-items-center text-brand-300"><x-icon :name="$service->icon" class="size-6"/></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-semibold">{{ $service->name }}</span>
                                            <span class="block text-xs text-zinc-400">{{ $service->priceLabel() }} · {{ $service->durationLabel() }}</span>
                                        </span>
                                        <x-icon name="arrow-right" class="size-4 shrink-0 text-zinc-500 transition group-hover:translate-x-0.5 group-hover:text-brand-300"/>
                                    </a>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Visual (desktop) --}}
            <div class="relative hidden lg:block">
                <div class="absolute inset-10 rounded-full bg-brand-600/40 blur-3xl"></div>
                <img src="{{ asset('images/logo-emblema.webp') }}" alt="{{ config('business.name') }}" width="580" height="580"
                     class="relative mx-auto my-6 size-[420px] drop-shadow-[0_25px_40px_rgba(0,0,0,0.55)]">

                <div class="absolute top-0 left-0 flex items-center gap-3 rounded-2xl bg-ink-900/90 px-4 py-3 shadow-xl ring-1 ring-white/10 backdrop-blur">
                    <span class="grid size-9 place-items-center rounded-lg bg-[#32BCAD]/15 text-[#32BCAD]"><x-brand name="pix" class="size-5"/></span>
                    <span class="text-sm leading-tight"><span class="block font-semibold">{{ config('business.payment_summary') }}</span><span class="text-xs text-zinc-400">pague só na entrega</span></span>
                </div>
                <div class="absolute right-0 bottom-0 flex items-center gap-3 rounded-2xl bg-ink-900/90 px-4 py-3 shadow-xl ring-1 ring-white/10 backdrop-blur">
                    <span class="grid size-9 place-items-center rounded-lg bg-emerald-500 text-white"><x-icon name="clock" class="size-5"/></span>
                    <span class="text-sm leading-tight"><span class="block font-semibold">Horários em tempo real</span><span class="text-xs text-zinc-400">sem esperar resposta</span></span>
                </div>
            </div>
        </div>

        {{-- Faixa de confiança --}}
        <div class="border-t border-white/5 bg-white/[0.02]">
            <ul class="mx-auto grid max-w-6xl grid-cols-3 gap-2 px-5 py-4 text-center text-[11px] leading-tight text-zinc-400 sm:text-sm">
                <li class="flex flex-col items-center gap-1.5 sm:flex-row sm:justify-center sm:gap-2"><x-icon name="money" class="size-5 text-brand-400"/> Paga só na entrega</li>
                <li class="flex flex-col items-center gap-1.5 sm:flex-row sm:justify-center sm:gap-2"><x-icon name="shield" class="size-5 text-brand-400"/> Produtos profissionais</li>
                @if ($zones->isNotEmpty())
                <li class="flex flex-col items-center gap-1.5 sm:flex-row sm:justify-center sm:gap-2"><x-icon name="car" class="size-5 text-brand-400"/> Leva e traz</li>
                @else
                <li class="flex flex-col items-center gap-1.5 sm:flex-row sm:justify-center sm:gap-2"><x-icon name="check-circle" class="size-5 text-brand-400"/> Confirmação no WhatsApp</li>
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
        ];
    @endphp
    <section id="servicos" class="bg-zinc-50 py-16 sm:py-24" x-data="{ size: 'small' }">
        <div class="mx-auto max-w-6xl px-5">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <p class="eyebrow">Serviços</p>
                    <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-zinc-900 sm:text-4xl">Do dia a dia ao acabamento de vitrine</h2>
                    <p class="mt-4 text-zinc-600">Escolha o porte do carro para ver o preço. Dá para combinar vários serviços no mesmo agendamento.</p>
                </div>

                <div class="shrink-0">
                    <p class="mb-2 text-xs font-medium text-zinc-500">Porte do carro</p>
                    <div class="grid grid-cols-3 gap-1 rounded-2xl bg-white p-1 ring-1 ring-zinc-200" role="radiogroup" aria-label="Porte do carro">
                        @foreach (config('business.vehicle_sizes') as $value => $s)
                            <button type="button" role="radio" @click="size = '{{ $value }}'" :aria-checked="size === '{{ $value }}'"
                                    :class="size === '{{ $value }}' ? 'bg-ink-950 text-white shadow-sm' : 'text-zinc-600 hover:bg-zinc-100'"
                                    class="flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold transition sm:px-4">
                                <x-icon name="car" class="{{ ['small' => 'size-4', 'medium' => 'size-[18px]', 'large' => 'size-5'][$value] ?? 'size-4' }}"/>
                                {{ $s['short'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="mt-12 space-y-12 sm:mt-16 sm:space-y-16">
                @foreach ($servicesByCategory as $category => $items)
                    <div class="grid gap-5 lg:grid-cols-12 lg:gap-10">
                        <div class="lg:col-span-4 lg:pt-2">
                            <p class="font-display text-sm font-semibold text-brand-600">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</p>
                            <h3 class="mt-1 font-display text-xl font-semibold text-zinc-900 sm:text-2xl">{{ \App\Models\Service::CATEGORIES[$category] ?? $category }}</h3>
                            @isset($categoryBlurbs[$category])
                                <p class="mt-2 text-sm text-zinc-500">{{ $categoryBlurbs[$category] }}</p>
                            @endisset
                        </div>

                        <ul class="divide-y divide-zinc-100 overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-zinc-200/80 lg:col-span-8">
                            @foreach ($items as $service)
                                <li>
                                    <a href="#agendar" @click="$dispatch('book-service', { id: {{ $service->id }}, size: size })"
                                       class="group grid grid-cols-[auto_1fr] items-start gap-x-4 gap-y-3 p-5 transition hover:bg-zinc-50/80 sm:grid-cols-[auto_1fr_auto] sm:items-center sm:gap-x-5 sm:p-6">
                                        <span class="grid size-8 shrink-0 place-items-center text-brand-600 transition group-hover:text-brand-500 sm:mt-0.5 sm:self-start">
                                            <x-icon :name="$service->icon" class="size-7"/>
                                        </span>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                <h4 class="font-display text-base font-semibold text-zinc-900 sm:text-lg">{{ $service->name }}</h4>
                                                @if ($category === 'estetica')
                                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-amber-200">Premium</span>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-sm leading-relaxed text-zinc-500">{{ $service->description }}</p>
                                            <p class="mt-2 flex items-center gap-1 text-xs font-medium text-zinc-400">
                                                <x-icon name="clock" class="size-3.5"/> {{ $service->durationLabel() }}
                                            </p>
                                        </div>

                                        <div class="col-start-2 flex items-center justify-between gap-3 border-t border-zinc-100 pt-3 sm:col-start-auto sm:justify-end sm:gap-5 sm:border-0 sm:pt-0">
                                            <div class="sm:text-right">
                                                @if ($service->hasSizePricing())
                                                    @foreach ($service->priceTable() as $sz => $price)
                                                        <p x-show="size === '{{ $sz }}'" @if (! $loop->first) x-cloak @endif
                                                           class="font-display text-lg font-semibold whitespace-nowrap text-zinc-900 sm:text-xl">
                                                            {{ $price === null ? 'Sob consulta' : \App\Support\Money::format($price) }}
                                                        </p>
                                                    @endforeach
                                                    <p class="text-[11px] text-zinc-400" x-text="'carro ' + { small: 'pequeno', medium: 'médio', large: 'camionete' }[size]">carro pequeno</p>
                                                @else
                                                    <p class="font-display text-lg font-semibold whitespace-nowrap text-zinc-900 sm:text-xl">{{ $service->priceLabel() }}</p>
                                                    <p class="text-[11px] text-zinc-400">qualquer porte</p>
                                                @endif
                                            </div>
                                            <span class="hidden size-10 place-items-center rounded-full bg-zinc-100 text-zinc-500 transition group-hover:bg-brand-600 group-hover:text-white sm:grid" aria-hidden="true">
                                                <x-icon name="arrow-right" class="size-4"/>
                                            </span>
                                            <span class="text-xs font-semibold text-brand-600 sm:hidden">Agendar →</span>
                                        </div>
                                    </a>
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
        <section id="resultados" class="bg-white py-16 sm:py-24" x-data="{ all: false }">
            <div class="mx-auto max-w-6xl px-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow">Resultados</p>
                        <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-zinc-900 sm:text-4xl">Antes e depois</h2>
                        <p class="mt-3 max-w-xl text-zinc-600">Arraste para comparar. Carros de clientes, fotos reais.</p>
                    </div>
                    <a href="https://www.instagram.com/{{ config('business.instagram') }}/" target="_blank" rel="noopener" class="btn-ghost btn-sm"><x-icon name="instagram" class="size-4"/> Mais no Instagram</a>
                </div>

                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($gallery as $item)
                        <figure @if ($loop->index >= 4) x-show="all" x-cloak class="sm:!block" @endif>
                            <div class="relative aspect-[4/3] touch-pan-y overflow-hidden rounded-2xl bg-zinc-100 ring-1 ring-zinc-200 select-none" x-data="{ pos: 50 }">
                                <img src="{{ $item->afterUrl() }}" alt="{{ $item->title }}, depois" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
                                <img src="{{ $item->beforeUrl() }}" alt="{{ $item->title }}, antes" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover" :style="`clip-path: inset(0 ${100 - pos}% 0 0)`">
                                <span class="absolute top-3 left-3 rounded-md bg-black/60 px-2 py-0.5 text-xs font-medium text-white">Antes</span>
                                <span class="absolute top-3 right-3 rounded-md bg-brand-600 px-2 py-0.5 text-xs font-medium text-white">Depois</span>
                                <div class="pointer-events-none absolute inset-y-0 w-0.5 -translate-x-1/2 bg-white shadow" :style="`left: ${pos}%`">
                                    <span class="absolute top-1/2 left-1/2 grid size-9 -translate-1/2 place-items-center rounded-full bg-white text-zinc-700 shadow-lg">
                                        <x-icon name="arrow-left" class="size-3.5 -mr-1"/><x-icon name="arrow-right" class="size-3.5 -ml-1"/>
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

    {{-- Como funciona + diferenciais --}}
    <section id="como-funciona" class="py-16 sm:py-24">
        <div class="mx-auto grid max-w-6xl gap-16 px-5 lg:grid-cols-2">
            <div>
                <p class="eyebrow">Como funciona</p>
                <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-zinc-900 sm:text-4xl">Três passos e o horário é seu</h2>
                <ol class="mt-10 space-y-8">
                    @foreach ([
                        ['Escolha os serviços', 'Combine lavagem, higienização, polimento e o que mais precisar. O valor e o tempo aparecem na hora.'],
                        ['Pegue um horário livre', 'A agenda mostra só os horários em que dá tempo de fazer tudo o que você escolheu.'],
                        ['Receba a confirmação', 'Você recebe um código do agendamento e fala direto com a gente pelo WhatsApp.'],
                    ] as $i => [$t, $d])
                        <li class="flex gap-5">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-ink-950 font-display text-sm font-semibold text-brand-400">{{ $i + 1 }}</span>
                            <div>
                                <h3 class="font-semibold text-zinc-900">{{ $t }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-zinc-600">{{ $d }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    ['shield', 'Cuidado com a pintura', 'Técnicas e produtos certos para cada superfície, sem riscar nem manchar.'],
                    ['leaf', 'Produtos de qualidade', 'Linha profissional, com produtos biodegradáveis sempre que possível.'],
                    ['clock', 'Pontualidade', 'Você sabe quanto tempo leva antes de agendar, e a gente cumpre.'],
                    ['user', 'Atendimento de perto', 'Cada carro é tratado como se fosse nosso, do início ao fim.'],
                ] as [$icon, $t, $d])
                    <div class="card p-6">
                        <span class="block text-brand-600"><x-icon :name="$icon" class="size-7"/></span>
                        <h3 class="mt-4 font-semibold text-zinc-900">{{ $t }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-zinc-600">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @php
        $googleReviews = $google['reviews'] ?? [];
        $hasReviews = $googleReviews !== [] || $reviews->isNotEmpty();
        $ratingValue = $google['rating'] ?? ($reviews->isNotEmpty() ? $reviews->avg('rating') : null);
        $googleUrl = $google['url'] ?? config('business.google_url');
    @endphp
    @if ($hasReviews || $googleUrl)
        {{-- Avaliações: as do Google (via API) primeiro, depois as cadastradas no painel --}}
        <section id="avaliacoes" class="overflow-hidden bg-zinc-50 py-16 sm:py-24">
            <div class="mx-auto max-w-6xl px-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow">Avaliações</p>
                        <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-zinc-900 sm:text-4xl">Quem já cuidou do carro com a gente</h2>
                        @if ($ratingValue)
                            <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-zinc-600">
                                <span class="flex text-amber-400">@for ($i = 1; $i <= 5; $i++)<x-icon name="star" :class="$i <= round($ratingValue) ? 'size-5 fill-current' : 'size-5 text-zinc-300'"/>@endfor</span>
                                <span><strong class="text-zinc-900">{{ number_format($ratingValue, 1, ',', '') }}</strong>
                                    @if ($google) · {{ $google['total'] }} {{ $google['total'] === 1 ? 'avaliação' : 'avaliações' }} no Google @else de média @endif</span>
                            </p>
                        @endif
                    </div>
                    @if ($googleUrl)
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ $googleUrl }}" target="_blank" rel="noopener" class="btn-ghost btn-sm bg-white"><x-icon name="external" class="size-4"/> Ver todas no Google</a>
                            <a href="{{ \App\Services\GoogleReviews::reviewUrl() }}" target="_blank" rel="noopener" class="btn-dark btn-sm"><x-icon name="star" class="size-4"/> Avaliar no Google</a>
                        </div>
                    @endif
                </div>

                @if ($hasReviews)
                    <div class="-mx-5 mt-10 flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-4 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 lg:grid-cols-3">
                        @foreach ($googleReviews as $r)
                            <figure class="card flex w-[85%] shrink-0 snap-center flex-col p-6 sm:w-auto">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="flex text-amber-400">@for ($i = 1; $i <= 5; $i++)<x-icon name="star" :class="$i <= $r['rating'] ? 'size-4 fill-current' : 'size-4 text-zinc-300'"/>@endfor</span>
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
                            <figure class="card flex w-[85%] shrink-0 snap-center flex-col p-6 sm:w-auto">
                                <span class="flex text-amber-400">
                                    @for ($i = 1; $i <= 5; $i++)<x-icon name="star" :class="$i <= $review->rating ? 'size-4 fill-current' : 'size-4 text-zinc-300'"/>@endfor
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
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-500"><x-icon name="star" class="size-6 fill-current"/></span>
                        <div class="flex-1">
                            <p class="font-semibold text-zinc-900">Já cuidou do carro com a gente?</p>
                            <p class="mt-1 text-sm text-zinc-600">Conta como foi no Google. Sua avaliação ajuda muito quem está escolhendo onde levar o carro.</p>
                        </div>
                        <a href="{{ \App\Services\GoogleReviews::reviewUrl() }}" target="_blank" rel="noopener" class="btn-dark shrink-0"><x-icon name="star" class="size-4"/> Deixar minha avaliação</a>
                    </div>
                @endif
            </div>
        </section>
    @endif


    {{-- Pagamento --}}
    <section id="pagamento" class="bg-ink-950 py-14 text-white sm:py-20">
        <div class="mx-auto grid max-w-6xl gap-8 px-5 sm:gap-10">
            <div>
                <p class="eyebrow text-brand-400">Pagamento</p>
                <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight sm:text-4xl">Você só paga quando o carro estiver pronto</h2>
                <p class="mt-4 max-w-xl text-zinc-400">Nada é cobrado no agendamento. O pagamento é feito na hora, na entrega do carro.</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-3 sm:gap-4">
                @foreach (config('business.payment_methods') as $value => $method)
                    <div class="flex flex-col gap-4 rounded-2xl bg-white/[0.04] p-5 ring-1 ring-white/10 sm:p-6">
                        <x-payment-logo :method="$value" size="lg" tone="dark"/>
                        <div>
                            <p class="font-display text-lg font-semibold">{{ $method['label'] }}</p>
                            <p class="text-sm text-zinc-400">{{ $method['hint'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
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
            'hours' => config('business.hours'),
            'maxDaysAhead' => config('business.max_days_ahead'),
            'today' => today()->toDateString(),
            // Hora da loja agora (minutos desde 0h): apaga "hoje" quando não cabe mais nenhum serviço.
            'nowMinutes' => now()->hour * 60 + now()->minute,
            'minNotice' => config('business.min_notice'),
            'slotInterval' => config('business.slot_interval'),
            'closedDates' => $closedDates,
            'sizes' => config('business.vehicle_sizes'),
            'availabilityUrl' => route('availability'),
            'step' => $step,
            'old' => [
                'services' => old('services', []),
                'vehicle_size' => old('vehicle_size'),
                'date' => old('date'),
                'time' => old('time'),
                'phone' => old('phone'),
                'plate' => old('plate'),
                'payment_method' => old('payment_method', 'pix'),
                'pickup' => old('pickup'),
                'delivery_zone_id' => old('delivery_zone_id'),
            ],
            'paymentMethods' => collect(config('business.payment_methods'))->map(fn ($m) => $m['label']),
            'zones' => $bookingZones,
            'pickupBuffer' => config('business.pickup_buffer'),
        ];
    @endphp
    <section id="agendar" class="bg-zinc-50 pt-14 pb-28 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-5" x-data="booking(@js($bookingConfig))"
             @book-service.window="preselect($event.detail.id, $event.detail.size)"
             x-intersect:enter.margin.-20%="inView = true; $store.ui.bookingVisible = true"
             x-intersect:leave.margin.-20%="inView = false; $store.ui.bookingVisible = false">
            <div class="mx-auto max-w-2xl text-center">
                <p class="eyebrow">Agendamento online</p>
                <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-zinc-900 sm:text-4xl">Agende seu horário</h2>
            </div>

            {{-- Passos --}}
            <ol x-ref="top" class="mx-auto mt-8 flex max-w-xl items-center justify-between gap-2 text-sm sm:mt-10">
                @foreach (['Serviços', 'Data e horário', 'Seus dados'] as $i => $label)
                    <li class="flex flex-1 items-center gap-2 {{ $i < 2 ? 'after:h-px after:flex-1 after:bg-zinc-200' : '' }}">
                        <button type="button" @click="goTo({{ $i + 1 }})" class="flex items-center gap-2"
                                :class="step > {{ $i + 1 }} ? 'cursor-pointer' : 'cursor-default'">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full text-xs font-semibold transition"
                                  :class="step > {{ $i + 1 }} ? 'bg-brand-600 text-white' : (step === {{ $i + 1 }} ? 'bg-ink-950 text-white' : 'bg-white text-zinc-400 ring-1 ring-zinc-200')">
                                <template x-if="step > {{ $i + 1 }}"><x-icon name="check" class="size-4"/></template>
                                <template x-if="step <= {{ $i + 1 }}"><span>{{ $i + 1 }}</span></template>
                            </span>
                            <span class="hidden font-medium sm:inline" :class="step >= {{ $i + 1 }} ? 'text-zinc-900' : 'text-zinc-400'">{{ $label }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>

            <form method="POST" action="{{ route('booking.store') }}" @submit="submit($event)" class="mt-6 grid grid-cols-1 gap-6 sm:mt-10 lg:grid-cols-[minmax(0,1fr)_340px]">
                @csrf
                <template x-for="id in selected" :key="id"><input type="hidden" name="services[]" :value="id"></template>
                <input type="hidden" name="vehicle_size" :value="size">
                <input type="hidden" name="date" :value="date">
                <input type="hidden" name="time" :value="time">
                <input type="hidden" name="pickup" :value="pickup ? 1 : 0">
                <input type="hidden" name="delivery_zone_id" :value="pickup ? zoneId : ''">

                <div class="card min-w-0 p-4 sm:p-8">
                    @if ($errors->any())
                        <div class="mb-6 rounded-xl bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-rose-200">
                            <p class="font-semibold">Confira os dados abaixo:</p>
                            <ul class="mt-1 list-inside list-disc">
                                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Passo 1: serviços --}}
                    <div x-show="step === 1">
                        <h3 class="font-display text-lg font-semibold text-zinc-900">Qual o porte do carro?</h3>
                        <p class="mt-1 text-sm text-zinc-500">O preço de alguns serviços muda conforme o tamanho.</p>
                        <div class="mt-4 grid grid-cols-3 gap-2 sm:gap-3">
                            @foreach (config('business.vehicle_sizes') as $value => $s)
                                <button type="button" @click="size = '{{ $value }}'"
                                        class="flex flex-col items-center gap-1 rounded-xl px-2 py-3 text-center ring-1 transition sm:py-4"
                                        :class="size === '{{ $value }}' ? 'bg-brand-50/60 ring-2 ring-brand-600' : 'ring-zinc-200 hover:ring-zinc-300'">
                                    <x-icon name="car" class="{{ ['small' => 'size-5', 'medium' => 'size-6', 'large' => 'size-7'][$value] ?? 'size-6' }}" ::class="size === '{{ $value }}' ? 'text-brand-600' : 'text-zinc-400'"/>
                                    <span class="text-sm leading-tight font-semibold text-zinc-900"><span class="sm:hidden">{{ $s['short'] }}</span><span class="hidden sm:inline">{{ $s['label'] }}</span></span>
                                    <span class="hidden text-xs text-zinc-500 sm:block">{{ $s['hint'] }}</span>
                                </button>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-zinc-500 sm:hidden" x-show="size" x-text="sizes[size]?.hint"></p>

                        <h3 class="mt-8 font-display text-lg font-semibold text-zinc-900">Quais serviços você quer?</h3>
                        <p class="mt-1 text-sm text-zinc-500">Pode escolher mais de um.</p>

                        <div class="mt-6 grid gap-3 sm:grid-cols-2">
                            <template x-for="service in services" :key="service.id">
                                <button type="button" @click="toggle(service.id)"
                                        class="flex items-start gap-4 rounded-xl p-4 text-left ring-1 transition"
                                        :class="isSelected(service.id) ? 'bg-brand-50/60 ring-2 ring-brand-500' : 'ring-zinc-200 hover:ring-zinc-300'">
                                    <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-md ring-1 transition"
                                          :class="isSelected(service.id) ? 'bg-brand-500 text-white ring-brand-500' : 'ring-zinc-300'">
                                        <x-icon name="check" class="size-3.5" x-show="isSelected(service.id)"/>
                                    </span>
                                    <span class="flex-1">
                                        <span class="flex items-baseline justify-between gap-3">
                                            <span class="font-semibold text-zinc-900" x-text="service.name"></span>
                                            <span class="shrink-0 text-right leading-tight"><span x-show="fromPrice(service)" class="block text-[11px] font-normal text-zinc-500">a partir de</span><span class="font-semibold text-zinc-900" x-text="priceText(service)" :class="priceOf(service) === null && 'text-sm font-medium text-zinc-400'"></span></span>
                                        </span>
                                        <span class="mt-1 block text-xs text-zinc-500" x-text="minutes(service.duration)"></span>
                                    </span>
                                </button>
                            </template>
                        </div>

                        @if ($zones->isNotEmpty())
                            {{-- Leva e traz --}}
                            <div class="mt-5 rounded-xl ring-1 transition" :class="pickup ? 'bg-brand-50/60 ring-2 ring-brand-500' : 'ring-zinc-200'">
                                <label class="flex cursor-pointer items-center gap-4 p-4">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-lg transition" :class="pickup ? 'bg-brand-600 text-white' : 'bg-zinc-100 text-zinc-500'">
                                        <x-icon name="car" class="size-5"/>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-zinc-900">Leva e traz</span>
                                        <span class="block text-xs text-zinc-500">A gente busca e devolve o carro no seu endereço. A partir de {{ \App\Support\Money::format($zones->min('fee_cents')) }}.</span>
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
                                    <p class="mt-2 text-xs text-zinc-500">Seu bairro não está na lista? <a href="https://wa.me/{{ config('business.whatsapp') }}?text={{ rawurlencode('Olá! Vocês fazem leva e traz no meu bairro?') }}" target="_blank" rel="noopener" class="font-medium text-brand-700 underline">Pergunte no WhatsApp</a>.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Passo 2: data e horário --}}
                    <div x-show="step === 2" x-cloak>
                        <h3 class="font-display text-lg font-semibold text-zinc-900">Quando fica bom para você?</h3>
                        <p class="mt-1 text-sm text-zinc-500">Mostramos só os horários em que dá tempo de fazer <span x-text="minutes(duration)"></span> de serviço.</p>

                        {{-- Dia: título + calendário do mês; embaixo, a semana (seg a dom) com setas --}}
                        <div class="mt-5 flex items-center justify-between gap-3 sm:mt-6">
                            <p class="text-sm font-semibold text-zinc-900">Escolha o dia</p>
                            <button type="button" @click="toggleCalendar()" class="flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium ring-1 transition sm:text-sm"
                                    :class="calOpen ? 'bg-ink-950 text-white ring-ink-950' : 'text-zinc-700 ring-zinc-200 hover:ring-zinc-400'">
                                <x-icon name="calendar" class="size-4"/> <span x-text="calOpen ? 'Ver semana' : 'Ver mês'"></span>
                            </button>
                        </div>

                        <div x-show="!calOpen" class="mt-3 flex items-center justify-between rounded-xl bg-zinc-50 p-1 ring-1 ring-zinc-100">
                            <button type="button" @click="shiftWeek(-1)" :disabled="!canPrevWeek" class="grid size-9 place-items-center rounded-lg text-zinc-600 transition hover:bg-white hover:shadow-xs disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:shadow-none" aria-label="Semana anterior"><x-icon name="arrow-left" class="size-4"/></button>
                            <p class="text-center leading-tight">
                                <span class="block text-sm font-semibold text-zinc-900" x-text="weekLabel"></span>
                                <span class="block text-[11px] text-zinc-500" x-show="weekLabel !== weekRange" x-text="weekRange"></span>
                            </p>
                            <button type="button" @click="shiftWeek(1)" :disabled="!canNextWeek" class="grid size-9 place-items-center rounded-lg text-zinc-600 transition hover:bg-white hover:shadow-xs disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:shadow-none" aria-label="Próxima semana"><x-icon name="arrow-right" class="size-4"/></button>
                        </div>

                        <div x-show="!calOpen" class="mt-2 grid grid-cols-7 gap-1 sm:gap-2">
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
                                    <button type="button" @click="shiftMonth(-1)" :disabled="!canPrevMonth" class="grid size-9 place-items-center rounded-lg text-zinc-600 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-30" aria-label="Mês anterior"><x-icon name="arrow-left" class="size-4"/></button>
                                    <p class="text-sm font-semibold text-zinc-900 first-letter:uppercase" x-text="calTitle"></p>
                                    <button type="button" @click="shiftMonth(1)" :disabled="!canNextMonth" class="grid size-9 place-items-center rounded-lg text-zinc-600 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-30" aria-label="Próximo mês"><x-icon name="arrow-right" class="size-4"/></button>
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
                                <p class="mt-3 text-center text-xs text-zinc-500">Agendamos até {{ config('business.max_days_ahead') }} dias à frente. Dias apagados: passados, feriados ou folgas.</p>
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
                                    <div x-show="!closed && availableCount > 0" class="grid grid-cols-4 gap-2 sm:grid-cols-5">
                                        <template x-for="slot in slots" :key="slot.time">
                                            <button type="button" @click="time = slot.time; stepError = ''" :disabled="!slot.available"
                                                    class="h-11 rounded-xl text-sm font-medium ring-1 transition sm:h-12"
                                                    :class="time === slot.time ? 'bg-brand-600 text-white ring-brand-600' : (slot.available ? 'ring-zinc-200 hover:ring-brand-500' : 'cursor-not-allowed text-zinc-300 line-through ring-zinc-100')"
                                                    x-text="slot.time"></button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Passo 3: dados --}}
                    <div x-show="step === 3" x-cloak>
                        <h3 class="font-display text-lg font-semibold text-zinc-900">Seus dados</h3>
                        <p class="mt-1 text-sm text-zinc-500">Usamos só para confirmar o agendamento.</p>
                        <div class="mt-6 grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="name" class="field-label">Nome completo</label>
                                <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" autocapitalize="words" enterkeyhint="next" class="field" placeholder="Como podemos te chamar?" :required="step === 3">
                                @error('name')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="phone" class="field-label">WhatsApp</label>
                                <input id="phone" type="tel" name="phone" x-model="phone" @input="maskPhone()" inputmode="tel" autocomplete="tel-national" enterkeyhint="next" class="field" placeholder="(48) 99999-9999" :required="step === 3">
                                @error('phone')<p class="field-error">{{ $message }}</p>@enderror
                                @error('phone_digits')<p class="field-error">{{ $message }}</p>@enderror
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

                            <fieldset class="sm:col-span-2">
                                <legend class="field-label">Como prefere pagar? <span class="font-normal text-zinc-400">(na hora, na entrega)</span></legend>
                                <div class="grid grid-cols-3 gap-2 sm:gap-3">
                                    @foreach (config('business.payment_methods') as $value => $method)
                                        <label class="flex cursor-pointer flex-col items-center gap-2 rounded-xl p-3 text-center ring-1 transition sm:flex-row sm:gap-3 sm:p-4 sm:text-left"
                                               :class="paymentMethod === '{{ $value }}' ? 'bg-brand-50/60 ring-2 ring-brand-600' : 'ring-zinc-200 hover:ring-zinc-300'">
                                            <input type="radio" name="payment_method" value="{{ $value }}" x-model="paymentMethod" class="sr-only">
                                            <x-payment-logo :method="$value" size="sm"/>
                                            <span class="min-w-0">
                                                <span class="block font-semibold text-zinc-900">{{ $method['label'] }}</span>
                                                <span class="hidden text-xs text-zinc-500 sm:block">{{ $method['hint'] }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror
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
                                    <x-icon name="plus" class="size-4"/> Adicionar e-mail ou observação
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
                        <button type="button" @click="back()" x-show="step > 1" x-cloak class="btn-ghost"><x-icon name="arrow-left" class="size-4"/> Voltar</button>
                        <span x-show="step === 1"></span>
                        <button type="button" @click="next()" x-show="step < 3" class="btn-dark">Continuar <x-icon name="arrow-right" class="size-4"/></button>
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
                            <x-icon name="arrow-left" class="size-5"/>
                        </button>
                        <div class="min-w-0 flex-1 leading-tight">
                            <p class="font-display text-lg font-semibold text-zinc-900" x-text="money(total)"></p>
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
                                <p class="flex items-center gap-2 text-zinc-300" x-show="duration"><x-icon name="clock" class="size-4 text-brand-400"/> <span x-text="minutes(duration) + (pickup ? ' reservados' : ' de serviço')"></span></p>
                                <p class="flex items-center gap-2 text-zinc-300 first-letter:uppercase" x-show="date"><x-icon name="calendar" class="size-4 text-brand-400"/> <span><span x-text="dateLabel"></span><span x-show="time" x-text="' às ' + time"></span></span></p>
                            </div>
                            <p class="mt-5 flex items-center gap-2 border-t border-white/10 pt-5 text-sm text-zinc-300" x-show="step === 3" x-cloak>
                                <x-icon name="money" class="size-4 text-brand-400"/> <span x-text="paymentLabel + ', na hora'"></span>
                            </p>
                        </div>
                        <div class="flex items-baseline justify-between bg-white/5 px-6 py-5">
                            <span class="text-sm text-zinc-400">Total</span>
                            <span class="font-display text-2xl font-semibold" x-text="money(total)"></span>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-2xl bg-white p-4 ring-1 ring-zinc-200">
                        @foreach (config('business.payment_methods') as $value => $method)
                            <x-payment-logo :method="$value" size="sm"/>
                        @endforeach
                        <span class="ml-auto text-xs text-zinc-500">pago na hora</span>
                    </div>
                    <p class="mt-3 px-2 text-xs leading-relaxed text-zinc-500">Nada é cobrado no agendamento. Valores de polimento e vitrificação podem variar conforme o estado da pintura.</p>
                </aside>
            </form>
        </div>
    </section>

</x-layouts.site>
