<x-layouts.admin title="Despesas e lucro">
    <x-slot:actions><x-admin.menu-exportar type="expenses" :month="$month"/></x-slot:actions>
    @php
        $prev = $month->copy()->subMonthNoOverflow()->format('Y-m');
        $next = $month->copy()->addMonthNoOverflow()->format('Y-m');
        $isCurrent = $month->isSameMonth(now());
        $margin = $revenue > 0 ? round($profit / $revenue * 100) : null;
    @endphp

    {{-- Mês --}}
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.expenses.index', ['mes' => $prev]) }}" class="grid size-10 place-items-center rounded-xl bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-50" aria-label="Mês anterior"><x-icone name="arrow-left" class="size-4"/></a>
        <h2 class="min-w-40 text-center font-display text-lg font-semibold text-zinc-900 first-letter:uppercase">{{ $month->translatedFormat('F \d\e Y') }}</h2>
        @unless ($isCurrent)
            <a href="{{ route('admin.expenses.index', ['mes' => $next]) }}" class="grid size-10 place-items-center rounded-xl bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-50" aria-label="Próximo mês"><x-icone name="arrow-right" class="size-4"/></a>
            <a href="{{ route('admin.expenses.index') }}" class="btn-ghost btn-sm bg-white">Mês atual</a>
        @endunless
    </div>

    {{-- Resumo --}}
    <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
        <div class="card p-4 sm:p-5">
            <p class="flex items-center gap-1.5 text-sm text-zinc-500"><x-icone name="arrow-up" class="size-4 text-emerald-500"/> Faturado</p>
            <p class="mt-2 font-display text-lg font-semibold text-zinc-900 sm:text-2xl">{{ \App\Support\Dinheiro::format($revenue) }}</p>
            <p class="mt-1 text-xs text-zinc-500">serviços concluídos</p>
        </div>
        <div class="card p-4 sm:p-5">
            <p class="flex items-center gap-1.5 text-sm text-zinc-500"><x-icone name="arrow-down" class="size-4 text-rose-500"/> Despesas</p>
            <p class="mt-2 font-display text-lg font-semibold text-zinc-900 sm:text-2xl">{{ \App\Support\Dinheiro::format($spent) }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ $expenses->count() }} {{ $expenses->count() === 1 ? 'lançamento' : 'lançamentos' }}</p>
        </div>
        <div @class(['col-span-2 rounded-2xl p-4 text-white sm:p-5 lg:col-span-1', 'bg-ink-950' => $profit >= 0, 'bg-rose-600' => $profit < 0])>
            <p class="flex items-center gap-1.5 text-sm text-zinc-300"><x-icone name="wallet" class="size-4"/> {{ $profit >= 0 ? 'Lucro' : 'Prejuízo' }}</p>
            <p class="mt-2 font-display text-2xl font-semibold">{{ \App\Support\Dinheiro::format(abs($profit)) }}</p>
            <p class="mt-1 text-xs text-zinc-400">@if ($margin !== null){{ $margin }}% do faturado ficou no caixa @else sem faturamento no mês @endif</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
        {{-- Lista --}}
        <section class="card min-w-0 self-start">
            <div class="border-b border-zinc-100 px-5 py-4 sm:px-6">
                <h2 class="font-semibold text-zinc-900">Lançamentos</h2>
                @if ($byCategory->isNotEmpty())
                    <div class="mt-3 flex h-2.5 overflow-hidden rounded-full bg-zinc-100">
                        @foreach ($byCategory as $cat => $cents)
                            <span class="{{ $categories[$cat][1] ?? 'bg-zinc-400' }}" style="width: {{ $cents / max(1, $spent) * 100 }}%" title="{{ $categories[$cat][0] ?? $cat }}: {{ \App\Support\Dinheiro::format($cents) }}"></span>
                        @endforeach
                    </div>
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-500">
                        @foreach ($byCategory as $cat => $cents)
                            <span class="flex items-center gap-1.5"><span class="size-2 rounded-full {{ $categories[$cat][1] ?? 'bg-zinc-400' }}"></span>{{ $categories[$cat][0] ?? $cat }} <strong class="font-medium text-zinc-700">{{ \App\Support\Dinheiro::format($cents) }}</strong></span>
                        @endforeach
                    </div>
                @endif
            </div>
            @forelse ($expenses as $e)
                <div class="flex items-center gap-3 border-b border-zinc-100 px-5 py-3 last:border-0 sm:px-6">
                    <span class="w-10 shrink-0 text-center leading-tight">
                        <span class="block font-display font-semibold text-zinc-900">{{ $e->spent_on->format('d') }}</span>
                        <span class="block text-[10px] text-zinc-400 uppercase">{{ str_replace('.', '', $e->spent_on->translatedFormat('M')) }}</span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-zinc-900">{{ $e->description }}</p>
                        <p class="flex items-center gap-1.5 text-xs text-zinc-500"><span class="size-1.5 rounded-full {{ $categories[$e->category][1] ?? 'bg-zinc-400' }}"></span>{{ $e->categoryLabel() }}</p>
                    </div>
                    <p class="shrink-0 text-sm font-semibold text-zinc-900">{{ $e->amountLabel() }}</p>
                    <form method="POST" action="{{ route('admin.expenses.destroy', $e) }}" x-data @submit="if (!confirm('Apagar esta despesa?')) $event.preventDefault()">
                        @csrf @method('DELETE')
                        <button class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-rose-50 hover:text-rose-600" aria-label="Apagar"><x-icone name="trash" class="size-4"/></button>
                    </form>
                </div>
            @empty
                <div class="px-6 py-12 text-center">
                    <x-icone name="wallet" class="mx-auto size-8 text-zinc-300"/>
                    <p class="mt-3 text-sm text-zinc-500">Nenhuma despesa lançada neste mês.</p>
                </div>
            @endforelse
        </section>

        {{-- Nova despesa --}}
        <form method="POST" action="{{ route('admin.expenses.store') }}" class="card order-first space-y-4 self-start p-5 sm:p-6 lg:order-none">
            @csrf
            <h2 class="font-semibold text-zinc-900">Lançar despesa</h2>
            <div>
                <label for="description" class="field-label">Descrição</label>
                <input id="description" name="description" value="{{ old('description') }}" required class="field" placeholder="Ex.: Shampoo automotivo 5 L">
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="amount" class="field-label">Valor</label>
                    <input id="amount" name="amount" value="{{ old('amount') }}" required inputmode="decimal" class="field" placeholder="R$ 0,00">
                    @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="spent_on" class="field-label">Data</label>
                    <input id="spent_on" name="spent_on" type="date" value="{{ old('spent_on', $isCurrent ? today()->toDateString() : $month->toDateString()) }}" required class="field">
                    @error('spent_on')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="category" class="field-label">Categoria</label>
                <select id="category" name="category" class="field">
                    @foreach ($categories as $key => [$label])
                        <option value="{{ $key }}" @selected(old('category', 'products') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-dark w-full"><x-icone name="plus" class="size-4"/> Lançar</button>
        </form>
    </div>
</x-layouts.admin>