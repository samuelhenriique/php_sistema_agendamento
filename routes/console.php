<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Resumo da agenda de amanhã para o dono, toda noite.
// Em produção, rode o agendador do Laravel (veja o README).
Schedule::command('agenda:resumo')->dailyAt(config('business.daily_agenda_at', '19:00'))->timezone(config('app.timezone'));

// Lembrete do dia anterior aos clientes que informaram e-mail.
Schedule::command('lembretes:enviar')->dailyAt(config('business.reminders_at', '10:00'))->timezone(config('app.timezone'));
