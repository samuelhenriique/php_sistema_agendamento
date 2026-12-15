<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * A Hostinger bloqueia proc_open: tarefa agendada com Schedule::command (processo separado)
 * nunca roda lá. Todas precisam rodar no próprio processo do cron.
 */
class TarefasAgendadasTest extends TestCase
{
    use RefreshDatabase;

    private function events()
    {
        return collect(app(Schedule::class)->events())->keyBy(fn ($e) => $e->description);
    }

    public function test_nenhuma_tarefa_depende_de_abrir_outro_processo(): void
    {
        $events = $this->events();

        $this->assertEqualsCanonicalizing(['agenda:resumo', 'lembretes:enviar', 'sistema:atualizar', 'banco:backup'], $events->keys()->all());

        foreach ($events as $name => $event) {
            $this->assertInstanceOf(CallbackEvent::class, $event, "{$name} abriria outro processo (proc_open)");
            $this->assertNull($event->command, "{$name} não pode ser Schedule::command");
        }
    }

    public function test_horarios_das_tarefas(): void
    {
        $events = $this->events();

        $this->assertSame('* * * * *', $events['sistema:atualizar']->expression);
        $this->assertTrue($events['sistema:atualizar']->withoutOverlapping);
        $this->assertSame('0 3 * * *', $events['banco:backup']->expression);
        $this->assertSame('0 10 * * *', $events['lembretes:enviar']->expression);
        $this->assertSame('0 19 * * *', $events['agenda:resumo']->expression);
    }

    public function test_a_tarefa_roda_o_comando_de_verdade(): void
    {
        Artisan::shouldReceive('call')->once()->with('lembretes:enviar')->andReturn(0);

        $this->events()['lembretes:enviar']->run($this->app);
    }
}
