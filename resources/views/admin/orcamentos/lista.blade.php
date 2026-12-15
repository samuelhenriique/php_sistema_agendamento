<x-layouts.admin title="Orçamentos">
    <x-slot:actions>
        <a href="{{ route('admin.quotes.create') }}" class="btn-dark btn-sm"><x-icone name="plus" class="size-4"/> Novo</a>
    </x-slot:actions>

    <form method="GET" class="card flex gap-2 p-3 sm:p-4">
        <div class="relative min-w-0 flex-1">
            <x-icone name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400"/>
            <input name="busca" value="{{ $search }}" class="field pl-9" placeholder="Nome, telefone ou nº" aria-label="Buscar orçamento">
        </div>
        <button class="btn-dark grid w-12 place-items-center px-0" aria-label="Buscar"><x-icone name="search" class="size-4"/></button>
    </form>

    <section class="card mt-5 overflow-hidden">
        @forelse ($quotes as $q)
            <a href="{{ route('admin.quotes.show', $q) }}" class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3.5 last:border-0 hover:bg-zinc-50 sm:px-6">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icone name="note" class="size-5"/></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium text-zinc-900">{{ $q->customer_name }}</span>
                    <span class="block truncate text-xs text-zinc-500">
                        Nº {{ $q->numberLabel() }} · {{ $q->created_at->format('d/m/y') }}
                        @if ($q->vehicle_model) · {{ $q->vehicle_model }} @endif
                    </span>
                </span>
                <span class="shrink-0 text-right">
                    <span class="block font-display font-semibold text-zinc-900">{{ $q->totalLabel() }}</span>
                    @if ($q->isExpired())
                        <span class="text-[11px] text-zinc-400">vencido</span>
                    @else
                        <span class="text-[11px] text-emerald-700">até {{ $q->valid_until->format('d/m') }}</span>
                    @endif
                </span>
            </a>
        @empty
            <div class="px-6 py-14 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-icone name="note" class="size-6"/></span>
                <p class="mt-3 font-medium text-zinc-900">{{ $search !== '' ? 'Nenhum orçamento encontrado.' : 'Nenhum orçamento ainda' }}</p>
                @if ($search === '')
                    <p class="mt-1 text-sm text-zinc-500">Monte um orçamento e mande em PDF pelo WhatsApp quando o cliente pedir.</p>
                    <a href="{{ route('admin.quotes.create') }}" class="btn-dark btn-sm mt-4 inline-flex"><x-icone name="plus" class="size-4"/> Fazer orçamento</a>
                @endif
            </div>
        @endforelse
    </section>

    <div class="mt-4">{{ $quotes->links() }}</div>
</x-layouts.admin>
