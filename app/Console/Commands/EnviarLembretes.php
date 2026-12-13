<?php

namespace App\Console\Commands;

use App\Mail\LembreteAgendamento;
use App\Models\Agendamento;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('lembretes:enviar')]
#[Description('Envia por e-mail o lembrete aos clientes com horário amanhã (quem não tem e-mail aparece no painel para lembrar pelo WhatsApp)')]
class EnviarLembretes extends Command
{
    public function handle(): int
    {
        $appointments = Agendamento::query()
            ->with(['customer', 'vehicle', 'services', 'deliveryZone'])
            ->needingReminder(today()->addDay())
            ->whereHas('customer', fn ($q) => $q->whereNotNull('email')->where('email', '!=', ''))
            ->orderBy('starts_at')
            ->get();

        $sent = 0;

        foreach ($appointments as $appointment) {
            try {
                Mail::to($appointment->customer->email)->send(new LembreteAgendamento($appointment));
                $appointment->update(['reminded_at' => now()]);
                $sent++;
            } catch (Throwable $e) {
                // Um e-mail com problema não impede os outros; tenta de novo na próxima rodada.
                Log::error('Falha ao enviar lembrete', ['number' => $appointment->number, 'error' => $e->getMessage()]);
            }
        }

        $this->info("{$sent} lembrete(s) enviado(s) por e-mail.");

        return self::SUCCESS;
    }
}
