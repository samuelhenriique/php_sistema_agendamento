<x-layouts.admin :title="'Agendamento nº '.$appointment->number" :back="route('admin.appointments.index')">
    @php($customer = $appointment->customer)
    {{-- No celular vira uma coluna só, na ordem de uso: resumo, cliente, anotações, fotos, status e ajustes. --}}
    <div class="flex flex-col gap-4 sm:gap-6 xl:grid xl:grid-cols-[minmax(0,1fr)_340px] xl:items-start">
        <div class="contents xl:block xl:space-y-6">
            <section class="card overflow-hidden max-xl:order-1">
                <div class="space-y-3 border-b border-zinc-100 px-5 py-4 sm:px-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-display text-lg font-semibold text-zinc-900 first-letter:uppercase sm:text-xl">{{ $appointment->starts_at->translatedFormat('l, d \d\e F') }}</p>
                            <p class="text-sm text-zinc-500">{{ $appointment->starts_at->format('H:i') }} – {{ $appointment->ends_at->format('H:i') }} · {{ $appointment->durationLabel() }}</p>
                        </div>
                        <x-selo-status :status="$appointment->status" class="mt-1 shrink-0 text-sm"/>
                    </div>
                    <x-admin.acoes-rapidas :appointment="$appointment" class="[&_form]:flex-1 [&_form_button]:w-full max-sm:[&_button]:h-11 max-sm:[&>a]:size-11"/>
                    @if ($appointment->isUpcoming())
                        <div class="flex flex-wrap items-center gap-2">
                            <x-selo-lembrete :appointment="$appointment"/>
                            @unless ($appointment->customer_confirmed_at)
                                <form method="POST" action="{{ route('admin.appointments.remind', $appointment) }}" target="_blank" x-data @submit="setTimeout(() => location.reload(), 800)">
                                    @csrf
                                    <button class="btn btn-sm bg-[#25D366] text-white hover:bg-[#1ebe5b]"><x-marca name="whatsapp" class="size-4"/> Lembrar no WhatsApp</button>
                                </form>
                            @endunless
                        </div>
                    @endif
                </div>
                <div class="divide-y divide-zinc-100">
                    @foreach ($appointment->services as $s)
                        <div class="flex items-center justify-between gap-3 px-5 py-3 text-sm sm:px-6">
                            <span class="text-zinc-700">{{ $s->name }} <span class="text-zinc-400">· {{ \App\Support\Dinheiro::duration($s->pivot->duration_minutes) }}</span></span>
                            <span class="shrink-0 font-medium text-zinc-900">{{ \App\Support\Dinheiro::format($s->pivot->price_cents) }}</span>
                        </div>
                    @endforeach
                    @if ($appointment->pickup)
                        <div class="flex items-center justify-between gap-3 px-5 py-3 text-sm sm:px-6">
                            <span class="flex items-center gap-2 text-zinc-700"><x-icone name="car" class="size-4 shrink-0 text-brand-600"/> Leva e traz{{ $appointment->deliveryZone ? ' · '.$appointment->deliveryZone->name : '' }}</span>
                            <span class="shrink-0 font-medium text-zinc-900">{{ $appointment->delivery_fee_cents ? \App\Support\Dinheiro::format($appointment->delivery_fee_cents) : 'Grátis' }}</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between bg-zinc-50 px-5 py-4 sm:px-6">
                        <span class="font-medium text-zinc-900">Total</span>
                        <span class="font-display text-xl font-semibold text-zinc-900">{{ $appointment->totalLabel() }}</span>
                    </div>
                    <div class="flex items-center justify-between px-5 py-3 text-sm sm:px-6">
                        <span class="text-zinc-500">Pagamento (na hora)</span>
                        <span class="flex items-center gap-1.5 font-medium text-zinc-900"><x-icone :name="$appointment->paymentIcon()" class="size-4 text-brand-600"/> {{ $appointment->paymentLabel() }}</span>
                    </div>
                </div>
            </section>

            @if ($appointment->notes || $appointment->address)
                <section class="card space-y-4 p-5 text-sm max-xl:order-3 sm:p-6">
                    @if ($appointment->address)
                        <div>
                            <p class="text-zinc-500">{{ $appointment->pickup ? 'Buscar o carro em' : 'Endereço' }}</p>
                            <p class="mt-1 text-zinc-800">{{ $appointment->address }}</p>
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($appointment->address.', '.config('negocio.city')) }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1.5 py-1 font-medium text-brand-700 hover:underline"><x-icone name="map-pin" class="size-4"/> Abrir no mapa</a>
                        </div>
                    @endif
                    @if ($appointment->notes)
                        <div><p class="text-zinc-500">Observações do cliente</p><p class="mt-1 whitespace-pre-line text-zinc-800">{{ $appointment->notes }}</p></div>
                    @endif
                </section>
            @endif

            <section class="card p-5 max-xl:order-5 sm:p-6">
                <h2 class="font-semibold text-zinc-900">Alterar status</h2>
                <form method="POST" action="{{ route('admin.appointments.status', $appointment) }}" class="mt-4 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                    @csrf @method('PATCH')
                    @foreach ($statuses as $s)
                        <button name="status" value="{{ $s->value }}" @disabled($appointment->status === $s)
                                @class(['badge justify-center px-3 py-1.5 text-sm transition max-sm:h-11 max-sm:rounded-xl', $s->badge(), 'opacity-40' => $appointment->status === $s, 'hover:brightness-95' => $appointment->status !== $s])>
                            {{ $s->label() }}
                        </button>
                    @endforeach
                </form>
                <p class="mt-3 text-xs text-zinc-500">Cancelado e "não compareceu" liberam o horário na agenda.</p>
            </section>

            <div class="grid gap-4 max-xl:order-6 sm:gap-6 md:grid-cols-2">
                @if ($appointment->status->blocksSchedule())
                    {{-- Remarcar (recolhido no celular) --}}
                    <section class="card p-5 sm:p-6" x-data="slotPicker(@js(['date' => $appointment->starts_at->toDateString(), 'time' => '', 'duration' => $appointment->duration_minutes, 'ignore' => $appointment->id, 'slotsUrl' => route('admin.appointments.slots')]))">
                        <div x-data="{ open: @js($errors->has('time')) || window.matchMedia('(min-width: 768px)').matches }">
                            <button type="button" @click="open = !open" class="flex w-full items-center justify-between gap-3 text-left md:pointer-events-none" :aria-expanded="open">
                                <span>
                                    <span class="block font-semibold text-zinc-900">Remarcar</span>
                                    <span class="mt-1 block text-xs text-zinc-500">Mantém serviços e valor. Ocupa {{ $appointment->durationLabel() }}.</span>
                                </span>
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg text-zinc-400 transition md:hidden" :class="open && 'rotate-180'"><x-icone name="chevron-down" class="size-5"/></span>
                            </button>
                            <div x-show="open" x-collapse>
                                <form method="POST" action="{{ route('admin.appointments.reschedule', $appointment) }}" class="space-y-3 pt-4">
                                    @csrf @method('PATCH')
                                    <input type="date" name="date" x-model="date" min="{{ today()->toDateString() }}" class="field" aria-label="Nova data">
                                    <input type="hidden" name="time" :value="time">
                                    <p x-show="loading" class="text-sm text-zinc-500">Carregando...</p>
                                    <p x-show="!loading && closed && !force" class="text-sm text-amber-700" x-text="reason || 'Fechado nesse dia'"></p>
                                    <div x-show="!loading && !closed && !force" class="grid max-h-52 grid-cols-4 gap-1.5 overflow-y-auto p-0.5">
                                        <template x-for="slot in slots" :key="slot.time">
                                            <button type="button" @click="time = slot.time" :disabled="!slot.available" class="h-10 rounded-lg text-sm font-medium ring-1 sm:h-9 sm:text-xs"
                                                    :class="time === slot.time ? 'bg-brand-600 text-white ring-brand-600' : (slot.available ? 'ring-zinc-200 hover:ring-brand-500' : 'cursor-not-allowed text-zinc-300 line-through ring-zinc-100')"
                                                    x-text="slot.time"></button>
                                        </template>
                                    </div>
                                    <input x-show="force" x-cloak type="time" step="300" x-model="time" class="field" aria-label="Horário do encaixe">
                                    <label class="flex items-center gap-2 py-1 text-sm text-zinc-600"><input type="checkbox" name="force" value="1" x-model="force" class="size-5 accent-brand-500"> Encaixe (ignorar conflito)</label>
                                    @error('time')<p class="field-error">{{ $message }}</p>@enderror
                                    <button class="btn-dark w-full" :disabled="!time">Remarcar<span x-show="time" x-text="' para ' + time"></span></button>
                                </form>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- Valor final (só o dono) --}}
                @if (auth()->user()->isOwner())
                <section class="card p-5 sm:p-6">
                    <h2 class="font-semibold text-zinc-900">Valor final</h2>
                    <p class="mt-1 text-xs text-zinc-500">Desconto ou extra (ex.: carro muito sujo). Hoje: {{ $appointment->totalLabel() }}.</p>
                    <form method="POST" action="{{ route('admin.appointments.total', $appointment) }}" class="mt-4 flex gap-2">
                        @csrf @method('PATCH')
                        <div class="relative min-w-0 flex-1">
                            <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-sm text-zinc-400">R$</span>
                            <input name="total" inputmode="decimal" value="{{ old('total', number_format($appointment->total_cents / 100, 2, ',', '')) }}" class="field pl-11" aria-label="Valor final">
                        </div>
                        <button class="btn-ghost shrink-0">Salvar</button>
                    </form>
                    @error('total')<p class="field-error">{{ $message }}</p>@enderror
                </section>
                @endif
            </div>

            <div class="max-xl:order-4">
                @include('admin.agendamentos.partes.fotos')
            </div>
        </div>

        <aside class="contents xl:block xl:space-y-6">
            <section class="card p-5 max-xl:order-2 sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-ink-950 font-display font-semibold text-brand-400">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('admin.customers.show', $customer) }}" class="block truncate font-semibold text-zinc-900 hover:text-brand-700">{{ $customer->name }}</a>
                        <p class="text-xs text-zinc-500">{{ $customer->appointments->count() }} agendamento(s)</p>
                    </div>
                    <a href="{{ route('admin.customers.show', $customer) }}" class="-mr-2 grid size-10 shrink-0 place-items-center rounded-xl text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700" aria-label="Ver cliente"><x-icone name="chevron-right" class="size-5"/></a>
                </div>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Telefone</dt><dd class="text-zinc-800">{{ $customer->formattedPhone() }}</dd></div>
                    @if ($customer->email)<div class="flex justify-between gap-3"><dt class="shrink-0 text-zinc-500">E-mail</dt><dd class="min-w-0 truncate text-zinc-800">{{ $customer->email }}</dd></div>@endif
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Veículo</dt><dd class="text-right text-zinc-800">{{ $appointment->vehicle->model }}@if ($appointment->vehicleSizeLabel())<br><span class="text-xs text-zinc-500">{{ $appointment->vehicleSizeLabel() }}</span>@endif @if ($appointment->vehicle->plate)<br><span class="font-mono text-xs">{{ $appointment->vehicle->plate }}</span>@endif</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Agendado em</dt><dd class="text-zinc-800">{{ $appointment->created_at->format('d/m/Y H:i') }}</dd></div>
                </dl>
                @php($msg = 'Olá, '.\Illuminate\Support\Str::before($customer->name, ' ').'! Aqui é da '.config('negocio.name').'. Passando para confirmar seu horário '.$appointment->starts_at->translatedFormat('l, d/m \à\s H:i').' ('.$appointment->serviceNames().'). Podemos confirmar?')
                <div class="mt-5 grid grid-cols-[auto_1fr] gap-2">
                    <a href="{{ $customer->telUrl() }}" class="btn-ghost px-4" aria-label="Ligar para {{ $customer->name }}">
                        <x-icone name="phone" class="size-5"/> Ligar
                    </a>
                    <a href="{{ $customer->whatsappUrl($msg) }}" target="_blank" rel="noopener" class="btn bg-[#25D366] text-white hover:bg-[#1ebe5b]">
                        <x-marca name="whatsapp" class="size-5"/> WhatsApp
                    </a>
                </div>
                @if ($appointment->status === \App\Enums\StatusAgendamento::Completed && \App\Services\AvaliacoesGoogle::reviewUrl())
                    <a href="{{ $customer->whatsappUrl($appointment->reviewRequestMessage()) }}" target="_blank" rel="noopener" class="btn-ghost mt-2 w-full">
                        <x-icone name="star" class="size-5 text-amber-500"/> Pedir avaliação no Google
                    </a>
                    <p class="mt-2 text-center text-xs text-zinc-500">Abre o WhatsApp com o link para avaliar.</p>
                @endif
            </section>

            <x-admin.anotacoes-cliente :customer="$customer" class="max-xl:order-3"/>

            <section class="card p-5 text-sm max-xl:order-7 sm:p-6" x-data="{ copied: false }">
                <p class="text-zinc-500">Link do cliente</p>
                <div class="mt-1 flex items-center gap-2">
                    <a href="{{ route('booking.show', $appointment) }}" target="_blank" class="min-w-0 flex-1 truncate font-mono text-xs text-brand-700 hover:underline">{{ route('booking.show', $appointment) }}</a>
                    <button type="button" @click="navigator.clipboard?.writeText(@js(route('booking.show', $appointment))); copied = true; setTimeout(() => copied = false, 2000)" class="btn-ghost btn-sm shrink-0" x-text="copied ? 'Copiado!' : 'Copiar'">Copiar</button>
                </div>
            </section>
        </aside>
    </div>
</x-layouts.admin>
