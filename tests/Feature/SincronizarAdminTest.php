<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SincronizarAdminTest extends TestCase
{
    use RefreshDatabase;

    private array $saved = [];

    /** Define (ou apaga, com null) uma variável de ambiente onde o env() do Laravel procura. */
    private function setEnv(string $key, ?string $value): void
    {
        $this->saved[$key] ??= [getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null];
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        } else {
            putenv("$key=$value");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $key => [$env, $e, $s]) {
            $env === false ? putenv($key) : putenv("$key=$env");
            if ($e === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $e;
            }
            if ($s === null) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $s;
            }
        }
        parent::tearDown();
    }

    public function test_creates_admin_with_password_from_env(): void
    {
        $this->setEnv('ADMIN_EMAIL', 'dono@example.com');
        $this->setEnv('ADMIN_PASSWORD', 'senha-do-painel');

        $this->artisan('admin:sincronizar')->assertSuccessful();

        $this->assertTrue(Hash::check('senha-do-painel', Usuario::where('email', 'dono@example.com')->value('password')));
    }

    public function test_updates_existing_admin_password(): void
    {
        $user = Usuario::factory()->create(['email' => 'dono@example.com', 'password' => 'antiga']);
        $this->setEnv('ADMIN_EMAIL', 'dono@example.com');
        $this->setEnv('ADMIN_PASSWORD', 'nova-senha');

        $this->artisan('admin:sincronizar')->assertSuccessful();

        $this->assertTrue(Hash::check('nova-senha', $user->fresh()->password));
        $this->assertSame(1, Usuario::count());
    }

    public function test_does_nothing_without_env_password(): void
    {
        $user = Usuario::factory()->create(['email' => 'dono@example.com', 'password' => 'antiga']);
        $this->setEnv('ADMIN_EMAIL', 'dono@example.com');
        $this->setEnv('ADMIN_PASSWORD', null);
        config(['negocio.admin_password' => null]);

        $this->artisan('admin:sincronizar')->assertSuccessful();

        $this->assertTrue(Hash::check('antiga', $user->fresh()->password));
    }
}
