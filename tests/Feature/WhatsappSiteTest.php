<?php

namespace Tests\Feature;

use Database\Seeders\ServicoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsappSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_todos_os_botoes_de_whatsapp_do_site_abrem_com_mensagem_pronta(): void
    {
        $this->seed(ServicoSeeder::class);
        $numero = config('negocio.whatsapp');

        $html = $this->get('/')->assertOk()->getContent();
        preg_match_all('#href="https://wa\.me/'.$numero.'([^"]*)"#', $html, $links);

        $this->assertNotEmpty($links[1]);
        foreach ($links[1] as $query) {
            $this->assertStringStartsWith('?text=', $query, 'link de WhatsApp sem mensagem pronta');
        }
        $this->assertStringContainsString(rawurlencode('Olá! Vim pelo site e gostaria de mais informações.'), $html);

        $this->get('/privacidade')->assertOk()->assertSee(rawurlencode('Olá! Vim pelo site e tenho uma dúvida sobre os meus dados.'), false);
    }
}
