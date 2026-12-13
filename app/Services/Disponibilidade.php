<?php

namespace App\Services;

use App\Models\Agendamento;
use App\Models\BloqueioAgenda;
use App\Support\Feriados;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Calcula os horários livres de um dia a partir do horário de
 * funcionamento (config/negocio.php), da duração total dos serviços
 * escolhidos e dos agendamentos que já ocupam a agenda.
 */
class Disponibilidade
{
    /**
     * @return list<array{time: string, available: bool}>
     */
    /**
     * @param  bool  $admin  pelo painel: sem antecedência mínima nem limite de dias à frente.
     * @return list<array{time: string, available: bool}>
     */
    public function slots(Carbon $date, int $duration, ?int $ignoreAppointmentId = null, bool $admin = false): array
    {
        [$open, $close] = $this->openingWindow($date) ?? [null, null];

        if (! $open || ! $this->isBookableDate($date, $admin) || $duration <= 0) {
            return [];
        }

        $busy = $this->busyIntervals($open, $close, $ignoreAppointmentId);
        $blocked = $this->blockedIntervals($date);
        $earliest = $admin ? now()->startOfMinute() : now()->addMinutes(config('negocio.min_notice'));
        $step = config('negocio.slot_interval');
        $slots = [];

        // Pelo site, o carro só é recebido até o último horário (o painel pode encaixar depois).
        $lastStart = ! $admin && config('negocio.last_start') ? $date->copy()->setTimeFromTimeString(config('negocio.last_start')) : null;

        for ($start = $open->copy(); $start->copy()->addMinutes($duration)->lte($close); $start->addMinutes($step)) {
            if ($lastStart && $start->gt($lastStart)) {
                break;
            }

            $end = $start->copy()->addMinutes($duration);

            $slots[] = [
                'time' => $start->format('H:i'),
                'available' => $start->gte($earliest)
                    && ! $blocked->contains(fn (array $b) => $b[0]->lt($end) && $b[1]->gt($start))
                    && $this->hasCapacity($busy, $start, $end),
            ];
        }

        return $slots;
    }

    public function isAvailable(Carbon $start, int $duration, ?int $ignoreAppointmentId = null, bool $admin = false): bool
    {
        return collect($this->slots($start->copy()->startOfDay(), $duration, $ignoreAppointmentId, $admin))
            ->contains(fn (array $slot) => $slot['time'] === $start->format('H:i') && $slot['available']);
    }

    /** @return array{0: Carbon, 1: Carbon}|null */
    public function openingWindow(Carbon $date): ?array
    {
        $hours = config('negocio.hours')[$date->dayOfWeek] ?? null;

        if (! $hours) {
            return null;
        }

        if ($this->closedReason($date) !== null) {
            return null;
        }

        return [
            $date->copy()->setTimeFromTimeString($hours[0]),
            $date->copy()->setTimeFromTimeString($hours[1]),
        ];
    }

    /**
     * "Aberto agora · até 18h" ou "Fechado agora · abre amanhã às 8h".
     *
     * @return array{open: bool, text: string}
     */
    public function openStatus(): array
    {
        $now = now();
        $window = $this->openingWindow($now->copy()->startOfDay());

        if ($window && $now->between($window[0], $window[1]->copy()->subSecond())) {
            return ['open' => true, 'text' => 'Aberto agora · até '.$this->hourLabel($window[1])];
        }

        for ($i = 0; $i <= 7; $i++) {
            $day = $now->copy()->startOfDay()->addDays($i);
            $window = $this->openingWindow($day);

            if ($window && $window[0]->gt($now)) {
                $when = match ($i) {
                    0 => 'hoje',
                    1 => 'amanhã',
                    default => $day->translatedFormat('l'),
                };

                return ['open' => false, 'text' => "Fechado agora · abre {$when} às ".$this->hourLabel($window[0])];
            }
        }

        return ['open' => false, 'text' => 'Fechado agora'];
    }

    private function hourLabel(Carbon $time): string
    {
        return $time->minute === 0 ? $time->format('G').'h' : $time->format('G\hi');
    }

    public function isBookableDate(Carbon $date, bool $admin = false): bool
    {
        $day = $date->copy()->startOfDay();

        return $day->gte(today()) && ($admin || $day->lte(today()->addDays(config('negocio.max_days_ahead'))));
    }

    /**
     * Por que um dia que normalmente abre está fechado: feriado nacional (a menos
     * que tenha sido liberado no painel) ou bloqueio de dia inteiro. null = abre.
     */
    public function closedReason(Carbon $date): ?string
    {
        $rules = BloqueioAgenda::forDate($date);

        if ($full = $rules->first(fn (BloqueioAgenda $b) => $b->kind === 'block' && $b->isFullDay())) {
            return $full->reason ?: 'Fechado';
        }

        $holiday = Feriados::name($date);

        if ($holiday && ! $rules->contains(fn (BloqueioAgenda $b) => $b->kind === 'open')) {
            return "Feriado: {$holiday}";
        }

        return null;
    }

    /**
     * Dias fechados (feriados e bloqueios) nos próximos dias, para o calendário do site.
     *
     * @return array<string, string> "Y-m-d" => motivo
     */
    public function closedDates(int $days): array
    {
        $closed = [];

        for ($i = 0; $i <= $days; $i++) {
            $day = today()->addDays($i);

            if ((config('negocio.hours')[$day->dayOfWeek] ?? null) && ($reason = $this->closedReason($day))) {
                $closed[$day->toDateString()] = $reason;
            }
        }

        return $closed;
    }

    /** Períodos bloqueados no dia (pausa fixa, saída mais cedo...). @return Collection<int, array{0: Carbon, 1: Carbon}> */
    public function blockedIntervals(Carbon $date): Collection
    {
        return BloqueioAgenda::forDate($date->copy()->startOfDay())
            ->filter(fn (BloqueioAgenda $b) => $b->kind === 'block' && ! $b->isFullDay())
            ->map(fn (BloqueioAgenda $b) => $b->intervalOn($date->copy()->startOfDay()))
            ->values();
    }

    /** @return Collection<int, array{0: Carbon, 1: Carbon}> */
    private function busyIntervals(Carbon $open, Carbon $close, ?int $ignoreId): Collection
    {
        return Agendamento::query()
            ->overlapping($open, $close)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->get(['starts_at', 'ends_at'])
            ->map(fn (Agendamento $a) => [$a->starts_at, $a->ends_at]);
    }

    private function hasCapacity(Collection $busy, Carbon $start, Carbon $end): bool
    {
        $overlaps = $busy->filter(fn (array $i) => $i[0]->lt($end) && $i[1]->gt($start))->count();

        return $overlaps < config('negocio.capacity');
    }
}
