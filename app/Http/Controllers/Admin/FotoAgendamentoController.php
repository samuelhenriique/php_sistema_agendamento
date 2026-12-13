<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\FotoAgendamento;
use App\Models\ItemGaleria;
use App\Support\EnvioImagem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/** Fotos de antes e depois de cada atendimento, tiradas pelo celular no painel. */
class FotoAgendamentoController extends Controller
{
    public function store(Request $request, Agendamento $appointment): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(FotoAgendamento::KINDS))],
            'photos' => ['required', 'array', 'max:10'],
            'photos.*' => ['image', 'max:15360'],
        ], [
            'photos.required' => 'Escolha pelo menos uma foto.',
            'photos.*.image' => 'Envie só fotos (JPG, PNG ou WebP).',
            'photos.*.max' => 'Cada foto pode ter até 15 MB.',
        ]);

        try {
            foreach ($data['photos'] as $file) {
                $appointment->photos()->create([
                    'kind' => $data['kind'],
                    'path' => EnvioImagem::store($file, 'atendimentos'),
                ]);
            }
        } catch (Throwable) {
            return back()->withErrors(['photos' => 'Não foi possível ler uma das fotos. Tente outra.']);
        }

        $n = count($data['photos']);

        return back()->with('status', $n.' '.($n === 1 ? 'foto' : 'fotos').' de "'.FotoAgendamento::KINDS[$data['kind']].'" adicionada'.($n === 1 ? '' : 's').'.');
    }

    public function destroy(Agendamento $appointment, FotoAgendamento $photo): RedirectResponse
    {
        abort_unless($photo->appointment_id === $appointment->id, 404);
        $photo->delete();

        return back()->with('status', 'Foto apagada.');
    }

    /** Leva um par antes/depois para a galeria do site (cópia: apagar a foto do atendimento não mexe na galeria). */
    public function publish(Request $request, Agendamento $appointment): RedirectResponse
    {
        $data = $request->validate([
            'before' => ['required', 'integer'],
            'after' => ['required', 'integer'],
            'title' => ['nullable', 'string', 'max:80'],
        ], ['before.required' => 'Escolha a foto de antes.', 'after.required' => 'Escolha a foto de depois.']);

        $before = $appointment->photos()->where('kind', 'before')->findOrFail($data['before']);
        $after = $appointment->photos()->where('kind', 'after')->findOrFail($data['after']);
        $appointment->loadMissing(['services', 'vehicle']);

        $copy = function (FotoAgendamento $photo): string {
            $path = 'gallery/'.Str::uuid().'.'.pathinfo($photo->path, PATHINFO_EXTENSION);
            Storage::disk('public')->copy($photo->path, $path);

            return $path;
        };

        ItemGaleria::create([
            'title' => ($data['title'] ?? null) ?: $appointment->services->pluck('name')->join(' + ').' · '.$appointment->vehicle->model,
            'service_id' => $appointment->services->first()?->id,
            'before_path' => $copy($before),
            'after_path' => $copy($after),
            'active' => true,
            'sort_order' => 0,
        ]);

        return back()->with('status', 'Antes e depois publicado na galeria do site.');
    }
}