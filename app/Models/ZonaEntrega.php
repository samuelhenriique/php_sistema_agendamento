<?php

namespace App\Models;

use App\Support\Dinheiro;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'fee_cents', 'active'])]
class ZonaEntrega extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'delivery_zones';

    protected function casts(): array
    {
        return ['active' => 'boolean', 'fee_cents' => 'integer'];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Agendamento::class, 'delivery_zone_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true)->orderBy('name');
    }

    public function feeLabel(): string
    {
        return $this->fee_cents === 0 ? 'Grátis' : Dinheiro::format($this->fee_cents);
    }
}
