{{-- Onde estamos: endereço, como chegar e o mapa do Google. --}}
@php
    $address = config('negocio.address');
    $city = config('negocio.city');
    $query = trim($address.($city ? ', '.$city : ''));
    $directions = 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($query);
    $waze = 'https://waze.com/ul?q='.urlencode($query).'&navigate=yes';
    $mapLink = config('negocio.google_url') ?: 'https://www.google.com/maps/search/?api=1&query='.urlencode($query);
    $embed = 'https://maps.google.com/maps?q='.urlencode($query).'&z=16&output=embed';
    $hora = fn (string $t) => preg_replace(['/^0/', '/:00$/', '/:/'], ['', 'h', 'h'], $t);
    $weekday = config('negocio.hours')[1] ?? null;
    $saturday = config('negocio.hours')[6] ?? null;
    $status = app(\App\Services\Disponibilidade::class)->openStatus();
@endphp
<section id="localizacao" class="bg-white py-12 sm:py-24">
    <div class="mx-auto grid max-w-6xl items-center gap-8 px-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-12">
        <div data-revelar>
            <p class="eyebrow">Onde estamos</p>
            <h2 class="mt-2 font-display text-[1.625rem] leading-tight font-semibold tracking-tight text-zinc-900 sm:mt-3 sm:text-4xl">Traga seu carro até a gente</h2>

            <div class="mt-6 flex gap-3">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icone name="map-pin" class="size-5"/></span>
                <div>
                    <p class="font-semibold text-zinc-900">{{ $address }}</p>
                    @if ($city)<p class="text-sm text-zinc-500">{{ $city }}</p>@endif
                </div>
            </div>

            <div class="mt-4 flex gap-3">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icone name="clock" class="size-5"/></span>
                <div class="text-sm text-zinc-600">
                    <p class="flex items-center gap-2 font-semibold text-zinc-900">
                        Horários
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold',
                            'bg-emerald-50 text-emerald-700' => $status['open'],
                            'bg-rose-50 text-rose-600 ring-1 ring-rose-100' => ! $status['open'],
                        ])>
                            <span class="relative flex size-1.5">
                                <span @class(['absolute inline-flex size-full animate-ping rounded-full opacity-75', 'bg-emerald-400' => $status['open'], 'bg-rose-400' => ! $status['open']])></span>
                                <span @class(['relative inline-flex size-1.5 rounded-full', 'bg-emerald-500' => $status['open'], 'bg-rose-500' => ! $status['open']])></span>
                            </span>
                            {{ $status['open'] ? 'Aberto agora' : 'Fechado agora' }}
                        </span>
                    </p>
                    @if ($weekday)<p>Segunda a sexta: {{ $hora($weekday[0]) }} às {{ $hora($weekday[1]) }}</p>@endif
                    @if ($saturday)<p>Sábado: {{ $hora($saturday[0]) }} às {{ $hora($saturday[1]) }}</p>@endif
                </div>
            </div>

            <div class="mt-7 grid gap-2 sm:grid-cols-2">
                <a href="{{ $directions }}" target="_blank" rel="noopener" class="btn-dark"><x-icone name="map-pin" class="size-4"/> Como chegar</a>
                <a href="{{ $waze }}" target="_blank" rel="noopener" class="btn-ghost bg-white"><x-icone name="car" class="size-4"/> Abrir no Waze</a>
            </div>
            @if (\App\Models\ZonaEntrega::query()->exists())
                <p class="mt-4 text-sm text-zinc-500">Não pode vir até aqui? A gente <a href="#agendar" class="font-medium text-brand-600 hover:underline">busca e leva o seu carro</a>.</p>
            @endif
        </div>

        <div data-revelar class="relative aspect-[4/3] overflow-hidden rounded-3xl bg-zinc-100 ring-1 ring-zinc-200 sm:aspect-[16/10]">
            <iframe src="{{ $embed }}" title="Mapa: {{ $query }}" class="absolute inset-0 size-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <a href="{{ $mapLink }}" target="_blank" rel="noopener" class="btn-dark btn-sm absolute bottom-3 left-1/2 -translate-x-1/2 shadow-lg shadow-black/20">
                <x-icone name="map-pin" class="size-4"/> Ver mapa
            </a>
        </div>
    </div>
</section>
