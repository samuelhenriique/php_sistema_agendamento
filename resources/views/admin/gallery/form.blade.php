<x-layouts.admin :title="$item->exists ? 'Editar foto' : 'Nova foto'">
    <x-slot:actions>
        <a href="{{ route('admin.gallery.index') }}" class="btn-ghost btn-sm"><x-icon name="arrow-left" class="size-4"/> Voltar</a>
    </x-slot:actions>

    <form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('admin.gallery.update', $item) : route('admin.gallery.store') }}" class="card max-w-3xl space-y-6 p-6 sm:p-8">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            @foreach (['before' => 'Antes', 'after' => 'Depois'] as $side => $label)
                <div x-data="{ preview: @js($item->exists ? ($side === 'before' ? $item->beforeUrl() : $item->afterUrl()) : null) }">
                    <p class="field-label">Foto de {{ strtolower($label) }}</p>
                    <label class="relative grid aspect-[4/3] cursor-pointer place-items-center overflow-hidden rounded-xl border-2 border-dashed border-zinc-300 bg-zinc-50 text-sm text-zinc-500 hover:border-zinc-400">
                        <img x-show="preview" :src="preview" alt="" class="absolute inset-0 size-full object-cover">
                        <span x-show="!preview" class="flex flex-col items-center gap-1"><x-icon name="plus" class="size-6"/> Escolher foto</span>
                        <input type="file" name="{{ $side }}" accept="image/jpeg,image/png,image/webp" class="sr-only" @if (! $item->exists) required @endif
                               @change="const f = $event.target.files[0]; if (f) preview = URL.createObjectURL(f)">
                    </label>
                    @error($side)<p class="field-error">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <p class="-mt-2 text-xs text-zinc-500">Pode mandar a foto direto do celular: ela é redimensionada automaticamente e os dados de localização são removidos.</p>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="title" class="field-label">Título</label>
                <input id="title" name="title" value="{{ old('title', $item->title) }}" required class="field" placeholder="Polimento em Civic preto">
                @error('title')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="service_id" class="field-label">Serviço</label>
                <select id="service_id" name="service_id" class="field">
                    <option value="">Nenhum</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected((int) old('service_id', $item->service_id) === $service->id)>{{ $service->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sort_order" class="field-label">Ordem de exibição</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="field">
            </div>
        </div>

        <label class="flex items-center gap-3 text-sm text-zinc-700">
            <input type="checkbox" name="active" value="1" class="size-4 accent-brand-500" @checked(old('active', $item->active))>
            Mostrar no site
        </label>

        <div class="flex justify-end gap-3 border-t border-zinc-100 pt-6">
            <a href="{{ route('admin.gallery.index') }}" class="btn-ghost">Cancelar</a>
            <button class="btn-dark">{{ $item->exists ? 'Salvar alterações' : 'Adicionar à galeria' }}</button>
        </div>
    </form>
</x-layouts.admin>
