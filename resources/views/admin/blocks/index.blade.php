<x-layouts.admin title="Bloqueios da agenda">
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
            {{-- Próximos bloqueios --}}
            <section class="card overflow-hidden">
                <div class="border-b border-zinc-100 px-5 py-4">
                    <h2 class="font-display font-semibold text-zinc-900">Próximas folgas e bloqueios</h2>
                    <p class="text-xs text-zinc-500">Dias ou períodos em que o site não aceita agendamento.</p>
                </div>
                <ul class="divide-y divide-zinc-100">
                    @forelse ($upcoming as $block)
                        <li class="flex items-center gap-4 px-5 py-3.5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-rose-50 text-center leading-none text-rose-600">
                                <span><span class="block text-base font-semibold">{{ $block->date->format('d') }}</span><span class="text-[10px] uppercase">{{ $block->date->translatedFormat('M') }}</span></span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-zinc-900 first-letter:uppercase">{{ $block->date->translatedFormat('l') }} · {{ $block->periodLabel() }}</p>
                                <p class="truncate text-sm text-zinc-500">{{ $block->reason ?: 'Sem motivo informado' }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.blocks.destroy', $block) }}" x-data @submit="if (!confirm('Remover este bloqueio e liberar os horários?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button class="rounded-lg p-2 text-zinc-500 hover:bg-rose-50 hover:text-rose-600" title="Remover"><x-icon name="trash" class="size-4"/></button>
                            </form>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-sm text-zinc-500">Nenhuma folga marcada.</li>
                    @endforelse
                </ul>
            </section>

            {{-- Fixos --}}
            <section class="card overflow-hidden">
                <div class="border-b border-zinc-100 px-5 py-4">
                    <h2 class="font-display font-semibold text-zinc-900">Pausas fixas</h2>
                    <p class="text-xs text-zinc-500">Repetem toda semana, como o horário de almoço.</p>
                </div>
                <ul class="divide-y divide-zinc-100">
                    @forelse ($recurring as $block)
                        <li class="flex items-center gap-4 px-5 py-3.5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600"><x-icon name="clock" class="size-5"/></span>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-zinc-900">{{ $block->periodLabel() }} <span class="font-normal text-zinc-500">· {{ $block->weekdaysLabel() }}</span></p>
                                <p class="truncate text-sm text-zinc-500">{{ $block->reason ?: 'Pausa' }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.blocks.destroy', $block) }}" x-data @submit="if (!confirm('Remover esta pausa fixa?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button class="rounded-lg p-2 text-zinc-500 hover:bg-rose-50 hover:text-rose-600" title="Remover"><x-icon name="trash" class="size-4"/></button>
                            </form>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-sm text-zinc-500">Nenhuma pausa fixa.</li>
                    @endforelse
                </ul>
            </section>

            {{-- Feriados --}}
            <section class="card overflow-hidden">
                <div class="border-b border-zinc-100 px-5 py-4">
                    <h2 class="font-display font-semibold text-zinc-900">Feriados nacionais</h2>
                    <p class="text-xs text-zinc-500">Ficam fechados automaticamente. Libere os dias em que quiser trabalhar.</p>
                </div>
                <ul class="divide-y divide-zinc-100">
                    @foreach ($holidays as $h)
                        <li @class(['flex items-center gap-4 px-5 py-3', 'opacity-50' => ! $h['workday']])>
                            <span class="w-20 shrink-0 text-sm font-medium text-zinc-900">{{ $h['date']->format('d/m/Y') }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm text-zinc-800">{{ $h['name'] }}</p>
                                <p class="text-xs text-zinc-500 first-letter:uppercase">{{ $h['date']->translatedFormat('l') }}{{ $h['workday'] ? '' : ' · já é dia fechado' }}</p>
                            </div>
                            @if ($h['workday'])
                                <span @class(['badge', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $h['opened'], 'bg-zinc-100 text-zinc-600 ring-zinc-500/20' => ! $h['opened']])>{{ $h['opened'] ? 'Aberto' : 'Fechado' }}</span>
                                <form method="POST" action="{{ route('admin.blocks.holiday') }}">
                                    @csrf
                                    <input type="hidden" name="date" value="{{ $h['date']->toDateString() }}">
                                    <button class="btn-ghost btn-sm whitespace-nowrap">{{ $h['opened'] ? 'Fechar' : 'Vou trabalhar' }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        {{-- Novo bloqueio --}}
        <form method="POST" action="{{ route('admin.blocks.store') }}" class="card space-y-5 self-start p-6 lg:sticky lg:top-6"
              x-data="{ recurring: {{ old('recurring') ? 'true' : 'false' }}, fullDay: {{ old('full_day', '1') && ! old('recurring') ? 'true' : 'false' }} }">
            @csrf
            <h2 class="font-display font-semibold text-zinc-900">Novo bloqueio</h2>

            <div class="grid grid-cols-2 gap-2 rounded-xl bg-zinc-100 p-1 text-sm font-medium">
                <button type="button" @click="recurring = false" class="rounded-lg py-2 transition" :class="!recurring ? 'bg-white shadow-sm text-zinc-900' : 'text-zinc-500'">Um dia</button>
                <button type="button" @click="recurring = true; fullDay = false" class="rounded-lg py-2 transition" :class="recurring ? 'bg-white shadow-sm text-zinc-900' : 'text-zinc-500'">Toda semana</button>
            </div>
            <input type="hidden" name="recurring" :value="recurring ? 1 : 0">

            <div x-show="!recurring">
                <label for="date" class="field-label">Data</label>
                <input id="date" type="date" name="date" min="{{ today()->toDateString() }}" value="{{ old('date') }}" class="field">
                @error('date')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <fieldset x-show="recurring" x-cloak>
                <legend class="field-label">Dias da semana</legend>
                <div class="grid grid-cols-7 gap-1">
                    @foreach (\App\Models\ScheduleBlock::WEEKDAYS as $n => $label)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="weekdays[]" value="{{ $n }}" class="peer sr-only" @checked(in_array($n, old('weekdays', config('business.hours')[$n] ?? null ? [$n] : [])))>
                            <span class="grid h-10 place-items-center rounded-lg text-xs font-medium ring-1 ring-zinc-200 transition peer-checked:bg-ink-950 peer-checked:text-white peer-checked:ring-ink-950">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('weekdays')<p class="field-error">{{ $message }}</p>@enderror
            </fieldset>

            <label class="flex items-center gap-3 text-sm text-zinc-700" x-show="!recurring">
                <input type="checkbox" name="full_day" value="1" x-model="fullDay" class="size-4 accent-brand-500">
                Dia inteiro
            </label>

            <div class="grid grid-cols-2 gap-3" x-show="!fullDay" x-cloak>
                <div>
                    <label for="start_time" class="field-label">Das</label>
                    <input id="start_time" type="time" name="start_time" step="1800" value="{{ old('start_time', '12:00') }}" :disabled="fullDay" class="field">
                    @error('start_time')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="end_time" class="field-label">Até</label>
                    <input id="end_time" type="time" name="end_time" step="1800" value="{{ old('end_time', '13:00') }}" :disabled="fullDay" class="field">
                    @error('end_time')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="reason" class="field-label">Motivo <span class="font-normal text-zinc-400">(opcional, aparece no site)</span></label>
                <input id="reason" name="reason" value="{{ old('reason') }}" maxlength="120" class="field" :placeholder="recurring ? 'Almoço' : 'Folga, evento, manutenção...'">
            </div>

            <button class="btn-dark w-full"><x-icon name="plus" class="size-4"/> Salvar bloqueio</button>
            <p class="text-xs text-zinc-500">Agendamentos já marcados no período não são cancelados: você recebe um aviso para remarcar.</p>
        </form>
    </div>
</x-layouts.admin>
