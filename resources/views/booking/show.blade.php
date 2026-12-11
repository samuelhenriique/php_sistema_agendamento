<x-layouts.site title="Agendamento {{ $appointment->code }}">
    @php $status = $appointment->status; @endphp
    <section class="relative isolate overflow-hidden bg-ink-950 pt-32 pb-40 text-white">
        <div class="pointer-events-none absolute -top-40 left-1/2 -z-10 size-[44rem] -translate-x-1/2 rounded-full bg-brand-500/15 blur-3xl"></div>
        <div class="mx-auto max-w-2xl px-5 text-center">
            @if (session('just_booked'))
                <span class="mx-auto grid size-16 place-items-center rounded-full bg-brand-600 text-white shadow-lg shadow-brand-600/40"><x-icon name="check" class="size-8"/></span>
                <h1 class="mt-6 font-display text-3xl font-semibold sm:text-4xl">Agendamento recebido!</h1>
                <p class="mt-3 text-zinc-400">Falta só um passo: envie a mensagem no WhatsApp para a gente confirmar seu horário.</p>
            @else
                <p class="eyebrow">Seu agendamento</p>
                <h1 class="mt-3 font-display text-3xl font-semibold sm:text-4xl">{{ $appointment->starts_at->translatedFormat('d \d\e F') }}, às {{ $appointment->starts_at->format('H:i') }}</h1>
            @endif
        </div>
    </section>

    <section class="relative -mt-28 pb-24">
        <div class="mx-auto max-w-2xl px-5">
            @if (session('status'))
                <div class="mb-4 rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200">{{ session('status') }}</div>
            @endif

            <div class="card overflow-hidden shadow-xl shadow-zinc-900/5">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-6 py-5">
                    <div>
                        <p class="text-xs text-zinc-500">Código</p>
                        <p class="font-mono text-lg font-semibold tracking-wider text-zinc-900">{{ $appointment->code }}</p>
                    </div>
                    <span class="badge {{ $status->badge() }}">{{ $status->label() }}</span>
                </div>

                @if ($appointment->canBeConfirmedByCustomer())
                    <div id="confirmar" class="flex flex-col gap-4 border-b border-zinc-100 bg-brand-50/60 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-semibold text-zinc-900">Vai dar certo esse horário?</p>
                            <p class="text-sm text-zinc-600">Confirme sua presença para deixarmos tudo pronto para o seu carro.</p>
                        </div>
                        <form method="POST" action="{{ route('booking.confirm', $appointment) }}" class="shrink-0">
                            @csrf
                            <button class="btn-primary w-full sm:w-auto"><x-icon name="check" class="size-4"/> Confirmar presença</button>
                        </form>
                    </div>
                @elseif ($appointment->customer_confirmed_at && $appointment->isUpcoming())
                    <div class="flex items-center gap-3 border-b border-zinc-100 bg-emerald-50/70 px-6 py-4 text-sm text-emerald-800">
                        <x-icon name="check-circle" class="size-5 shrink-0 text-emerald-600"/>
                        <span><strong class="font-semibold">Presença confirmada.</strong> Esperamos você {{ $appointment->starts_at->isToday() ? 'hoje' : ($appointment->starts_at->isTomorrow() ? 'amanhã' : 'no dia '.$appointment->starts_at->format('d/m')) }} às {{ $appointment->starts_at->format('H:i') }}.</span>
                    </div>
                @endif

                <dl class="grid gap-x-6 gap-y-5 px-6 py-6 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-zinc-500">Data e horário</dt>
                        <dd class="mt-1 font-medium text-zinc-900 first-letter:uppercase">{{ $appointment->starts_at->translatedFormat('l, d/m/Y') }}<br>{{ $appointment->starts_at->format('H:i') }} – {{ $appointment->ends_at->format('H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Veículo</dt>
                        <dd class="mt-1 font-medium text-zinc-900">{{ $appointment->vehicle->model }}@if ($appointment->vehicleSizeLabel()) <span class="font-normal text-zinc-500">· {{ $appointment->vehicleSizeLabel() }}</span>@endif @if ($appointment->vehicle->plate)<br><span class="font-mono">{{ $appointment->vehicle->plate }}</span>@endif</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-zinc-500">Serviços</dt>
                        <dd class="mt-2 divide-y divide-zinc-100 rounded-xl ring-1 ring-zinc-100">
                            @foreach ($appointment->services as $service)
                                <div class="flex justify-between px-4 py-2.5">
                                    <span class="text-zinc-700">{{ $service->name }}</span>
                                    <span class="font-medium text-zinc-900">{{ \App\Support\Money::format($service->pivot->price_cents) }}</span>
                                </div>
                            @endforeach
                            @if ($appointment->pickup)
                                <div class="flex justify-between px-4 py-2.5">
                                    <span class="text-zinc-700">Leva e traz{{ $appointment->deliveryZone ? ' · '.$appointment->deliveryZone->name : '' }}</span>
                                    <span class="font-medium text-zinc-900">{{ $appointment->delivery_fee_cents ? \App\Support\Money::format($appointment->delivery_fee_cents) : 'Grátis' }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between bg-zinc-50 px-4 py-3">
                                <span class="font-medium text-zinc-900">Total</span>
                                <span class="font-display text-lg font-semibold text-zinc-900">{{ $appointment->totalLabel() }}</span>
                            </div>
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-zinc-500">Pagamento</dt>
                        <dd class="mt-2 flex items-center gap-3 rounded-xl bg-brand-50/60 px-4 py-3 ring-1 ring-brand-100">
                            <span class="grid size-9 place-items-center rounded-lg bg-brand-600 text-white"><x-icon :name="$appointment->paymentIcon()" class="size-5"/></span>
                            <span><span class="block font-medium text-zinc-900">{{ $appointment->paymentLabel() }}</span><span class="block text-xs text-zinc-500">{{ config('business.payment_note') }} Nada foi cobrado agora.</span></span>
                        </dd>
                    </div>
                    @if ($appointment->pickup)
                        <div class="sm:col-span-2">
                            <dt class="text-zinc-500">Buscamos o carro em</dt>
                            <dd class="mt-1 font-medium text-zinc-900">{{ $appointment->address }}</dd>
                        </div>
                    @endif
                    @if ($appointment->payment_method === 'pix' && \App\Support\Pix::enabled() && $status !== \App\Enums\AppointmentStatus::Canceled)
                        @php
                            $pixCode = \App\Support\Pix::payload($appointment->total_cents, $appointment->code);
                        @endphp
                        <div class="sm:col-span-2" x-data="{ copied: false, qr: false }">
                            <dt class="text-zinc-500">Pix para a entrega</dt>
                            <dd class="mt-2 rounded-xl ring-1 ring-zinc-200">
                                <div class="p-4">
                                    <p class="text-xs text-zinc-500">Na hora de buscar o carro, é só colar este código no app do banco: o valor de <strong class="text-zinc-800">{{ $appointment->totalLabel() }}</strong> já vem preenchido.</p>
                                    <p class="mt-3 truncate rounded-lg bg-zinc-50 px-3 py-2 font-mono text-xs text-zinc-600" title="{{ $pixCode }}">{{ $pixCode }}</p>
                                    <div class="mt-3 grid grid-cols-2 gap-2">
                                        <button type="button" class="btn-dark h-11 px-3"
                                                @click="navigator.clipboard.writeText(@js($pixCode)).then(() => { copied = true; setTimeout(() => copied = false, 2500) })">
                                            <x-icon name="check" class="size-4" x-show="copied"/>
                                            <span x-text="copied ? 'Copiado!' : 'Copiar código Pix'"></span>
                                        </button>
                                        <button type="button" @click="qr = !qr" class="btn-ghost h-11 px-3" x-text="qr ? 'Esconder QR Code' : 'Ver QR Code'"></button>
                                    </div>
                                </div>
                                <div x-show="qr" x-collapse x-cloak class="border-t border-zinc-100 p-4">
                                    <div class="mx-auto w-56 [&_svg]:h-auto [&_svg]:w-full">{!! \App\Support\Pix::qrSvg($pixCode) !!}</div>
                                    <p class="mt-2 text-center text-xs text-zinc-500">{{ config('business.pix.name') }}</p>
                                </div>
                            </dd>
                        </div>
                    @endif
                    @if ($appointment->notes)
                        <div class="sm:col-span-2">
                            <dt class="text-zinc-500">Observações</dt>
                            <dd class="mt-1 whitespace-pre-line text-zinc-700">{{ $appointment->notes }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="flex flex-col gap-3 border-t border-zinc-100 bg-zinc-50/60 px-6 py-5 sm:flex-row">
                    @if ($status->blocksSchedule())
                        <a href="{{ $appointment->businessWhatsappUrl() }}" target="_blank" rel="noopener" class="btn flex-1 bg-emerald-500 text-white hover:bg-emerald-600">
                            <x-brand name="whatsapp" class="size-5"/> Enviar no WhatsApp
                        </a>
                    @endif
                    <a href="{{ route('home') }}" class="btn-ghost flex-1 bg-white">Voltar ao site</a>
                </div>
            </div>

            <p class="mt-6 text-center text-sm text-zinc-500">Guarde este link: por ele você acompanha o status do agendamento.</p>

            @if ($appointment->canBeCanceledByCustomer())
                <form method="POST" action="{{ route('booking.cancel', $appointment) }}" class="mt-4 text-center"
                      x-data @submit="if (!confirm('Cancelar este agendamento?')) $event.preventDefault()">
                    @csrf
                    <button class="text-sm font-medium text-rose-600 hover:text-rose-700">Cancelar agendamento</button>
                </form>
            @endif
        </div>
    </section>
</x-layouts.site>
