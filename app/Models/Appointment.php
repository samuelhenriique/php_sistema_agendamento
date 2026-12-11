<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Services\GoogleReviews;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property AppointmentStatus $status
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 */
#[Fillable(['code', 'customer_id', 'vehicle_id', 'vehicle_size', 'starts_at', 'ends_at', 'status', 'source', 'total_cents', 'payment_method', 'pickup', 'delivery_zone_id', 'delivery_fee_cents', 'duration_minutes', 'address', 'notes', 'canceled_at', 'reminded_at', 'customer_confirmed_at'])]
class Appointment extends Model
{
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'canceled_at' => 'datetime',
            'reminded_at' => 'datetime',
            'customer_confirmed_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'total_cents' => 'integer',
            'pickup' => 'boolean',
            'delivery_fee_cents' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withPivot(['price_cents', 'duration_minutes']);
    }

    public function vehicleSizeLabel(): ?string
    {
        return $this->vehicle_size ? config("business.vehicle_sizes.{$this->vehicle_size}.label") : null;
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    /** "Leva e traz · Centro (R$ 15,00)" */
    public function pickupLabel(): ?string
    {
        if (! $this->pickup) {
            return null;
        }

        $zone = $this->deliveryZone?->name;
        $fee = $this->delivery_fee_cents > 0 ? Money::format($this->delivery_fee_cents) : 'grátis';

        return 'Leva e traz'.($zone ? " · {$zone}" : '')." ({$fee})";
    }

    /** Agendamentos que ocupam a agenda e se sobrepõem ao intervalo. */
    public function scopeOverlapping(Builder $query, Carbon $start, Carbon $end): void
    {
        $query->whereIn('status', AppointmentStatus::blockingValues())
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start);
    }

    public function scopeOnDate(Builder $query, Carbon|string $date): void
    {
        $query->whereDate('starts_at', $date);
    }

    public function totalLabel(): string
    {
        return Money::format($this->total_cents);
    }

    public function paymentLabel(): string
    {
        return config("business.payment_methods.{$this->payment_method}.label", $this->payment_method);
    }

    public function paymentIcon(): string
    {
        return config("business.payment_methods.{$this->payment_method}.icon", 'money');
    }

    public function durationLabel(): string
    {
        return Money::duration($this->duration_minutes);
    }

    public function canBeCanceledByCustomer(): bool
    {
        return in_array($this->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)
            && now()->addMinutes(config('business.cancel_notice'))->lte($this->starts_at);
    }

    public function serviceNames(): string
    {
        return $this->services->pluck('name')->join(', ', ' e ');
    }

    /** Ainda vai acontecer e ocupa a agenda (pendente ou confirmado). */
    public function isUpcoming(): bool
    {
        return in_array($this->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)
            && $this->starts_at->isFuture();
    }

    public function canBeConfirmedByCustomer(): bool
    {
        return $this->isUpcoming() && ! $this->customer_confirmed_at;
    }

    /** Agendamentos ativos de um dia que ainda não receberam lembrete. */
    public function scopeNeedingReminder(Builder $query, Carbon $date): void
    {
        $query->onDate($date)
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->whereNull('reminded_at');
    }

    /** Lembrete do dia anterior, com o link para confirmar ou cancelar. */
    public function reminderMessage(): string
    {
        $first = Str::before(trim($this->customer->name), ' ');
        $when = $this->starts_at->isTomorrow() ? 'amanhã, ' : '';

        return "Olá, {$first}! Aqui é da ".config('business.name').". Passando para lembrar do seu horário {$when}"
            .$this->starts_at->translatedFormat('l (d/m)').' às '.$this->starts_at->format('H:i').': '.$this->serviceNames().'.'
            .($this->pickup ? ' Vamos buscar o carro no endereço combinado.' : '')
            ."

Confirme ou cancele por aqui: ".route('booking.show', $this)
            ."

Até lá!";
    }
    /** Mensagem pronta para o cliente enviar ao WhatsApp da loja. */
    public function whatsappMessage(): string
    {
        $lines = [
            '*Novo agendamento - '.config('business.name').'*',
            '',
            'Código: '.$this->code,
            'Cliente: '.$this->customer->name,
            'Veículo: '.$this->vehicle->model.($this->vehicle->plate ? ' ('.$this->vehicle->plate.')' : '').($this->vehicleSizeLabel() ? ' · '.$this->vehicleSizeLabel() : ''),
            'Serviços: '.$this->serviceNames(),
            'Data: '.$this->starts_at->translatedFormat('l, d/m/Y \à\s H:i'),
            'Total: '.$this->totalLabel(),
            'Pagamento: '.$this->paymentLabel().' (na hora)',
        ];

        if ($this->pickup) {
            $lines[] = $this->pickupLabel();
            $lines[] = 'Endereço: '.$this->address;
        }

        if ($this->notes) {
            $lines[] = 'Obs.: '.$this->notes;
        }

        return implode("\n", $lines);
    }

    /** Mensagem pós-serviço pedindo avaliação no Google. */
    public function reviewRequestMessage(): string
    {
        $first = Str::before(trim($this->customer->name), ' ');

        return "Olá, {$first}! Aqui é da ".config('business.name').'. Obrigado pela confiança! '
            .'Se gostou do resultado, deixa uma avaliação pra gente no Google? Leva 1 minutinho e ajuda muito: '
            .GoogleReviews::reviewUrl();
    }

    public function businessWhatsappUrl(): string
    {
        return 'https://wa.me/'.config('business.whatsapp').'?text='.rawurlencode($this->whatsappMessage());
    }
}
