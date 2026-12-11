<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ServiceSeeder::class);

        $email = env('ADMIN_EMAIL', 'admin@frestetica.local');

        if (env('ADMIN_PASSWORD') && ($admin = User::where('email', $email)->first())) {
            // Admin já existe: mantém a senha em dia com ADMIN_PASSWORD.
            $admin->update(['password' => env('ADMIN_PASSWORD')]);
        } elseif (! User::where('email', $email)->exists()) {
            $password = env('ADMIN_PASSWORD') ?: Str::password(14, symbols: false);

            User::create([
                'name' => 'Administrador',
                'email' => $email,
                'password' => $password,
            ]);

            if (! env('ADMIN_PASSWORD')) {
                $this->command?->warn("Admin criado: {$email} / senha: {$password}");
                $this->command?->warn('Guarde essa senha: ela não será mostrada de novo.');
            }
        }
    }
}
