<x-layouts.admin title="Leva e traz">
    <div class="grid grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        {{-- Cada bairro editável direto na lista (funciona igual no celular e no computador) --}}
        <div class="card min-w-0 overflow-hidden">
            <div class="hidden grid-cols-[minmax(0,1fr)_8rem] gap-3 border-b border-zinc-200 bg-zinc-50 px-5 py-3 text-xs font-medium text-zinc-500 uppercase sm:grid">
                <span>Bairro</span><span>Taxa</span>
            </div>
            <ul class="divide-y divide-zinc-100">
                @forelse ($zones as $zone)
                    <li @class(['px-4 py-3.5 sm:px-5', 'bg-zinc-50/60' => ! $zone->active])>
                        <form id="zone-{{ $zone->id }}" method="POST" action="{{ route('admin.zones.update', $zone) }}" class="grid grid-cols-[minmax(0,1fr)_7rem] gap-2 sm:grid-cols-[minmax(0,1fr)_8rem] sm:gap-3">
                            @csrf @method('PUT')
                            <input name="name" value="{{ $zone->name }}" required class="field py-2.5" aria-label="Bairro">
                            <div class="relative">
                                <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-zinc-400">R$</span>
                                <input name="fee" value="{{ number_format($zone->fee_cents / 100, 2, ',', '') }}" inputmode="decimal" required class="field py-2.5 pl-9" aria-label="Taxa">
                            </div>
                        </form>
                        <div class="mt-2 flex items-center gap-2">
                            <label class="flex items-center gap-2 py-1.5 text-sm text-zinc-600">
                                <input form="zone-{{ $zone->id }}" type="checkbox" name="active" value="1" class="size-5 accent-brand-500" @checked($zone->active)> Ativo no site
                            </label>
                            <span class="text-xs text-zinc-400">· {{ $zone->appointments_count }} {{ $zone->appointments_count == 1 ? 'uso' : 'usos' }}</span>
                            <button form="zone-{{ $zone->id }}" class="btn-ghost btn-sm ml-auto"><x-icone name="check" class="size-4"/> Salvar</button>
                            <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" x-data @submit="if (!confirm('Remover o bairro {{ e($zone->name) }}?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button class="icon-btn grid place-items-center rounded-lg p-2 text-zinc-400 hover:bg-rose-50 hover:text-rose-600" title="Remover" aria-label="Remover {{ $zone->name }}"><x-icone name="trash" class="size-4"/></button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-14 text-center text-sm text-zinc-500">Nenhum bairro ainda. Sem bairros, o leva e traz não aparece no site.</li>
                @endforelse
            </ul>
        </div>

        <form method="POST" action="{{ route('admin.zones.store') }}" class="card space-y-4 self-start p-5 sm:p-6">
            @csrf
            <h2 class="font-display font-semibold text-zinc-900">Adicionar bairro</h2>
            <div>
                <label for="name" class="field-label">Bairro</label>
                <input id="name" name="name" value="{{ old('name') }}" required class="field" placeholder="Centro">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fee" class="field-label">Taxa (R$)</label>
                <input id="fee" name="fee" value="{{ old('fee') }}" inputmode="decimal" required class="field" placeholder="15,00">
                @error('fee')<p class="field-error">{{ $message }}</p>@enderror
                <p class="mt-1.5 text-xs text-zinc-500">Use 0 para leva e traz grátis.</p>
            </div>
            <input type="hidden" name="active" value="1">
            <button class="btn-dark w-full"><x-icone name="plus" class="size-4"/> Adicionar</button>
        </form>
    </div>
    <p class="mt-4 text-xs text-zinc-500">A taxa entra no total do agendamento. Quem pede leva e traz reserva {{ config('negocio.pickup_buffer') }} min a mais na agenda.</p>
</x-layouts.admin>
