<x-layouts.admin title="Leva e traz">
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-500 uppercase">
                        <tr>
                            <th class="px-5 py-3">Bairro</th>
                            <th class="px-5 py-3">Taxa (R$)</th>
                            <th class="px-5 py-3">Ativo</th>
                            <th class="px-5 py-3 text-right">Usos</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($zones as $zone)
                            <tr @class(['opacity-60' => ! $zone->active])>
                                <td class="px-5 py-2.5" colspan="3">
                                    <form id="zone-{{ $zone->id }}" method="POST" action="{{ route('admin.zones.update', $zone) }}" class="grid grid-cols-[minmax(0,1fr)_110px_60px] items-center gap-3">
                                        @csrf @method('PUT')
                                        <input name="name" value="{{ $zone->name }}" required class="field py-2" aria-label="Bairro">
                                        <input name="fee" value="{{ number_format($zone->fee_cents / 100, 2, ',', '') }}" inputmode="decimal" required class="field py-2" aria-label="Taxa">
                                        <input type="checkbox" name="active" value="1" class="size-4 accent-brand-500" @checked($zone->active) aria-label="Ativo">
                                    </form>
                                </td>
                                <td class="px-5 py-2.5 text-right text-zinc-600">{{ $zone->appointments_count }}</td>
                                <td class="px-5 py-2.5">
                                    <div class="flex justify-end gap-1">
                                        <button form="zone-{{ $zone->id }}" class="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900" title="Salvar"><x-icon name="check" class="size-4"/></button>
                                        <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" x-data @submit="if (!confirm('Remover o bairro {{ e($zone->name) }}?')) $event.preventDefault()">
                                            @csrf @method('DELETE')
                                            <button class="rounded-lg p-2 text-zinc-500 hover:bg-rose-50 hover:text-rose-600" title="Remover"><x-icon name="trash" class="size-4"/></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-14 text-center text-zinc-500">Nenhum bairro ainda. Sem bairros, o leva e traz não aparece no site.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.zones.store') }}" class="card space-y-4 self-start p-6">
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
            <button class="btn-dark w-full"><x-icon name="plus" class="size-4"/> Adicionar</button>
        </form>
    </div>
    <p class="mt-4 text-xs text-zinc-500">A taxa entra no total do agendamento. Quem pede leva e traz reserva {{ config('business.pickup_buffer') }} min a mais na agenda.</p>
</x-layouts.admin>
