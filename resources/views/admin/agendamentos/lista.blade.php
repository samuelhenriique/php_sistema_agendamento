<x-layouts.admin :live="true" title="Agendamentos">
    <x-slot:actions>
        @if (auth()->user()->isOwner())<x-admin.menu-exportar type="appointments"/>@endif
        <a href="{{ route('admin.appointments.create', array_filter(['date' => $filters['date'] ?? null])) }}" class="btn-dark btn-sm"><x-icone name="plus" class="size-4"/> <span class="hidden sm:inline">Novo agendamento</span><span class="sm:hidden">Novo</span></a>
    </x-slot:actions>
    @php $hasFilters = array_filter(\Illuminate\Support\Arr::except($filters, ['period', 'q'])) || $filters['period'] !== 'upcoming'; @endphp
    <form method="GET" class="card flex flex-wrap items-end gap-3 p-4" x-data="{ more: @js($hasFilters) }">
        <div class="min-w-56 flex-1">
            <label for="q" class="field-label">Buscar</label>
            <div class="relative">
                <x-icone name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-zinc-400"/>
                <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="field py-2.5 pl-10" placeholder="Nome, telefone, placa ou nº">
            </div>
        </div>
        <button type="button" @click="more = !more" x-show="!more" class="btn-ghost py-2.5 md:hidden"><x-icone name="list" class="size-4"/> Filtros</button>
        <div x-show="more" x-cloak class="md:!block">
            <label for="date" class="field-label">Data</label>
            <input id="date" type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="field py-2.5">
        </div>
        <div x-show="more" x-cloak class="md:!block">
            <label for="status" class="field-label">Status</label>
            <select id="status" name="status" class="field py-2.5 pr-10">
                <option value="">Todos</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div x-show="more" x-cloak class="md:!block">
            <label for="period" class="field-label">Período</label>
            <select id="period" name="period" class="field py-2.5 pr-10">
                <option value="upcoming" @selected($filters['period'] === 'upcoming')>A partir de hoje</option>
                <option value="past" @selected($filters['period'] === 'past')>Anteriores</option>
                <option value="all" @selected($filters['period'] === 'all')>Todos</option>
            </select>
        </div>
        <button class="btn-dark py-2.5">Filtrar</button>
        @if (array_filter(\Illuminate\Support\Arr::except($filters, 'period')) || $filters['period'] !== 'upcoming')
            <a href="{{ route('admin.appointments.index') }}" class="btn-ghost py-2.5">Limpar</a>
        @endif
    </form>

    {{-- Celular: cartões com os botões rápidos --}}
    <div class="mt-6 space-y-3 md:hidden">
        @forelse ($appointments as $a)
            <div class="card p-4" onclick="window.location='{{ route('admin.appointments.show', $a) }}'">
                <div class="flex items-start gap-3">
                    <div class="w-14 shrink-0 rounded-xl bg-zinc-100 py-1.5 text-center">
                        <p class="text-[10px] font-medium text-zinc-500 uppercase">{{ $a->starts_at->isToday() ? 'hoje' : str_replace('.', '', $a->starts_at->translatedFormat('D d')) }}</p>
                        <p class="font-display font-semibold text-zinc-900">{{ $a->starts_at->format('H:i') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('admin.appointments.show', $a) }}" class="truncate font-medium text-zinc-900">{{ $a->customer->name }}</a>
                            <x-selo-status :status="$a->status" class="shrink-0"/>
                        </div>
                        <p class="truncate text-sm text-zinc-500">{{ $a->vehicle->model }}@if ($a->vehicle->plate) · {{ $a->vehicle->plate }}@endif</p>
                        <p class="truncate text-xs text-zinc-400">{{ $a->serviceNames() }}</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-2 border-t border-zinc-100 pt-3">
                    <p class="text-sm"><span class="font-semibold text-zinc-900">{{ $a->totalLabel() }}</span> <span class="text-xs text-zinc-500">{{ $a->paymentLabel() }}</span></p>
                    <x-admin.acoes-rapidas :appointment="$a"/>
                </div>
            </div>
        @empty
            <div class="card px-5 py-14 text-center text-sm text-zinc-500">Nenhum agendamento encontrado.</div>
        @endforelse
    </div>

    <div class="card mt-6 hidden overflow-hidden md:block">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Quando</th>
                        <th class="px-5 py-3">Cliente</th>
                        <th class="px-5 py-3">Veículo</th>
                        <th class="px-5 py-3">Serviços</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($appointments as $a)
                        <tr class="cursor-pointer hover:bg-zinc-50" onclick="window.location='{{ route('admin.appointments.show', $a) }}'">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-medium text-zinc-900">{{ $a->starts_at->format('d/m/Y') }}</p>
                                <p class="text-xs text-zinc-500">{{ $a->starts_at->format('H:i') }} - {{ $a->ends_at->format('H:i') }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.appointments.show', $a) }}" class="font-medium text-zinc-900 hover:text-brand-700">{{ $a->customer->name }}</a>
                                <p class="text-xs text-zinc-500">{{ $a->customer->formattedPhone() }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-zinc-700">{{ $a->vehicle->model }}@if ($a->vehicleSizeLabel())<span class="text-xs text-zinc-400"> · {{ $a->vehicleSizeLabel() }}</span>@endif</p>
                                @if ($a->vehicle->plate)<p class="font-mono text-xs text-zinc-500">{{ $a->vehicle->plate }}</p>@endif
                            </td>
                            <td class="max-w-64 px-5 py-3.5">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($a->services as $s)
                                        <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700">{{ $s->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap"><p class="font-medium text-zinc-900">{{ $a->totalLabel() }}</p><p class="text-xs text-zinc-500">{{ $a->paymentLabel() }}</p></td>
                            <td class="px-5 py-3.5"><x-selo-status :status="$a->status"/></td>
                            <td class="px-5 py-3.5"><x-admin.acoes-rapidas :appointment="$a" class="justify-end"/></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-14 text-center text-zinc-500">Nenhum agendamento encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">{{ $appointments->links() }}</div>
</x-layouts.admin>
