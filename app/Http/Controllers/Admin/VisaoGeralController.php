<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAgendamento;
use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Cliente;
use Illuminate\View\View;

class VisaoGeralController extends Controller
{
    public function __invoke(): View
    {
        $revenueStatuses = [StatusAgendamento::Completed->value];

        $today = Agendamento::query()
            ->with(['customer', 'vehicle', 'services'])
            ->onDate(today())
            ->orderBy('starts_at')
            ->get();

        $upcoming = Agendamento::query()
            ->with(['customer', 'vehicle', 'services'])
            ->where('starts_at', '>=', today()->addDay())
            ->whereIn('status', [StatusAgendamento::Pending->value, StatusAgendamento::Confirmed->value])
            ->orderBy('starts_at')
            ->limit(8)
            ->get();

        // Agendamentos de amanhã: situação do lembrete e da confirmação de presença.
        $reminders = Agendamento::query()
            ->with(['customer', 'services'])
            ->onDate(today()->addDay())
            ->whereIn('status', [StatusAgendamento::Pending->value, StatusAgendamento::Confirmed->value])
            ->orderBy('starts_at')
            ->get();

        return view('admin.visao-geral', [
            'today' => $today,
            'reminders' => $reminders,
            'upcoming' => $upcoming,
            'stats' => [
                'today_count' => $today->filter(fn ($a) => $a->status->blocksSchedule())->count(),
                'pending' => Agendamento::where('status', StatusAgendamento::Pending)->where('starts_at', '>=', now())->count(),
                'month_revenue' => (int) Agendamento::whereIn('status', $revenueStatuses)
                    ->whereBetween('starts_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_cents'),
                'month_expected' => (int) Agendamento::whereIn('status', StatusAgendamento::blockingValues())
                    ->whereBetween('starts_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_cents'),
                'customers' => Cliente::count(),
            ],
        ]);
    }
}
