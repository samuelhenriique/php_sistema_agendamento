<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso ao dono: agendamento novo pelo site ou cancelado pelo cliente. */
class AppointmentNotice extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  'booked'|'canceled'  $event */
    public function __construct(public Appointment $appointment, public string $event) {}

    public function envelope(): Envelope
    {
        $a = $this->appointment;
        $when = $a->starts_at->translatedFormat('D d/m \à\s H:i');
        $prefix = $this->event === 'booked' ? 'Novo agendamento' : 'Cancelado';

        return new Envelope(subject: "{$prefix}: {$a->customer->name} · {$when}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointment-notice', with: [
            'a' => $this->appointment->loadMissing(['customer', 'vehicle', 'services', 'deliveryZone']),
            'booked' => $this->event === 'booked',
        ]);
    }
}
