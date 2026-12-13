<?php

namespace App\Models;

use App\Enums\StatusAgendamento;
use App\Services\AvaliacoesGoogle;
use App\Support\Dinheiro;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property StatusAgendamento $status
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 */
#[Fillable(['code', 'token', 'customer_id', 'vehicle_id', 'vehicle_size', 'starts_at', 'ends_at', 'status', 'source', 'total_cents', 'payment_method', 'pickup', 'delivery_zone_id', 'delivery_fee_cents', 'duration_minutes', 'address', 'notes', 'canceled_at', 'reminded_at', 'customer_confirmed_at', 'ready_notified_at'])]
class Agendamento extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'appointments';

    /** O número mostrado ao cliente começa em 1001 (id 1 = nº 1001), para não parecer "agendamento nº 3". */
    public const NUMBER_OFFSET = 1000;

    protected static function booted(): void
    {
        // Parte secreta do link da página do cliente (/agendamento/1042-k7q9xp).
        static::creating(function (self $a) {
            $a->token ??= self::newToken();
        });
    }

    /** 6 letras/números minúsculos: 36^6 ≈ 2 bilhões de combinações para cada número. */
    public static function newToken(): string
    {
        do {
            $token = collect(range(1, 6))->map(fn () => 'abcdefghijklmnopqrstuvwxyz0123456789'[random_int(0, 35)])->join('');
        } while (static::where('token', $token)->exists());

        return $token;
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'canceled_at' => 'datetime',
            'reminded_at' => 'datetime',
            'customer_confirmed_at' => 'datetime',
            'ready_notified_at' => 'datetime',
            'status' => StatusAgendamento::class,
            'total_cents' => 'integer',
            'pickup' => 'boolean',
            'delivery_fee_cents' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    /** Link curto e legível: número + parte secreta, ex.: 1042-k7q9xp. */
    public function getRouteKey(): string
    {
        return $this->number.'-'.$this->token;
    }

    /** Abre por "1042-k7q9xp" (número e parte secreta precisam bater); links antigos, com o código de 8 letras, continuam funcionando. */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field) {
            return parent::resolveRouteBinding($value, $field);
        }

        if (preg_match('/^(\d+)-([a-z0-9]{6})$/i', (string) $value, $m)) {
            return static::whereKey((int) $m[1] - self::NUMBER_OFFSET)->where('token', strtolower($m[2]))->firstOrFail();
        }

        return static::where('code', strtoupper((string) $value))->firstOrFail();
    }

    /** Número amigável do agendamento ("nº 1042"), para falar, buscar e mostrar. */
    protected function number(): Attribute
    {
        return Attribute::get(fn () => $this->id ? $this->id + self::NUMBER_OFFSET : null);
    }

    /** Converte "1042" ou "#1042" no id do agendamento (null se não for um número válido). */
    public static function idFromNumber(string $term): ?int
    {
        if (! preg_match('/^(?:n?º\s*|#)?(\d{4,9})$/u', trim($term), $m)) {
            return null;
        }
        $id = (int) $m[1] - self::NUMBER_OFFSET;

        return $id > 0 ? $id : null;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(FotoAgendamento::class, 'appointment_id')->oldest();
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Servico::class, 'appointment_service', 'appointment_id', 'service_id')->withPivot(['price_cents', 'duration_minutes']);
    }

    public function vehicleSizeLabel(): ?string
    {
        return $this->vehicle_size ? config("negocio.vehicle_sizes.{$this->vehicle_size}.label") : null;
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(ZonaEntrega::class);
    }

    /** "Leva e traz · Centro (R$ 15,00)" */
    public function pickupLabel(): ?string
    {
        if (! $this->pickup) {
            return null;
        }

        $zone = $this->deliveryZone?->name;
        $fee = $this->delivery_fee_cents > 0 ? Dinheiro::format($this->delivery_fee_cents) : 'grátis';

        return 'Leva e traz'.($zone ? " · {$zone}" : '')." ({$fee})";
    }

    /** Agendamentos que ocupam a agenda e se sobrepõem ao intervalo. */
    public function scopeOverlapping(Builder $query, Carbon $start, Carbon $end): void
    {
        $query->whereIn('status', StatusAgendamento::blockingValues())
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start);
    }

    public function scopeOnDate(Builder $query, Carbon|string $date): void
    {
        $query->whereDate('starts_at', $date);
    }

    public function totalLabel(): string
    {
        return Dinheiro::format($this->total_cents);
    }

    public function paymentLabel(): string
    {
        return config("negocio.payment_methods.{$this->payment_method}.label", $this->payment_method);
    }

    public function paymentIcon(): string
    {
        return config("negocio.payment_methods.{$this->payment_method}.icon", 'money');
    }

    public function durationLabel(): string
    {
        return Dinheiro::duration($this->duration_minutes);
    }

    public function canBeCanceledByCustomer(): bool
    {
        return in_array($this->status, [StatusAgendamento::Pending, StatusAgendamento::Confirmed], true)
            && now()->addMinutes(config('negocio.cancel_notice'))->lte($this->starts_at);
    }

    public function serviceNames(): string
    {
        return $this->services->pluck('name')->join(', ', ' e ');
    }

    /** Ainda vai acontecer e ocupa a agenda (pendente ou confirmado). */
    public function isUpcoming(): bool
    {
        return in_array($this->status, [StatusAgendamento::Pending, StatusAgendamento::Confirmed], true)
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
            ->whereIn('status', [StatusAgendamento::Pending->value, StatusAgendamento::Confirmed->value])
            ->whereNull('reminded_at');
    }

    /** Lembrete do dia anterior, com o link para confirmar ou cancelar. */
    public function reminderMessage(): string
    {
        $first = Str::before(trim($this->customer->name), ' ');
        $when = $this->starts_at->isTomorrow() ? 'amanhã, ' : '';

        return "Olá, {$first}! Aqui é da ".config('negocio.name').". Passando para lembrar do seu horário {$when}"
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
            '*Novo agendamento - '.config('negocio.name').'*',
            '',
            'Agendamento nº '.$this->number,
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
    /** Mensagem "seu carro está pronto", enviada pelo dono ao concluir o serviço. */
    public function readyMessage(): string
    {
        $first = Str::before(trim($this->customer->name), ' ');
        $car = $this->vehicle?->model ? 'Seu '.$this->vehicle->model : 'Seu carro';
        $close = config('negocio.hours')[now()->dayOfWeek][1] ?? null;
        $pix = $this->payment_method === 'pix' && config('negocio.pix.key')
            ? "\nChave Pix: ".config('negocio.pix.key')
            : '';

        return "Olá, {$first}! Aqui é da ".config('negocio.name').". {$car} está pronto! ✨\n\n"
            .'Total: '.$this->totalLabel().' ('.$this->paymentLabel().', na entrega).'.$pix."\n\n"
            .($this->pickup
                ? 'Já estamos saindo para levar ele até você.'
                : 'Pode vir buscar quando quiser'.($close ? ', estamos aqui até as '.substr($close, 0, 2).'h' : '').'.');
    }

    public function reviewRequestMessage(): string
    {
        $first = Str::before(trim($this->customer->name), ' ');

        return "Olá, {$first}! Aqui é da ".config('negocio.name').'. Obrigado pela confiança! '
            .'Se gostou do resultado, deixa uma avaliação pra gente no Google? Leva 1 minutinho e ajuda muito: '
            .AvaliacoesGoogle::reviewUrl();
    }

    public function businessWhatsappUrl(): string
    {
        return 'https://wa.me/'.config('negocio.whatsapp').'?text='.rawurlencode($this->whatsappMessage());
    }

    /** Agendamentos futuros esperando confirmação (número vermelho no menu). */
    public static function pendingCount(): int
    {
        return static::where('status', StatusAgendamento::Pending)->where('starts_at', '>=', now())->count();
    }

    /** Muda sempre que um agendamento é criado, alterado ou apagado. */
    public static function pulseSignature(): string
    {
        $row = static::query()->toBase()->selectRaw('max(id) as max_id, max(updated_at) as last, count(*) as total')->first();

        return substr(md5($row->max_id.'|'.$row->last.'|'.$row->total), 0, 12);
    }
}
