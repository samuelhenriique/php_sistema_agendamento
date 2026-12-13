@props(['type', 'month' => null])
{{-- Botão "Planilha": baixa CSV do período escolhido (abre no Excel e no Google Planilhas). --}}
@php
    $m = $month ?? now();
    $presets = [
        'Este mês' => [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()],
        'Mês passado' => [$m->copy()->subMonthNoOverflow()->startOfMonth(), $m->copy()->subMonthNoOverflow()->endOfMonth()],
        'Este ano' => [$m->copy()->startOfYear(), $m->copy()->endOfYear()],
    ];
@endphp
<div x-data="{ open: false }" class="relative" @keydown.escape="open = false" @click.outside="open = false">
    @if ($type === 'customers')
        <a href="{{ route('admin.export.customers') }}" class="btn-ghost btn-sm bg-white"><x-icone name="download" class="size-4"/> <span class="hidden sm:inline">Planilha</span></a>
    @else
        <button type="button" @click="open = !open" class="btn-ghost btn-sm bg-white"><x-icone name="download" class="size-4"/> <span class="hidden sm:inline">Planilha</span></button>
        <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 z-40 mt-2 w-64 rounded-2xl bg-white p-2 text-sm shadow-xl ring-1 ring-zinc-200">
            @foreach ($presets as $label => [$from, $to])
                <a href="{{ route('admin.export.'.$type, ['de' => $from->toDateString(), 'ate' => $to->toDateString()]) }}" @click="open = false"
                   class="flex items-center justify-between rounded-lg px-3 py-2 text-zinc-700 hover:bg-zinc-50">
                    {{ $label }} <span class="text-xs text-zinc-400">{{ $from->format('d/m') }} – {{ $to->format('d/m') }}</span>
                </a>
            @endforeach
            <form method="GET" action="{{ route('admin.export.'.$type) }}" class="mt-1 space-y-2 border-t border-zinc-100 p-2 pt-3">
                <p class="text-xs font-medium text-zinc-500">Outro período</p>
                <div class="flex items-center gap-2">
                    <input type="date" name="de" required value="{{ $m->copy()->startOfMonth()->toDateString() }}" class="field px-2 py-1.5 text-xs" aria-label="De">
                    <input type="date" name="ate" required value="{{ $m->copy()->endOfMonth()->toDateString() }}" class="field px-2 py-1.5 text-xs" aria-label="Até">
                </div>
                <button class="btn-dark btn-sm w-full" @click="setTimeout(() => open = false, 100)">Baixar</button>
            </form>
        </div>
    @endif
</div>