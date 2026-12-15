<?php

namespace Tests\Feature;

use App\Models\Orcamento;
use App\Models\Usuario;
use Database\Seeders\ServicoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrcamentoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 14)->setTime(10, 0));
        $this->seed(ServicoSeeder::class);
        $this->owner = Usuario::factory()->create(['role' => 'owner']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Rafael Costa',
            'phone' => '(48) 99999-5555',
            'vehicle_model' => 'Civic',
            'vehicle_size' => 'medium',
            'items' => [
                ['description' => 'Polimento comercial', 'price' => '450'],
                ['description' => 'Remoção de chuva ácida', 'price' => '80,50'],
            ],
            'discount' => '30,50',
            'valid_days' => 7,
            'notes' => 'Inclui leva e traz.',
        ], $overrides);
    }

    public function test_cria_orcamento_com_total_e_desconto(): void
    {
        $this->actingAs($this->owner)->get(route('admin.quotes.create'))->assertOk()->assertSee('Novo orçamento');

        $this->post(route('admin.quotes.store'), $this->payload())->assertSessionHasNoErrors()->assertRedirect();

        $q = Orcamento::sole();
        $this->assertSame('48999995555', $q->phone);
        $this->assertSame(53050, $q->subtotalCents());
        $this->assertSame(3050, $q->discount_cents);
        $this->assertSame(50000, $q->total_cents);
        $this->assertSame('2026-12-21', $q->valid_until->toDateString());
        $this->assertSame($this->owner->id, $q->created_by);

        $this->get(route('admin.quotes.show', $q))->assertOk()
            ->assertSee('Rafael Costa')->assertSee('R$ 500,00')->assertSee('Enviar PDF')->assertSee('wa.me/5548999995555', false);
        $this->get(route('admin.quotes.index'))->assertOk()->assertSee('Rafael Costa')->assertSee('Nº 0001');
        $this->get(route('admin.quotes.index', ['busca' => '99999']))->assertSee('Rafael Costa');
        $this->get(route('admin.quotes.index', ['busca' => 'Fulano']))->assertDontSee('Rafael Costa');
    }

    public function test_desconto_nao_passa_do_subtotal_e_telefone_e_opcional(): void
    {
        $this->actingAs($this->owner)->post(route('admin.quotes.store'), $this->payload([
            'phone' => '', 'discount' => '9999', 'items' => [['description' => 'Lavação', 'price' => '50']],
        ]))->assertSessionHasNoErrors();

        $q = Orcamento::sole();
        $this->assertNull($q->phone);
        $this->assertSame(0, $q->total_cents);
        $this->assertNull($q->whatsappUrl());
    }

    public function test_valida_itens_e_valores(): void
    {
        $this->actingAs($this->owner)->post(route('admin.quotes.store'), $this->payload(['items' => []]))->assertSessionHasErrors('items');
        $this->post(route('admin.quotes.store'), $this->payload(['items' => [['description' => 'X', 'price' => 'abc']]]))->assertSessionHasErrors('items.0.price');
        $this->post(route('admin.quotes.store'), $this->payload(['phone' => '123']))->assertSessionHasErrors('phone');
        $this->assertSame(0, Orcamento::count());
    }

    public function test_gera_pdf_no_painel_e_pelo_link_assinado(): void
    {
        $this->actingAs($this->owner)->post(route('admin.quotes.store'), $this->payload());
        $q = Orcamento::sole();

        $pdf = $this->get(route('admin.quotes.pdf', $q));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('filename="Orcamento 0001 - Rafael Costa - FR Estetica.pdf"', $pdf->headers->get('Content-Disposition'));
        $this->assertStringContainsString("filename*=utf-8''".rawurlencode('Orçamento 0001 - Rafael Costa - FR Estética.pdf'), $pdf->headers->get('Content-Disposition'));

        auth()->logout();
        // Sem assinatura não abre; com o link da mensagem do WhatsApp, abre.
        $this->get('/orcamento/'.$q->id.'.pdf')->assertForbidden();
        $this->get($q->publicPdfUrl())->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString(urlencode($q->publicPdfUrl()) ?: '', urlencode($q->whatsappMessage()));
    }

    public function test_so_o_dono_ve_orcamentos_e_pode_apagar_e_copiar(): void
    {
        $this->actingAs($this->owner)->post(route('admin.quotes.store'), $this->payload());
        $q = Orcamento::sole();

        $this->get(route('admin.quotes.create', ['copiar' => $q->id]))->assertOk()->assertSee('Remoção de chuva ácida');

        $this->actingAs(Usuario::factory()->create(['role' => 'staff']))->get(route('admin.quotes.index'))->assertForbidden();

        $this->actingAs($this->owner)->delete(route('admin.quotes.destroy', $q))->assertRedirect(route('admin.quotes.index'));
        $this->assertSame(0, Orcamento::count());
    }
}
