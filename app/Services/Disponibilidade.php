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
        $blocked = $this->oneOffBlocks($date);
        $pauses = $this->pauses($date);
        $earliest = $admin ? now()->startOfMinute() : now()->addMinutes(config('negocio.min_notice'));
        $step = config('negocio.slot_interval');
        $slots = [];

        // Pelo site, o carro só é recebido até o último horário (o painel pode encaixar depois).
        $lastStart = ! $admin && config('negocio.last_start') ? $date->copy()->setTimeFromTimeString(config('negocio.last_start')) : null;

        // Horários da grade (ex.: de 30 em 30 min) e o fim de cada pausa (13h15 depois do almoço).
        $starts = collect();
        for ($t = $open->copy(); $t->lt($close); $t->addMinutes($step)) {
            $starts->push($t->copy());
        }
        $starts = $starts->merge($pauses->map(fn (array $p) => $p[1]->copy())->filter(fn (Carbon $t) => $t->gte($open) && $t->lt($close)))
            ->unique(fn (Carbon $t) => $t->format("H:i"))
            ->sortBy(fn (Carbon $t) => $t->getTimestamp());

        foreach ($starts as $start) {
            if ($lastStart && $start->gt($lastStart)) {
                break;
            }

            // Na pausa (ex.: almoço) não se recebe carro.
            if ($pauses->contains(fn (array $p) => $start->gte($p[0]) && $start->lt($p[1]))) {
                continue;
            }

            // Serviço que atravessa a pausa fica parado e termina mais tarde.
            $end = $this->extendByPauses($start, $duration, $pauses);

            if ($end->gt($close)) {
                continue;
            }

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

    /**
     * Fim real de um serviço: a duração de trabalho mais as pausas fixas (almoço) que ele atravessa.
     */
    public function endFor(Carbon $start, int $duration): Carbon
    {
        return $this->extendByPauses($start, $duration, $this->pauses($start));
    }

    /** @param Collection<int, array{0: Carbon, 1: Carbon}> $pauses */
    private function extendByPauses(Carbon $start, int $duration, Collection $pauses): Carbon
    {
        $end = $start->copy()->addMinutes($duration);

        foreach ($pauses as [$from, $to]) {
            if ($from->gte($start) && $from->lt($end)) {
                $end->addMinutes((int) $from->diffInMinutes($to));
            }
        }

        return $end;
    }

    /**
     * Pausas fixas da semana (ex.: almoço): o trabalho para, o carro fica e o serviço continua depois.
     *
     * @return Collection<int, array{0: Carbon, 1: Carbon}>
     */
    public function pauses(Carbon $date): Collection
    {
        return $this->partialBlocks($date, recurring: true);
    }

    /** Bloqueios avulsos de parte do dia (saída mais cedo, consulta): nada pode passar por eles. */
    private function oneOffBlocks(Carbon $date): Collection
    {
        return $this->partialBlocks($date, recurring: false);
    }

    private function partialBlocks(Carbon $date, bool $recurring): Collection
    {
        $day = $date->copy()->startOfDay();

        return BloqueioAgenda::forDate($day)
            ->filter(fn (BloqueioAgenda $b) => $b->kind === 'block' && ! $b->isFullDay() && $b->recurring === $recurring)
            ->map(fn (BloqueioAgenda $b) => $b->intervalOn($day))
            ->sortBy(fn (array $i) => $i[0]->getTimestamp())
            ->values();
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
