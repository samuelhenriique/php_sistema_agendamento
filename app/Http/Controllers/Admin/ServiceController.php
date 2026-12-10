<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        return view('admin.services.index', [
            'services' => Service::ordered()->withCount('appointments')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.services.form', ['service' => new Service(['active' => true, 'category' => 'lavagem', 'icon' => 'sparkles', 'duration_minutes' => 60])]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $data = $request->serviceData();
        $data['slug'] = $this->uniqueSlug($data['name']);

        Service::create($data);

        return redirect()->route('admin.services.index')->with('status', 'Serviço cadastrado.');
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', ['service' => $service]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->serviceData());

        return redirect()->route('admin.services.index')->with('status', 'Serviço atualizado.');
    }

    public function destroy(Service $service): RedirectResponse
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

        while (Service::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
