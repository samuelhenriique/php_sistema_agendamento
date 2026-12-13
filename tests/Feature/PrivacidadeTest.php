<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacidadeTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_de_privacidade_abre_com_o_contato_da_loja(): void
    {
        $this->get('/privacidade')
            ->assertOk()
            ->assertSee('Política de privacidade')
            ->assertSee('Lei 13.709/2018')
            ->assertSee('https://wa.me/'.config('negocio.whatsapp'), false);
    }

    public function test_rodape_e_formulario_levam_para_a_politica(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'href="'.route('privacy').'"'));
    }
}
