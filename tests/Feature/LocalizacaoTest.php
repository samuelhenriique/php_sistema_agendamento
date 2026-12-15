<?php

namespace Tests\Feature;

use Database\Seeders\ServicoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizacaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ServicoSeeder::class);
    }

    public function test_sem_endereco_a_secao_nao_aparece(): void
    {
        config(['negocio.address' => null]);

        $this->get('/')->assertOk()->assertDontSee('id="localizacao"', false)->assertDontSee('Onde estamos');
    }

    public function test_com_endereco_mostra_onde_estamos_como_chegar_e_mapa_so_no_toque(): void
    {
        config(['negocio.address' => 'Rua das Flores, 120 - Centro', 'negocio.city' => 'Tijucas - SC']);

        $html = $this->get('/')->assertOk()
            ->assertSee('id="localizacao"', false)
            ->assertSee('Rua das Flores, 120 - Centro')
            ->assertSee('Tijucas - SC')
            ->assertSee('Como chegar')
            ->assertSee('google.com/maps/dir/?api=1&amp;destination=Rua+das+Flores%2C+120+-+Centro%2C+Tijucas+-+SC', false)
            ->assertSee('waze.com/ul?q=', false)
            ->assertSee('#localizacao', false)
            ->getContent();

        // Mapa já carregado e o botão para abrir no Google Maps.
        $this->assertStringContainsString('<iframe src="https://maps.google.com/maps?q=', $html);
        $this->assertStringContainsString('Ver mapa', $html);
    }

    public function test_politica_de_seguranca_libera_so_o_mapa_do_google(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');

        if ($csp === null) {
            $this->markTestSkipped('CSP desligada com o Vite ligado.');
        }

        $this->assertStringContainsString('frame-src https://maps.google.com https://www.google.com', $csp);
    }
    public function test_endereco_vazio_salvo_no_painel_e_preenchido_pela_migracao(): void
    {
        \App\Models\Configuracao::put('business', ['whatsapp' => '5548998335184', 'address' => null, 'city' => '', 'google_url' => null]);

        (require database_path('migrations/2026_12_14_000300_preenche_endereco_da_loja.php'))->up();
        \App\Support\ConfiguracoesNegocio::apply();

        $this->assertSame('R. Antônio Rossi, 99 - Vila Zuleima', config('negocio.address'));
        $this->assertSame('Criciúma - SC', config('negocio.city'));
        $this->assertSame('5548998335184', config('negocio.whatsapp'));
        $this->get('/')->assertSee('R. Antônio Rossi, 99 - Vila Zuleima');
    }
}
