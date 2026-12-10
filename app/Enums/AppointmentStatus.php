<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Canceled = 'canceled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Confirmed => 'Confirmado',
            self::InProgress => 'Em andamento',
            self::Completed => 'Concluído',
            self::Canceled => 'Cancelado',
            self::NoShow => 'Não compareceu',
        };
    }

    /** Classes Tailwind do selo de status. */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Confirmed => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::InProgress => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            self::Completed => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Canceled => 'bg-zinc-100 text-zinc-600 ring-zinc-500/20',
            self::NoShow => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }

    /** Status que ocupam a agenda (bloqueiam o horário). */
    public function blocksSchedule(): bool
    {
        return ! in_array($this, [self::Canceled, self::NoShow], true);
    }

    /** @return list<string> */
    public static function blockingValues(): array
    {
        return array_values(array_map(
            fn (self $s) => $s->value,
            array_filter(self::cases(), fn (self $s) => $s->blocksSchedule()),
        ));
    }
}
