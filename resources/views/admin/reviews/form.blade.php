<x-layouts.admin :title="$review->exists ? 'Editar depoimento' : 'Novo depoimento'">
    <x-slot:actions>
        <a href="{{ route('admin.reviews.index') }}" class="btn-ghost btn-sm"><x-icon name="arrow-left" class="size-4"/> Voltar</a>
    </x-slot:actions>

    <form method="POST" action="{{ $review->exists ? route('admin.reviews.update', $review) : route('admin.reviews.store') }}" class="card max-w-2xl space-y-6 p-6 sm:p-8">
        @csrf
        @if ($review->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="author" class="field-label">Nome do cliente</label>
                <input id="author" name="author" value="{{ old('author', $review->author) }}" required class="field" placeholder="Maria S.">
                @error('author')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="source" class="field-label">Origem</label>
                <select id="source" name="source" class="field">
                    @foreach (\App\Models\Review::SOURCES as $value => $label)
                        <option value="{{ $value }}" @selected(old('source', $review->source) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="body" class="field-label">Depoimento</label>
                <textarea id="body" name="body" rows="4" maxlength="600" required class="field">{{ old('body', $review->body) }}</textarea>
                @error('body')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <fieldset x-data="{ rating: {{ (int) old('rating', $review->rating) }} }">
                <legend class="field-label">Nota</legend>
                <input type="hidden" name="rating" :value="rating">
                <div class="flex gap-1">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button" @click="rating = {{ $i }}" class="text-amber-400" title="{{ $i }} estrela(s)">
                            <x-icon name="star" class="size-7" ::class="rating >= {{ $i }} ? 'fill-current' : 'text-zinc-300'"/>
                        </button>
                    @endfor
                </div>
            </fieldset>
            <div>
                <label for="sort_order" class="field-label">Ordem de exibição</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $review->sort_order ?? 0) }}" class="field">
            </div>
        </div>

        <label class="flex items-center gap-3 text-sm text-zinc-700">
            <input type="checkbox" name="active" value="1" class="size-4 accent-brand-500" @checked(old('active', $review->active))>
            Mostrar no site
        </label>

        <div class="flex justify-end gap-3 border-t border-zinc-100 pt-6">
            <a href="{{ route('admin.reviews.index') }}" class="btn-ghost">Cancelar</a>
            <button class="btn-dark">{{ $review->exists ? 'Salvar alterações' : 'Adicionar depoimento' }}</button>
        </div>
    </form>
</x-layouts.admin>
