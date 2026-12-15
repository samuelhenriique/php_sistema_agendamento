<?php

namespace App\Models;

use App\Support\Dinheiro;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

#[Fillable(['customer_name', 'phone', 'vehicle_model', 'vehicle_size', 'items', 'discount_cents', 'total_cents', 'notes', 'valid_until', 'created_by'])]
class Orcamento extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'quotes';

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
            'valid_until' => 'date',
        ];
    }

    /** "Nº 0007" */
    public function numberLabel(): string
    {
        return sprintf('%04d', $this->id);
    }

    public function subtotalCents(): int
    {
        return (int) collect($this->items)->sum('price_cents');
    }

    public function totalLabel(): string
    {
        return Dinheiro::format($this->total_cents);
    }

    public function sizeLabel(): ?string
    {
        return $this->vehicle_size ? (config('negocio.vehicle_sizes')[$this->vehicle_size]['label'] ?? null) : null;
    }

    public function isExpired(): bool
    {
        return $this->valid_until->lt(today());
    }

    public function formattedPhone(): ?string
    {
        $d = (string) $this->phone;

        return match (strlen($d)) {
            11 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7)),
            10 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6)),
            0 => null,
            default => $d,
        };
    }

    /** Nome do arquivo: "Orçamento 0007 - Rafael Costa - FR Estética.pdf" */
    public function fileName(): string
    {
        $name = trim(preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', '', $this->customer_name));

        return 'Orçamento '.$this->numberLabel().($name !== '' ? ' - '.$name : '').' - '.config('negocio.short_name', 'FR Estética').'.pdf';
    }

    /** O mesmo nome sem acentos, para navegadores antigos. */
    public function asciiFileName(): string
    {
        return str($this->fileName())->ascii()->replace(['"', '%'], '')->value();
    }

    /** Link do PDF para o cliente abrir sem entrar no painel (assinado: não dá para adivinhar outros). */
    public function publicPdfUrl(): string
    {
        return URL::signedRoute('quotes.pdf', ['quote' => $this->id]);
    }

    /** Mensagem pronta para o WhatsApp do cliente, com o link do PDF. */
    public function whatsappMessage(): string
    {
        $first = str($this->customer_name)->before(' ')->value();

        return "Olá, {$first}! Segue o orçamento nº {$this->numberLabel()} da ".config('negocio.name').":\n\n"
            ."Total: {$this->totalLabel()}\n"
            .'Válido até '.$this->valid_until->format('d/m/Y').".\n\n"
            ."Ver o orçamento em PDF: {$this->publicPdfUrl()}\n\n"
            .'Para agendar, é só responder aqui ou acessar '.preg_replace('#^https?://#', '', rtrim(config('app.url'), '/')).'.';
    }

    public function whatsappUrl(): ?string
    {
        if (! $this->phone) {
            return null;
        }

        $number = str_starts_with($this->phone, '55') && strlen($this->phone) > 11 ? $this->phone : '55'.$this->phone;

        return 'https://wa.me/'.$number.'?text='.rawurlencode($this->whatsappMessage());
    }
}
