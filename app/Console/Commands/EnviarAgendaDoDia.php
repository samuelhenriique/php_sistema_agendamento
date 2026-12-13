<?php

namespace App\Console\Commands;

use App\Enums\StatusAgendamento;
use App\Mail\AgendaDoDia;
use App\Models\Agendamento;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('agenda:resumo {--today : Manda a agenda de hoje em vez da de amanhã}')]
#[Description('Envia por e-mail ao dono a agenda do dia seguinte')]
class EnviarAgendaDoDia extends Command
{
    public function handle(): int
    {
        if (blank($to = config('negocio.notify_email'))) {
            $this->warn('BUSINESS_NOTIFY_EMAIL não configurado.');

            return self::SUCCESS;
        }

        $date = $this->option('today') ? today() : today()->addDay();

        // Dia fechado e sem nada marcado: não manda e-mail à toa.
        $appointments = Agendamento::query()
            ->with(['customer', 'vehicle', 'services'])
            ->onDate($date)
            ->whereIn('status', StatusAgendamento::blockingValues())
            ->orderBy('starts_at')
            ->get();

        if ($appointments->isEmpty() && ! (config('negocio.hours')[$date->dayOfWeek] ?? null)) {
            $this->info('Dia fechado e sem agendamentos: nada enviado.');

            return self::SUCCESS;
        }

        Mail::to($to)->send(new AgendaDoDia($date, $appointments));
        $this->info("Resumo enviado para {$to} ({$appointments->count()} agendamento(s)).");

        return self::SUCCESS;
    }
}
