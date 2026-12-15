<?php

namespace App\Support;

use App\Models\Servico;

/**
 * Dados do negócio no formato que o Google lê (schema.org em JSON-LD):
 * nome, tipo (lava-rápido), endereço, horários, contato e serviços com preço.
 * Ajuda a aparecer em buscas como "lavação em Criciúma".
 */
class DadosEstruturados
{
    private const DAYS = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];

    public static function negocio(): array
    {
        $url = rtrim(config('app.url'), '/').'/';
        [$locality, $region] = array_pad(array_map('trim', explode(' - ', (string) config('negocio.city'), 2)), 2, null);

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'AutoWash',
            '@id' => $url.'#negocio',
            'name' => config('negocio.name'),
            'description' => 'Lavação e estética automotiva em '.($locality ?: 'Santa Catarina').': lavagem, higienização interna, polimento e vitrificação. Agendamento online.',
            'url' => $url,
            'image' => asset('images/logo.jpg'),
            'logo' => asset('images/logo.jpg'),
            'telephone' => '+'.config('negocio.whatsapp'),
            'priceRange' => '$$',
            'currenciesAccepted' => 'BRL',
            'paymentAccepted' => collect(config('negocio.payment_methods'))->pluck('label')->join(', '),
            'areaServed' => $locality,
            'openingHoursSpecification' => self::hours(),
            'sameAs' => array_values(array_filter([
                config('negocio.instagram') ? 'https://www.instagram.com/'.config('negocio.instagram').'/' : null,
                config('negocio.google_url'),
            ])),
        ];

        if (config('negocio.address')) {
            $data['address'] = array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => config('negocio.address'),
                'addressLocality' => $locality,
                'addressRegion' => $region,
                'postalCode' => config('negocio.postal_code'),
                'addressCountry' => 'BR',
            ]);
        }

        if (config('negocio.google_url')) {
            $data['hasMap'] = config('negocio.google_url');
        }

        $offers = self::offers();
        if ($offers !== []) {
            $data['hasOfferCatalog'] = [
                '@type' => 'OfferCatalog',
                'name' => 'Serviços',
                'itemListElement' => $offers,
            ];
        }

        return array_filter($data, fn ($v) => $v !== null && $v !== []);
    }

    /** <script type="application/ld+json"> pronto para o <head>. */
    public static function script(): string
    {
        $json = json_encode(self::negocio(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);

        return '<script type="application/ld+json">'.$json.'</script>';
    }

    private static function hours(): array
    {
        // Agrupa os dias com o mesmo horário (segunda a sexta 8h30–17h, sábado...).
        return collect(config('negocio.hours'))
            ->filter()
            ->map(fn (array $h, int $day) => ['day' => self::DAYS[$day], 'opens' => $h[0], 'closes' => $h[1]])
            ->groupBy(fn (array $h) => $h['opens'].'-'.$h['closes'])
            ->map(fn ($days) => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $days->pluck('day')->values()->all(),
                'opens' => $days->first()['opens'],
                'closes' => $days->first()['closes'],
            ])
            ->values()
            ->all();
    }

    private static function offers(): array
    {
        return Servico::active()->ordered()->get()->map(function (Servico $s) {
            $prices = $s->hasSizePricing() ? array_filter($s->priceTable(), fn ($p) => $p !== null) : [$s->price_cents];
            $offer = [
                '@type' => 'Offer',
                'itemOffered' => array_filter(['@type' => 'Service', 'name' => $s->name, 'description' => $s->description ?: null]),
            ];

            if ($prices !== []) {
                $offer['priceSpecification'] = [
                    '@type' => 'PriceSpecification',
                    'priceCurrency' => 'BRL',
                    'minPrice' => number_format(min($prices) / 100, 2, '.', ''),
                ];
            }

            return $offer;
        })->values()->all();
    }
}
