<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAgendamento;
use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $digits = preg_replace('/\D+/', '', $term);

        $customers = Cliente::query()
            ->withCount('appointments')
            ->withSum(['appointments as spent_cents' => fn ($q) => $q->where('status', StatusAgendamento::Completed)], 'total_cents')
            ->withMax('appointments as last_visit', 'starts_at')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->when($digits !== '', fn ($q) => $q->orWhere('phone', 'like', "%{$digits}%"))))
            ->orderByDesc('last_visit')
            ->paginate(20)
            ->withQueryString();

        return view('admin.clientes.lista', ['customers' => $customers, 'term' => $term]);
    }

    public function show(Cliente $customer): View
    {
        $customer->load(['vehicles', 'appointments' => fn ($q) => $q->with(['services', 'vehicle'])->latest('starts_at')]);

        return view('admin.clientes.ver', ['customer' => $customer]);
    }

    /** Busca pelo telefone para preencher o novo agendamento do painel. */
    public function lookup(Request $request): JsonResponse
    {
        $phone = \App\Rules\TelefoneBrasileiro::digits((string) $request->query('phone'));
        $customer = strlen($phone) >= 10 ? Cliente::with('vehicles')->where('phone', $phone)->first() : null;

        return response()->json($customer ? [
            'found' => true,
            'name' => $customer->name,
            'email' => $customer->email,
            'vehicles' => $customer->vehicles->map(fn ($v) => ['model' => $v->model, 'plate' => $v->plate])->values(),
            'last_size' => $customer->appointments()->latest('starts_at')->value('vehicle_size'),
        ] : ['found' => false]);
    }

    /** Marca que o cliente sumido foi chamado e abre o WhatsApp com a mensagem pronta. */
    /** Anotações internas sobre o cliente. */
    public function notes(Request $request, Cliente $customer): RedirectResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000']]);
        $customer->update(['notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null]);

        return back()->with('status', 'Anotações salvas.');
    }

    /** Apaga os dados pessoais do cliente, quando ele pede (LGPD). Só o dono. */
    public function destroy(Cliente $customer): RedirectResponse
    {
        if ($customer->isApagado()) {
            return back()->with('status', 'Os dados deste cliente já foram apagados.');
        }
        if ($customer->temHorarioFuturo()) {
            return back()->withErrors(['customer' => 'Este cliente tem horário marcado. Cancele ou conclua o agendamento antes de apagar os dados.']);
        }

        $customer->apagarDadosPessoais();

        return redirect()->route('admin.customers.index')->with('status', 'Dados pessoais do cliente apagados. Os atendimentos continuam nos números, sem identificação.');
    }

    public function winback(Cliente $customer): RedirectResponse
    {
        $customer->loadMissing('vehicles');
        $customer->update(['winback_at' => now()]);

        return redirect()->away($customer->whatsappUrl($customer->winbackMessage()));
    }
}
