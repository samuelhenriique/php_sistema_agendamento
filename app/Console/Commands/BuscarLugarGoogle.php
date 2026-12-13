<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('google:place {query : Nome da loja como aparece no Google, ex.: "FR Estética Automotiva"}')]
#[Description('Procura a loja no Google e mostra o Place ID para usar em BUSINESS_GOOGLE_PLACE_ID')]
class BuscarLugarGoogle extends Command
{
    public function handle(): int
    {
        if (blank($key = config('services.google_places.key'))) {
            $this->error('Preencha GOOGLE_PLACES_API_KEY no .env primeiro.');

            return self::FAILURE;
        }

        $response = Http::timeout(10)
            ->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.rating,places.userRatingCount',
            ])
            ->post('https://places.googleapis.com/v1/places:searchText', [
                'textQuery' => $this->argument('query'),
                'languageCode' => 'pt-BR',
                'regionCode' => 'BR',
            ]);

        if ($response->failed()) {
            $this->error('O Google recusou: '.($response->json('error.message') ?? $response->status()));

            return self::FAILURE;
        }

        $places = $response->json('places', []);

        if ($places === []) {
            $this->warn('Nenhum lugar encontrado. Tente o nome exato do perfil no Google Maps.');

            return self::FAILURE;
        }

        $this->table(['Place ID', 'Nome', 'Endereço', 'Nota'], collect($places)->map(fn ($p) => [
            $p['id'],
            $p['displayName']['text'] ?? '',
            $p['formattedAddress'] ?? '',
            isset($p['rating']) ? $p['rating'].' ('.($p['userRatingCount'] ?? 0).')' : '-',
        ]));

        $this->info('Copie o Place ID da loja certa para BUSINESS_GOOGLE_PLACE_ID no .env.');

        return self::SUCCESS;
    }
}
