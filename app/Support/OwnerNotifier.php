<?php

namespace App\Support;

use App\Mail\AppointmentNotice;
use App\Models\Appointment;
use App\Services\WebPush;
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
        self::push($appointment, $event);

        if (blank($to = config('business.notify_email'))) {
            return;
        }

        defer(function () use ($appointment, $event, $to) {
            try {
                Mail::to($to)->send(new AppointmentNotice($appointment, $event));
            } catch (Throwable $e) {
                Log::error('Falha ao enviar aviso de agendamento por e-mail', ['number' => $appointment->number, 'error' => $e->getMessage()]);
            }
        });
    }

    /** Notificação no celular do dono (painel instalado como app). */
    private static function push(Appointment $appointment, string $event): void
    {
        defer(function () use ($appointment, $event) {
            $a = $appointment->loadMissing(['customer', 'vehicle', 'services']);
            $when = $a->starts_at->isToday() ? 'hoje' : ($a->starts_at->isTomorrow() ? 'amanhã' : $a->starts_at->translatedFormat('D d/m'));
            [$title, $body] = match ($event) {
                'booked' => ['Novo agendamento · '.$when.' às '.$a->starts_at->format('H:i'), $a->customer->name.' · '.$a->vehicle->model."\n".$a->serviceNames().' · '.$a->totalLabel()],
                'confirmed' => [$a->customer->name.' confirmou presença', ucfirst($when).' às '.$a->starts_at->format('H:i').' · '.$a->serviceNames()],
                'canceled' => ['Cancelado · '.$when.' às '.$a->starts_at->format('H:i'), $a->customer->name.' cancelou. O horário ficou livre.'],
                default => [null, null],
            };

            if ($title) {
                app(WebPush::class)->notify($title, $body, route('admin.appointments.show', $a), 'agendamento-'.$a->id);
            }
        });
    }
}
