<?php

use App\Models\Servico;
use Illuminate\Database\Migrations\Migration;

/**
 * Tempos informados pela loja: lavação 1h, lavação detalhada 1h40, polimento (com lavação) 2h30.
 * Só mexe em quem ainda está com o tempo estimado de antes (não sobrescreve ajuste feito no painel).
 */
return new class extends Migration
{
    private const TEMPOS = [
        'lavacao-de-moto' => [40, 60],
        'lavacao-detalhada-de-moto' => [90, 100],
        'polimento-de-moto' => [180, 150],
    ];

    public function up(): void
    {
        foreach (self::TEMPOS as $slug => [$antes, $agora]) {
            Servico::query()->where('slug', $slug)->where('duration_minutes', $antes)->update(['duration_minutes' => $agora]);
        }

        Servico::query()->where('slug', 'polimento-de-moto')
            ->where('description', 'Polimento da pintura e das partes cromadas, devolvendo o brilho da moto.')
            ->update(['description' => 'Lavação e polimento da pintura e das partes cromadas, devolvendo o brilho da moto.']);
    }

    public function down(): void
    {
        foreach (self::TEMPOS as $slug => [$antes, $agora]) {
            Servico::query()->where('slug', $slug)->where('duration_minutes', $agora)->update(['duration_minutes' => $antes]);
        }
    }
};