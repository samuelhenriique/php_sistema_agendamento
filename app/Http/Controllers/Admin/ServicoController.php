<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServicoRequest;
use App\Models\Servico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServicoController extends Controller
{
    public function index(): View
    {
        return view('admin.servicos.lista', [
            'services' => Servico::ordered()->withCount('appointments')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.servicos.formulario', ['service' => new Servico(['active' => true, 'category' => 'lavagem', 'icon' => 'sparkles', 'duration_minutes' => 60])]);
    }

    public function store(ServicoRequest $request): RedirectResponse
    {
        $data = $request->serviceData();
        $data['slug'] = $this->uniqueSlug($data['name']);

        Servico::create($data);

        return redirect()->route('admin.services.index')->with('status', 'Serviço cadastrado.');
    }

    public function edit(Servico $service): View
    {
        return view('admin.servicos.formulario', ['service' => $service]);
    }

    public function update(ServicoRequest $request, Servico $service): RedirectResponse
    {
        $service->update($request->serviceData());

        return redirect()->route('admin.services.index')->with('status', 'Serviço atualizado.');
    }

    public function destroy(Servico $service): RedirectResponse
    {
        if ($service->appointments()->exists()) {
            $service->update(['active' => false]);

            return back()->with('status', 'O serviço tem agendamentos no histórico, então foi apenas desativado.');
        }

        $service->delete();

        return back()->with('status', 'Serviço excluído.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 2;

        while (Servico::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
