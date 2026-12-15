<x-layouts.admin :title="'Orçamento nº '.$quote->numberLabel()" :back="route('admin.quotes.index')">
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <section class="card min-w-0 self-start">
            <div class="flex items-start justify-between gap-3 border-b border-zinc-100 p-5 sm:p-6">
                <div class="min-w-0">
                    <h2 class="truncate font-display text-lg font-semibold text-zinc-900">{{ $quote->customer_name }}</h2>
                    <p class="mt-0.5 text-sm text-zinc-500">
                        {{ collect([$quote->formattedPhone(), $quote->vehicle_model, $quote->sizeLabel()])->filter()->join(' · ') ?: 'Sem telefone nem veículo' }}
                    </p>
                </div>
                @if ($quote->isExpired())
                    <span class="badge bg-zinc-100 text-zinc-600 ring-zinc-500/20">Vencido</span>
                @else
                    <span class="badge bg-emerald-50 text-emerald-700 ring-emerald-600/20">Vale até {{ $quote->valid_until->format('d/m') }}</span>
                @endif
            </div>

            <ul class="divide-y divide-zinc-100">
                @foreach ($quote->items as $item)
                    <li class="flex justify-between gap-4 px-5 py-3 text-sm sm:px-6">
                        <span class="text-zinc-700">{{ $item['description'] }}</span>
                        <span class="font-medium whitespace-nowrap text-zinc-900">{{ \App\Support\Dinheiro::format($item['price_cents']) }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="space-y-1.5 border-t border-zinc-100 bg-zinc-50/60 px-5 py-4 text-sm sm:px-6">
                @if ($quote->discount_cents)
                    <div class="flex justify-between"><dt class="text-zinc-500">Subtotal</dt><dd>{{ \App\Support\Dinheiro::format($quote->subtotalCents()) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500">Desconto</dt><dd class="text-emerald-700">− {{ \App\Support\Dinheiro::format($quote->discount_cents) }}</dd></div>
                @endif
                <div class="flex justify-between font-display text-lg font-semibold text-zinc-900"><dt>Total</dt><dd>{{ $quote->totalLabel() }}</dd></div>
            </dl>

            @if ($quote->notes)
                <div class="border-t border-zinc-100 px-5 py-4 text-sm whitespace-pre-line text-zinc-600 sm:px-6">{{ $quote->notes }}</div>
            @endif
        </section>

        <aside class="space-y-4 lg:sticky lg:top-6 lg:self-start">
            <div class="card space-y-3 p-5 sm:p-6" x-data="shareQuote(@js(['url' => route('admin.quotes.pdf', $quote), 'fileName' => $quote->fileName(), 'title' => 'Orçamento nº '.$quote->numberLabel()]))">
                <h2 class="font-display font-semibold text-zinc-900">Mandar para o cliente</h2>

                <button type="button" @click="share()" :disabled="busy" class="btn-primary w-full">
                    <x-icone name="note" class="size-4"/> <span x-text="busy ? 'Gerando PDF...' : 'Enviar PDF'"></span>
                </button>
                <p class="text-xs text-zinc-500">No celular, abre o compartilhar: escolha o WhatsApp e a conversa do cliente. No computador, o PDF é baixado.</p>

                @if ($url = $quote->whatsappUrl())
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="btn w-full bg-[#25D366] text-white hover:bg-[#1ebe5b]">
                        <x-marca name="whatsapp" class="size-4"/> Mandar link no WhatsApp
                    </a>
                    <p class="text-xs text-zinc-500">Abre a conversa com o cliente e uma mensagem pronta com o total e o link do PDF.</p>
                @endif

                <a href="{{ route('admin.quotes.pdf', $quote) }}" target="_blank" class="btn-ghost w-full bg-white"><x-icone name="external" class="size-4"/> Ver PDF</a>
            </div>

            <div class="card space-y-2 p-5 sm:p-6">
                <a href="{{ route('admin.quotes.create', ['copiar' => $quote->id]) }}" class="btn-ghost w-full bg-white"><x-icone name="plus" class="size-4"/> Novo a partir deste</a>
                <form method="POST" action="{{ route('admin.quotes.destroy', $quote) }}" data-confirm="Apagar o orçamento nº {{ $quote->numberLabel() }}?">
                    @csrf @method('DELETE')
                    <button class="btn-ghost w-full text-rose-600"><x-icone name="trash" class="size-4"/> Apagar</button>
                </form>
                <p class="pt-1 text-center text-xs text-zinc-400">Feito em {{ $quote->created_at->format('d/m/Y \à\s H:i') }}</p>
            </div>
        </aside>
    </div>
</x-layouts.admin>
