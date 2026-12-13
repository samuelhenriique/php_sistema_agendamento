<?php

namespace App\Http\Controllers;

use App\Enums\StatusAgendamento;
use App\Http\Requests\SalvarAgendamentoRequest;
use App\Models\Agendamento;
use App\Services\Agendador;
use App\Support\AvisoDono;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;

class AgendarController extends Controller
{
    public function __construct(private Agendador $booking) {}

    public function store(SalvarAgendamentoRequest $request): RedirectResponse
    {
        $appointment = $this->booking->book($request->bookingData());
        AvisoDono::appointment($appointment, 'booked');

        return redirect()
            ->route('booking.show', $appointment)
            ->with('just_booked', true);
    }

    /** Cookie que faz o site lembrar do próximo horário do cliente neste aparelho. */
    public const COOKIE = 'meu_agendamento';

    public function show(Agendamento $appointment): Response
    {
        $appointment->load(['customer', 'vehicle', 'services']);
        $response = response()->view('agendamento.ver', ['appointment' => $appointment]);

        if ($appointment->isUpcoming()) {
            // Lembra até um dia depois do horário.
            $minutes = max(60, (int) now()->diffInMinutes($appointment->starts_at->copy()->addDay()));
            $response->withCookie(Cookie::make(self::COOKIE, $appointment->token, $minutes));
        } elseif (request()->cookie(self::COOKIE) === $appointment->token) {
            $response->withCookie(Cookie::forget(self::COOKIE));
        }

        return $response;
    }

    public function cancel(Agendamento $appointment): RedirectResponse
    {
        abort_unless($appointment->canBeCanceledByCustomer(), 403, 'Este agendamento não pode mais ser cancelado pelo site. Fale com a gente pelo WhatsApp.');

        $this->booking->cancel($appointment);
        AvisoDono::appointment($appointment, 'canceled');

        return back()->with('status', 'Agendamento cancelado.');
    }

    /** Cliente confirma presença pelo link (vem no lembrete do dia anterior). */
    public function confirm(Agendamento $appointment): RedirectResponse
    {
        abort_unless($appointment->canBeConfirmedByCustomer(), 403, 'Este agendamento não pode mais ser confirmado pelo site.');

        $appointment->update([
            'customer_confirmed_at' => now(),
            'status' => StatusAgendamento::Confirmed,
        ]);
        AvisoDono::appointment($appointment, 'confirmed');

        return back()->with('status', 'Presença confirmada. Até lá!');
    }
}
