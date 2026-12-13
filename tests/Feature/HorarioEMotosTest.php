<?php

namespace Tests\Feature;

use App\Models\Servico;
use App\Services\Disponibilidade;
use Database\Seeders\ServicoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HorarioEMotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 07:00')); // segunda-feira
        $this->seed(ServicoSeeder::class);
    }

    private function horarios(int $minutos, bool $painel = false): array
    {
        return collect(app(Disponibilidade::class)->slots(Carbon::parse('2026-12-14'), $minutos, null, $painel))->pluck('time')->all();
    }

    public function test_horario_da_loja_e_8h30_as_17h_recebendo_ate_15h30(): void
    {
        $loja = require config_path('negocio.php');

        foreach (range(1, 6) as $dia) {
            $this->assertSame(['08:30', '17:00'], $loja['hours'][$dia], "dia $dia");
        }
        $this->assertNull($loja['hours'][0], 'domingo fechado');
        $this->assertSame('15:30', $loja['last_start']);
    }

    public function test_site_so_oferece_ate_o_ultimo_horario_de_chegada(): void
    {
        config(['negocio.hours.1' => ['08:30', '17:00'], 'negocio.last_start' => '15:30']);

        $lavacao = $this->horarios(60);
        $this->assertSame('08:30', $lavacao[0]);
        $this->assertSame('15:30', collect($lavacao)->last(), 'carro rápido: último às 15:30');

        $polimento = $this->horarios(240);
        $this->assertSame('13:00', collect($polimento)->last(), 'serviço longo: precisa terminar até 17h');

        $this->assertSame('16:00', collect($this->horarios(60, true))->last(), 'pelo painel dá para encaixar depois');
    }

    public function test_sem_limite_de_chegada_oferece_ate_caber(): void
    {
        config(['negocio.hours.1' => ['08:30', '17:00'], 'negocio.last_start' => null]);

        $this->assertSame('16:00', collect($this->horarios(60))->last());
    }

    public function test_servicos_de_moto_tem_preco_unico_e_aparecem_no_site(): void
    {
        $motos = Servico::where('category', 'motos')->orderBy('sort_order')->get();

        $this->assertSame(['Lavação de moto', 'Lavação detalhada de moto', 'Polimento de moto'], $motos->pluck('name')->all());
        $this->assertSame([4000, 13000, 15000], $motos->map(fn (Servico $s) => $s->priceFor('large'))->all());
        $this->assertSame([60, 100, 150], $motos->pluck("duration_minutes")->all(), "lavação 1h, detalhada 1h40, polimento com lavação 2h30");

        $this->get('/')->assertOk()->assertSeeText('Motos')->assertSeeText('Polimento de moto')->assertSeeText('R$ 150');
    }
    private function agendar(string $porte, array $slugs)
    {
        return $this->post("/agendar", [
            "vehicle_size" => $porte,
            "services" => Servico::whereIn("slug", $slugs)->pluck("id")->all(),
            "name" => "Rafael Costa",
            "phone" => "48999995555",
            "vehicle_model" => "CG 160",
            "date" => "2026-12-14",
            "time" => "09:00",
            "payment_method" => "pix",
        ]);
    }

    public function test_moto_agenda_servico_de_moto_e_nao_de_carro(): void
    {
        $this->agendar("moto", ["polimento-de-moto"])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(15000, \App\Models\Agendamento::latest("id")->first()->total_cents);

        $this->agendar("moto", ["lavacao-simples"])->assertSessionHasErrors(["services" => "Lavação simples é só para carro."]);
        $this->agendar("small", ["lavacao-de-moto"])->assertSessionHasErrors(["services" => "Lavação de moto é só para moto."]);
    }

    public function test_moto_aparece_como_opcao_no_agendamento_e_nao_na_tabela_de_precos(): void
    {
        $this->assertArrayNotHasKey("moto", Servico::carSizes());
        $this->assertSame(["small", "medium", "large"], array_keys(Servico::where("slug", "lavacao-simples")->first()->priceTable()));

        $this->get("/")->assertOk()->assertSeeText("Qual o seu veículo?")->assertSee("\u0022moto\u0022:true", false);
    }
}
