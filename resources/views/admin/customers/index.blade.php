<x-layouts.admin title="Clientes">
    <form method="GET" class="card flex gap-3 p-4">
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-zinc-400"/>
            <input name="q" value="{{ $term }}" class="field py-2.5 pl-10" placeholder="Buscar por nome ou telefone">
        </div>
        <button class="btn-dark py-2.5">Buscar</button>
    </form>

    <div class="card mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Cliente</th>
                        <th class="px-5 py-3">Telefone</th>
                        <th class="px-5 py-3 text-right">Agendamentos</th>
                        <th class="px-5 py-3 text-right">Total gasto</th>
                        <th class="px-5 py-3">Última visita</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($customers as $c)
                        <tr class="hover:bg-zinc-50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.customers.show', $c) }}" class="flex items-center gap-3 font-medium text-zinc-900 hover:text-brand-700">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-ink-950 text-xs font-semibold text-brand-400">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                                    {{ $c->name }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 text-zinc-600">{{ $c->formattedPhone() }}</td>
                            <td class="px-5 py-3.5 text-right text-zinc-600">{{ $c->appointments_count }}</td>
                            <td class="px-5 py-3.5 text-right font-medium text-zinc-900">{{ \App\Support\Money::format((int) $c->spent_cents) }}</td>
                            <td class="px-5 py-3.5 text-zinc-600">{{ $c->last_visit ? \Illuminate\Support\Carbon::parse($c->last_visit)->format('d/m/Y') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-14 text-center text-zinc-500">Nenhum cliente encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">{{ $customers->links() }}</div>
</x-layouts.admin>
