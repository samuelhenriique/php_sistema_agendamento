<?php

namespace Tests\Feature;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Servico;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PainelTest extends TestCase
{
    use RefreshDatabase;

    private function book(): Agendamento
    {
        $this->travelTo(Carbon::parse('2026-12-14 07:00'));
        $this->post('/agendar', [
            'services' => [Servico::factory()->create()->id],
            'name' => 'João Lima',
            'phone' => '48988887777',
            'vehicle_model' => 'Gol',
            'date' => '2026-12-14',
            'time' => '09:00',
            'vehicle_size' => 'medium',
            'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        return Agendamento::sole();
    }

    public function test_admin_pages_require_login(): void
    {
        foreach (['/admin', '/admin/agendamentos', '/admin/servicos', '/admin/clientes'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $user = Usuario::factory()->create(['password' => 'segredo-123']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'errada'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'segredo-123'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);

        $this->post('/admin/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_admin_pages_render(): void
    {
        $appointment = $this->book();
        $this->actingAs(Usuario::factory()->create());

        $this->get('/admin')->assertOk()->assertSee('João Lima');
        $this->get('/admin/agendamentos')->assertOk()->assertSee('João Lima');
        $this->get('/admin/agendamentos?q=4898888')->assertOk()->assertSee('João Lima');
        $this->get(route('admin.appointments.show', $appointment))->assertOk()->assertSee('nº '.$appointment->number);
        // Busca pelo número que o cliente fala ("é o 1001").
        $this->get('/admin/agendamentos?q='.$appointment->number)->assertOk()->assertSee('João Lima');
        $this->get('/admin/agendamentos?q=%23'.$appointment->number)->assertOk()->assertSee('João Lima');
        $this->get('/admin/clientes')->assertOk()->assertSee('João Lima');
        $this->get(route('admin.customers.show', $appointment->customer))->assertOk();
        $this->get('/admin/servicos')->assertOk();
        $this->get('/admin/servicos/create')->assertOk();
    }

    public function test_admin_can_change_status(): void
    {
        $appointment = $this->book();
        $this->actingAs(Usuario::factory()->create());

        $this->patch(route('admin.appointments.status', $appointment), ['status' => 'completed'])->assertRedirect();
        $this->assertSame(StatusAgendamento::Completed, $appointment->fresh()->status);

        $this->patch(route('admin.appointments.status', $appointment), ['status' => 'invalido'])->assertSessionHasErrors('status');
    }

    public function test_admin_manages_services(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->post('/admin/servicos', [
            'name' => 'Cristalização de vidros',
            'category' => 'estetica',
            'icon' => 'gem',
            'price' => '149,90',
            'duration_minutes' => 60,
            'active' => '1',
        ])->assertRedirect('/admin/servicos');

        $service = Servico::where('slug', 'cristalizacao-de-vidros')->sole();
        $this->assertSame(14990, $service->price_cents);

        $this->put(route('admin.services.update', $service), [
            'name' => 'Cristalização de vidros',
            'category' => 'estetica',
            'icon' => 'gem',
            'price' => '1.200,00',
            'duration_minutes' => 90,
        ])->assertRedirect();

        $service->refresh();
        $this->assertSame(120000, $service->price_cents);
        $this->assertFalse($service->active);

        $this->delete(route('admin.services.destroy', $service))->assertRedirect();
        $this->assertModelMissing($service);
    }

    public function test_service_with_history_is_deactivated_instead_of_deleted(): void
    {
        $appointment = $this->book();
        $service = $appointment->services->first();
        $this->actingAs(Usuario::factory()->create());

        $this->delete(route('admin.services.destroy', $service))->assertRedirect();

        $this->assertModelExists($service);
        $this->assertFalse($service->fresh()->active);
    }
}
