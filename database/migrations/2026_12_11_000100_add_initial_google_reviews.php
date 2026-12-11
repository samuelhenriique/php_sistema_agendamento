<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Avaliações do perfil da loja no Google, cadastradas como depoimentos.
return new class extends Migration
{
    private array $reviews = [
        ['author' => 'Higor Domina', 'body' => 'Melhor estética automotiva da cidade.', 'sort_order' => 1],
        ['author' => 'Samuel Henrique Wenceslau', 'body' => 'Atendimento muito bom, serviço de qualidade e de muita confiança!', 'sort_order' => 2],
    ];

    public function up(): void
    {
        foreach ($this->reviews as $review) {
            if (DB::table('reviews')->where('author', $review['author'])->exists()) {
                continue;
            }

            DB::table('reviews')->insert($review + [
                'rating' => 5,
                'source' => 'google',
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('reviews')->whereIn('author', array_column($this->reviews, 'author'))->where('source', 'google')->delete();
    }
};
