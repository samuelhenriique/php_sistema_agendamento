<x-layouts.admin title="Agendamentos">
    <x-slot:actions>
        <a href="{{ route('admin.appointments.create', array_filter(['date' => $filters['date'] ?? null])) }}" class="btn-dark btn-sm"><x-icon name="plus" class="size-4"/> Novo agendamento</a>
    </x-slot:actions>
    <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-56 flex-1">
            <label for="q" class="field-label">Buscar</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-zinc-400"/>
                <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="field py-2.5 pl-10" placeholder="Nome, telefone, placa ou código">
            </div>
        </div>
        <div>
            <label for="date" class="field-label">Data</label>
            <input id="date" type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="field py-2.5">
        </div>
        <div>
            <label for="status" class="field-label">Status</label>
            <select id="status" name="status" class="field py-2.5 pr-10">
                <option value="">Todos</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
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

    <div class="card mt-6 overflow-hidden">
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
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($appointments as $a)
                        <tr class="cursor-pointer hover:bg-zinc-50" onclick="window.location='{{ route('admin.appointments.show', $a) }}'">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-medium text-zinc-900">{{ $a->starts_at->format('d/m/Y') }}</p>
                                <p class="text-xs text-zinc-500">{{ $a->starts_at->format('H:i') }} – {{ $a->ends_at->format('H:i') }}</p>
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
                            <td class="px-5 py-3.5"><x-status-badge :status="$a->status"/></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-14 text-center text-zinc-500">Nenhum agendamento encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">{{ $appointments->links() }}</div>
</x-layouts.admin>
