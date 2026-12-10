<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SizePricingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 07:00'));
        $this->seed(ServiceSeeder::class);
    }

    private function book(string $size, array $slugs): TestResponse
    {
        return $this->post('/agendar', [
            'vehicle_size' => $size,
            'services' => Service::whereIn('slug', $slugs)->pluck('id')->all(),
            'name' => 'Rafael Costa',
            'phone' => '48999995555',
            'vehicle_model' => 'Hilux',
            'date' => '2026-12-14',
            'time' => '08:00',
            'payment_method' => 'pix',
        ]);
    }

    public function test_price_follows_vehicle_size_and_is_frozen(): void
    {
        $this->book('large', ['lavacao-simples', 'enceramento', 'lavacao-de-motor'])->assertSessionHasNoErrors();

        $appointment = Appointment::sole();
        $this->assertSame('large', $appointment->vehicle_size);
        $this->assertSame(9000 + 6000 + 15000, $appointment->total_cents);
        $this->assertSame([9000, 6000, 15000], $appointment->services()->orderBy('sort_order')->get()->pluck('pivot.price_cents')->all());
        $this->assertStringContainsString('Camionete', $appointment->whatsappMessage());

        // Mudar a tabela depois não altera o que já foi agendado.
        Service::where('slug', 'lavacao-simples')->first()->update(['size_prices' => ['small' => 1, 'medium' => 1, 'large' => 1]]);
        $this->assertSame(30000, $appointment->fresh()->total_cents);
    }

    public function test_small_and_medium_prices(): void
    {
        $this->book('small', ['polimento-comercial'])->assertSessionHasNoErrors();
        $this->assertSame(37000, Appointment::sole()->total_cents);

        Appointment::query()->delete();
        $this->book('medium', ['vitrificacao'])->assertSessionHasNoErrors();
        $this->assertSame(190000, Appointment::sole()->total_cents);
    }

    public function test_price_to_be_defined_cannot_be_booked_online(): void
    {
        // Porte "a definir" (campo em branco no painel).
        Service::where('slug', 'higienizacao-interna')->first()->update(['size_prices' => ['small' => 36000, 'medium' => null, 'large' => 39900]]);

        $this->book('medium', ['higienizacao-interna'])
            ->assertSessionHasErrors(['services' => 'Higienização interna para carro médio é sob consulta. Fale com a gente no WhatsApp.']);

        $this->assertSame(0, Appointment::count());

        $this->book('large', ['higienizacao-interna'])->assertSessionHasNoErrors();
        $this->assertSame(39900, Appointment::sole()->total_cents);
    }

    public function test_vehicle_size_is_required(): void
    {
        $this->book('', ['lavacao-simples'])->assertSessionHasErrors(['vehicle_size' => 'Escolha o porte do carro.']);
        $this->book('enorme', ['lavacao-simples'])->assertSessionHasErrors('vehicle_size');
    }

    public function test_medium_sanitization_costs_375(): void
    {
        $this->book('medium', ['higienizacao-interna'])->assertSessionHasNoErrors();
        $this->assertSame(37500, Appointment::sole()->total_cents);
    }

    public function test_home_shows_price_table(): void
    {
        $this->get('/')
            ->assertSeeInOrder(['Lavação simples', 'R$ 60,00', 'R$ 80,00', 'R$ 90,00'])
            ->assertSee('Qual o porte do carro?')
            ->assertSee('Serviços adicionais');
    }

    public function test_admin_saves_size_prices_with_blank_as_to_be_defined(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.services.store'), [
            'name' => 'Cristalização de vidros',
            'category' => 'estetica',
            'icon' => 'gem',
            'sized' => '1',
            'prices' => ['small' => '120', 'medium' => '1.200,50', 'large' => ''],
            'duration_minutes' => 60,
            'active' => '1',
        ])->assertSessionHasNoErrors();

        $service = Service::where('name', 'Cristalização de vidros')->sole();
        $this->assertSame(['small' => 12000, 'medium' => 120050, 'large' => null], $service->size_prices);
        $this->assertSame(12000, $service->price_cents);
        $this->assertSame('a partir de R$ 120,00', $service->priceLabel());

        $this->get(route('admin.services.edit', $service))->assertOk()->assertSee('1200,50');

        // Volta para preço único.
        $this->put(route('admin.services.update', $service), [
            'name' => 'Cristalização de vidros', 'category' => 'estetica', 'icon' => 'gem',
            'price' => '99,90', 'duration_minutes' => 60, 'active' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertNull($service->fresh()->size_prices);
        $this->assertSame(9990, $service->fresh()->price_cents);
    }

    public function test_admin_requires_at_least_one_size_price(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.services.store'), [
            'name' => 'Teste', 'category' => 'lavagem', 'icon' => 'car', 'sized' => '1',
            'prices' => ['small' => '', 'medium' => '', 'large' => ''], 'duration_minutes' => 30,
        ])->assertSessionHasErrors('prices');
    }
}
