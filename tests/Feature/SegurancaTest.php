<?php

namespace Tests\Feature;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\FotoAgendamento;
use App\Models\Servico;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Tests\TestCase;

class SegurancaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-12 09:30'));
        $this->owner = Usuario::factory()->create(['role' => 'owner']);
    }

    private function appointment(string $when, StatusAgendamento $status): Agendamento
    {
        $c = Cliente::factory()->create(['name' => 'Paula Souza', 'phone' => '48999990000', 'email' => 'paula@exemplo.com', 'notes' => 'Prefere manhã']);
        $v = $c->vehicles()->create(['model' => 'Onix', 'plate' => 'ABC1D23']);
        $start = Carbon::parse($when);

        $a = Agendamento::create([
            'code' => Str::upper(Str::random(8)), 'customer_id' => $c->id, 'vehicle_id' => $v->id,
            'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => $status,
            'total_cents' => 8000, 'payment_method' => 'pix', 'duration_minutes' => 60,
            'address' => 'Rua das Flores, 10', 'notes' => 'Portão azul',
        ]);
        $a->services()->attach(Servico::factory()->create()->id, ['price_cents' => 8000, 'duration_minutes' => 60]);

        return $a;
    }

    public function test_respostas_tem_cabecalhos_de_seguranca(): void
    {
        $r = $this->get('/')->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Robots-Tag');

        if (! Vite::isRunningHot()) {
            $this->assertStringContainsString("frame-ancestors 'self'", $r->headers->get('Content-Security-Policy'));
        }

        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_ip_inventado_no_cabecalho_nao_escapa_do_limite_de_tentativas(): void
    {
        foreach (range(1, 6) as $i) {
            $r = $this->withHeader('X-Forwarded-For', "10.0.0.$i")
                ->post('/admin/login', ['email' => 'alguem@exemplo.com', 'password' => 'errada']);
        }

        // Todas as tentativas contaram para o mesmo IP real: o login ficou bloqueado.
        $this->assertTrue(\Illuminate\Support\Facades\RateLimiter::tooManyAttempts('alguem@exemplo.com|127.0.0.1', 5));
    }

    public function test_dono_apaga_os_dados_pessoais_do_cliente(): void
    {
        Storage::fake('public');
        $a = $this->appointment('2026-12-01 10:00', StatusAgendamento::Completed);
        Storage::disk('public')->put('atendimentos/foto.jpg', 'x');
        FotoAgendamento::create(['appointment_id' => $a->id, 'kind' => array_key_first(FotoAgendamento::KINDS), 'path' => 'atendimentos/foto.jpg']);
        $c = $a->customer;

        $this->actingAs($this->owner)->delete(route('admin.customers.destroy', $c))
            ->assertRedirect(route('admin.customers.index'));

        $c->refresh();
        $this->assertTrue($c->isApagado());
        $this->assertSame('Cliente apagado', $c->name);
        $this->assertNull($c->email);
        $this->assertNull($c->notes);
        $this->assertNull($c->vehicles()->first()->plate);
        $this->assertNull($a->fresh()->address);
        $this->assertNull($a->fresh()->notes);
        $this->assertSame(0, FotoAgendamento::count());
        Storage::disk('public')->assertMissing('atendimentos/foto.jpg');
        // O atendimento continua contando nos números.
        $this->assertSame(8000, $a->fresh()->total_cents);

        $this->get(route('admin.customers.show', $c))->assertOk()->assertDontSee('Paula')->assertDontSee('Apagar dados do cliente');
    }

    public function test_nao_apaga_cliente_com_horario_marcado_nem_por_funcionario(): void
    {
        $a = $this->appointment('2026-12-14 10:00', StatusAgendamento::Confirmed);
        $c = $a->customer;

        $this->actingAs(Usuario::factory()->create(['role' => 'staff']))
            ->delete(route('admin.customers.destroy', $c))->assertForbidden();

        $this->actingAs($this->owner)->from(route('admin.customers.show', $c))
            ->delete(route('admin.customers.destroy', $c))
            ->assertSessionHasErrors('customer');
        $this->assertSame('Paula Souza', $c->fresh()->name);
    }
}
