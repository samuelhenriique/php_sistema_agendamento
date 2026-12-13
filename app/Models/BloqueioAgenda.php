<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

#[Fillable(['kind', 'recurring', 'date', 'weekdays', 'start_time', 'end_time', 'reason'])]
class BloqueioAgenda extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'schedule_blocks';

    public const WEEKDAYS = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 0 => 'Dom'];

    protected function casts(): array
    {
        return [
            'recurring' => 'boolean',
            'date' => 'date',
            'weekdays' => 'array',
        ];
    }

    public function isFullDay(): bool
    {
        return $this->start_time === null || $this->end_time === null;
    }

    /** Vale para o dia? (bloqueio do dia ou fixo naquele dia da semana) */
    public function appliesTo(Carbon $date): bool
    {
        if (! $this->recurring) {
            return $this->date?->isSameDay($date) ?? false;
        }

        return $this->weekdays === null || $this->weekdays === [] || in_array($date->dayOfWeek, array_map('intval', $this->weekdays), true);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function intervalOn(Carbon $date): array
    {
        return [
            $date->copy()->setTimeFromTimeString($this->start_time),
            $date->copy()->setTimeFromTimeString($this->end_time),
        ];
    }

    /** Bloqueios e liberações que valem num dia. @return Collection<int, self> */
    public static function forDate(Carbon $date): Collection
    {
        return static::query()
            ->where(fn ($q) => $q->where('recurring', true)->orWhereDate('date', $date))
            ->get()
            ->filter(fn (self $b) => $b->appliesTo($date))
            ->values();
    }

    /** "Dia inteiro", "12:00 às 13:00" */
    public function periodLabel(): string
    {
        return $this->isFullDay() ? 'Dia inteiro' : substr($this->start_time, 0, 5).' às '.substr($this->end_time, 0, 5);
    }

    public function weekdaysLabel(): string
    {
        $days = array_map('intval', $this->weekdays ?? []);

        if ($days === [] || count($days) === 7) {
            return 'Todos os dias';
        }

        return collect(self::WEEKDAYS)->only($days)->join(', ');
    }
}
