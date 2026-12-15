<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ServicoSeeder::class);
        $this->call(PausaAlmocoSeeder::class);

        $email = env('ADMIN_EMAIL') ?: config('negocio.admin_email');
        $adminPassword = env('ADMIN_PASSWORD') ?: config('negocio.admin_password');

        if ($adminPassword && ($admin = Usuario::where('email', $email)->first())) {
            // Admin já existe: mantém a senha em dia com ADMIN_PASSWORD.
            $admin->update(['password' => $adminPassword]);
        } elseif (! Usuario::where('email', $email)->exists()) {
            $password = $adminPassword ?: Str::password(14, symbols: false);

            Usuario::create([
                'name' => 'Administrador',
                'email' => $email,
                'password' => $password,
            ]);

            if (! $adminPassword) {
                $this->command?->warn("Admin criado: {$email} / senha: {$password}");
                $this->command?->warn('Guarde essa senha: ela não será mostrada de novo.');
            }
        }
    }
}
