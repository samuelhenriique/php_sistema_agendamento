<?php

namespace Database\Seeders;

use App\Models\Servico;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catálogo com a tabela de preços da FR (por porte: pequeno, médio, camionete).
 * null = "a definir" (sob consulta). As durações são estimativas: ajuste no painel.
 */
class ServicoSeeder extends Seeder
{
    /** Serviços de moto: preço único, qualquer porte. Também usados pela migration que os adiciona. */
    public const MOTOS = [
        ['Lavação de moto', 'motos', 'moto', 4000, 60, 'Lavação completa da moto, com espuma, jato de pressão e secagem.'],
        ['Lavação detalhada de moto', 'motos', 'moto', 13000, 100, 'Limpeza minuciosa de motor, rodas, corrente e cantinhos, com acabamento nos plásticos.'],
        ['Polimento de moto', 'motos', 'moto', 15000, 150, 'Lavação e polimento da pintura e das partes cromadas, devolvendo o brilho da moto.'],
    ];

    public function run(): void
    {
        $services = [
            // nome, categoria, ícone, preços [pequeno, médio, camionete] ou preço único, minutos, descrição
            ['Lavação simples', 'lavagem', 'droplets', [6000, 8000, 9000], 60, 'Lavação externa com espuma, jato de pressão, sabão neutro e secagem.'],
            ['Enceramento', 'lavagem', 'shield', [4000, 5000, 6000], 45, 'Proteção e brilho com cera automotiva de qualidade.'],
            ['Polimento comercial', 'estetica', 'sparkles', [37000, 39000, 43000], 240, 'Correção de riscos superficiais e recuperação do brilho original da pintura.'],
            ['Vitrificação', 'estetica', 'gem', [190000, 190000, 270000], 480, 'Camada cerâmica que protege a pintura por meses, com brilho espelhado.'],
            ['Higienização interna', 'higienizacao', 'seat', [36000, 37500, 39900], 180, 'Limpeza profunda de bancos, carpetes, teto, painel e portas.'],
            ['Lavação das rodas', 'adicionais', 'disc', 15000, 45, 'Limpeza detalhada das rodas, com remoção de graxa e brilho nos pneus.'],
            ['Lavação de motor', 'adicionais', 'engine', 15000, 40, 'Limpeza cuidadosa do motor, com proteção das partes elétricas.'],
            ...self::MOTOS,
        ];

        foreach ($services as $i => [$name, $category, $icon, $price, $duration, $description]) {
            $sized = is_array($price);

            Servico::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'category' => $category,
                    'icon' => $icon,
                    'price_cents' => $sized ? 0 : $price,
                    'size_prices' => $sized ? array_combine(['small', 'medium', 'large'], $price) : null,
                    'duration_minutes' => $duration,
                    'description' => $description,
                    'sort_order' => $i,
                    'active' => true,
                ],
            );
        }
    }
}
