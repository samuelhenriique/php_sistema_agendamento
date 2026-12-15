<?php

namespace Database\Seeders;

use App\Models\BloqueioAgenda;
use Illuminate\Database\Seeder;

/** Intervalo de almoço padrão (segunda a sábado, 12h às 13h15). Dá para mudar ou apagar em Bloqueios. */
class PausaAlmocoSeeder extends Seeder
{
    public const PAUSA = [
        'kind' => 'block',
        'recurring' => true,
        'weekdays' => [1, 2, 3, 4, 5, 6],
        'start_time' => '12:00',
        'end_time' => '13:15',
        'reason' => 'Almoço',
    ];

    public function run(): void
    {
        // Só cria se ainda não houver nenhuma pausa fixa (não duplica nem sobrescreve o que o dono já ajustou).
        if (! BloqueioAgenda::query()->where('kind', 'block')->where('recurring', true)->exists()) {
            BloqueioAgenda::create(self::PAUSA);
        }
    }
}