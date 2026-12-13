<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAgendamento;
use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Services\Disponibilidade;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Agenda visual: linha do tempo do dia ou da semana, com os carros em blocos. */
class AgendaController extends Controller
{
    /** Altura de uma hora na grade, em pixels. */
    public const HOUR_PX = 72;

    public function __invoke(Request $request, Disponibilidade $availability): View
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'view' => ['nullable', 'in:day,week'],
            'canceled' => ['nullable', 'boolean'],
        ]);

        $view = $data['view'] ?? 'day';
        $date = isset($data['date']) ? Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay() : today();
        $showCanceled = (bool) ($data['canceled'] ?? false);

        $days = $view === 'week'
            ? collect(range(0, 6))->map(fn ($i) => $date->copy()->startOfWeek(Carbon::MONDAY)->addDays($i))
            : collect([$date->copy()]);

        $appointments = Agendamento::query()
            ->with(['customer', 'vehicle', 'services'])
            ->whereBetween('starts_at', [$days->first()->copy()->startOfDay(), $days->last()->copy()->endOfDay()])
            ->when(! $showCanceled, fn ($q) => $q->whereIn('status', StatusAgendamento::blockingValues()))
            ->orderBy('starts_at')
            ->get();

        // Faixa de horas da grade: do primeiro horário de abertura ao último fechamento (ou dos agendamentos fora dele).
        $windows = $days->map(fn (Carbon $d) => $availability->openingWindow($d));
        $starts = $windows->filter()->map(fn ($w) => $w[0]->hour)
            ->merge($appointments->map(fn ($a) => $a->starts_at->hour));
        $ends = $windows->filter()->map(fn ($w) => $w[1]->minute ? $w[1]->hour + 1 : $w[1]->hour)
            ->merge($appointments->map(fn ($a) => $a->ends_at->minute ? $a->ends_at->hour + 1 : $a->ends_at->hour));
        $fromHour = min($starts->min() ?? 8, 8);
        $toHour = max($ends->max() ?? 18, $fromHour + 8);

        $columns = $days->map(fn (Carbon $d, $i) => [
            'date' => $d,
            'window' => $windows[$i],
            'closed' => $windows[$i] === null ? ($availability->closedReason($d) ?? 'Fechado') : null,
            'blocks' => $availability->blockedIntervals($d),
            'items' => $this->layout($appointments->filter(fn ($a) => $a->starts_at->isSameDay($d))->values(), $d, $fromHour),
        ]);

        return view('admin.agenda.lista', [
            'view' => $view,
            'date' => $date,
            'columns' => $columns,
            'fromHour' => $fromHour,
            'toHour' => $toHour,
            'hourPx' => self::HOUR_PX,
            'showCanceled' => $showCanceled,
            'count' => $appointments->filter(fn ($a) => $a->status->blocksSchedule())->count(),
            'total' => $appointments->filter(fn ($a) => $a->status->blocksSchedule())->sum('total_cents'),
            'prev' => $view === 'week' ? $date->copy()->subWeek() : $date->copy()->subDay(),
            'next' => $view === 'week' ? $date->copy()->addWeek() : $date->copy()->addDay(),
            'week' => collect(range(0, 6))->map(fn ($i) => $date->copy()->startOfWeek(Carbon::MONDAY)->addDays($i)),
        ]);
    }

    /**
     * Posição de cada agendamento na grade. Horários que se sobrepõem ficam lado a lado (colunas).
     *
     * @return Collection<int, array{appointment: Agendamento, top: float, height: float, lane: int, lanes: int}>
     */
    private function layout(Collection $appointments, Carbon $day, int $fromHour): Collection
    {
        $origin = $day->copy()->setTime($fromHour, 0);
        $laneEnds = [];
        $items = [];
        $groupStart = 0;
        $groupEnd = null;

        foreach ($appointments as $i => $a) {
            // Novo grupo quando não encosta em nada do grupo atual: as colunas do grupo anterior são fechadas.
            if ($groupEnd && $a->starts_at->gte($groupEnd)) {
                $this->closeGroup($items, $groupStart, count($laneEnds));
                $laneEnds = [];
                $groupStart = $i;
                $groupEnd = null;
            }

            $lane = collect($laneEnds)->search(fn (Carbon $end) => $end->lte($a->starts_at));
            $lane = $lane === false ? count($laneEnds) : $lane;
            $laneEnds[$lane] = $a->ends_at;
            $groupEnd = $groupEnd && $groupEnd->gt($a->ends_at) ? $groupEnd : $a->ends_at;

            $items[] = [
                'appointment' => $a,
                'top' => $origin->diffInMinutes($a->starts_at) / 60 * self::HOUR_PX,
                'height' => max(28, $a->starts_at->diffInMinutes($a->ends_at) / 60 * self::HOUR_PX),
                'lane' => $lane,
                'lanes' => 1,
            ];
        }
        $this->closeGroup($items, $groupStart, count($laneEnds));

        return collect($items);
    }

    private function closeGroup(array &$items, int $from, int $lanes): void
    {
        for ($i = $from; $i < count($items); $i++) {
            $items[$i]['lanes'] = max(1, $lanes);
        }
    }
}
