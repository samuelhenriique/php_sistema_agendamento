<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Models\ZonaEntrega;
use App\Models\ItemGaleria;
use App\Models\Avaliacao;
use App\Models\Servico;
use App\Services\Disponibilidade;
use App\Services\AvaliacoesGoogle;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(Request $request, Disponibilidade $availability, AvaliacoesGoogle $googleReviews): View
    {
        $services = Servico::active()->ordered()->withCount('appointments')->get();
        $zones = ZonaEntrega::active()->get();

        // Próximo horário de quem já agendou por este aparelho (cookie gravado na página do agendamento).
        $token = $request->cookie(AgendarController::COOKIE);
        $myAppointment = $token ? Agendamento::with('services')->where('token', $token)->first() : null;

        return view('inicio', [
            'myAppointment' => $myAppointment?->isUpcoming() ? $myAppointment : null,
            'services' => $services,
            'servicesByCategory' => $services->groupBy('category'),
            // Atalhos do topo: os mais agendados (empate → ordem do catálogo).
            'popular' => $services->sortBy([['appointments_count', 'desc'], ['sort_order', 'asc']])->take(4)->values(),
            'openStatus' => $availability->openStatus(),
            'closedDates' => $availability->closedDates(config('negocio.max_days_ahead')),
            'gallery' => ItemGaleria::visible()->with('service')->take(12)->get(),
            'reviews' => Avaliacao::visible()->take(9)->get(),
            'google' => $googleReviews->get(),
            'zones' => $zones,
            'bookingServices' => $services->map(fn (Servico $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'category' => $s->category,
                'description' => $s->description,
                'icon' => $s->icon,
                'iconPaths' => config('icones.paths.'.$s->icon, config('icones.paths.sparkles')),
                'price' => $s->price_cents,
                'prices' => $s->hasSizePricing() ? $s->priceTable() : null,
                'moto' => $s->isMoto(),
                'duration' => $s->duration_minutes,
            ])->values(),
            'bookingZones' => $zones->map(fn (ZonaEntrega $z) => [
                'id' => $z->id,
                'name' => $z->name,
                'fee' => $z->fee_cents,
            ])->values(),
        ]);
    }
}
