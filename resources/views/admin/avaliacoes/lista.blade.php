<x-layouts.admin title="Depoimentos">
    <x-slot:actions>
        <a href="{{ route('admin.reviews.create') }}" class="btn-dark btn-sm"><x-icone name="plus" class="size-4"/> Novo depoimento</a>
    </x-slot:actions>

    @if (! \App\Services\AvaliacoesGoogle::reviewUrl())
        <div class="mb-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200">
            Configure <code class="font-mono">BUSINESS_GOOGLE_URL</code> no <code class="font-mono">.env</code> para mostrar o botão "Avaliar no Google" no site e no painel.
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($reviews as $review)
            <div @class(['card flex flex-col p-5', 'opacity-60' => ! $review->active])>
                <div class="flex items-center justify-between gap-3">
                    <span class="flex text-amber-400">@for ($i = 1; $i <= 5; $i++)<x-icone name="star" :class="$i <= $review->rating ? 'size-4 fill-current' : 'size-4 text-zinc-300'"/>@endfor</span>
                    <span class="text-xs text-zinc-500">{{ $review->sourceLabel() }}{{ $review->active ? '' : ' · oculto' }}</span>
                </div>
                <p class="mt-3 line-clamp-5 flex-1 text-sm text-zinc-700">“{{ $review->body }}”</p>
                <div class="mt-4 flex items-center justify-between gap-3 border-t border-zinc-100 pt-3">
                    <p class="truncate text-sm font-medium text-zinc-900">{{ $review->author }}</p>
                    <div class="flex shrink-0 gap-1">
                        <a href="{{ route('admin.reviews.edit', $review) }}" class="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900" title="Editar"><x-icone name="pencil" class="size-4"/></a>
                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" x-data @submit="if (!confirm('Remover este depoimento?')) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <button class="rounded-lg p-2 text-zinc-500 hover:bg-rose-50 hover:text-rose-600" title="Remover"><x-icone name="trash" class="size-4"/></button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="card px-6 py-16 text-center sm:col-span-2 xl:col-span-3">
                <p class="font-medium text-zinc-900">Nenhum depoimento ainda</p>
                <p class="mt-1 text-sm text-zinc-500">Copie as melhores avaliações do Google ou do Instagram. Enquanto estiver vazio, a seção fica escondida no site.</p>
            </div>
        @endforelse
    </div>
</x-layouts.admin>
