<?php

use App\Models\Servico;
use Database\Seeders\ServicoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

/**
 * Adiciona os serviços de moto em quem já está no ar. Instalação nova recebe pelo ServicoSeeder,
 * então só roda se já houver serviços (senão o seeder, que só roda com o banco vazio, seria pulado).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Servico::query()->exists()) {
            return;
        }

        $order = (int) Servico::query()->max('sort_order');

        foreach (ServicoSeeder::MOTOS as $i => [$name, $category, $icon, $price, $duration, $description]) {
            Servico::query()->firstOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'category' => $category,
                'icon' => $icon,
                'price_cents' => $price,
                'size_prices' => null,
                'duration_minutes' => $duration,
                'description' => $description,
                'sort_order' => $order + $i + 1,
                'active' => true,
            ]);
        }
    }

    public function down(): void
    {
        Servico::query()->whereIn('slug', array_map(fn ($m) => Str::slug($m[0]), ServicoSeeder::MOTOS))->delete();
    }
};