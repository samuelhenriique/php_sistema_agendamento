<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemGaleria;
use App\Models\Servico;
use App\Support\EnvioImagem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GaleriaController extends Controller
{
    public function index(): View
    {
        return view('admin.galeria.lista', [
            'items' => ItemGaleria::with('service')->orderBy('sort_order')->latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.galeria.formulario', ['item' => new ItemGaleria(['active' => true]), 'services' => Servico::ordered()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, creating: true);
        $data['before_path'] = EnvioImagem::store($request->file('before'), 'gallery');
        $data['after_path'] = EnvioImagem::store($request->file('after'), 'gallery');

        ItemGaleria::create($data);

        return redirect()->route('admin.gallery.index')->with('status', 'Foto adicionada à galeria.');
    }

    public function edit(ItemGaleria $item): View
    {
        return view('admin.galeria.formulario', ['item' => $item, 'services' => Servico::ordered()->get()]);
    }

    public function update(Request $request, ItemGaleria $item): RedirectResponse
    {
        $data = $this->validated($request, creating: false);

        foreach (['before', 'after'] as $side) {
            if ($request->hasFile($side)) {
                Storage::disk('public')->delete($item->{"{$side}_path"});
                $data["{$side}_path"] = EnvioImagem::store($request->file($side), 'gallery');
            }
        }

        $item->update($data);

        return redirect()->route('admin.gallery.index')->with('status', 'Galeria atualizada.');
    }

    public function destroy(ItemGaleria $item): RedirectResponse
    {
        $item->delete();

        return back()->with('status', 'Foto removida.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        $image = [$creating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'];

        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'before' => $image,
            'after' => $image,
        ], [], ['title' => 'título', 'before' => 'foto de antes', 'after' => 'foto de depois']);

        return [
            'title' => $data['title'],
            'service_id' => $data['service_id'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'active' => $request->boolean('active'),
        ];
    }
}
