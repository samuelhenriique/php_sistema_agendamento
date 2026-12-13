<?php

namespace Database\Factories;

use App\Models\Servico;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Servico>
 */
class ServicoFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst($this->faker->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(4),
            'category' => 'lavagem',
            'description' => $this->faker->sentence(),
            'icon' => 'sparkles',
            'price_cents' => 5000,
            'duration_minutes' => 60,
            'active' => true,
            'sort_order' => 0,
        ];
    }

    public function duration(int $minutes): static
    {
        return $this->state(['duration_minutes' => $minutes]);
    }
}
