<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Lembrete ao cliente no dia anterior, com link para confirmar ou cancelar. */
class AppointmentReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Appointment $appointment) {}

    public function envelope(): Envelope
    {
        $a = $this->appointment;

        return new Envelope(subject: 'Lembrete: seu horário '.($a->starts_at->isTomorrow() ? 'amanhã' : $a->starts_at->format('d/m')).' às '.$a->starts_at->format('H:i').' · '.config('business.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointment-reminder', with: [
            'a' => $this->appointment->loadMissing(['customer', 'vehicle', 'services', 'deliveryZone']),
        ]);
    }
}
