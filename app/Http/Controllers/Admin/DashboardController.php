<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $revenueStatuses = [AppointmentStatus::Completed->value];

        $today = Appointment::query()
            ->with(['customer', 'vehicle', 'services'])
            ->onDate(today())
            ->orderBy('starts_at')
            ->get();

        $upcoming = Appointment::query()
            ->with(['customer', 'vehicle', 'services'])
            ->where('starts_at', '>=', today()->addDay())
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->orderBy('starts_at')
            ->limit(8)
            ->get();

        // Agendamentos de amanhã: situação do lembrete e da confirmação de presença.
        $reminders = Appointment::query()
            ->with(['customer', 'services'])
            ->onDate(today()->addDay())
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->orderBy('starts_at')
            ->get();

        return view('admin.dashboard', [
            'today' => $today,
            'reminders' => $reminders,
            'upcoming' => $upcoming,
            'stats' => [
                'today_count' => $today->filter(fn ($a) => $a->status->blocksSchedule())->count(),
                'pending' => Appointment::where('status', AppointmentStatus::Pending)->where('starts_at', '>=', now())->count(),
                'month_revenue' => (int) Appointment::whereIn('status', $revenueStatuses)
                    ->whereBetween('starts_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_cents'),
                'month_expected' => (int) Appointment::whereIn('status', AppointmentStatus::blockingValues())
                    ->whereBetween('starts_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_cents'),
                'customers' => Customer::count(),
            ],
        ]);
    }
}
