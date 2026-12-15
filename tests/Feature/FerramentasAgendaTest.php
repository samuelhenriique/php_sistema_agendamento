<?php

namespace Tests\Feature;

use App\Enums\StatusAgendamento;
use App\Mail\AvisoAgendamento;
use App\Mail\AgendaDoDia;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\BloqueioAgenda;
use App\Models\Servico;
use App\Models\Usuario;
use App\Services\Disponibilidade;
use App\Support\Feriados;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FerramentasAgendaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Segunda-feira, 07:00.
        $this->travelTo(Carbon::parse('2026-12-14 07:00'));
    }

    private function slot(string $date, string $time, int $duration = 60): ?array
    {
        return collect(app(Disponibilidade::class)->slots(Carbon::parse($date), $duration))->firstWhere('time', $time);
    }

    private function sitePayload(array $overrides = []): array
    {
        return array_merge([
            'vehicle_size' => 'small',
            'services' => [Servico::factory()->duration(60)->create(['price_cents' => 6000])->id],
            'name' => 'Paula Reis',
            'phone' => '48999993333',
            'vehicle_model' => 'Gol',
            'date' => '2026-12-15',
            'time' => '10:00',
            'payment_method' => 'pix',
        ], $overrides);
    }

    // --- Feriados -------------------------------------------------------------------

    public function test_national_holidays_including_easter_based(): void
    {
        $h = Feriados::forYear(2027);
        $this->assertSame('Sexta-feira Santa', $h['2027-03-26']);
        $this->assertSame('Natal', $h['2027-12-25']);
        $this->assertSame('Dia da Consciência Negra', $h['2027-11-20']);
        $this->assertSame('2026-04-05', Feriados::easter(2026)->toDateString());
    }

    public function test_criciuma_municipal_holidays_close_the_schedule(): void
    {
        $h = Feriados::forYear(2027);
        $this->assertSame('Aniversário de Criciúma', $h['2027-01-06']);
        $this->assertSame('Dia de Santa Bárbara', $h['2027-12-04']);
        $this->assertTrue(Feriados::isLocal(Carbon::parse('2027-12-04')));
        $this->assertFalse(Feriados::isLocal(Carbon::parse('2027-12-25')));

        // Sexta, 04/12/2026: dia útil que vira fechado pelo feriado municipal.
        $this->assertSame('Feriado: Dia de Santa Bárbara', app(\App\Services\Disponibilidade::class)->closedReason(Carbon::parse('2026-12-04')));

        $this->actingAs(\App\Models\Usuario::factory()->create())->get(route('admin.blocks.index'))
            ->assertOk()->assertSee('Aniversário de Criciúma')->assertSee('Municipal');
    }

    public function test_holiday_is_closed_unless_released(): void
    {
        // 25/12/2026 é sexta (dia que normalmente abre).
        $availability = app(Disponibilidade::class);
        $natal = Carbon::parse('2026-12-25');

        $this->assertSame('Feriado: Natal', $availability->closedReason($natal));
        $this->assertSame([], $availability->slots($natal, 60));
        $this->assertArrayHasKey('2026-12-25', $availability->closedDates(45));

        $this->actingAs(Usuario::factory()->create())
            ->post(route('admin.blocks.holiday'), ['date' => '2026-12-25'])->assertRedirect();

        $this->assertNull($availability->closedReason($natal));
        $this->assertTrue($this->slot('2026-12-25', '09:00')['available']);

        // Desfaz.
        $this->post(route('admin.blocks.holiday'), ['date' => '2026-12-25']);
        $this->assertNotNull($availability->closedReason($natal));
    }

    // --- Bloqueios -------------------------------------------------------------------

    public function test_full_day_block_closes_the_day_for_site(): void
    {
        $this->actingAs(Usuario::factory()->create())->post(route('admin.blocks.store'), [
            'recurring' => 0, 'date' => '2026-12-16', 'full_day' => 1, 'reason' => 'Folga',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Folga', app(Disponibilidade::class)->closedReason(Carbon::parse('2026-12-16')));
        $this->getJson(route('availability', ['date' => '2026-12-16', 'services' => [Servico::factory()->create()->id]]))
            ->assertJson(['closed' => true, 'reason' => 'Folga', 'slots' => []]);

        $this->post('/agendar', $this->sitePayload(['date' => '2026-12-16']))->assertSessionHasErrors('time');
    }

    public function test_partial_block_removes_only_that_period(): void
    {
        $this->actingAs(Usuario::factory()->create())->post(route('admin.blocks.store'), [
            'recurring' => 0, 'date' => '2026-12-16', 'start_time' => '14:00', 'end_time' => '18:00',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($this->slot('2026-12-16', '09:00')['available']);
        $this->assertFalse($this->slot('2026-12-16', '13:30')['available']); // 13:30–14:30 invade o bloqueio
        $this->assertFalse($this->slot('2026-12-16', '15:00')['available']);
    }

    public function test_recurring_lunch_break(): void
    {
        $this->actingAs(Usuario::factory()->create())->post(route('admin.blocks.store'), [
            'recurring' => 1, 'weekdays' => [1, 2, 3, 4, 5], 'start_time' => '12:00', 'end_time' => '13:00', 'reason' => 'Almoço',
        ])->assertSessionHasNoErrors();

        // Pausa fixa: não recebe carro no almoço, mas o serviço que começa antes atravessa e termina depois.
        $this->assertNull($this->slot('2026-12-15', '12:00')); // terça
        $this->assertNull($this->slot('2026-12-15', '12:30'));
        $this->assertTrue($this->slot('2026-12-15', '11:30')['available']);
        $this->assertTrue($this->slot('2026-12-15', '13:00')['available']);
        $this->assertTrue($this->slot('2026-12-19', '12:00')['available']); // sábado não tem pausa

        $block = BloqueioAgenda::sole();
        $this->delete(route('admin.blocks.destroy', $block))->assertRedirect();
        $this->assertTrue($this->slot('2026-12-15', '12:00')['available']);
    }

    public function test_block_warns_about_existing_appointments(): void
    {
        $this->post('/agendar', $this->sitePayload())->assertSessionHasNoErrors();

        $this->actingAs(Usuario::factory()->create())->post(route('admin.blocks.store'), [
            'recurring' => 0, 'date' => '2026-12-15', 'full_day' => 1,
        ])->assertSessionHas('status', fn ($msg) => str_contains($msg, '1 agendamento(s)'));

        $this->get(route('admin.blocks.index'))->assertOk()->assertSee('Natal')->assertSee('Vou trabalhar');
    }

    // --- Painel: novo agendamento, remarcar, valor ---------------------------------------

    public function test_admin_creates_confirmed_booking_reusing_customer(): void
    {
        $this->post('/agendar', $this->sitePayload())->assertSessionHasNoErrors();
        $service = Servico::first();
        $this->actingAs(Usuario::factory()->create());

        $this->getJson(route('admin.customers.lookup', ['phone' => '(48) 99999-3333']))
            ->assertJson(['found' => true, 'name' => 'Paula Reis', 'last_size' => 'small', 'vehicles' => [['model' => 'Gol']]]);

        $this->post(route('admin.appointments.store'), [
            'phone' => '(48) 99999-3333', 'name' => 'Paula Reis', 'vehicle_model' => 'Gol', 'vehicle_size' => 'small',
            'services' => [$service->id], 'date' => '2026-12-14', 'time' => '08:00', 'payment_method' => 'cash',
            'total' => '50,00',
        ])->assertSessionHasNoErrors();

        $a = Agendamento::latest('id')->first();
        $this->assertSame(StatusAgendamento::Confirmed, $a->status);
        $this->assertSame('admin', $a->source);
        $this->assertSame(5000, $a->total_cents);
        $this->assertSame(1, Cliente::count());
    }

    public function test_admin_cannot_double_book_without_force(): void
    {
        $this->post('/agendar', $this->sitePayload())->assertSessionHasNoErrors();
        $service = Servico::first();
        $this->actingAs(Usuario::factory()->create());
        $payload = [
            'phone' => '48988881111', 'name' => 'Igor', 'vehicle_model' => 'Uno', 'vehicle_size' => 'medium',
            'services' => [$service->id], 'date' => '2026-12-15', 'time' => '10:00', 'payment_method' => 'pix',
        ];

        $this->post(route('admin.appointments.store'), $payload)->assertSessionHasErrors('time');
        $this->post(route('admin.appointments.store'), $payload + ['force' => 1])->assertSessionHasNoErrors();
        $this->assertSame(2, Agendamento::count());
    }

    public function test_admin_reschedules_and_adjusts_total(): void
    {
        $this->post('/agendar', $this->sitePayload())->assertSessionHasNoErrors();
        $a = Agendamento::sole();
        $this->actingAs(Usuario::factory()->create());

        $this->getJson(route('admin.appointments.slots', ['date' => '2026-12-15', 'duration' => 60, 'ignore' => $a->id]))
            ->assertOk()->assertJsonFragment(['time' => '10:00', 'available' => true]);

        $this->patch(route('admin.appointments.reschedule', $a), ['date' => '2026-12-17', 'time' => '14:00'])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-17 14:00', $a->fresh()->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-17 15:00', $a->fresh()->ends_at->format('Y-m-d H:i'));

        $this->patch(route('admin.appointments.total', $a), ['total' => '85,50'])->assertSessionHasNoErrors();
        $this->assertSame(8550, $a->fresh()->total_cents);

        $this->get(route('admin.appointments.show', $a))->assertOk()->assertSee('Remarcar')->assertSee('Valor final');
        $this->get(route('admin.appointments.create'))->assertOk()->assertSee('Novo agendamento');
    }

    // --- E-mails ------------------------------------------------------------------------------

    public function test_owner_gets_email_on_booking_and_cancel(): void
    {
        Mail::fake();
        config(['negocio.notify_email' => 'dono@example.com']);
        $this->withoutDefer();

        $this->post('/agendar', $this->sitePayload())->assertSessionHasNoErrors();
        $a = Agendamento::sole();

        Mail::assertSent(AvisoAgendamento::class, fn ($m) => $m->hasTo('dono@example.com') && $m->event === 'booked');
        $this->assertStringContainsString('Novo agendamento: Paula Reis', (new AvisoAgendamento($a, 'booked'))->envelope()->subject);

        $this->post(route('booking.cancel', $a))->assertRedirect();
        Mail::assertSent(AvisoAgendamento::class, fn ($m) => $m->event === 'canceled');
    }

    public function test_email_content_renders(): void
    {
        $this->post('/agendar', $this->sitePayload())->assertSessionHasNoErrors();
        $html = (new AvisoAgendamento(Agendamento::sole(), 'booked'))->render();

        $this->assertStringContainsString('Paula Reis', $html);
        $this->assertStringContainsString('Abrir no painel', $html);
    }

    public function test_daily_agenda_email(): void
    {
        Mail::fake();
        config(['negocio.notify_email' => 'dono@example.com']);
        $this->post('/agendar', $this->sitePayload())->assertSessionHasNoErrors();

        $this->artisan('agenda:resumo')->assertSuccessful();

        Mail::assertSent(AgendaDoDia::class, fn ($m) => $m->appointments->count() === 1 && $m->date->toDateString() === '2026-12-15');
        $this->assertStringContainsString('Paula Reis', (new AgendaDoDia(Carbon::parse('2026-12-15'), Agendamento::with(['customer', 'vehicle', 'services'])->get()))->render());
    }

    public function test_daily_agenda_skips_closed_empty_day(): void
    {
        Mail::fake();
        config(['negocio.notify_email' => 'dono@example.com']);
        $this->travelTo(Carbon::parse('2026-12-19 19:00')); // sábado → amanhã é domingo

        $this->artisan('agenda:resumo')->assertSuccessful();
        Mail::assertNothingSent();
    }
}
