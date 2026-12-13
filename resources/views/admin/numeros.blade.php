<x-layouts.admin title="Números">
    @php
        $r = $revenue;
        $change = $r['month_change'];
        $maxWeek = max(1, collect($weekly)->max('cents'));
        $maxService = max(1, $topServices->max('qty') ?? 1);
    @endphp

    {{-- Faturamento --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <div class="card p-4 sm:p-5">
            <p class="text-sm text-zinc-500">Feito no mês</p>
            <p class="mt-2 font-display text-lg font-semibold text-zinc-900 sm:mt-3 sm:text-2xl">{{ \App\Support\Dinheiro::format($r['month_done']) }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                @if ($change === null)
                    serviços concluídos
                @else
                    <span @class(['font-semibold', 'text-emerald-600' => $change >= 0, 'text-rose-600' => $change < 0])>{{ $change >= 0 ? '▲' : '▼' }} {{ abs($change) }}%</span>
                    vs. mesmo período do mês passado
                @endif
            </p>
        </div>
        <div class="card p-4 sm:p-5">
            <p class="text-sm text-zinc-500">Previsto até o fim do mês</p>
            <p class="mt-2 font-display text-lg font-semibold text-zinc-900 sm:mt-3 sm:text-2xl">{{ \App\Support\Dinheiro::format($r['month_expected']) }}</p>
            <p class="mt-1 text-xs text-zinc-500">mês fechando em {{ \App\Support\Dinheiro::format($r['month_done'] + $r['month_expected']) }}</p>
        </div>
        <div class="card p-4 sm:p-5">
            <p class="text-sm text-zinc-500">Próximos 7 dias</p>
            <p class="mt-2 font-display text-lg font-semibold text-zinc-900 sm:mt-3 sm:text-2xl">{{ \App\Support\Dinheiro::format($r['next_7_expected']) }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ $r['next_7_count'] }} {{ $r['next_7_count'] === 1 ? 'agendamento' : 'agendamentos' }} marcados</p>
        </div>
        <div class="card p-4 sm:p-5">
            <p class="text-sm text-zinc-500">Ticket médio</p>
            <p class="mt-2 font-display text-lg font-semibold text-zinc-900 sm:mt-3 sm:text-2xl">{{ $r['completed_90'] ? \App\Support\Dinheiro::format($r['avg_ticket']) : '—' }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ $r['completed_90'] }} {{ $r['completed_90'] === 1 ? 'serviço concluído' : 'serviços concluídos' }} em 90 dias</p>
        </div>
    </div>

    {{-- Lucro do mês --}}
    @php $profit = $r['month_done'] - $monthExpenses; @endphp
    <a href="{{ route('admin.expenses.index') }}" class="card mt-4 flex flex-wrap items-center gap-x-6 gap-y-2 p-4 transition hover:ring-zinc-300 sm:px-5">
        <span class="flex items-center gap-2 text-sm font-semibold text-zinc-900"><x-icone name="wallet" class="size-5 text-brand-600"/> Lucro do mês</span>
        <span class="text-sm text-zinc-500">{{ \App\Support\Dinheiro::format($r['month_done']) }} feito − {{ \App\Support\Dinheiro::format($monthExpenses) }} de despesas =</span>
        <span @class(['font-display text-lg font-semibold', 'text-emerald-600' => $profit >= 0, 'text-rose-600' => $profit < 0])>{{ \App\Support\Dinheiro::format($profit) }}</span>
        <span class="ml-auto flex items-center gap-1 text-sm font-medium text-brand-700">{{ $monthExpenses ? 'Ver despesas' : 'Lançar despesas' }} <x-icone name="arrow-right" class="size-4"/></span>
    </a>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_400px]">
        {{-- Faturamento por semana --}}
        <section class="card min-w-0 p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold text-zinc-900">Faturamento por semana</h2>
                <div class="flex items-center gap-4 text-xs text-zinc-500">
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-brand-600"></span> Feito</span>
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-brand-200"></span> Previsto</span>
                </div>
            </div>
            <div class="mt-6 flex h-56 items-end gap-1 sm:gap-3">
                @foreach ($weekly as $w)
                    {{-- No celular, só as 3 últimas semanas feitas + a atual + as próximas. --}}
                    <div @class(['group relative h-full min-w-0 flex-1 flex-col items-center justify-end gap-2', 'flex' => $loop->index >= 4, 'hidden sm:flex' => $loop->index < 4])>
                        <span class="pointer-events-none absolute -top-1 z-10 -translate-y-full rounded-md bg-ink-950 px-2 py-1 text-[11px] font-medium whitespace-nowrap text-white opacity-0 transition group-hover:opacity-100">{{ \App\Support\Dinheiro::format($w['cents']) }}</span>
                        <div @class([
                                'w-full max-w-12 rounded-t-md transition',
                                'bg-brand-600 group-hover:bg-brand-500' => $w['kind'] === 'done',
                                'bg-brand-200 group-hover:bg-brand-300' => $w['kind'] === 'expected',
                                'bg-gradient-to-t from-brand-600 to-brand-300 ring-2 ring-brand-600/20' => $w['kind'] === 'current',
                            ])
                             style="height: {{ $w['cents'] ? max(4, round($w['cents'] / $maxWeek * 100)) : 0 }}%"></div>
                        <span @class(['text-[10px] tabular-nums sm:text-[11px]', 'font-semibold text-zinc-900' => $w['kind'] === 'current', 'text-zinc-400' => $w['kind'] !== 'current'])>{{ $w['kind'] === 'current' ? 'Esta' : $w['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-zinc-500">Semanas de segunda a domingo. "Feito" conta serviços concluídos; "previsto", agendamentos pendentes ou confirmados.</p>
        </section>

        {{-- Serviços mais vendidos --}}
        <section class="card self-start">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-6 py-4">
                <h2 class="font-semibold text-zinc-900">Mais vendidos</h2>
                <div class="flex rounded-lg bg-zinc-100 p-0.5 text-xs font-medium">
                    @foreach ($periods as $days => $label)
                        <a href="{{ route('admin.insights', ['periodo' => $days]) }}" @class(['rounded-md px-3 py-2 transition sm:px-2.5 sm:py-1', 'bg-white text-zinc-900 shadow-xs' => $period === $days, 'text-zinc-500 hover:text-zinc-800' => $period !== $days])>{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            @forelse ($topServices as $i => $s)
                <div class="px-6 py-3.5 {{ $loop->last ? '' : 'border-b border-zinc-100' }}">
                    <div class="flex items-center gap-3">
                        <span class="w-4 text-xs font-semibold text-zinc-400 tabular-nums">{{ $i + 1 }}</span>
                        <x-icone :name="$s->icon" class="size-5 shrink-0 text-brand-600"/>
                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-zinc-900">{{ $s->name }}</span>
                        <span class="text-right text-sm tabular-nums"><span class="font-semibold text-zinc-900">{{ $s->qty }}×</span> <span class="text-xs text-zinc-500">· {{ \App\Support\Dinheiro::format($s->cents) }}</span></span>
                    </div>
                    <div class="mt-2 ml-7 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                        <div class="h-full rounded-full bg-brand-600" style="width: {{ round($s->qty / $maxService * 100) }}%"></div>
                    </div>
                </div>
            @empty
                <p class="px-6 py-10 text-center text-sm text-zinc-500">Nenhum serviço nesse período.</p>
            @endforelse
        </section>
    </div>

    {{-- Clientes sumidos --}}
    <section class="card mt-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-6 py-4">
            <div>
                <h2 class="font-semibold text-zinc-900">Clientes sumidos</h2>
                <p class="text-xs text-zinc-500">Já foram atendidos, não vêm há mais de {{ $lapsedDays }} dias e não têm nada marcado.</p>
            </div>
            @if ($lapsed->isNotEmpty())
                <span class="badge bg-amber-50 text-amber-700 ring-amber-600/20">{{ $lapsed->count() }} {{ $lapsed->count() === 1 ? 'cliente' : 'clientes' }}</span>
            @endif
        </div>
        @forelse ($lapsed as $c)
            <div class="flex flex-wrap items-center gap-x-4 gap-y-3 border-b border-zinc-100 px-6 py-4 last:border-0">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-ink-950 text-xs font-semibold text-brand-400">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                <div class="min-w-0 flex-1">
                    <a href="{{ route('admin.customers.show', $c) }}" class="font-medium text-zinc-900 hover:text-brand-700">{{ $c->name }}</a>
                    <p class="truncate text-xs text-zinc-500">
                        {{ $c->vehicles->first()?->model ?? 'Sem carro' }} · {{ $c->visits }} {{ $c->visits === 1 ? 'visita' : 'visitas' }} · {{ \App\Support\Dinheiro::format($c->spent_cents) }} no total
                    </p>
                </div>
                <div class="text-right text-sm">
                    <p class="font-medium text-zinc-900">há {{ (int) $c->last_visit->diffInDays(now()) }} dias</p>
                    <p class="text-xs text-zinc-500">última vez em {{ $c->last_visit->format('d/m/Y') }}</p>
                </div>
                <div class="flex w-full items-center justify-end gap-2 sm:w-auto">
                    @if ($c->winback_at)
                        <span class="badge bg-sky-50 text-sky-700 ring-sky-600/20" title="{{ $c->winback_at->format('d/m/Y H:i') }}">Chamado {{ $c->winback_at->isToday() ? 'hoje' : 'há '.(int) $c->winback_at->diffInDays(now()).' dias' }}</span>
                    @endif
                    <form method="POST" action="{{ route('admin.customers.winback', $c) }}" target="_blank" x-data @submit="setTimeout(() => location.reload(), 800)">
                        @csrf
                        <button @class(['btn btn-sm', 'bg-[#25D366] text-white hover:bg-[#1ebe5b]' => ! $c->winback_at, 'bg-white text-zinc-700 ring-1 ring-zinc-200 hover:bg-zinc-50' => $c->winback_at])>
                            <x-marca name="whatsapp" class="size-4"/> {{ $c->winback_at ? 'Chamar de novo' : 'Chamar de volta' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="px-6 py-14 text-center">
                <x-icone name="check-circle" class="mx-auto size-8 text-emerald-400"/>
                <p class="mt-3 text-sm text-zinc-500">Ninguém sumido. Todos os clientes voltaram nos últimos {{ $lapsedDays }} dias ou já têm horário marcado.</p>
            </div>
        @endforelse
    </section>
</x-layouts.admin>
