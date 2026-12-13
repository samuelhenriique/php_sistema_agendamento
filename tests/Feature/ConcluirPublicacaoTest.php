<?php

namespace Tests\Feature;

use App\Models\Servico;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** sistema:atualizar: conclui a publicação na Hostinger quando chega uma versão nova. */
class ConcluirPublicacaoTest extends TestCase
{
    use RefreshDatabase;

    private string $version;

    private string $applied;

    protected function setUp(): void
    {
        parent::setUp();
        $this->version = base_path('.deploy-version');
        $this->applied = storage_path('app/versao-aplicada');
        $this->assertFileDoesNotExist($this->version, 'Apague o .deploy-version local antes de rodar os testes.');
        File::delete($this->applied);
    }

    protected function tearDown(): void
    {
        File::delete([$this->version, $this->applied]);
        parent::tearDown();
    }

    public function test_does_nothing_without_a_published_version(): void
    {
        $this->artisan('sistema:atualizar')->assertSuccessful();

        $this->assertFileDoesNotExist($this->applied);
        $this->assertSame(0, Servico::count());
    }

    public function test_first_publication_prepares_the_site_and_later_runs_are_skipped(): void
    {
        config(['negocio.admin_email' => 'dono@exemplo.com', 'negocio.admin_password' => 'senha-forte-123']);
        File::put($this->version, "abc123\n");

        $this->artisan('sistema:atualizar')->assertSuccessful();

        $this->assertSame('abc123', File::get($this->applied));
        $this->assertGreaterThan(0, Servico::count(), 'banco novo recebe os serviços');
        $admin = Usuario::where('email', env('ADMIN_EMAIL') ?: 'dono@exemplo.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue(password_verify(env('ADMIN_PASSWORD') ?: 'senha-forte-123', $admin->password));
        $this->assertSame('owner', $admin->role);

        // Mesma versão: não faz nada (nem mexe no que o dono editou).
        Servico::query()->update(['price_cents' => 999]);
        $this->artisan('sistema:atualizar')->doesntExpectOutputToContain('Atualizando')->assertSuccessful();
        $this->assertSame(999, Servico::first()->price_cents);

        // Versão nova: roda de novo, mas não semeia de novo um banco que já tem dados.
        File::put($this->version, 'def456');
        $count = Servico::count();
        $this->artisan('sistema:atualizar')->expectsOutputToContain('def456')->assertSuccessful();
        $this->assertSame('def456', File::get($this->applied));
        $this->assertSame($count, Servico::count());
        $this->assertSame(999, Servico::first()->price_cents);
    }

    public function test_runs_every_minute_in_the_scheduler(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('sistema:atualizar')->assertSuccessful();
    }
}
