<x-layouts.admin title="Serviços">
    <x-slot:actions>
        <a href="{{ route('admin.services.create') }}" class="btn-dark btn-sm"><x-icone name="plus" class="size-4"/> Novo<span class="max-sm:hidden"> serviço</span></a>
    </x-slot:actions>

    {{-- Celular: lista em cartões --}}
    <ul class="card divide-y divide-zinc-100 overflow-hidden md:hidden">
        @forelse ($services as $service)
            <li @class(['flex items-center gap-3 py-3 pr-2 pl-4', 'opacity-60' => ! $service->active])>
                <a href="{{ route('admin.services.edit', $service) }}" class="flex min-w-0 flex-1 items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icone :name="$service->icon" class="size-5"/></span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-2"><span class="truncate font-medium text-zinc-900">{{ $service->name }}</span>@unless ($service->active)<span class="badge shrink-0 bg-zinc-100 px-1.5 text-[10px] text-zinc-600 ring-zinc-500/20">Inativo</span>@endunless</span>
                        <span class="block truncate text-xs text-zinc-500">{{ $service->priceLabel() }} · {{ $service->durationLabel() }} · {{ $service->categoryLabel() }}</span>
                    </span>
                </a>
                <a href="{{ route('admin.services.edit', $service) }}" class="grid size-10 shrink-0 place-items-center rounded-xl text-zinc-500 active:bg-zinc-100" aria-label="Editar {{ $service->name }}"><x-icone name="pencil" class="size-4"/></a>
            </li>
        @empty
            <li class="px-5 py-14 text-center text-sm text-zinc-500">Nenhum serviço cadastrado.</li>
        @endforelse
    </ul>

    <div class="card hidden overflow-hidden md:block">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Serviço</th>
                        <th class="px-5 py-3">Categoria</th>
                        <th class="px-5 py-3 text-right">Preço</th>
                        <th class="px-5 py-3 text-right">Duração</th>
                        <th class="px-5 py-3 text-right">Agendamentos</th>
                        <th class="px-5 py-3">Situação</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($services as $service)
                        <tr @class(['opacity-60' => ! $service->active])>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600"><x-icone :name="$service->icon" class="size-4"/></span>
                                    <div class="min-w-0">
                                        <p class="font-medium text-zinc-900">{{ $service->name }}</p>
                                        <p class="max-w-64 truncate text-xs text-zinc-500">{{ $service->description }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-zinc-600">{{ $service->categoryLabel() }}</td>
                            <td class="px-5 py-3.5 text-right font-medium whitespace-nowrap text-zinc-900">{{ $service->priceLabel() }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap text-zinc-600">{{ $service->durationLabel() }}</td>
                            <td class="px-5 py-3.5 text-right text-zinc-600">{{ $service->appointments_count }}</td>
                            <td class="px-5 py-3.5">
                                <span @class(['badge', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $service->active, 'bg-zinc-100 text-zinc-600 ring-zinc-500/20' => ! $service->active])>{{ $service->active ? 'Ativo' : 'Inativo' }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.services.edit', $service) }}" class="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900" title="Editar"><x-icone name="pencil" class="size-4"/></a>
                                    <form method="POST" action="{{ route('admin.services.destroy', $service) }}" x-data @submit="if (!confirm('Excluir o serviço {{ e($service->name) }}?')) $event.preventDefault()">
                                        @csrf @method('DELETE')
                                        <button class="rounded-lg p-2 text-zinc-500 hover:bg-rose-50 hover:text-rose-600" title="Excluir"><x-icone name="trash" class="size-4"/></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-14 text-center text-zinc-500">Nenhum serviço cadastrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="mt-4 text-xs text-zinc-500">Serviços inativos somem do site, mas continuam no histórico dos agendamentos.</p>
</x-layouts.admin>
