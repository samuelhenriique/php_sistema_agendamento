<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'fee_cents', 'active'])]
class DeliveryZone extends Model
{
    protected function casts(): array
    {
        return ['active' => 'boolean', 'fee_cents' => 'integer'];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true)->orderBy('name');
    }

    public function feeLabel(): string
    {
        return $this->fee_cents === 0 ? 'Grátis' : Money::format($this->fee_cents);
    }
}
