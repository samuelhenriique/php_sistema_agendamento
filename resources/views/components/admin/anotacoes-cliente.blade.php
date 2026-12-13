@props(['customer'])
{{-- Anotações internas do cliente: aparecem sempre que ele agenda (o cliente nunca vê). --}}
<section x-data="{ edit: @js($errors->has('notes')) }" {{ $attributes->merge(['class' => 'card p-5 sm:p-6']) }}>
    <div class="flex items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 font-semibold text-zinc-900"><x-icone name="note" class="size-5 text-amber-500"/> Anotações</h2>
        <button type="button" x-show="!edit" @click="edit = true; $nextTick(() => $refs.text.focus())" class="text-sm font-medium text-brand-700 hover:underline">{{ $customer->notes ? 'Editar' : 'Adicionar' }}</button>
    </div>

    <div x-show="!edit">
        @if ($customer->notes)
            <p class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm whitespace-pre-line text-amber-900 ring-1 ring-amber-200">{{ $customer->notes }}</p>
        @else
            <p class="mt-2 text-sm text-zinc-500">Ex.: "prefere sem pretinho no pneu", "arranhão na porta traseira", "sempre paga no Pix".</p>
        @endif
    </div>

    <form x-show="edit" x-cloak method="POST" action="{{ route('admin.customers.notes', $customer) }}" class="mt-3 space-y-3">
        @csrf @method('PATCH')
        <textarea x-ref="text" name="notes" rows="4" maxlength="2000" class="field text-sm" placeholder="Só a equipe vê estas anotações.">{{ old('notes', $customer->notes) }}</textarea>
        @error('notes')<p class="field-error">{{ $message }}</p>@enderror
        <div class="flex gap-2">
            <button class="btn-dark btn-sm">Salvar</button>
            <button type="button" @click="edit = false" class="btn-ghost btn-sm">Cancelar</button>
        </div>
    </form>
</section>