<x-layouts.admin title="Galeria">
    <x-slot:actions>
        <a href="{{ route('admin.gallery.create') }}" class="btn-dark btn-sm"><x-icone name="plus" class="size-4"/> Nova foto</a>
    </x-slot:actions>

    @if ($items->isEmpty())
        <div class="card px-6 py-16 text-center">
            <p class="font-medium text-zinc-900">Nenhuma foto ainda</p>
            <p class="mt-1 text-sm text-zinc-500">Envie fotos de antes e depois. Enquanto a galeria estiver vazia, a seção fica escondida no site.</p>
            <a href="{{ route('admin.gallery.create') }}" class="btn-dark btn-sm mt-5"><x-icone name="plus" class="size-4"/> Adicionar a primeira</a>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($items as $item)
                <div @class(['card overflow-hidden', 'opacity-60' => ! $item->active])>
                    <div class="grid grid-cols-2">
                        <div class="relative"><img src="{{ $item->beforeUrl() }}" alt="" class="aspect-[4/3] w-full object-cover"><span class="absolute top-2 left-2 rounded-md bg-black/60 px-2 py-0.5 text-xs font-medium text-white">Antes</span></div>
                        <div class="relative"><img src="{{ $item->afterUrl() }}" alt="" class="aspect-[4/3] w-full object-cover"><span class="absolute top-2 left-2 rounded-md bg-brand-600 px-2 py-0.5 text-xs font-medium text-white">Depois</span></div>
                    </div>
                    <div class="flex items-center justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-zinc-900">{{ $item->title }}</p>
                            <p class="text-xs text-zinc-500">{{ $item->service?->name ?? 'Sem serviço' }}{{ $item->active ? '' : ' · oculta' }}</p>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <a href="{{ route('admin.gallery.edit', $item) }}" class="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900" title="Editar"><x-icone name="pencil" class="size-4"/></a>
                            <form method="POST" action="{{ route('admin.gallery.destroy', $item) }}" x-data @submit="if (!confirm('Remover esta foto?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button class="rounded-lg p-2 text-zinc-500 hover:bg-rose-50 hover:text-rose-600" title="Remover"><x-icone name="trash" class="size-4"/></button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.admin>
