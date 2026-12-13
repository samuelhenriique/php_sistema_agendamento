<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Feriados nacionais do Brasil (fixos e móveis) e os municipais da cidade (config business.local_holidays). */
class Holidays
{
    /** @return array<string, string> "Y-m-d" => nome */
    public static function forYear(int $year): array
    {
        $easter = self::easter($year);

        $days = [
            "$year-01-01" => 'Confraternização Universal',
            $easter->copy()->subDays(2)->toDateString() => 'Sexta-feira Santa',
            "$year-04-21" => 'Tiradentes',
            "$year-05-01" => 'Dia do Trabalho',
            "$year-09-07" => 'Independência do Brasil',
            "$year-10-12" => 'Nossa Senhora Aparecida',
            "$year-11-02" => 'Finados',
            "$year-11-15" => 'Proclamação da República',
            "$year-11-20" => 'Dia da Consciência Negra',
            "$year-12-25" => 'Natal',
        ];

        foreach (self::local() as $monthDay => $name) {
            $days["$year-$monthDay"] ??= $name;
        }

        ksort($days);

        return $days;
    }

    /** @return array<string, string> "m-d" => nome */
    public static function local(): array
    {
        return collect((array) config('business.local_holidays', []))
            ->filter(fn ($name, $md) => is_string($name) && preg_match('/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', (string) $md))
            ->all();
    }

    public static function isLocal(Carbon $date): bool
    {
        return array_key_exists($date->format('m-d'), self::local());
    }

    /** Domingo de Páscoa (algoritmo de Meeus/Jones/Butcher), sem depender da extensão calendar. */
    public static function easter(int $y): Carbon
    {
        $a = $y % 19;
        $b = intdiv($y, 100);
        $c = $y % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($y, $month, $day)->startOfDay();
    }

    public static function name(Carbon $date): ?string
    {
        return self::forYear($date->year)[$date->toDateString()] ?? null;
    }
}
