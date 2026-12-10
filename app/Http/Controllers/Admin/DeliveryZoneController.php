<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryZoneController extends Controller
{
    public function index(): View
    {
        return view('admin.zones.index', [
            'zones' => DeliveryZone::withCount('appointments')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DeliveryZone::create($this->validated($request));

        return back()->with('status', 'Bairro adicionado.');
    }

    public function update(Request $request, DeliveryZone $zone): RedirectResponse
    {
        $zone->update($this->validated($request));

        return back()->with('status', 'Bairro atualizado.');
    }

    public function destroy(DeliveryZone $zone): RedirectResponse
    {
        $zone->delete();

        return back()->with('status', 'Bairro removido.');
    }

    /** @return array{name: string, fee_cents: int, active: bool} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'fee' => ['required', 'regex:/^\d{1,5}([.,]\d{1,2})?$/'],
        ], [
            'fee.regex' => 'Informe a taxa como 15 ou 15,00.',
        ], ['name' => 'bairro', 'fee' => 'taxa']);

        return [
            'name' => $data['name'],
            'fee_cents' => Money::toCents($data['fee']),
            'active' => $request->boolean('active'),
        ];
    }
}
