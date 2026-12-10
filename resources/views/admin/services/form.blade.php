<x-layouts.admin :title="$service->exists ? 'Editar serviço' : 'Novo serviço'">
    <x-slot:actions>
        <a href="{{ route('admin.services.index') }}" class="btn-ghost btn-sm"><x-icon name="arrow-left" class="size-4"/> Voltar</a>
    </x-slot:actions>

    <form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="card max-w-3xl space-y-6 p-6 sm:p-8">
        @csrf
        @if ($service->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="field-label">Nome</label>
                <input id="name" name="name" value="{{ old('name', $service->name) }}" required class="field">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="field-label">Descrição</label>
                <textarea id="description" name="description" rows="3" class="field">{{ old('description', $service->description) }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2" x-data="{ sized: {{ old('sized', $service->hasSizePricing()) ? 'true' : 'false' }} }">
                <div class="flex items-center justify-between gap-3">
                    <span class="field-label mb-0">Preço</span>
                    <label class="flex items-center gap-2 text-sm text-zinc-700">
                        <input type="checkbox" name="sized" value="1" x-model="sized" class="size-4 accent-brand-500">
                        Varia pelo porte do carro
                    </label>
                </div>
                <div x-show="!sized" class="mt-2 max-w-xs">
                    <input id="price" name="price" inputmode="decimal" :disabled="sized" value="{{ old('price', $service->exists && ! $service->hasSizePricing() ? number_format($service->price_cents / 100, 2, ',', '') : '') }}" class="field" placeholder="R$ 60,00">
                </div>
                <div x-show="sized" x-cloak class="mt-2 grid grid-cols-3 gap-3">
                    @foreach (config('business.vehicle_sizes') as $size => $s)
                        @php $current = $service->hasSizePricing() ? ($service->size_prices[$size] ?? null) : null; @endphp
                        <div>
                            <label for="price_{{ $size }}" class="text-xs font-medium text-zinc-600">{{ $s['label'] }}</label>
                            <input id="price_{{ $size }}" name="prices[{{ $size }}]" inputmode="decimal" :disabled="!sized" value="{{ old("prices.$size", $current !== null ? number_format($current / 100, 2, ',', '') : '') }}" class="field mt-1" placeholder="A definir">
                            @error("prices.$size")<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    <p class="col-span-3 text-xs text-zinc-500">Deixe em branco o porte que é "a definir": o cliente vê "Sob consulta" e não consegue agendar esse serviço para ele.</p>
                </div>
                @error('price_cents')<p class="field-error">{{ $message }}</p>@enderror
                @error('price')<p class="field-error">{{ $message }}</p>@enderror
                @error('prices')<p class="field-error">{{ $message }}</p>@enderror
            </div>


            <div>
                <label for="duration_minutes" class="field-label">Duração (minutos)</label>
                <input id="duration_minutes" type="number" min="10" max="600" step="5" name="duration_minutes" value="{{ old('duration_minutes', $service->duration_minutes) }}" required class="field">
                @error('duration_minutes')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="category" class="field-label">Categoria</label>
                <select id="category" name="category" class="field">
                    @foreach (\App\Models\Service::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', $service->category) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="sort_order" class="field-label">Ordem de exibição</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $service->sort_order ?? 0) }}" class="field">
            </div>
        </div>

        <fieldset>
            <legend class="field-label">Ícone</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (config('icons.services') as $icon => $label)
                    <label class="cursor-pointer" title="{{ $label }}">
                        <input type="radio" name="icon" value="{{ $icon }}" class="peer sr-only" @checked(old('icon', $service->icon) === $icon)>
                        <span class="grid size-12 place-items-center rounded-xl text-zinc-500 ring-1 ring-zinc-200 transition peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-checked:ring-2 peer-checked:ring-brand-500 hover:ring-zinc-300">
                            <x-icon :name="$icon"/>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('icon')<p class="field-error">{{ $message }}</p>@enderror
        </fieldset>

        <label class="flex items-center gap-3 text-sm text-zinc-700">
            <input type="checkbox" name="active" value="1" class="size-4 accent-brand-500" @checked(old('active', $service->active))>
            Ativo (aparece no site e pode ser agendado)
        </label>

        <div class="flex justify-end gap-3 border-t border-zinc-100 pt-6">
            <a href="{{ route('admin.services.index') }}" class="btn-ghost">Cancelar</a>
            <button class="btn-dark">{{ $service->exists ? 'Salvar alterações' : 'Cadastrar serviço' }}</button>
        </div>
    </form>
</x-layouts.admin>
