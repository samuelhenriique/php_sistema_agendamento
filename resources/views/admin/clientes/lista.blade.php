<x-layouts.admin title="Clientes">
    @if (auth()->user()->isOwner())
        <x-slot:actions><x-admin.menu-exportar type="customers"/></x-slot:actions>
    @endif
    <form method="GET" class="card flex gap-2 p-3 sm:gap-3 sm:p-4">
        <div class="relative flex-1">
            <x-icone name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-zinc-400"/>
            <input type="search" name="q" value="{{ $term }}" class="field py-2.5 pl-10" placeholder="Nome ou telefone" enterkeyhint="search">
        </div>
        <button class="btn-dark px-4 py-2.5" aria-label="Buscar"><x-icone name="search" class="size-4 sm:hidden"/><span class="max-sm:hidden">Buscar</span></button>
    </form>

    {{-- Celular: lista em cartões --}}
    <ul class="card mt-4 divide-y divide-zinc-100 overflow-hidden md:hidden">
        @forelse ($customers as $c)
            <li>
                <a href="{{ route('admin.customers.show', $c) }}" class="flex items-center gap-3 px-4 py-3.5 active:bg-zinc-50">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-ink-950 text-sm font-semibold text-brand-400">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-1.5"><span class="truncate font-medium text-zinc-900">{{ $c->name }}</span>@if ($c->notes)<x-icone name="note" class="size-3.5 shrink-0 text-amber-500"/>@endif</span>
                        <span class="block truncate text-xs text-zinc-500">{{ $c->formattedPhone() }} · {{ $c->appointments_count }} {{ $c->appointments_count == 1 ? 'visita' : 'visitas' }}@if ($c->last_visit) · última {{ \Illuminate\Support\Carbon::parse($c->last_visit)->format('d/m/y') }}@endif</span>
                    </span>
                    @if (auth()->user()->isOwner() && $c->spent_cents > 0)
                        <span class="shrink-0 text-sm font-semibold text-zinc-900">{{ \App\Support\Dinheiro::format((int) $c->spent_cents) }}</span>
                    @endif
                    <x-icone name="chevron-right" class="size-4 shrink-0 text-zinc-300"/>
                </a>
            </li>
        @empty
            <li class="px-5 py-14 text-center text-sm text-zinc-500">Nenhum cliente encontrado.</li>
        @endforelse
    </ul>

    @php $dono = auth()->user()->isOwner(); @endphp
    <p class="mt-6 hidden text-sm text-zinc-500 md:block">Clique em um cliente para ver o histórico, os veículos e as anotações.</p>
    <div class="card mt-3 hidden overflow-hidden md:block">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-xs font-medium whitespace-nowrap text-zinc-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Cliente</th>
                        <th class="px-4 py-3">Telefone</th>
                        <th class="px-4 py-3 text-right">Agendamentos</th>
                        @if ($dono)<th class="px-4 py-3 text-right">Total gasto</th>@endif
                        <th class="px-4 py-3">Última visita</th>
                        <th class="px-4 py-3"><span class="sr-only">Abrir</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($customers as $c)
                        <tr class="group cursor-pointer transition hover:bg-brand-50/60" onclick="if (!event.target.closest('a')) window.location='{{ route('admin.customers.show', $c) }}'">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('admin.customers.show', $c) }}" class="flex items-center gap-3 font-medium text-zinc-900 group-hover:text-brand-700">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-ink-950 text-xs font-semibold text-brand-400">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                                    {{ $c->name }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-zinc-600">{{ $c->formattedPhone() }}</td>
                            <td class="px-4 py-3.5 text-right text-zinc-600">{{ $c->appointments_count }}</td>
                            @if ($dono)<td class="px-4 py-3.5 text-right font-medium text-zinc-900">{{ \App\Support\Dinheiro::format((int) $c->spent_cents) }}</td>@endif
                            <td class="px-4 py-3.5 text-zinc-600">{{ $c->last_visit ? \Illuminate\Support\Carbon::parse($c->last_visit)->format('d/m/Y') : '—' }}</td>
                            <td class="px-4 py-3.5 text-right">
                                <span class="inline-flex items-center gap-1 text-sm font-medium whitespace-nowrap text-zinc-400 transition group-hover:text-brand-700"><span class="max-xl:sr-only">Ver ficha</span> <x-icone name="chevron-right" class="size-4 transition group-hover:translate-x-0.5"/></span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $dono ? 6 : 5 }}" class="px-5 py-14 text-center text-zinc-500">Nenhum cliente encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">{{ $customers->links() }}</div>
</x-layouts.admin>
