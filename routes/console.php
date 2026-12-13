<?php

use App\Models\Usuario;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Usado no deploy: deixa o admin (ADMIN_EMAIL) com a senha de ADMIN_PASSWORD, criando se preciso.
Artisan::command('admin:sincronizar', function () {
    $email = env('ADMIN_EMAIL') ?: config('negocio.admin_email');
    $password = env('ADMIN_PASSWORD') ?: config('negocio.admin_password');

    if (! $password) {
        $this->info('ADMIN_PASSWORD não definida: a senha do admin não foi alterada.');

        return;
    }

    $user = Usuario::firstOrNew(['email' => $email]);
    $user->name ??= 'Administrador';
    $user->role = 'owner';
    $user->password = $password;
    $user->save();

    $this->info("Admin {$email} usando a senha de ADMIN_PASSWORD.");
})->purpose('Aplica ADMIN_PASSWORD ao admin');

// Resumo da agenda de amanhã para o dono, toda noite.
// Em produção, rode o agendador do Laravel (veja o README).
Schedule::command('agenda:resumo')->dailyAt(config('negocio.daily_agenda_at', '19:00'))->timezone(config('app.timezone'));

// Lembrete do dia anterior aos clientes que informaram e-mail.
Schedule::command('lembretes:enviar')->dailyAt(config('negocio.reminders_at', '10:00'))->timezone(config('app.timezone'));

// Hospedagem compartilhada (Hostinger): conclui cada publicação sozinho (migrations, caches...).
// Só age quando chega uma versão nova ou o .env muda; no resto do tempo não faz nada.
Schedule::command('sistema:atualizar')->everyMinute()->withoutOverlapping(10);

// Cópia de segurança do banco toda madrugada (guarda as últimas 14). Veja app/Support/CopiaBanco.php.
Schedule::command('banco:backup')->dailyAt('03:00')->timezone(config('app.timezone'));
