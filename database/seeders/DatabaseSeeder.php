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

        $email = env('ADMIN_EMAIL') ?: config('business.admin_email');
        $adminPassword = env('ADMIN_PASSWORD') ?: config('business.admin_password');

        if ($adminPassword && ($admin = User::where('email', $email)->first())) {
            // Admin já existe: mantém a senha em dia com ADMIN_PASSWORD.
            $admin->update(['password' => $adminPassword]);
        } elseif (! User::where('email', $email)->exists()) {
            $password = $adminPassword ?: Str::password(14, symbols: false);

            User::create([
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
