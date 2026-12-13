<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DeliveryZone;
use App\Models\GalleryItem;
use App\Models\Review;
use App\Models\Service;
use App\Services\Availability;
use App\Services\GoogleReviews;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, Availability $availability, GoogleReviews $googleReviews): View
    {
        $services = Service::active()->ordered()->withCount('appointments')->get();
        $zones = DeliveryZone::active()->get();

        // Próximo horário de quem já agendou por este aparelho (cookie gravado na página do agendamento).
        $token = $request->cookie(BookingController::COOKIE);
        $myAppointment = $token ? Appointment::with('services')->where('token', $token)->first() : null;

        return view('home', [
            'myAppointment' => $myAppointment?->isUpcoming() ? $myAppointment : null,
            'services' => $services,
            'servicesByCategory' => $services->groupBy('category'),
            // Atalhos do topo: os mais agendados (empate → ordem do catálogo).
            'popular' => $services->sortBy([['appointments_count', 'desc'], ['sort_order', 'asc']])->take(4)->values(),
            'openStatus' => $availability->openStatus(),
            'closedDates' => $availability->closedDates(config('business.max_days_ahead')),
            'gallery' => GalleryItem::visible()->with('service')->take(12)->get(),
            'reviews' => Review::visible()->take(9)->get(),
            'google' => $googleReviews->get(),
            'zones' => $zones,
            'bookingServices' => $services->map(fn (Service $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'category' => $s->category,
                'description' => $s->description,
                'icon' => $s->icon,
                'iconPaths' => config('icons.paths.'.$s->icon, config('icons.paths.sparkles')),
                'price' => $s->price_cents,
                'prices' => $s->hasSizePricing() ? $s->priceTable() : null,
                'duration' => $s->duration_minutes,
            ])->values(),
            'bookingZones' => $zones->map(fn (DeliveryZone $z) => [
                'id' => $z->id,
                'name' => $z->name,
                'fee' => $z->fee_cents,
            ])->values(),
        ]);
    }
}
