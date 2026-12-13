<?php

namespace App\Models;

use App\Support\Dinheiro;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable(['description', 'category', 'amount_cents', 'spent_on'])]
class Despesa extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'expenses';

    /** categoria => [rótulo, cor da barra] */
    public const CATEGORIES = [
        'products' => ['Produtos', 'bg-brand-500'],
        'rent' => ['Aluguel', 'bg-violet-500'],
        'bills' => ['Água, luz e internet', 'bg-sky-500'],
        'staff' => ['Funcionários', 'bg-amber-500'],
        'equipment' => ['Equipamentos', 'bg-emerald-500'],
        'marketing' => ['Divulgação', 'bg-pink-500'],
        'other' => ['Outros', 'bg-zinc-400'],
    ];

    protected function casts(): array
    {
        return ['spent_on' => 'date', 'amount_cents' => 'integer'];
    }

    public function scopeInMonth(Builder $query, Carbon $month): void
    {
        $query->whereBetween('spent_on', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()]);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category][0] ?? 'Outros';
    }

    public function amountLabel(): string
    {
        return Dinheiro::format($this->amount_cents);
    }
}