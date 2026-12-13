<x-layouts.admin :title="$customer->name" :back="route('admin.customers.index')">

    @php
        $completed = $customer->appointments->filter(fn ($a) => $a->status === \App\Enums\StatusAgendamento::Completed);
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:gap-6 xl:grid-cols-[320px_minmax(0,1fr)]">
        <aside class="space-y-4 sm:space-y-6">
            <section class="card p-5 sm:p-6">
                <div class="flex items-center gap-3 xl:block">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-ink-950 font-display text-lg font-semibold text-brand-400 xl:size-14 xl:text-xl">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                    <div class="min-w-0 xl:mt-4">
                        <h2 class="truncate font-display text-lg font-semibold text-zinc-900">{{ $customer->name }}</h2>
                        <p class="text-sm text-zinc-500">Cliente desde {{ $customer->created_at->format('m/Y') }}</p>
                    </div>
                </div>
                <dl class="mt-5 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Telefone</dt><dd class="text-zinc-800">{{ $customer->formattedPhone() }}</dd></div>
                    @if ($customer->email)<div class="flex justify-between gap-3"><dt class="text-zinc-500">E-mail</dt><dd class="truncate text-zinc-800">{{ $customer->email }}</dd></div>@endif
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Serviços concluídos</dt><dd class="text-zinc-800">{{ $completed->count() }}</dd></div>
                    @if (auth()->user()->isOwner())<div class="flex justify-between gap-3"><dt class="text-zinc-500">Total gasto</dt><dd class="font-semibold text-zinc-900">{{ \App\Support\Dinheiro::format($completed->sum('total_cents')) }}</dd></div>@endif
                </dl>
                @unless ($customer->isApagado())
                <div class="mt-5 grid grid-cols-[auto_1fr] gap-2">
                    <a href="{{ $customer->telUrl() }}" class="btn-ghost px-4"><x-icone name="phone" class="size-5"/> Ligar</a>
                    <a href="{{ $customer->whatsappUrl() }}" target="_blank" rel="noopener" class="btn bg-[#25D366] text-white hover:bg-[#1ebe5b]"><x-marca name="whatsapp" class="size-5"/> WhatsApp</a>
                </div>
                @endunless
            </section>

            <x-admin.anotacoes-cliente :customer="$customer"/>

            <section class="card p-5 sm:p-6">
                <h3 class="font-semibold text-zinc-900">Veículos</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($customer->vehicles as $v)
                        <li class="flex items-center justify-between gap-3 rounded-lg bg-zinc-50 px-3 py-2">
                            <span class="flex items-center gap-2 text-zinc-700"><x-icone name="car" class="size-4 text-zinc-400"/> {{ $v->model }}</span>
                            @if ($v->plate)<span class="font-mono text-xs text-zinc-500">{{ $v->plate }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            </section>

            @if (auth()->user()->isOwner() && ! $customer->isApagado())
                <section class="card p-5 sm:p-6">
                    <h3 class="font-semibold text-zinc-900">Privacidade (LGPD)</h3>
                    <p class="mt-1 text-sm text-zinc-500">Se o cliente pedir, apague o nome, o contato, o endereço, as placas, as anotações e as fotos dele. Os atendimentos continuam nos números, sem identificação.</p>
                    @error('customer')<p class="field-error">{{ $message }}</p>@enderror
                    <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" class="mt-4"
                          data-confirm="Apagar os dados de {{ $customer->name }}?"
                          data-confirm-text="Não dá para desfazer. Nome, telefone, e-mail, endereço, placas, anotações e fotos dos atendimentos serão apagados."
                          data-confirm-ok="Apagar dados">
                        @csrf @method('DELETE')
                        <button class="btn-ghost w-full text-rose-600 ring-rose-200 hover:bg-rose-50"><x-icone name="trash" class="size-4"/> Apagar dados do cliente</button>
                    </form>
                </section>
            @endif
        </aside>

        <section class="card self-start">
            <div class="border-b border-zinc-100 px-5 py-4 sm:px-6"><h3 class="font-semibold text-zinc-900">Histórico <span class="font-normal text-zinc-400">· {{ $customer->appointments->count() }}</span></h3></div>
            @foreach ($customer->appointments as $a)
                <a href="{{ route('admin.appointments.show', $a) }}" class="flex items-center gap-3 border-b border-zinc-100 px-5 py-3.5 last:border-0 hover:bg-zinc-50 active:bg-zinc-50 sm:gap-4 sm:px-6 sm:py-4">
                    <div class="w-20 shrink-0 sm:w-24">
                        <p class="text-sm font-medium text-zinc-900 sm:text-base">{{ $a->starts_at->format('d/m/y') }}</p>
                        <p class="text-xs text-zinc-500">{{ $a->starts_at->format('H:i') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm text-zinc-700">{{ $a->serviceNames() }}</p>
                        <p class="truncate text-xs text-zinc-500">{{ $a->vehicle->model }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1 sm:flex-row sm:items-center sm:gap-4">
                        @if (auth()->user()->isOwner())<span class="text-sm font-medium text-zinc-900">{{ $a->totalLabel() }}</span>@endif
                        <x-selo-status :status="$a->status"/>
                    </div>
                </a>
            @endforeach
        </section>
    </div>
</x-layouts.admin>
