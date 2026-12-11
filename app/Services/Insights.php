<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Customer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Números do painel: faturamento (feito e previsto), serviços mais vendidos
 * e clientes que sumiram. "Feito" = concluído; "previsto" = pendente ou
 * confirmado ainda por acontecer.
 */
class Insights
{
    /** @return list<string> */
    private function upcomingStatuses(): array
    {
        return [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value];
    }

    private function done(Carbon $from, Carbon $to): int
    {
        return (int) Appointment::where('status', AppointmentStatus::Completed)
            ->whereBetween('starts_at', [$from, $to])->sum('total_cents');
    }

    private function expected(Carbon $from, Carbon $to): int
    {
        return (int) Appointment::whereIn('status', $this->upcomingStatuses())
            ->whereBetween('starts_at', [$from, $to])->sum('total_cents');
    }

    /** @return array<string, int|float|null> */
    public function revenue(): array
    {
        $now = now();
        $monthDone = $this->done($now->copy()->startOfMonth(), $now);
        // Mesmo pedaço do mês passado (dia 1 até hoje), para comparar de forma justa.
        $lastMonthDone = $this->done($now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow());

        $recent = Appointment::where('status', AppointmentStatus::Completed)
            ->where('starts_at', '>=', $now->copy()->subDays(90));

        return [
            'month_done' => $monthDone,
            'last_month_done' => $lastMonthDone,
            'month_change' => $lastMonthDone > 0 ? round(($monthDone - $lastMonthDone) / $lastMonthDone * 100) : null,
            'month_expected' => $this->expected($now, $now->copy()->endOfMonth()),
            'next_7_expected' => $this->expected($now, $now->copy()->addDays(7)->endOfDay()),
            'next_7_count' => Appointment::whereIn('status', $this->upcomingStatuses())
                ->whereBetween('starts_at', [$now, $now->copy()->addDays(7)->endOfDay()])->count(),
            'avg_ticket' => (int) round((float) (clone $recent)->avg('total_cents')),
            'completed_90' => (clone $recent)->count(),
        ];
    }

    /**
     * Faturamento por semana (seg a dom): as últimas semanas feitas e as próximas previstas.
     *
     * @return list<array{label: string, cents: int, kind: 'done'|'expected'|'current'}>
     */
    public function weekly(int $past = 7, int $ahead = 4): array
    {
        $thisWeek = now()->startOfWeek();
        $weeks = [];

        for ($i = -$past; $i <= $ahead; $i++) {
            $start = $thisWeek->copy()->addWeeks($i);
            $end = $start->copy()->endOfWeek();
            $kind = $i < 0 ? 'done' : ($i === 0 ? 'current' : 'expected');
            $cents = match ($kind) {
                'done' => $this->done($start, $end),
                'expected' => $this->expected($start, $end),
                // Semana atual: o que já foi feito + o que ainda vem.
                'current' => $this->done($start, now()) + $this->expected(now(), $end),
            };

            $weeks[] = ['label' => $start->format('d/m'), 'cents' => $cents, 'kind' => $kind];
        }

        return $weeks;
    }

    /**
     * Serviços mais vendidos no período (agendamentos que não foram cancelados nem faltaram).
     *
     * @return Collection<int, object{name: string, icon: string, qty: int, cents: int}>
     */
    public function topServices(int $days = 90, int $limit = 8): Collection
    {
        return DB::table('appointment_service')
            ->join('appointments', 'appointments.id', '=', 'appointment_service.appointment_id')
            ->join('services', 'services.id', '=', 'appointment_service.service_id')
            ->whereIn('appointments.status', AppointmentStatus::blockingValues())
            ->where('appointments.starts_at', '>=', now()->subDays($days)->startOfDay())
            ->where('appointments.starts_at', '<=', now())
            ->groupBy('services.id', 'services.name', 'services.icon')
            ->selectRaw('services.name, services.icon, COUNT(*) as qty, SUM(appointment_service.price_cents) as cents')
            ->orderByDesc('qty')
            ->orderByDesc('cents')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                $row->qty = (int) $row->qty;
                $row->cents = (int) $row->cents;

                return $row;
            });
    }

    /**
     * Clientes que já foram atendidos, não vêm há mais de $days dias e não têm
     * nada marcado. Os que sumiram há menos tempo vêm primeiro (mais fáceis de recuperar).
     *
     * @return Collection<int, Customer>
     */
    public function lapsedCustomers(int $days = 60, int $limit = 50): Collection
    {
        $completed = AppointmentStatus::Completed->value;

        return Customer::query()
            ->withCount(['appointments as visits' => fn ($q) => $q->where('status', $completed)])
            ->withSum(['appointments as spent_cents' => fn ($q) => $q->where('status', $completed)], 'total_cents')
            ->withMax(['appointments as last_visit' => fn ($q) => $q->where('status', $completed)], 'starts_at')
            ->whereHas('appointments', fn ($q) => $q->where('status', $completed))
            ->whereDoesntHave('appointments', fn ($q) => $q->where('status', $completed)->where('starts_at', '>=', now()->subDays($days)))
            ->whereDoesntHave('appointments', fn ($q) => $q->whereIn('status', $this->upcomingStatuses())->where('starts_at', '>=', now()))
            ->with(['vehicles' => fn ($q) => $q->latest('id')])
            ->orderByDesc('last_visit')
            ->limit($limit)
            ->get()
            ->each(function (Customer $c) {
                $c->last_visit = Carbon::parse($c->last_visit);
                $c->spent_cents = (int) $c->spent_cents;
            });
    }
}
