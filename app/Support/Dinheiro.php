<?php

namespace App\Support;

class Dinheiro
{
    /** Formata centavos como "R$ 1.234,50". */
    public static function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    /** Converte "1.234,50", "1234.50" ou "50" em centavos. */
    public static function toCents(string|int|float $value): int
    {
        if (is_string($value)) {
            $value = trim(str_replace(['R$', ' '], '', $value));
            if (str_contains($value, ',')) {
                $value = str_replace(['.', ','], ['', '.'], $value);
            }
        }

        return (int) round(((float) $value) * 100);
    }

    /** "90" → "1h30", "45" → "45 min". */
    public static function duration(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        if ($h === 0) {
            return "{$m} min";
        }

        return $m === 0 ? "{$h}h" : sprintf('%dh%02d', $h, $m);
    }
}
