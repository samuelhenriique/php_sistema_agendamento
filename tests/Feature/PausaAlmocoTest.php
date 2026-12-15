<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\BloqueioAgenda;
use App\Models\Servico;
use App\Services\Disponibilidade;
use Database\Seeders\PausaAlmocoSeeder;
use Database\Seeders\ServicoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PausaAlmocoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 07:00')); // segunda-feira
        config(['negocio.hours.1' => ['08:30', '17:00'], 'negocio.last_start' => '15:30']);
        $this->seed(ServicoSeeder::class);
        $this->seed(PausaAlmocoSeeder::class);
    }

    private function horarios(int $minutos, bool $painel = false): array
    {
        return collect(app(Disponibilidade::class)->slots(Carbon::parse('2026-12-14'), $minutos, null, $painel))->pluck('time')->all();
    }

    public function test_almoco_padrao_e_de_segunda_a_sabado_das_12h_as_13h15(): void
    {
        $pausa = BloqueioAgenda::sole();

        $this->assertTrue($pausa->recurring);
        $this->assertSame([1, 2, 3, 4, 5, 6], array_map('intval', $pausa->weekdays));
        $this->assertSame('12:00 às 13:15', $pausa->periodLabel());

        // Rodar de novo não duplica.
        $this->seed(PausaAlmocoSeeder::class);
        $this->assertSame(1, BloqueioAgenda::count());
    }

    public function test_nao_recebe_carro_no_almoco_e_volta_as_13h15(): void
    {
        $horarios = $this->horarios(60);

        $this->assertContains('11:00', $horarios);
        $this->assertContains('11:30', $horarios, 'começa antes e termina depois do almoço');
        $this->assertNotContains('12:00', $horarios);
        $this->assertNotContains('12:30', $horarios);
        $this->assertNotContains('13:00', $horarios);
        $this->assertContains('13:15', $horarios);
        $this->assertContains('13:30', $horarios);
    }

    public function test_servico_longo_atravessa_o_almoco_e_termina_mais_tarde(): void
    {
        $disp = app(Disponibilidade::class);

        // Polimento de 4h às 8h30: 3h30 de manhã, pausa, mais 30 min → 13h45.
        $this->assertSame('13:45', $disp->endFor(Carbon::parse('2026-12-14 08:30'), 240)->format('H:i'));
        // Serviço que acaba antes do almoço não muda.
        $this->assertSame('11:30', $disp->endFor(Carbon::parse('2026-12-14 08:30'), 180)->format('H:i'));

        $polimento = $this->horarios(240);
        $this->assertSame('08:30', $polimento[0], 'o polimento continua cabendo de manhã');
        $this->assertNotContains('13:15', $polimento, '13h15 + 4h passaria das 17h');

        // Vitrificação (8h) não cabe mais num dia pelo site.
        $this->assertSame([], $this->horarios(480));
    }

    public function test_agendamento_guarda_o_fim_contando_o_almoco_e_ocupa_a_tarde(): void
    {
        $polimento = Servico::where('slug', 'polimento-comercial')->value('id');

        $this->post('/agendar', [
            'vehicle_size' => 'medium',
            'services' => [$polimento],
            'name' => 'Rafael Costa',
            'phone' => '48999995555',
            'vehicle_model' => 'Civic',
            'date' => '2026-12-14',
            'time' => '08:30',
            'payment_method' => 'pix',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $agendamento = Agendamento::sole();
        $this->assertSame('13:45', $agendamento->ends_at->format('H:i'));
        $this->assertSame(240, $agendamento->duration_minutes);

        // Com 1 carro por vez, a tarde só libera depois das 13h45.
        $tarde = collect(app(Disponibilidade::class)->slots(Carbon::parse('2026-12-14'), 60))->where('available', true)->pluck('time');
        $this->assertNotContains('13:15', $tarde);
        $this->assertContains('14:00', $tarde);
    }

    public function test_saida_mais_cedo_avulsa_continua_bloqueando_de_verdade(): void
    {
        BloqueioAgenda::create(['kind' => 'block', 'recurring' => false, 'date' => '2026-12-14', 'start_time' => '15:00', 'end_time' => '17:00', 'reason' => 'Médico']);

        $disponiveis = collect(app(Disponibilidade::class)->slots(Carbon::parse('2026-12-14'), 60))->where('available', true)->pluck('time');

        $this->assertContains('14:00', $disponiveis);
        $this->assertNotContains('14:30', $disponiveis, 'terminaria dentro do bloqueio');
    }
}
