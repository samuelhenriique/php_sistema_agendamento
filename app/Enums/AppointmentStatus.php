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

    /** Cores do bloco na agenda visual (fundo, borda lateral e texto). */
    public function calendar(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 border-amber-400 text-amber-900 hover:bg-amber-100',
            self::Confirmed => 'bg-sky-50 border-sky-500 text-sky-900 hover:bg-sky-100',
            self::InProgress => 'bg-violet-50 border-violet-500 text-violet-900 hover:bg-violet-100',
            self::Completed => 'bg-emerald-50 border-emerald-500 text-emerald-900 hover:bg-emerald-100',
            self::Canceled => 'bg-zinc-50 border-zinc-300 text-zinc-500 line-through opacity-70',
            self::NoShow => 'bg-rose-50 border-rose-400 text-rose-900 opacity-80',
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
