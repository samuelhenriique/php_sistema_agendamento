<?php

namespace App\Models;

use App\Support\Dinheiro;
use Database\Factories\ServicoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'category', 'description', 'icon', 'price_cents', 'size_prices', 'duration_minutes', 'active', 'sort_order'])]
class Servico extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'services';

    /** @use HasFactory<ServicoFactory> */
    use HasFactory;

    public const CATEGORIES = [
        'lavagem' => 'Lavação e enceramento',
        'estetica' => 'Polimento e proteção',
        'higienizacao' => 'Higienização interna',
        'adicionais' => 'Serviços adicionais',
        'motos' => 'Motos',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'price_cents' => 'integer',
            'size_prices' => 'array',
            'duration_minutes' => 'integer',
        ];
    }

    public function appointments(): BelongsToMany
    {
        return $this->belongsToMany(Agendamento::class, 'appointment_service', 'service_id', 'appointment_id')->withPivot(['price_cents', 'duration_minutes']);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /** Porte que representa moto (config negocio.vehicle_sizes). */
    public const MOTO = 'moto';

    /** Portes de carro (sem a moto): os que têm preço por porte. */
    public static function carSizes(): array
    {
        return array_diff_key(config('negocio.vehicle_sizes'), [self::MOTO => true]);
    }

    public function isMoto(): bool
    {
        return $this->category === 'motos';
    }

    /** Serviço de moto só para moto; os de carro só para carro. */
    public function fitsVehicle(?string $size): bool
    {
        return $this->isMoto() === ($size === self::MOTO);
    }

    public function hasSizePricing(): bool
    {
        return is_array($this->size_prices) && $this->size_prices !== [];
    }

    /** Preço para o porte do carro; null = "a definir" (só sob consulta). */
    public function priceFor(?string $size): ?int
    {
        if (! $this->hasSizePricing()) {
            return $this->price_cents;
        }

        $price = $this->size_prices[$size] ?? null;

        return $price === null ? null : (int) $price;
    }

    /** @return array<string, ?int> porte => preço (null = a definir) */
    public function priceTable(): array
    {
        return collect(array_keys(self::carSizes()))
            ->mapWithKeys(fn (string $size) => [$size => $this->priceFor($size)])
            ->all();
    }

    /** "R$ 60,00" ou "a partir de R$ 60,00" quando varia pelo porte. */
    public function priceLabel(): string
    {
        if (! $this->hasSizePricing()) {
            return Dinheiro::format($this->price_cents);
        }

        $prices = array_filter($this->priceTable(), fn ($p) => $p !== null);

        if ($prices === []) {
            return 'Sob consulta';
        }

        return count(array_unique($prices)) === 1 && count($prices) === count($this->priceTable())
            ? Dinheiro::format(min($prices))
            : 'a partir de '.Dinheiro::format(min($prices));
    }

    protected static function booted(): void
    {
        // price_cents guarda sempre o menor preço ("a partir de"), usado em listas e ordenação.
        static::saving(function (self $service) {
            if ($service->hasSizePricing()) {
                $prices = array_filter($service->size_prices, fn ($p) => $p !== null);
                $service->price_cents = $prices === [] ? 0 : (int) min($prices);
            }
        });
    }

    public function durationLabel(): string
    {
        return Dinheiro::duration($this->duration_minutes);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
