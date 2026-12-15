<?php

namespace Tests\Feature;

use Database\Seeders\ServicoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoLocalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ServicoSeeder::class);
        config(['negocio.address' => 'R. Antônio Rossi, 99 - Vila Zuleima', 'negocio.city' => 'Criciúma - SC']);
    }

    private function jsonLd(string $html): array
    {
        $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m), 'sem dados estruturados');

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_pagina_inicial_informa_o_negocio_ao_google(): void
    {
        $html = $this->get('/')->assertOk()
            ->assertSee('<title>FR Lavação &amp; Estética · Lavação e estética automotiva em Criciúma</title>', false)
            ->assertSee('<meta name="description" content="Lavação e estética automotiva em Criciúma:', false)
            ->assertSee('<link rel="canonical"', false)
            ->getContent();

        $data = $this->jsonLd($html);

        $this->assertSame('AutoWash', $data['@type']);
        $this->assertSame('R. Antônio Rossi, 99 - Vila Zuleima', $data['address']['streetAddress']);
        $this->assertSame('Criciúma', $data['address']['addressLocality']);
        $this->assertSame('SC', $data['address']['addressRegion']);
        $this->assertSame('+'.config('negocio.whatsapp'), $data['telephone']);
        $this->assertContains('Monday', $data['openingHoursSpecification'][0]['dayOfWeek']);
        $this->assertNotContains('Sunday', collect($data['openingHoursSpecification'])->pluck('dayOfWeek')->flatten()->all());
        $this->assertNotEmpty($data['hasOfferCatalog']['itemListElement']);
        $this->assertArrayNotHasKey('aggregateRating', $data, 'o Google não aceita nota do próprio negócio nesses dados');
    }

    public function test_dados_estruturados_so_na_pagina_inicial(): void
    {
        $this->get('/privacidade')->assertOk()->assertDontSee('application/ld+json', false);
    }

    public function test_sitemap_e_robots(): void
    {
        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('home').'</loc>', false)
            ->assertDontSee('/admin');

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /orcamento/', $robots);
        $this->assertStringContainsString('Sitemap: https://frestetica.com.br/sitemap.xml', $robots);
    }
}
