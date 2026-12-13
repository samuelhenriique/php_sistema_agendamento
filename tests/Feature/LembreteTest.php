<?php

namespace Tests\Feature;

use App\Enums\StatusAgendamento;
use App\Mail\AvisoAgendamento;
use App\Mail\LembreteAgendamento;
use App\Models\Agendamento;
use App\Models\Servico;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LembreteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Segunda-feira, 09:00: o agendamento de teste é na terça (amanhã).
        $this->travelTo(Carbon::parse('2026-12-14 09:00'));
    }

    private function book(array $overrides = []): Agendamento
    {
        $this->post('/agendar', array_merge([
            'vehicle_size' => 'small',
            'services' => [Servico::factory()->duration(60)->create(['price_cents' => 6000])->id],
            'name' => 'Paula Reis',
            'phone' => '48999993333',
            'vehicle_model' => 'Gol',
            'date' => '2026-12-15',
            'time' => '10:00',
            'payment_method' => 'pix',
        ], $overrides))->assertSessionHasNoErrors();

        return Agendamento::latest('id')->firstOrFail();
    }

    public function test_reminder_email_goes_to_customers_with_email_only_once(): void
    {
        Mail::fake();
        $withEmail = $this->book(['email' => 'paula@example.com']);
        $withoutEmail = $this->book(['phone' => '48988887777', 'name' => 'Rui Costa', 'time' => '14:00']);

        $this->artisan('lembretes:enviar')->assertSuccessful();

        Mail::assertSent(LembreteAgendamento::class, fn ($m) => $m->hasTo('paula@example.com') && $m->appointment->is($withEmail));
        Mail::assertSent(LembreteAgendamento::class, 1);
        $this->assertNotNull($withEmail->fresh()->reminded_at);
        $this->assertNull($withoutEmail->fresh()->reminded_at);

        // Rodar de novo não manda outro.
        $this->artisan('lembretes:enviar')->assertSuccessful();
        Mail::assertSent(LembreteAgendamento::class, 1);
    }

    public function test_reminder_skips_canceled_and_other_days(): void
    {
        Mail::fake();
        $canceled = $this->book(['email' => 'a@example.com']);
        $canceled->update(['status' => StatusAgendamento::Canceled]);
        $this->book(['email' => 'b@example.com', 'date' => '2026-12-16']);

        $this->artisan('lembretes:enviar')->assertSuccessful();

        Mail::assertNotSent(LembreteAgendamento::class);
    }

    public function test_reminder_email_has_confirm_link(): void
    {
        $a = $this->book(['email' => 'paula@example.com']);

        $html = (new LembreteAgendamento($a))->render();

        $this->assertStringContainsString(route('booking.show', $a), $html);
        $this->assertStringContainsString('Paula', $html);
    }

    public function test_right_after_booking_page_highlights_whatsapp_instead_of_confirmation(): void
    {
        $a = $this->book();

        $this->withSession(['just_booked' => true])->get(route('booking.show', $a))
            ->assertSee('Agendamento recebido!')
            ->assertSee('Próximo passo')
            ->assertSee('Enviar no WhatsApp')
            ->assertSee($a->totalLabel())
            ->assertDontSee('Confirmar presença');
    }

    public function test_customer_confirms_presence(): void
    {
        Mail::fake();
        config(['negocio.notify_email' => 'dono@example.com']);
        $a = $this->book();

        // Logo depois de agendar, o destaque é o WhatsApp; nas visitas seguintes, a confirmação de presença.
        $this->get(route('booking.show', $a))->assertSee('Enviar no WhatsApp')->assertDontSee('Confirmar presença');
        $this->get(route('booking.show', $a))->assertSee('Confirmar presença');
        $this->post(route('booking.confirm', $a))->assertRedirect();

        $a->refresh();
        $this->assertNotNull($a->customer_confirmed_at);
        $this->assertSame(StatusAgendamento::Confirmed, $a->status);
        $this->get(route('booking.show', $a))->assertSee('Presença confirmada')->assertDontSee('Confirmar presença');
        Mail::assertSent(AvisoAgendamento::class, fn ($m) => $m->event === 'confirmed');

        // Não confirma duas vezes.
        $this->post(route('booking.confirm', $a))->assertForbidden();
    }

    public function test_canceled_or_past_appointment_cannot_be_confirmed(): void
    {
        $a = $this->book();
        $a->update(['status' => StatusAgendamento::Canceled]);
        $this->post(route('booking.confirm', $a))->assertForbidden();

        $b = $this->book(['time' => '15:00']);
        $this->travelTo(Carbon::parse('2026-12-15 16:00'));
        $this->post(route('booking.confirm', $b))->assertForbidden();
    }

    public function test_admin_whatsapp_reminder_marks_and_redirects(): void
    {
        $a = $this->book();
        $this->actingAs(Usuario::factory()->create());

        $this->get(route('admin.dashboard'))->assertSee('Lembretes de amanhã')->assertSee('Sem lembrete');

        $response = $this->post(route('admin.appointments.remind', $a));

        $response->assertRedirectContains('https://wa.me/5548999993333?text=');
        $this->assertStringContainsString(rawurlencode(route('booking.show', $a)), $response->headers->get('Location'));
        $this->assertNotNull($a->fresh()->reminded_at);
        $this->get(route('admin.dashboard'))->assertSee('Lembrado às 09:00');
    }

    public function test_reminder_message_text(): void
    {
        $a = $this->book();

        $text = $a->fresh()->reminderMessage();

        $this->assertStringContainsString('Olá, Paula!', $text);
        $this->assertStringContainsString('amanhã, terça-feira (15/12) às 10:00', $text);
        $this->assertStringContainsString(route('booking.show', $a), $text);
    }
}
