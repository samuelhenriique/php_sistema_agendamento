<x-layouts.admin :title="'Agendamento '.$appointment->code">
    <x-slot:actions>
        <a href="{{ route('admin.appointments.index') }}" class="btn-ghost btn-sm"><x-icon name="arrow-left" class="size-4"/> Voltar</a>
    </x-slot:actions>

    @php($customer = $appointment->customer)
    <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            <section class="card">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-6 py-4">
                    <div>
                        <p class="font-display text-xl font-semibold text-zinc-900 first-letter:uppercase">{{ $appointment->starts_at->translatedFormat('l, d \d\e F') }}</p>
                        <p class="text-sm text-zinc-500">{{ $appointment->starts_at->format('H:i') }} – {{ $appointment->ends_at->format('H:i') }} · {{ $appointment->durationLabel() }}</p>
                    </div>
                    <x-status-badge :status="$appointment->status" class="text-sm"/>
                    @if ($appointment->isUpcoming())
                        <div class="flex flex-wrap items-center gap-2">
                            <x-reminder-badge :appointment="$appointment"/>
                            @unless ($appointment->customer_confirmed_at)
                                <form method="POST" action="{{ route('admin.appointments.remind', $appointment) }}" target="_blank" x-data @submit="setTimeout(() => location.reload(), 800)">
                                    @csrf
                                    <button class="btn btn-sm bg-[#25D366] text-white hover:bg-[#1ebe5b]"><x-brand name="whatsapp" class="size-4"/> Lembrar no WhatsApp</button>
                                </form>
                            @endunless
                        </div>
                    @endif
                </div>
                <div class="divide-y divide-zinc-100">
                    @foreach ($appointment->services as $s)
                        <div class="flex items-center justify-between px-6 py-3 text-sm">
                            <span class="text-zinc-700">{{ $s->name }} <span class="text-zinc-400">· {{ \App\Support\Money::duration($s->pivot->duration_minutes) }}</span></span>
                            <span class="font-medium text-zinc-900">{{ \App\Support\Money::format($s->pivot->price_cents) }}</span>
                        </div>
                    @endforeach
                    @if ($appointment->pickup)
                        <div class="flex items-center justify-between px-6 py-3 text-sm">
                            <span class="flex items-center gap-2 text-zinc-700"><x-icon name="car" class="size-4 text-brand-600"/> Leva e traz{{ $appointment->deliveryZone ? ' · '.$appointment->deliveryZone->name : '' }}</span>
                            <span class="font-medium text-zinc-900">{{ $appointment->delivery_fee_cents ? \App\Support\Money::format($appointment->delivery_fee_cents) : 'Grátis' }}</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between bg-zinc-50 px-6 py-4">
                        <span class="font-medium text-zinc-900">Total</span>
                        <span class="font-display text-xl font-semibold text-zinc-900">{{ $appointment->totalLabel() }}</span>
                    </div>
                    <div class="flex items-center justify-between px-6 py-3 text-sm">
                        <span class="text-zinc-500">Pagamento (na hora)</span>
                        <span class="flex items-center gap-1.5 font-medium text-zinc-900"><x-icon :name="$appointment->paymentIcon()" class="size-4 text-brand-600"/> {{ $appointment->paymentLabel() }}</span>
                    </div>
                </div>
            </section>

            @if ($appointment->notes || $appointment->address)
                <section class="card space-y-4 p-6 text-sm">
                    @if ($appointment->address)
                        <div><p class="text-zinc-500">{{ $appointment->pickup ? 'Buscar o carro em' : 'Endereço' }}</p><p class="mt-1 text-zinc-800">{{ $appointment->address }}</p></div>
                    @endif
                    @if ($appointment->notes)
                        <div><p class="text-zinc-500">Observações do cliente</p><p class="mt-1 whitespace-pre-line text-zinc-800">{{ $appointment->notes }}</p></div>
                    @endif
                </section>
            @endif

            <section class="card p-6">
                <h2 class="font-semibold text-zinc-900">Alterar status</h2>
                <form method="POST" action="{{ route('admin.appointments.status', $appointment) }}" class="mt-4 flex flex-wrap gap-2">
                    @csrf @method('PATCH')
                    @foreach ($statuses as $s)
                        <button name="status" value="{{ $s->value }}" @disabled($appointment->status === $s)
                                @class(['badge px-3 py-1.5 text-sm transition', $s->badge(), 'opacity-40' => $appointment->status === $s, 'hover:brightness-95' => $appointment->status !== $s])>
                            {{ $s->label() }}
                        </button>
                    @endforeach
                </form>
                <p class="mt-3 text-xs text-zinc-500">Cancelado e "não compareceu" liberam o horário na agenda.</p>
            </section>

            <div class="grid gap-6 md:grid-cols-2">
                @if ($appointment->status->blocksSchedule())
                    {{-- Remarcar --}}
                    <section class="card p-6" x-data="slotPicker(@js(['date' => $appointment->starts_at->toDateString(), 'time' => '', 'duration' => $appointment->duration_minutes, 'ignore' => $appointment->id, 'slotsUrl' => route('admin.appointments.slots')]))">
                        <h2 class="font-semibold text-zinc-900">Remarcar</h2>
                        <p class="mt-1 text-xs text-zinc-500">Mantém serviços e valor. Ocupa {{ $appointment->durationLabel() }}.</p>
                        <form method="POST" action="{{ route('admin.appointments.reschedule', $appointment) }}" class="mt-4 space-y-3">
                            @csrf @method('PATCH')
                            <input type="date" name="date" x-model="date" min="{{ today()->toDateString() }}" class="field" aria-label="Nova data">
                            <input type="hidden" name="time" :value="time">
                            <p x-show="loading" class="text-sm text-zinc-500">Carregando...</p>
                            <p x-show="!loading && closed && !force" class="text-sm text-amber-700" x-text="reason || 'Fechado nesse dia'"></p>
                            <div x-show="!loading && !closed && !force" class="grid max-h-44 grid-cols-4 gap-1.5 overflow-y-auto">
                                <template x-for="slot in slots" :key="slot.time">
                                    <button type="button" @click="time = slot.time" :disabled="!slot.available" class="h-9 rounded-lg text-xs font-medium ring-1"
                                            :class="time === slot.time ? 'bg-brand-600 text-white ring-brand-600' : (slot.available ? 'ring-zinc-200 hover:ring-brand-500' : 'cursor-not-allowed text-zinc-300 line-through ring-zinc-100')"
                                            x-text="slot.time"></button>
                                </template>
                            </div>
                            <input x-show="force" x-cloak type="time" step="300" x-model="time" class="field" aria-label="Horário do encaixe">
                            <label class="flex items-center gap-2 text-xs text-zinc-600"><input type="checkbox" name="force" value="1" x-model="force" class="size-4 accent-brand-500"> Encaixe (ignorar conflito)</label>
                            @error('time')<p class="field-error">{{ $message }}</p>@enderror
                            <button class="btn-dark w-full" :disabled="!time">Remarcar<span x-show="time" x-text="' para ' + time"></span></button>
                        </form>
                    </section>
                @endif

                {{-- Valor final --}}
                <section class="card p-6">
                    <h2 class="font-semibold text-zinc-900">Valor final</h2>
                    <p class="mt-1 text-xs text-zinc-500">Desconto ou extra (ex.: carro muito sujo). Hoje: {{ $appointment->totalLabel() }}.</p>
                    <form method="POST" action="{{ route('admin.appointments.total', $appointment) }}" class="mt-4 space-y-3">
                        @csrf @method('PATCH')
                        <input name="total" inputmode="decimal" value="{{ old('total', number_format($appointment->total_cents / 100, 2, ',', '')) }}" class="field" aria-label="Valor final">
                        @error('total')<p class="field-error">{{ $message }}</p>@enderror
                        <button class="btn-ghost w-full">Salvar valor</button>
                    </form>
                </section>
            </div>

        </div>

        <aside class="space-y-6">
            <section class="card p-6">
                <div class="flex items-center gap-3">
                    <span class="grid size-11 place-items-center rounded-full bg-ink-950 font-display font-semibold text-brand-400">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <a href="{{ route('admin.customers.show', $customer) }}" class="block truncate font-semibold text-zinc-900 hover:text-brand-700">{{ $customer->name }}</a>
                        <p class="text-xs text-zinc-500">{{ $customer->appointments->count() }} agendamento(s)</p>
                    </div>
                </div>
                <dl class="mt-5 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Telefone</dt><dd class="text-zinc-800">{{ $customer->formattedPhone() }}</dd></div>
                    @if ($customer->email)<div class="flex justify-between gap-3"><dt class="text-zinc-500">E-mail</dt><dd class="truncate text-zinc-800">{{ $customer->email }}</dd></div>@endif
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Veículo</dt><dd class="text-right text-zinc-800">{{ $appointment->vehicle->model }}@if ($appointment->vehicleSizeLabel())<br><span class="text-xs text-zinc-500">{{ $appointment->vehicleSizeLabel() }}</span>@endif @if ($appointment->vehicle->plate)<br><span class="font-mono text-xs">{{ $appointment->vehicle->plate }}</span>@endif</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Agendado em</dt><dd class="text-zinc-800">{{ $appointment->created_at->format('d/m/Y H:i') }}</dd></div>
                </dl>
                @php($msg = 'Olá, '.\Illuminate\Support\Str::before($customer->name, ' ').'! Aqui é da '.config('business.name').'. Passando para confirmar seu horário '.$appointment->starts_at->translatedFormat('l, d/m \à\s H:i').' ('.$appointment->serviceNames().'). Podemos confirmar?')
                <a href="{{ $customer->whatsappUrl($msg) }}" target="_blank" rel="noopener" class="btn mt-5 w-full bg-emerald-500 text-white hover:bg-emerald-600">
                    <x-brand name="whatsapp" class="size-5"/> Chamar no WhatsApp
                </a>
                @if ($appointment->status === \App\Enums\AppointmentStatus::Completed && \App\Services\GoogleReviews::reviewUrl())
                    <a href="{{ $customer->whatsappUrl($appointment->reviewRequestMessage()) }}" target="_blank" rel="noopener" class="btn-ghost mt-3 w-full">
                        <x-icon name="star" class="size-5 text-amber-500"/> Pedir avaliação no Google
                    </a>
                    <p class="mt-2 text-center text-xs text-zinc-500">Abre o WhatsApp com o link para avaliar.</p>
                @endif
            </section>

            <section class="card p-6 text-sm">
                <p class="text-zinc-500">Link do cliente</p>
                <a href="{{ route('booking.show', $appointment) }}" target="_blank" class="mt-1 block truncate font-mono text-xs text-brand-700 hover:underline">{{ route('booking.show', $appointment) }}</a>
            </section>
        </aside>
    </div>
</x-layouts.admin>
