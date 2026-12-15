<?php

use App\Models\BloqueioAgenda;
use App\Models\Servico;
use Database\Seeders\PausaAlmocoSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Site já instalado: cria o intervalo de almoço padrão (seg. a sáb., 12h às 13h15),
 * a menos que já exista alguma pausa fixa. Instalação nova recebe pelo seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Servico::query()->exists()) {
            (new PausaAlmocoSeeder)->run();
        }
    }

    public function down(): void
    {
        BloqueioAgenda::query()->where('kind', 'block')->where('recurring', true)
            ->where('reason', 'Almoço')->where('start_time', '12:00')->where('end_time', '13:15')->delete();
    }
};