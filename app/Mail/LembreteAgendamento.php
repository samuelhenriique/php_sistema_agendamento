<?php

namespace App\Mail;

use App\Models\Agendamento;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Lembrete ao cliente no dia anterior, com link para confirmar ou cancelar. */
class LembreteAgendamento extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Agendamento $appointment) {}

    public function envelope(): Envelope
    {
        $a = $this->appointment;

        return new Envelope(subject: 'Lembrete: seu horário '.($a->starts_at->isTomorrow() ? 'amanhã' : $a->starts_at->format('d/m')).' às '.$a->starts_at->format('H:i').' · '.config('negocio.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'email.lembrete-agendamento', with: [
            'a' => $this->appointment->loadMissing(['customer', 'vehicle', 'services', 'deliveryZone']),
        ]);
    }
}
