<?php

namespace App\Mail;

use App\Models\Agendamento;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso ao dono: agendamento novo pelo site, presença confirmada ou cancelado pelo cliente. */
class AvisoAgendamento extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  'booked'|'confirmed'|'canceled'  $event */
    public function __construct(public Agendamento $appointment, public string $event) {}

    public function envelope(): Envelope
    {
        $a = $this->appointment;
        $when = $a->starts_at->translatedFormat('D d/m \à\s H:i');
        $prefix = match ($this->event) {
            'booked' => 'Novo agendamento',
            'confirmed' => 'Presença confirmada',
            default => 'Cancelado',
        };

        return new Envelope(subject: "{$prefix}: {$a->customer->name} · {$when}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'email.aviso-agendamento', with: [
            'a' => $this->appointment->loadMissing(['customer', 'vehicle', 'services', 'deliveryZone']),
            'booked' => $this->event === 'booked',
            'confirmed' => $this->event === 'confirmed',
        ]);
    }
}
