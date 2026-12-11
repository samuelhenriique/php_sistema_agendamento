<x-layouts.admin :title="$customer->name">
    <x-slot:actions>
        <a href="{{ route('admin.customers.index') }}" class="btn-ghost btn-sm"><x-icon name="arrow-left" class="size-4"/> Voltar</a>
    </x-slot:actions>

    @php
        $completed = $customer->appointments->filter(fn ($a) => $a->status === \App\Enums\AppointmentStatus::Completed);
    @endphp

    <div class="grid gap-6 xl:grid-cols-[320px_1fr]">
        <aside class="space-y-6">
            <section class="card p-6">
                <span class="grid size-14 place-items-center rounded-full bg-ink-950 font-display text-xl font-semibold text-brand-400">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                <h2 class="mt-4 font-display text-lg font-semibold text-zinc-900">{{ $customer->name }}</h2>
                <p class="text-sm text-zinc-500">Cliente desde {{ $customer->created_at->format('m/Y') }}</p>
                <dl class="mt-5 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Telefone</dt><dd class="text-zinc-800">{{ $customer->formattedPhone() }}</dd></div>
                    @if ($customer->email)<div class="flex justify-between gap-3"><dt class="text-zinc-500">E-mail</dt><dd class="truncate text-zinc-800">{{ $customer->email }}</dd></div>@endif
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Serviços concluídos</dt><dd class="text-zinc-800">{{ $completed->count() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Total gasto</dt><dd class="font-semibold text-zinc-900">{{ \App\Support\Money::format($completed->sum('total_cents')) }}</dd></div>
                </dl>
                <a href="{{ $customer->whatsappUrl() }}" target="_blank" rel="noopener" class="btn mt-5 w-full bg-emerald-500 text-white hover:bg-emerald-600"><x-brand name="whatsapp" class="size-5"/> WhatsApp</a>
            </section>

            <section class="card p-6">
                <h3 class="font-semibold text-zinc-900">Veículos</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($customer->vehicles as $v)
                        <li class="flex items-center justify-between gap-3 rounded-lg bg-zinc-50 px-3 py-2">
                            <span class="flex items-center gap-2 text-zinc-700"><x-icon name="car" class="size-4 text-zinc-400"/> {{ $v->model }}</span>
                            @if ($v->plate)<span class="font-mono text-xs text-zinc-500">{{ $v->plate }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </aside>

        <section class="card self-start">
            <div class="border-b border-zinc-100 px-6 py-4"><h3 class="font-semibold text-zinc-900">Histórico</h3></div>
            @foreach ($customer->appointments as $a)
                <a href="{{ route('admin.appointments.show', $a) }}" class="flex flex-wrap items-center gap-4 border-b border-zinc-100 px-6 py-4 last:border-0 hover:bg-zinc-50">
                    <div class="w-24 shrink-0">
                        <p class="font-medium text-zinc-900">{{ $a->starts_at->format('d/m/Y') }}</p>
                        <p class="text-xs text-zinc-500">{{ $a->starts_at->format('H:i') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm text-zinc-700">{{ $a->serviceNames() }}</p>
                        <p class="text-xs text-zinc-500">{{ $a->vehicle->model }}</p>
                    </div>
                    <span class="text-sm font-medium text-zinc-900">{{ $a->totalLabel() }}</span>
                    <x-status-badge :status="$a->status"/>
                </a>
            @endforeach
        </section>
    </div>
</x-layouts.admin>
