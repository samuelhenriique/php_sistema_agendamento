<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Telefone brasileiro com DDD: confere o DDD, o 9 dos celulares e números claramente falsos
 * (todos iguais ou em sequência). Não garante que o número exista, só que é plausível.
 * A mesma lógica roda no navegador (resources/js/telefone.js) para avisar antes de enviar.
 */
class TelefoneBrasileiro implements ValidationRule
{
    /** DDDs em uso no Brasil (Anatel). */
    public const DDDS = [
        11, 12, 13, 14, 15, 16, 17, 18, 19,
        21, 22, 24, 27, 28,
        31, 32, 33, 34, 35, 37, 38,
        41, 42, 43, 44, 45, 46, 47, 48, 49,
        51, 53, 54, 55,
        61, 62, 63, 64, 65, 66, 67, 68, 69,
        71, 73, 74, 75, 77, 79,
        81, 82, 83, 84, 85, 86, 87, 88, 89,
        91, 92, 93, 94, 95, 96, 97, 98, 99,
    ];

    /** Só os dígitos, sem o +55 e sem o 0 de discagem na frente. */
    public static function digits(string $phone): string
    {
        $d = preg_replace('/\D+/', '', $phone);
        if (strlen($d) >= 12 && str_starts_with($d, '55')) {
            $d = substr($d, 2);
        }
        if (strlen($d) >= 11 && str_starts_with($d, '0')) {
            $d = substr($d, 1);
        }

        return $d;
    }

    /** O que há de errado com o número, ou null se ele é válido. */
    public static function problem(string $phone): ?string
    {
        $d = self::digits($phone);

        if (strlen($d) < 10 || strlen($d) > 11) {
            return 'Informe o telefone com DDD, ex.: (48) 99999-9999.';
        }
        if (! in_array((int) substr($d, 0, 2), self::DDDS, true)) {
            return 'DDD inválido. Confira os 2 primeiros números.';
        }

        $number = substr($d, 2);
        if (strlen($number) === 9 && $number[0] !== '9') {
            return 'Celular começa com 9 depois do DDD. Confira o número.';
        }
        if (strlen($number) === 8 && $number[0] >= '6') {
            return 'Parece um celular sem o 9 na frente. Ex.: (48) 99999-9999.';
        }
        if (strlen($number) === 8 && $number[0] < '2') {
            return 'Número de telefone inválido. Confira os dígitos.';
        }

        $tail = substr($number, -8);
        if (count(array_unique(str_split($tail))) === 1 || str_contains('0123456789', $tail) || str_contains('9876543210', $tail)) {
            return 'Esse número não parece real. Confira o telefone.';
        }

        return null;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($message = self::problem((string) $value)) {
            $fail($message);
        }
    }
}
