<x-layouts.admin title="Novo agendamento" :back="route('admin.appointments.index')">

    <form method="POST" action="{{ route('admin.appointments.store') }}" x-data="adminBooking(@js($config))"
          class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        @csrf
        <template x-for="id in selected" :key="id"><input type="hidden" name="services[]" :value="id"></template>
        <input type="hidden" name="vehicle_size" :value="size">
        <input type="hidden" name="time" :value="time">

        <div class="space-y-6">
            @if ($errors->any())
                <div class="rounded-xl bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-rose-200">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            {{-- Cliente --}}
            <section class="card space-y-5 p-5 sm:p-6">
                <h2 class="font-display font-semibold text-zinc-900">Cliente</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="phone" class="field-label">WhatsApp / telefone</label>
                        <input id="phone" name="phone" type="tel" inputmode="tel" x-model="phone" @input="maskPhone()" @blur="phoneTouched = true; lookup()" :class="phoneError && '!ring-2 !ring-rose-400'" @keydown.enter.prevent="lookup()" required class="field" placeholder="(48) 99999-9999">
                        <p x-show="phoneError" x-cloak x-text="phoneError" class="field-error" role="alert"></p>
                        @error('phone')<p x-show="!phoneError" class="field-error">{{ $message }}</p>@enderror
                        <p class="mt-1.5 text-xs" x-show="lookupState && !phoneError" x-cloak
                           :class="lookupState === 'found' ? 'text-emerald-700' : 'text-zinc-500'"
                           x-text="lookupState === 'loading' ? 'Procurando...' : (lookupState === 'found' ? '✓ Cliente já cadastrado: dados preenchidos.' : 'Cliente novo.')"></p>
                    </div>
                    <div>
                        <label for="name" class="field-label">Nome</label>
                        <input id="name" name="name" x-model="name" required class="field" autocapitalize="words">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="email" class="field-label">E-mail <span class="font-normal text-zinc-400">(opcional)</span></label>
                        <input id="email" name="email" type="email" x-model="email" class="field">
                    </div>
                </div>
            </section>

            {{-- Carro --}}
            <section class="card space-y-5 p-5 sm:p-6">
                <h2 class="font-display font-semibold text-zinc-900">Carro</h2>
                <div class="flex flex-wrap gap-2" x-show="vehicles.length" x-cloak>
                    <template x-for="v in vehicles" :key="v.model + v.plate">
                        <button type="button" @click="useVehicle(v)" class="rounded-lg px-3 py-1.5 text-sm ring-1 transition"
                                :class="model === v.model && (plate || '') === (v.plate || '') ? 'bg-ink-950 text-white ring-ink-950' : 'ring-zinc-200 hover:ring-zinc-400'"
                                x-text="v.model + (v.plate ? ' · ' + v.plate : '')"></button>
                    </template>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="vehicle_model" class="field-label">Modelo</label>
                        <input id="vehicle_model" name="vehicle_model" x-model="model" required class="field" placeholder="Ex.: Onix">
                    </div>
                    <div>
                        <label for="plate" class="field-label">Placa <span class="font-normal text-zinc-400">(opcional)</span></label>
                        <input id="plate" name="plate" x-model="plate" @input="plate = plate.toUpperCase()" maxlength="8" class="field">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (config('negocio.vehicle_sizes') as $value => $s)
                        <button type="button" @click="size = '{{ $value }}'" class="rounded-xl px-2 py-3 text-sm font-semibold ring-1 transition"
                                :class="size === '{{ $value }}' ? 'bg-brand-50 ring-2 ring-brand-600 text-zinc-900' : 'ring-zinc-200 text-zinc-700 hover:ring-zinc-300'">{{ $s['label'] }}</button>
                    @endforeach
                </div>
            </section>

            {{-- Serviços --}}
            <section class="card p-5 sm:p-6">
                <h2 class="font-display font-semibold text-zinc-900">Serviços</h2>
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    <template x-for="s in visibleServices" :key="s.id">
                        <button type="button" @click="toggle(s.id)" class="flex items-center gap-3 rounded-xl p-3 text-left ring-1 transition"
                                :class="selected.includes(s.id) ? 'bg-brand-50/60 ring-2 ring-brand-500' : 'ring-zinc-200 hover:ring-zinc-300'">
                            <span class="grid size-5 shrink-0 place-items-center rounded-md ring-1" :class="selected.includes(s.id) ? 'bg-brand-500 text-white ring-brand-500' : 'ring-zinc-300'">
                                <x-icone name="check" class="size-3.5" x-show="selected.includes(s.id)"/>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-zinc-900" x-text="s.name"></span>
                                <span class="block text-xs text-zinc-500" x-text="minutes(s.duration)"></span>
                            </span>
                            <span class="text-sm font-semibold text-zinc-900" x-text="priceOf(s) === null ? (size ? 'A definir' : '—') : money(priceOf(s))"></span>
                        </button>
                    </template>
                </div>
            </section>

            {{-- Data e horário --}}
            <section class="card space-y-4 p-5 sm:p-6">
                <h2 class="font-display font-semibold text-zinc-900">Data e horário</h2>
                <div class="grid gap-4 sm:grid-cols-[200px_1fr] sm:items-end">
                    <div>
                        <label for="date" class="field-label">Data</label>
                        <input id="date" type="date" name="date" x-model="date" min="{{ today()->toDateString() }}" required class="field">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-zinc-700 sm:pb-3">
                        <input type="checkbox" name="force" value="1" x-model="force" class="size-4 accent-brand-500">
                        Encaixe: marcar mesmo com conflito de horário
                    </label>
                </div>

                <p x-show="!chosen.length" class="rounded-xl bg-zinc-50 p-4 text-sm text-zinc-500">Escolha os serviços para ver os horários livres.</p>
                <template x-if="chosen.length">
                    <div>
                        <p x-show="loading" class="text-sm text-zinc-500">Carregando horários...</p>
                        <p x-show="!loading && closed" class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800" x-text="(reason || 'Fechado nesse dia') + '. Use o encaixe para marcar mesmo assim.'"></p>
                        <div x-show="!loading && !closed && !force" class="grid grid-cols-4 gap-2 sm:grid-cols-6">
                            <template x-for="slot in slots" :key="slot.time">
                                <button type="button" @click="time = slot.time" :disabled="!slot.available" class="h-10 rounded-lg text-sm font-medium ring-1 transition"
                                        :class="time === slot.time ? 'bg-brand-600 text-white ring-brand-600' : (slot.available ? 'ring-zinc-200 hover:ring-brand-500' : 'cursor-not-allowed text-zinc-300 line-through ring-zinc-100')"
                                        x-text="slot.time"></button>
                            </template>
                        </div>
                        <div x-show="force" x-cloak class="max-w-40">
                            <label for="force_time" class="field-label">Horário do encaixe</label>
                            <input id="force_time" type="time" step="300" x-model="time" class="field">
                        </div>
                    </div>
                </template>
            </section>

            <section class="card grid gap-5 p-5 sm:p-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="address" class="field-label">Endereço <span class="font-normal text-zinc-400">(se for buscar o carro)</span></label>
                    <input id="address" name="address" value="{{ old('address') }}" class="field">
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="field-label">Observações</label>
                    <textarea id="notes" name="notes" rows="2" class="field">{{ old('notes') }}</textarea>
                </div>
            </section>
        </div>

        {{-- Resumo --}}
        <aside class="space-y-4 lg:sticky lg:top-6 lg:self-start">
            <div class="card space-y-4 p-5 sm:p-6">
                <h2 class="font-display font-semibold text-zinc-900">Resumo</h2>
                <ul class="space-y-1.5 text-sm" x-show="chosen.length">
                    <template x-for="s in chosen" :key="s.id">
                        <li class="flex justify-between gap-3"><span class="text-zinc-600" x-text="s.name"></span><span x-text="priceOf(s) === null ? 'A definir' : money(priceOf(s))"></span></li>
                    </template>
                </ul>
                <p class="text-sm text-zinc-500" x-show="chosen.length" x-text="minutes(duration) + ' na agenda'"></p>

                <div>
                    <label for="total" class="field-label">Valor final (R$)</label>
                    <input id="total" name="total" inputmode="decimal" x-model="total" @input="totalEdited = true" class="field" :placeholder="money(suggested).replace('R$', '').trim()">
                    <p class="mt-1.5 text-xs text-zinc-500">Em branco = <span x-text="money(suggested)"></span> pela tabela. Preencha para dar desconto ou cobrar extra.</p>
                    <p class="mt-1.5 text-xs font-medium text-amber-700" x-show="hasUndefinedPrice && !total">Tem serviço "a definir" nesse porte: informe o valor final.</p>
                </div>

                <div>
                    <label for="payment_method" class="field-label">Pagamento</label>
                    <select id="payment_method" name="payment_method" class="field">
                        @foreach (config('negocio.payment_methods') as $value => $m)
                            <option value="{{ $value }}" @selected(old('payment_method', 'pix') === $value)>{{ $m['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <button class="btn-dark w-full" :disabled="!chosen.length || !size || !time">Criar agendamento</button>
                <p class="text-center text-xs text-zinc-500" x-show="!chosen.length || !size || !time" x-text="!size ? 'Escolha o porte do carro.' : (!chosen.length ? 'Escolha os serviços.' : 'Escolha o horário.')"></p>
            </div>
        </aside>
    </form>
</x-layouts.admin>
