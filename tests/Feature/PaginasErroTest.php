<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PaginasErroTest extends TestCase
{
    use RefreshDatabase;

    public function test_link_errado_mostra_a_pagina_da_loja(): void
    {
        $this->get('/pagina-que-nao-existe')
            ->assertNotFound()
            ->assertSee('Página não encontrada')
            ->assertSee('Voltar ao início')
            ->assertSee('https://wa.me/'.config('negocio.whatsapp'), false);
    }

    public function test_erro_no_servidor_mostra_a_pagina_da_loja_sem_detalhes(): void
    {
        config(['app.debug' => false]);
        Route::get('/teste-falha', fn () => throw new \RuntimeException('detalhe interno'));

        $this->get('/teste-falha')
            ->assertStatus(500)
            ->assertSee('Algo deu errado')
            ->assertSee('Tentar de novo')
            ->assertDontSee('detalhe interno');
    }

    public function test_todas_as_paginas_de_erro_abrem(): void
    {
        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $html = view("errors.$code")->render();
            $this->assertStringContainsString((string) $code, $html);
            $this->assertStringContainsString('Chamar no WhatsApp', $html);
        }
    }
}
