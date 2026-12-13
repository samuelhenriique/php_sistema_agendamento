{{-- Fotos de antes e depois do atendimento --}}
@php
    $photos = $appointment->photos->groupBy('kind');
    $canPublish = auth()->user()->isOwner() && $photos->has('before') && $photos->has('after');
@endphp
<section class="card p-5 sm:p-6" id="fotos">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h2 class="flex items-center gap-2 font-semibold text-zinc-900"><x-icone name="camera" class="size-5 text-brand-600"/> Fotos do atendimento</h2>
            <p class="mt-0.5 text-xs text-zinc-500">Registre o estado do carro na chegada e o resultado final.</p>
        </div>
    </div>
    @error('photos')<p class="field-error mt-3">{{ $message }}</p>@enderror
    @error('photos.*')<p class="field-error mt-3">{{ $message }}</p>@enderror

    <form id="publish-form" method="POST" action="{{ $canPublish ? route('admin.appointments.photos.publish', $appointment) : '#' }}">@csrf</form>

    <div class="mt-5 grid gap-5 sm:grid-cols-2">
        @foreach (\App\Models\FotoAgendamento::KINDS as $kind => $label)
            <div>
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-zinc-700">{{ $label }} <span class="text-zinc-400">· {{ $photos->get($kind)?->count() ?? 0 }}</span></p>
                    <form method="POST" action="{{ route('admin.appointments.photos.store', $appointment) }}" enctype="multipart/form-data" x-data="{ sending: false }">
                        @csrf
                        <input type="hidden" name="kind" value="{{ $kind }}">
                        <label class="btn-ghost btn-sm cursor-pointer bg-white" :class="sending && 'pointer-events-none opacity-60'">
                            <x-icone name="camera" class="size-4"/> <span x-text="sending ? 'Enviando…' : 'Adicionar'"></span>
                            <input type="file" name="photos[]" accept="image/*" multiple class="sr-only" @change="if ($event.target.files.length) { sending = true; $el.form.submit() }">
                        </label>
                    </form>
                </div>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @forelse ($photos->get($kind, collect()) as $i => $photo)
                        <div class="group relative aspect-square overflow-hidden rounded-xl bg-zinc-100 ring-1 ring-zinc-200">
                            <a href="{{ $photo->url() }}" target="_blank"><img src="{{ $photo->url() }}" alt="{{ $label }}" loading="lazy" class="size-full object-cover"></a>
                            @if ($canPublish)
                                <label class="absolute top-1.5 left-1.5 grid size-6 cursor-pointer place-items-center rounded-full bg-white/90 shadow ring-1 ring-black/5" title="Usar na galeria">
                                    <input type="radio" form="publish-form" name="{{ $kind }}" value="{{ $photo->id }}" @checked($i === 0) class="size-3.5 accent-brand-600">
                                </label>
                            @endif
                            <form method="POST" action="{{ route('admin.appointments.photos.destroy', [$appointment, $photo]) }}" class="absolute top-1.5 right-1.5"
                                  x-data @submit="if (!confirm('Apagar esta foto?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button class="grid size-6 place-items-center rounded-full bg-white/90 text-zinc-600 shadow ring-1 ring-black/5 hover:text-rose-600" aria-label="Apagar foto"><x-icone name="x" class="size-3.5"/></button>
                            </form>
                        </div>
                    @empty
                        <div class="col-span-3 grid h-24 place-items-center rounded-xl border border-dashed border-zinc-200 text-xs text-zinc-400">Nenhuma foto ainda</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    @if ($canPublish)
        <div class="mt-5 flex flex-col gap-3 rounded-2xl bg-brand-50/60 p-4 ring-1 ring-brand-100 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-zinc-900">Mostrar no site</p>
                <p class="text-xs text-zinc-500">Marque uma foto de cada lado (bolinha no canto) e publique na galeria de antes e depois.</p>
                <input form="publish-form" name="title" class="field mt-2 py-2 text-sm" placeholder="{{ $appointment->services->pluck('name')->join(' + ') }} · {{ $appointment->vehicle->model }}">
            </div>
            <button form="publish-form" class="btn-dark btn-sm h-10 shrink-0"><x-icone name="sparkles" class="size-4"/> Publicar na galeria</button>
        </div>
    @endif
</section>
