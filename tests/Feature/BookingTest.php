<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Segunda-feira, 07:00 — antes de abrir (08:00 às 18:00).
        $this->travelTo(Carbon::parse('2026-12-14 07:00'));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'vehicle_size' => 'small',
            'services' => [Service::factory()->duration(60)->create()->id],
            'name' => 'Maria Souza',
            'phone' => '(48) 99999-1234',
            'email' => 'maria@example.com',
            'vehicle_model' => 'Honda Civic',
            'plate' => 'abc1d23',
            'date' => '2026-12-14',
            'time' => '10:00',
            'payment_method' => 'pix',
        ], $overrides);
    }

    public function test_home_lists_active_services_only(): void
    {
        Service::factory()->create(['name' => 'Lavagem Turbo']);
        Service::factory()->create(['name' => 'Serviço Antigo', 'active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Lavagem Turbo')
            ->assertDontSee('Serviço Antigo');
    }

    public function test_customer_can_book_and_see_confirmation(): void
    {
        $a = Service::factory()->duration(30)->create(['price_cents' => 3000]);
        $b = Service::factory()->duration(45)->create(['price_cents' => 6000]);

        $response = $this->post('/agendar', $this->payload(['services' => [$a->id, $b->id]]));

        $appointment = Appointment::sole();
        $response->assertRedirect(route('booking.show', $appointment));

        $this->assertSame(9000, $appointment->total_cents);
        $this->assertSame(75, $appointment->duration_minutes);
        $this->assertEquals('2026-12-14 11:15:00', $appointment->ends_at->toDateTimeString());
        $this->assertSame(AppointmentStatus::Pending, $appointment->status);
        $this->assertSame('48999991234', $appointment->customer->phone);
        $this->assertSame('ABC1D23', $appointment->vehicle->plate);
        $this->assertSame('pix', $appointment->payment_method);

        $this->get(route('booking.show', $appointment))
            ->assertOk()
            ->assertSee('nº '.$appointment->number)
            ->assertDontSee($appointment->code)
            ->assertSee('Pix')
            ->assertSee('wa.me/'.config('business.whatsapp'), false);

        $this->assertStringContainsString('Pagamento: Pix (na hora)', $appointment->whatsappMessage());
        $this->assertStringContainsString('Agendamento nº '.$appointment->number, $appointment->whatsappMessage());
    }

    public function test_page_opens_by_secret_link_and_old_code_links_keep_working(): void
    {
        $this->post('/agendar', $this->payload());
        $appointment = Appointment::sole();

        $this->assertMatchesRegularExpression('/^[a-z0-9]{6}$/', $appointment->token);
        $link = $appointment->number.'-'.$appointment->token;
        $this->assertStringEndsWith('/agendamento/'.$link, route('booking.show', $appointment));
        $this->get('/agendamento/'.$link)->assertOk();
        $this->get('/agendamento/'.strtoupper($link))->assertOk();
        // Número certo com parte secreta errada, ou só a parte secreta: não abre.
        $this->get('/agendamento/'.$appointment->number.'-zzzzzz')->assertNotFound();
        $this->get('/agendamento/'.($appointment->number + 1).'-'.$appointment->token)->assertNotFound();
        $this->get('/agendamento/'.$appointment->token)->assertNotFound();
        $this->get('/agendamento/'.$appointment->code)->assertOk();
        $this->get('/agendamento/'.strtolower($appointment->code))->assertOk();
        $this->get('/agendamento/'.$appointment->number)->assertNotFound();
        $this->get('/agendamento/naoexiste123')->assertNotFound();
    }

    public function test_home_remembers_the_next_appointment_on_this_device(): void
    {
        $this->post('/agendar', $this->payload());
        $appointment = Appointment::sole();

        $this->get('/')->assertOk()->assertDontSee('Seu próximo horário');

        $this->get(route('booking.show', $appointment))->assertCookie('meu_agendamento', $appointment->token);
        $this->withCookie('meu_agendamento', $appointment->token)->get('/')
            ->assertSee('Seu próximo horário')
            ->assertSee(route('booking.show', $appointment), false);

        // Cancelado: o cartão some e o cookie é apagado.
        $this->post(route('booking.cancel', $appointment));
        $this->withCookie('meu_agendamento', $appointment->token)->get('/')->assertDontSee('Seu próximo horário');
        $this->withCookie('meu_agendamento', $appointment->token)->get(route('booking.show', $appointment))->assertCookieExpired('meu_agendamento');
    }

    public function test_payment_method_must_be_pix_card_or_cash(): void
    {
        $this->post('/agendar', $this->payload(['payment_method' => 'cartao']))->assertSessionHasErrors('payment_method');
        $this->post('/agendar', $this->payload(['payment_method' => null]))->assertSessionHasErrors([
            'payment_method' => 'Escolha a forma de pagamento.',
        ]);

        $this->post('/agendar', $this->payload(['payment_method' => 'cash']))->assertSessionHasNoErrors();
        $this->post('/agendar', $this->payload(['payment_method' => 'card', 'time' => '14:00']))->assertSessionHasNoErrors();
        $this->assertSame(['cash', 'card'], Appointment::orderBy('id')->pluck('payment_method')->all());
    }

    public function test_home_shows_logo_and_payment_methods(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('images/logo.jpg', false)
            ->assertSee('Pix')
            ->assertSee('Dinheiro')
            ->assertSee('Cartão')
            ->assertSee('Paga só na entrega');
    }

    public function test_returning_customer_is_reused_by_phone(): void
    {
        $this->post('/agendar', $this->payload());
        $this->post('/agendar', $this->payload(['time' => '14:00', 'phone' => '48999991234']));

        $this->assertSame(1, Customer::count());
        $this->assertSame(2, Appointment::count());
    }

    public function test_overlapping_booking_is_rejected(): void
    {
        $service = Service::factory()->duration(90)->create();

        $this->post('/agendar', $this->payload(['services' => [$service->id], 'time' => '10:00']))->assertRedirect();
        $this->post('/agendar', $this->payload(['services' => [$service->id], 'time' => '11:00']))
            ->assertSessionHasErrors('time');

        $this->assertSame(1, Appointment::count());
    }

    public function test_canceled_appointment_frees_the_slot(): void
    {
        $this->post('/agendar', $this->payload());
        Appointment::sole()->update(['status' => AppointmentStatus::Canceled]);

        $this->post('/agendar', $this->payload())->assertSessionHasNoErrors();
        $this->assertSame(2, Appointment::count());
    }

    public function test_cannot_book_when_closed_or_past_closing_time(): void
    {
        $long = Service::factory()->duration(120)->create();

        // Domingo
        $this->post('/agendar', $this->payload(['date' => '2026-12-13']))->assertSessionHasErrors();
        // 17:00 + 2h passa das 18:00
        $this->post('/agendar', $this->payload(['services' => [$long->id], 'time' => '17:00']))->assertSessionHasErrors('time');

        $this->assertSame(0, Appointment::count());
    }

    public function test_validation_messages_are_in_portuguese(): void
    {
        $this->post('/agendar', $this->payload(['name' => '', 'phone' => '123', 'plate' => 'XX']))
            ->assertSessionHasErrors([
                'name' => 'O campo nome é obrigatório.',
                'phone_digits' => 'Informe o telefone com DDD, ex.: (48) 99999-9999.',
                'plate' => 'Placa inválida. Use o formato ABC-1234 ou ABC1D23.',
            ]);
    }

    public function test_availability_endpoint_marks_busy_and_past_slots(): void
    {
        $service = Service::factory()->duration(60)->create();
        $this->post('/agendar', $this->payload(['services' => [$service->id], 'time' => '10:00']));

        $this->travelTo(Carbon::parse('2026-12-14 08:10'));

        $slots = collect($this->getJson('/horarios?date=2026-12-14&services[]='.$service->id)
            ->assertOk()
            ->json('slots'))
            ->pluck('available', 'time');

        $this->assertFalse($slots['08:30']); // antecedência mínima de 60 min
        $this->assertFalse($slots['09:30']); // 09:30–10:30 bate no das 10:00
        $this->assertFalse($slots['10:00']);
        $this->assertFalse($slots['10:30']);
        $this->assertTrue($slots['11:00']);
        $this->assertSame('17:00', $slots->keys()->last()); // termina às 18:00
    }

    public function test_customer_can_cancel_with_notice(): void
    {
        $this->post('/agendar', $this->payload());
        $appointment = Appointment::sole();

        $this->post(route('booking.cancel', $appointment))->assertRedirect();
        $this->assertSame(AppointmentStatus::Canceled, $appointment->fresh()->status);
    }

    public function test_customer_cannot_cancel_too_close_to_the_time(): void
    {
        $this->post('/agendar', $this->payload());
        $appointment = Appointment::sole();

        $this->travelTo(Carbon::parse('2026-12-14 09:00'));

        $this->post(route('booking.cancel', $appointment))->assertForbidden();
    }
}
