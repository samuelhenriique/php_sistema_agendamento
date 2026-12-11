<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Appointment;
use App\Services\BookingService;
use App\Support\OwnerNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private BookingService $booking) {}

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $appointment = $this->booking->book($request->bookingData());
        OwnerNotifier::appointment($appointment, 'booked');

        return redirect()
            ->route('booking.show', $appointment)
            ->with('just_booked', true);
    }

    public function show(Appointment $appointment): View
    {
        $appointment->load(['customer', 'vehicle', 'services']);

        return view('booking.show', ['appointment' => $appointment]);
    }

    public function cancel(Appointment $appointment): RedirectResponse
    {
        abort_unless($appointment->canBeCanceledByCustomer(), 403, 'Este agendamento não pode mais ser cancelado pelo site. Fale com a gente pelo WhatsApp.');

        $this->booking->cancel($appointment);
        OwnerNotifier::appointment($appointment, 'canceled');

        return back()->with('status', 'Agendamento cancelado.');
    }

    /** Cliente confirma presença pelo link (vem no lembrete do dia anterior). */
    public function confirm(Appointment $appointment): RedirectResponse
    {
        abort_unless($appointment->canBeConfirmedByCustomer(), 403, 'Este agendamento não pode mais ser confirmado pelo site.');

        $appointment->update([
            'customer_confirmed_at' => now(),
            'status' => AppointmentStatus::Confirmed,
        ]);
        OwnerNotifier::appointment($appointment, 'confirmed');

        return back()->with('status', 'Presença confirmada. Até lá!');
    }
}
