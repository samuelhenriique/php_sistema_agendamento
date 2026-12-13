<x-layouts.admin :live="true" title="Agenda">
    <x-slot:actions>
        <a href="{{ route('admin.appointments.create', ['date' => $date->toDateString()]) }}" class="btn-dark btn-sm"><x-icone name="plus" class="size-4"/> <span class="hidden sm:inline">Novo agendamento</span><span class="sm:hidden">Novo</span></a>
    </x-slot:actions>

    @php
        $q = fn (array $over = []) => route('admin.agenda', array_filter($over + ['date' => $date->toDateString(), 'view' => $view, 'canceled' => $showCanceled ? 1 : null]));
        $gridHeight = ($toHour - $fromHour) * $hourPx;
        $px = fn ($time, $day) => $day->copy()->setTime($fromHour, 0)->diffInMinutes($time, false) / 60 * $hourPx;
        $title = $view === 'week'
            ? $columns->first()['date']->format('d/m').' a '.$columns->last()['date']->translatedFormat('d \d\e F')
            : ($date->isToday() ? 'Hoje' : ($date->isTomorrow() ? 'Amanhã' : ($date->isYesterday() ? 'Ontem' : $date->translatedFormat('l')))).', '.$date->translatedFormat('d \d\e F');
    @endphp

    {{-- Navegação --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-1">
            <a href="{{ $q(['date' => $prev->toDateString()]) }}" class="grid size-10 place-items-center rounded-xl bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-50" aria-label="Anterior"><x-icone name="arrow-right" class="size-4 rotate-180"/></a>
            <a href="{{ $q(['date' => $next->toDateString()]) }}" class="grid size-10 place-items-center rounded-xl bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-50" aria-label="Próximo"><x-icone name="arrow-right" class="size-4"/></a>
        </div>
        <div class="order-first min-w-0 basis-full sm:order-none sm:basis-0 sm:flex-1">
            <h2 class="truncate font-display text-lg font-semibold text-zinc-900 first-letter:uppercase">{{ $title }}</h2>
            <p class="text-xs text-zinc-500">{{ $count }} {{ $count === 1 ? 'carro' : 'carros' }}@if (auth()->user()->isOwner()) · {{ \App\Support\Dinheiro::format($total) }} previsto @endif</p>
        </div>
        <div class="ml-auto flex items-center gap-2">
            @unless ($date->isToday() && $view === 'day')
                <a href="{{ $q(['date' => today()->toDateString()]) }}" class="btn-ghost btn-sm bg-white">Hoje</a>
            @endunless
            <div class="flex rounded-xl bg-zinc-100 p-1 text-sm font-medium">
                <a href="{{ $q(['view' => 'day']) }}" @class(['rounded-lg px-3.5 py-2 sm:px-3 sm:py-1.5', 'bg-white text-zinc-900 shadow-sm' => $view === 'day', 'text-zinc-500 hover:text-zinc-800' => $view !== 'day'])>Dia</a>
                <a href="{{ $q(['view' => 'week']) }}" @class(['rounded-lg px-3.5 py-2 sm:px-3 sm:py-1.5', 'bg-white text-zinc-900 shadow-sm' => $view === 'week', 'text-zinc-500 hover:text-zinc-800' => $view !== 'week'])>Semana</a>
            </div>
        </div>
    </div>

    {{-- Dia: faixa da semana para pular de dia com um toque --}}
    @if ($view === 'day')
        <div class="mt-4 grid grid-cols-7 gap-1.5">
            @foreach ($week as $d)
                <a href="{{ $q(['date' => $d->toDateString()]) }}" @class([
                    'rounded-xl py-2 text-center ring-1 transition',
                    'bg-ink-950 text-white ring-ink-950' => $d->isSameDay($date),
                    'bg-white text-zinc-700 ring-zinc-200 hover:ring-zinc-300' => ! $d->isSameDay($date),
                ])>
                    <span @class(['block text-[10px] font-medium uppercase', 'text-zinc-400' => ! $d->isSameDay($date), 'text-zinc-300' => $d->isSameDay($date)])>{{ str_replace('.', '', $d->translatedFormat('D')) }}</span>
                    <span class="block font-display text-base font-semibold">{{ $d->format('d') }}</span>
                    @if ($d->isToday())<span @class(['mx-auto mt-0.5 block size-1 rounded-full', 'bg-brand-500' => ! $d->isSameDay($date), 'bg-white' => $d->isSameDay($date)])></span>@endif
                </a>
            @endforeach
        </div>
    @endif

    {{-- Grade --}}
    <div class="card mt-4 overflow-hidden" data-swipe-prev="{{ $q(['date' => $prev->toDateString()]) }}" data-swipe-next="{{ $q(['date' => $next->toDateString()]) }}">
        <div class="overflow-x-auto">
            <div @class(['min-w-[760px]' => $view === 'week'])>
                @if ($view === 'week')
                    <div class="flex border-b border-zinc-200 bg-zinc-50/80 pl-12">
                        @foreach ($columns as $col)
                            <a href="{{ $q(['view' => 'day', 'date' => $col['date']->toDateString()]) }}" class="flex-1 border-l border-zinc-100 py-2 text-center hover:bg-zinc-100">
                                <span class="block text-[11px] font-medium text-zinc-500 uppercase">{{ str_replace('.', '', $col['date']->translatedFormat('D')) }}</span>
                                <span @class(['mx-auto grid size-7 place-items-center rounded-full font-display text-sm font-semibold', 'bg-brand-600 text-white' => $col['date']->isToday(), 'text-zinc-900' => ! $col['date']->isToday()])>{{ $col['date']->format('d') }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="relative flex" style="height: {{ $gridHeight }}px">
                    {{-- Horas --}}
                    <div class="relative w-12 shrink-0 border-r border-zinc-100">
                        @for ($h = $fromHour; $h < $toHour; $h++)
                            <span class="absolute right-2 -translate-y-1/2 text-[11px] text-zinc-400 tabular-nums first:translate-y-0" style="top: {{ ($h - $fromHour) * $hourPx }}px">{{ sprintf('%02d', $h) }}h</span>
                        @endfor
                    </div>

                    @foreach ($columns as $col)
                        @php $day = $col['date']; @endphp
                        <div class="relative flex-1 border-l border-zinc-100 first-of-type:border-l-0">
                            {{-- Linhas de hora e meia hora --}}
                            @for ($h = $fromHour; $h < $toHour; $h++)
                                <div class="absolute inset-x-0 border-t border-zinc-100" style="top: {{ ($h - $fromHour) * $hourPx }}px"></div>
                                <div class="absolute inset-x-0 border-t border-dashed border-zinc-100/70" style="top: {{ ($h - $fromHour) * $hourPx + $hourPx / 2 }}px"></div>
                            @endfor

                            {{-- Fora do expediente / fechado --}}
                            @if ($col['window'])
                                @php [$open, $close] = $col['window']; @endphp
                                @if ($px($open, $day) > 0)
                                    <div class="absolute inset-x-0 top-0 bg-zinc-100/70" style="height: {{ $px($open, $day) }}px"></div>
                                @endif
                                <div class="absolute inset-x-0 bottom-0 bg-zinc-100/70" style="top: {{ $px($close, $day) }}px"></div>
                            @else
                                <div class="absolute inset-0 grid place-items-center bg-zinc-100/70 bg-[repeating-linear-gradient(135deg,transparent_0_8px,rgb(0_0_0/0.025)_8px_16px)]">
                                    <span class="rounded-full bg-white px-3 py-1 text-xs font-medium text-zinc-500 ring-1 ring-zinc-200">{{ $col['closed'] }}</span>
                                </div>
                            @endif

                            {{-- Bloqueios de horário --}}
                            @foreach ($col['blocks'] as [$bStart, $bEnd])
                                <div class="absolute inset-x-1 rounded-lg bg-[repeating-linear-gradient(135deg,rgb(244_244_245)_0_6px,rgb(228_228_231)_6px_12px)] ring-1 ring-zinc-200"
                                     style="top: {{ $px($bStart, $day) }}px; height: {{ $px($bEnd, $day) - $px($bStart, $day) }}px">
                                    <span class="m-1.5 inline-block rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500">Bloqueado</span>
                                </div>
                            @endforeach

                            {{-- Agendamentos --}}
                            @foreach ($col['items'] as $item)
                                @php $a = $item['appointment']; $tall = $item['height'] >= 64; @endphp
                                <a href="{{ route('admin.appointments.show', $a) }}"
                                   class="absolute overflow-hidden rounded-lg border-l-[3px] px-2 py-1 text-xs shadow-sm ring-1 ring-black/5 transition {{ $a->status->calendar() }}"
                                   style="top: {{ $item['top'] + 1 }}px; height: {{ $item['height'] - 2 }}px; left: calc({{ $item['lane'] / $item['lanes'] * 100 }}% + 4px); width: calc({{ 100 / $item['lanes'] }}% - 8px)">
                                    <p class="truncate font-semibold">
                                        <span class="tabular-nums">{{ $a->starts_at->format('H:i') }}</span>
                                        {{ $a->customer->name }}
                                        @if ($a->customer->notes)<x-icone name="note" class="inline size-3 align-[-1px] text-amber-600" title="{{ $a->customer->notes }}"/>@endif
                                    </p>
                                    @if ($tall)
                                        <p class="truncate opacity-80">{{ $a->vehicle->model }}@if ($a->vehicle->plate) · {{ $a->vehicle->plate }}@endif</p>
                                        <p class="truncate opacity-70">{{ $a->serviceNames() }}</p>
                                    @endif
                                    @if ($item['height'] >= 96)
                                        <p class="mt-1 flex items-center gap-1.5 opacity-80">
                                            <span class="font-semibold">{{ $a->totalLabel() }}</span>
                                            @if ($a->pickup)<span class="rounded bg-white/70 px-1 text-[10px] font-medium">Leva e traz</span>@endif
                                            @if ($a->customer_confirmed_at)<x-icone name="check-circle" class="size-3.5"/>@endif
                                        </p>
                                    @endif
                                </a>
                            @endforeach

                            {{-- Agora --}}
                            @if ($day->isToday() && now()->hour >= $fromHour && now()->hour < $toHour)
                                <div class="pointer-events-none absolute inset-x-0 z-10 flex items-center" style="top: {{ $px(now(), $day) }}px">
                                    <span class="-ml-1 size-2 rounded-full bg-rose-500"></span>
                                    <span class="h-0.5 flex-1 bg-rose-500"></span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Legenda --}}
    <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-zinc-500">
        @foreach (\App\Enums\StatusAgendamento::cases() as $s)
            @continue(! $s->blocksSchedule() && ! $showCanceled)
            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm border-l-[3px] {{ $s->calendar() }}"></span>{{ $s->label() }}</span>
        @endforeach
        <a href="{{ $q(['canceled' => $showCanceled ? null : 1]) }}" class="ml-auto py-2 font-medium text-zinc-600 underline-offset-2 hover:underline">
            {{ $showCanceled ? 'Esconder cancelados' : 'Mostrar cancelados' }}
        </a>
    </div>
</x-layouts.admin>
