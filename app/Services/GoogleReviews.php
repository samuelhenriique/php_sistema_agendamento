<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Nota, total e avaliações do perfil da loja no Google (Places API, versão "New").
 *
 * O Google devolve no máximo 5 avaliações, escolhidas por ele. O resultado fica
 * em cache (12h por padrão) para o site continuar rápido e não gastar a cota.
 * Se a API falhar, o último resultado bom continua sendo usado.
 */
class GoogleReviews
{
    private const ENDPOINT = 'https://places.googleapis.com/v1/places/';

    /** Link "escrever avaliação": o do .env, senão o direto pelo Place ID, senão o perfil. */
    public static function reviewUrl(): ?string
    {
        if ($url = config('business.google_review_url')) {
            return $url;
        }

        if ($placeId = config('business.google_place_id')) {
            return 'https://search.google.com/local/writereview?placeid='.rawurlencode($placeId);
        }

        return config('business.google_url');
    }

    public static function enabled(): bool
    {
        return filled(config('services.google_places.key')) && filled(config('business.google_place_id'));
    }

    /**
     * @return array{rating: float, total: int, url: ?string, reviews: list<array{author: string, photo: ?string, profile: ?string, rating: int, text: string, when: string}>}|null
     */
    public function get(): ?array
    {
        if (! self::enabled()) {
            return null;
        }

        $placeId = config('business.google_place_id');
        $key = "google-reviews:{$placeId}";
        $fresh = Cache::get("{$key}:fresh");

        if ($fresh !== null) {
            return $fresh;
        }

        $data = $this->fetch($placeId);

        if ($data === null) {
            // API fora do ar ou chave inválida: usa o último resultado bom.
            return Cache::get("{$key}:last");
        }

        Cache::put("{$key}:fresh", $data, now()->addMinutes((int) config('services.google_places.cache_minutes', 720)));
        Cache::forever("{$key}:last", $data);

        return $data;
    }

    private function fetch(string $placeId): ?array
    {
        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Goog-Api-Key' => config('services.google_places.key'),
                    'X-Goog-FieldMask' => 'rating,userRatingCount,googleMapsUri,reviews',
                ])
                ->get(self::ENDPOINT.rawurlencode($placeId), ['languageCode' => 'pt-BR']);

            if ($response->failed()) {
                Log::warning('Google Places: falha ao buscar avaliações', ['status' => $response->status(), 'body' => $response->json('error.message')]);

                return null;
            }

            $json = $response->json();
        } catch (Throwable $e) {
            Log::warning('Google Places: erro de conexão', ['error' => $e->getMessage()]);

            return null;
        }

        $reviews = collect($json['reviews'] ?? [])
            ->map(fn (array $r) => [
                'author' => $r['authorAttribution']['displayName'] ?? 'Cliente',
                'photo' => $r['authorAttribution']['photoUri'] ?? null,
                'profile' => $r['authorAttribution']['uri'] ?? null,
                'rating' => (int) ($r['rating'] ?? 5),
                'text' => trim($r['text']['text'] ?? $r['originalText']['text'] ?? ''),
                'when' => $r['relativePublishTimeDescription'] ?? '',
            ])
            ->filter(fn (array $r) => $r['text'] !== '')
            ->values()
            ->all();

        return [
            'rating' => (float) ($json['rating'] ?? 0),
            'total' => (int) ($json['userRatingCount'] ?? 0),
            'url' => $json['googleMapsUri'] ?? null,
            'reviews' => $reviews,
        ];
    }
}
