<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Servico;
use App\Models\Usuario;
use App\Support\CopiaBanco;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\File;
use PDO;
use Tests\TestCase;

class CopiaBancoTest extends TestCase
{
    // Sem transação: o SQLite não tira cópia (VACUUM INTO) dentro de uma.
    use DatabaseMigrations;

    /** Abre a cópia compactada e conta os clientes dentro dela. */
    private function clientesNaCopia(string $gz): int
    {
        $sqlite = $this->pastaBackup.'/conferir.sqlite';
        File::put($sqlite, gzdecode(File::get($gz)));

        return (int) (new PDO('sqlite:'.$sqlite))->query('select count(*) from customers')->fetchColumn();
    }

    public function test_comando_faz_copia_compactada_e_que_abre(): void
    {
        Cliente::factory()->count(3)->create();

        $this->artisan('banco:backup')->expectsOutputToContain('Backup salvo')->assertSuccessful();

        $copias = CopiaBanco::listar();
        $this->assertCount(1, $copias);
        $this->assertSame('diaria', $copias[0]['tipo']);
        $this->assertSame(3, $this->clientesNaCopia($copias[0]['caminho']));
    }

    public function test_guarda_so_as_ultimas_14_diarias_e_5_de_atualizacao(): void
    {
        File::ensureDirectoryExists($this->pastaBackup);
        foreach (range(1, 20) as $d) {
            $dia = sprintf('2026-11-%02d-030000', $d);
            File::put("{$this->pastaBackup}/banco-{$dia}-diaria.sqlite.gz", 'x');
            File::put("{$this->pastaBackup}/banco-{$dia}-atualizacao.sqlite.gz", 'x');
        }

        CopiaBanco::limpar();

        $this->assertCount(14, CopiaBanco::listar()->where('tipo', 'diaria'));
        $this->assertCount(5, CopiaBanco::listar()->where('tipo', 'atualizacao'));
        $this->assertFileExists("{$this->pastaBackup}/banco-2026-11-20-030000-diaria.sqlite.gz");
        $this->assertFileDoesNotExist("{$this->pastaBackup}/banco-2026-11-01-030000-diaria.sqlite.gz");
    }

    public function test_dono_baixa_backup_e_funcionario_nao(): void
    {
        Cliente::factory()->create();
        $dono = Usuario::factory()->create(['role' => 'owner']);

        $r = $this->actingAs($dono)->post(route('admin.backup.store'))->assertOk();
        $this->assertStringContainsString('backup-fr-estetica-', $r->headers->get('content-disposition'));
        ob_start();
        $r->baseResponse->sendContent(); // o arquivo é apagado depois de enviado
        $this->assertNotEmpty(ob_get_clean());
        $this->assertCount(0, CopiaBanco::listar(), 'a cópia do painel não fica guardada');

        $this->artisan('banco:backup');
        $nome = CopiaBanco::listar()[0]['nome'];
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('Backup do banco')->assertSee(route('admin.backup.show', $nome), false);
        $this->get(route('admin.backup.show', $nome))->assertOk();

        $funcionario = Usuario::factory()->create(['role' => 'staff']);
        $this->actingAs($funcionario)->post(route('admin.backup.store'))->assertForbidden();
        $this->actingAs($funcionario)->get(route('admin.backup.show', $nome))->assertForbidden();
    }

    public function test_nao_baixa_arquivo_fora_das_copias(): void
    {
        $this->actingAs(Usuario::factory()->create(['role' => 'owner']));
        File::ensureDirectoryExists($this->pastaBackup);
        File::put($this->pastaBackup.'/segredo.txt', 'x');

        $this->get('/admin/backup/segredo.txt')->assertNotFound();
        $this->get('/admin/backup/..%2F..%2F.env')->assertNotFound();
        $this->get('/admin/backup/banco-2026-01-01-000000-diaria.sqlite.gz')->assertNotFound();
    }

    public function test_copia_antes_de_atualizar_e_agenda_diaria(): void
    {
        Servico::factory()->create();
        File::put(base_path('.deploy-version'), 'teste-copia');

        try {
            $this->artisan('sistema:atualizar')->assertSuccessful();
        } finally {
            File::delete([base_path('.deploy-version'), storage_path('app/versao-aplicada')]);
        }

        $this->assertSame(['atualizacao'], CopiaBanco::listar()->pluck('tipo')->all());

        $comandos = collect(app(Schedule::class)->events())->map->description->implode(' ');
        $this->assertStringContainsString('banco:backup', $comandos);
    }
}
