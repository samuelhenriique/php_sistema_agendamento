<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Resumo da agenda do dia seguinte, enviado toda noite. */
class AgendaDoDia extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Carbon $date, public Collection $appointments) {}

    public function envelope(): Envelope
    {
        $count = $this->appointments->count();
        $label = $count === 1 ? '1 carro' : "{$count} carros";

        return new Envelope(subject: 'Agenda de '.$this->date->translatedFormat('l, d/m').": {$label}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'email.agenda-do-dia');
    }
}
