<x-layouts.admin title="Novo orçamento" :back="route('admin.quotes.index')">

    <form method="POST" action="{{ route('admin.quotes.store') }}" x-data="adminQuote(@js($config))"
          class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        @csrf
        <input type="hidden" name="vehicle_size" :value="size">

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
                        <label for="phone" class="field-label">WhatsApp <span class="font-normal text-zinc-400">(opcional)</span></label>
                        <input id="phone" name="phone" type="tel" inputmode="tel" x-model="phone" @input="maskPhone()" @blur="lookup()" class="field" placeholder="(48) 99999-9999">
                        <p class="mt-1.5 text-xs" x-show="lookupState" x-cloak :class="lookupState === 'found' ? 'text-emerald-700' : 'text-zinc-500'"
                           x-text="lookupState === 'loading' ? 'Procurando...' : (lookupState === 'found' ? '✓ Cliente já cadastrado: dados preenchidos.' : 'Cliente novo.')"></p>
                    </div>
                    <div>
                        <label for="customer_name" class="field-label">Nome</label>
                        <input id="customer_name" name="customer_name" x-model="name" required maxlength="120" class="field" autocapitalize="words">
                    </div>
                </div>
            </section>

            {{-- Veículo --}}
            <section class="card space-y-5 p-5 sm:p-6">
                <h2 class="font-display font-semibold text-zinc-900">Veículo</h2>
                <div class="flex flex-wrap gap-2" x-show="vehicles.length" x-cloak>
                    <template x-for="v in vehicles" :key="v.model + v.plate">
                        <button type="button" @click="model = v.model" class="rounded-lg px-3 py-1.5 text-sm ring-1 transition"
                                :class="model === v.model ? 'bg-ink-950 text-white ring-ink-950' : 'ring-zinc-200 hover:ring-zinc-400'" x-text="v.model"></button>
                    </template>
                </div>
                <div>
                    <label for="vehicle_model" class="field-label">Modelo <span class="font-normal text-zinc-400">(opcional)</span></label>
                    <input id="vehicle_model" name="vehicle_model" x-model="model" maxlength="80" class="field" placeholder="Ex.: Onix">
                </div>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (config('negocio.vehicle_sizes') as $value => $s)
                        <button type="button" @click="size = size === '{{ $value }}' ? '' : '{{ $value }}'" class="rounded-xl px-2 py-3 text-sm font-semibold ring-1 transition"
                                :class="size === '{{ $value }}' ? 'bg-brand-50 ring-2 ring-brand-600 text-zinc-900' : 'ring-zinc-200 text-zinc-700 hover:ring-zinc-300'">{{ $s['label'] }}</button>
                    @endforeach
                </div>
                <p class="text-xs text-zinc-500">O porte define o preço dos serviços que variam pelo tamanho do carro.</p>
            </section>

            {{-- Serviços da tabela --}}
            <section class="card p-5 sm:p-6">
                <h2 class="font-display font-semibold text-zinc-900">Serviços da tabela</h2>
                <p class="mt-1 text-sm text-zinc-500">Toque para incluir no orçamento. O valor entra pela tabela e pode ser mudado embaixo.</p>
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    <template x-for="s in visibleServices" :key="s.id">
                        <button type="button" @click="toggleService(s)" class="flex items-center gap-3 rounded-xl p-3 text-left ring-1 transition"
                                :class="isChosen(s) ? 'bg-brand-50/60 ring-2 ring-brand-500' : 'ring-zinc-200 hover:ring-zinc-300'">
                            <span class="grid size-5 shrink-0 place-items-center rounded-md ring-1" :class="isChosen(s) ? 'bg-brand-500 text-white ring-brand-500' : 'ring-zinc-300'">
                                <x-icone name="check" class="size-3.5" x-show="isChosen(s)"/>
                            </span>
                            <span class="min-w-0 flex-1 text-sm font-medium text-zinc-900" x-text="s.name"></span>
                            <span class="text-sm font-semibold whitespace-nowrap text-zinc-900" x-text="priceLabel(s)"></span>
                        </button>
                    </template>
                </div>
            </section>

            {{-- Itens --}}
            <section class="card p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-display font-semibold text-zinc-900">Itens do orçamento</h2>
                    <button type="button" @click="addItem()" class="btn-ghost btn-sm bg-white"><x-icone name="plus" class="size-4"/> Item livre</button>
                </div>
                <p class="mt-1 text-sm text-zinc-500">Ex.: "Remoção de chuva ácida", "Limpeza de teto". Deixe claro o que está incluso.</p>

                <div class="mt-4 space-y-3">
                    <template x-for="(item, i) in items" :key="item.key">
                        <div class="flex flex-wrap items-start gap-2 border-b border-zinc-100 pb-3 last:border-0 last:pb-0 sm:flex-nowrap sm:border-0 sm:pb-0">
                            <div class="min-w-0 basis-full sm:basis-0 sm:flex-1">
                                <label class="sr-only" :for="'desc' + item.key">Descrição</label>
                                <input :id="'desc' + item.key" :name="`items[${i}][description]`" x-model="item.description" data-item-description required maxlength="120" class="field" placeholder="Descrição do serviço">
                            </div>
                            <div class="min-w-0 flex-1 sm:w-36 sm:flex-none">
                                <label class="sr-only" :for="'price' + item.key">Valor</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-zinc-400">R$</span>
                                    <input :id="'price' + item.key" :name="`items[${i}][price]`" x-model="item.price" inputmode="decimal" required class="field pl-9" placeholder="0,00">
                                </div>
                            </div>
                            <button type="button" @click="removeItem(item)" class="grid size-11 shrink-0 place-items-center rounded-xl text-zinc-400 hover:bg-rose-50 hover:text-rose-600" aria-label="Tirar item">
                                <x-icone name="trash" class="size-4"/>
                            </button>
                        </div>
                    </template>
                </div>
            </section>

            <section class="card p-5 sm:p-6">
                <label for="notes" class="field-label">Observações <span class="font-normal text-zinc-400">(aparecem no PDF)</span></label>
                <textarea id="notes" name="notes" rows="3" maxlength="1000" class="field" placeholder="Ex.: Valor pode mudar se o carro estiver muito sujo. Inclui leva e traz no Centro.">{{ $config['old']['notes'] }}</textarea>
            </section>
        </div>

        {{-- Resumo --}}
        <aside class="space-y-4 lg:sticky lg:top-6 lg:self-start">
            <div class="card space-y-4 p-5 sm:p-6">
                <h2 class="font-display font-semibold text-zinc-900">Resumo</h2>
                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-zinc-500">Subtotal</dt><dd x-text="money(subtotal)"></dd></div>
                    <div class="flex justify-between" x-show="discountCents" x-cloak><dt class="text-zinc-500">Desconto</dt><dd class="text-emerald-700" x-text="'− ' + money(discountCents)"></dd></div>
                    <div class="flex justify-between border-t border-zinc-100 pt-2 text-base font-semibold text-zinc-900"><dt>Total</dt><dd x-text="money(total)"></dd></div>
                </dl>

                <div>
                    <label for="discount" class="field-label">Desconto (R$) <span class="font-normal text-zinc-400">(opcional)</span></label>
                    <input id="discount" name="discount" x-model="discount" inputmode="decimal" class="field" placeholder="0,00">
                </div>

                <div>
                    <label for="valid_days" class="field-label">Vale por quantos dias</label>
                    <input id="valid_days" name="valid_days" type="number" min="1" max="90" value="{{ $config['old']['valid_days'] }}" required class="field">
                </div>

                <button class="btn-dark w-full" :disabled="!name.trim() || !subtotal"><x-icone name="note" class="size-4"/> Criar orçamento</button>
                <p class="text-center text-xs text-zinc-500" x-show="!name.trim() || !subtotal" x-text="!name.trim() ? 'Coloque o nome do cliente.' : 'Adicione pelo menos um item com valor.'"></p>
            </div>
        </aside>
    </form>
</x-layouts.admin>
