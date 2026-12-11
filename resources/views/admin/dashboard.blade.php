<x-layouts.admin title="Visão geral">
    <x-slot:actions>
        <a href="{{ route('admin.appointments.create') }}" class="btn-ghost btn-sm bg-white"><x-icon name="plus" class="size-4"/> Novo agendamento</a>
        <a href="{{ route('admin.appointments.index') }}" class="btn-dark btn-sm"><x-icon name="calendar" class="size-4"/> Agenda completa</a>
    </x-slot:actions>

    @php
        $cards = [
            ['calendar', 'Hoje', $stats['today_count'], 'agendamentos'],
            ['clock', 'Pendentes', $stats['pending'], 'aguardando confirmação'],
            ['money', 'Faturado no mês', \App\Support\Money::format($stats['month_revenue']), 'serviços concluídos'],
            ['star', 'Previsto no mês', \App\Support\Money::format($stats['month_expected']), $stats['customers'].' clientes cadastrados'],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as [$icon, $label, $value, $hint])
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-zinc-500">{{ $label }}</p>
                    <span class="grid size-9 place-items-center rounded-lg bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-5"/></span>
                </div>
                <p class="mt-3 font-display text-2xl font-semibold text-zinc-900">{{ $value }}</p>
                <p class="mt-1 text-xs text-zinc-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    {{-- Lembretes de amanhã: quem tem e-mail recebe sozinho; aqui o dono manda pelo WhatsApp --}}
    @if ($reminders->isNotEmpty())
        <section class="card mt-8">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 px-6 py-4">
                <h2 class="font-semibold text-zinc-900">Lembretes de amanhã <span class="font-normal text-zinc-500 first-letter:uppercase">· {{ today()->addDay()->translatedFormat('l, d/m') }}</span></h2>
                <p class="text-xs text-zinc-500">{{ $reminders->whereNotNull('customer_confirmed_at')->count() }} de {{ $reminders->count() }} confirmaram presença</p>
            </div>
            @foreach ($reminders as $a)
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-zinc-100 px-6 py-3.5 last:border-0">
                    <p class="w-14 shrink-0 font-display font-semibold text-zinc-900">{{ $a->starts_at->format('H:i') }}</p>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('admin.appointments.show', $a) }}" class="font-medium text-zinc-900 hover:text-brand-700">{{ $a->customer->name }}</a>
                        <p class="truncate text-xs text-zinc-500">{{ $a->serviceNames() }}</p>
                    </div>
                    <x-reminder-badge :appointment="$a"/>
                    @unless ($a->customer_confirmed_at)
                        <form method="POST" action="{{ route('admin.appointments.remind', $a) }}" target="_blank" x-data @submit="setTimeout(() => location.reload(), 800)">
                            @csrf
                            <button class="btn btn-sm bg-[#25D366] text-white hover:bg-[#1ebe5b]"><x-brand name="whatsapp" class="size-4"/> {{ $a->reminded_at ? 'Lembrar de novo' : 'Lembrar no WhatsApp' }}</button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </section>
    @endif

    <div class="mt-8 grid gap-6 xl:grid-cols-[1fr_380px]">
        <section class="card">
            <div class="flex items-center justify-between border-b border-zinc-100 px-6 py-4">
                <h2 class="font-semibold text-zinc-900">Agenda de hoje <span class="font-normal text-zinc-500 first-letter:uppercase">· {{ today()->translatedFormat('l, d/m') }}</span></h2>
            </div>
            @forelse ($today as $a)
                <div class="flex flex-wrap items-center gap-4 border-b border-zinc-100 px-6 py-4 last:border-0">
                    <div class="w-16 shrink-0">
                        <p class="font-display text-lg font-semibold text-zinc-900">{{ $a->starts_at->format('H:i') }}</p>
                        <p class="text-xs text-zinc-500">até {{ $a->ends_at->format('H:i') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('admin.appointments.show', $a) }}" class="font-medium text-zinc-900 hover:text-brand-700">{{ $a->customer->name }}</a>
                        <p class="truncate text-sm text-zinc-500">{{ $a->vehicle->model }} · {{ $a->serviceNames() }}</p>
                    </div>
                    <x-status-badge :status="$a->status"/>
                    <form method="POST" action="{{ route('admin.appointments.status', $a) }}" class="flex gap-2">
                        @csrf @method('PATCH')
                        @if ($a->status === \App\Enums\AppointmentStatus::Pending)
                            <button name="status" value="confirmed" class="btn-ghost btn-sm">Confirmar</button>
                        @elseif ($a->status === \App\Enums\AppointmentStatus::Confirmed)
                            <button name="status" value="in_progress" class="btn-ghost btn-sm">Iniciar</button>
                        @elseif ($a->status === \App\Enums\AppointmentStatus::InProgress)
                            <button name="status" value="completed" class="btn-dark btn-sm">Concluir</button>
                        @endif
                    </form>
                </div>
            @empty
                <div class="px-6 py-14 text-center">
                    <x-icon name="calendar" class="mx-auto size-8 text-zinc-300"/>
                    <p class="mt-3 text-sm text-zinc-500">Nenhum agendamento para hoje.</p>
                </div>
            @endforelse
        </section>

        <section class="card self-start">
            <div class="border-b border-zinc-100 px-6 py-4">
                <h2 class="font-semibold text-zinc-900">Próximos dias</h2>
            </div>
            @forelse ($upcoming as $a)
                <a href="{{ route('admin.appointments.show', $a) }}" class="flex items-center gap-4 border-b border-zinc-100 px-6 py-3.5 last:border-0 hover:bg-zinc-50">
                    <div class="w-12 shrink-0 rounded-lg bg-zinc-100 py-1.5 text-center">
                        <p class="text-[10px] font-medium text-zinc-500 uppercase">{{ $a->starts_at->translatedFormat('M') }}</p>
                        <p class="font-display font-semibold text-zinc-900">{{ $a->starts_at->format('d') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-zinc-900">{{ $a->customer->name }}</p>
                        <p class="truncate text-xs text-zinc-500">{{ $a->starts_at->format('H:i') }} · {{ $a->serviceNames() }}</p>
                    </div>
                    <x-status-badge :status="$a->status"/>
                </a>
            @empty
                <p class="px-6 py-10 text-center text-sm text-zinc-500">Nada agendado para os próximos dias.</p>
            @endforelse
        </section>
    </div>
</x-layouts.admin>
