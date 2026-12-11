<?php

namespace App\Support;

use App\Mail\AppointmentNotice;
use App\Models\Appointment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Avisa o dono por e-mail. O envio acontece depois da resposta ao cliente
 * (a página de confirmação não espera o e-mail) e uma falha no envio nunca
 * derruba o agendamento: só fica registrada no log.
 */
class OwnerNotifier
{
    /** @param  'booked'|'confirmed'|'canceled'  $event */
    public static function appointment(Appointment $appointment, string $event): void
    {
        if (blank($to = config('business.notify_email'))) {
            return;
        }

        defer(function () use ($appointment, $event, $to) {
            try {
                Mail::to($to)->send(new AppointmentNotice($appointment, $event));
            } catch (Throwable $e) {
                Log::error('Falha ao enviar aviso de agendamento por e-mail', ['code' => $appointment->code, 'error' => $e->getMessage()]);
            }
        });
    }
}
