<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['author', 'rating', 'body', 'source', 'active', 'sort_order'])]
class Avaliacao extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'reviews';

    public const SOURCES = [
        'google' => 'Google',
        'instagram' => 'Instagram',
        'whatsapp' => 'WhatsApp',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'rating' => 'integer'];
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('active', true)->orderBy('sort_order')->latest();
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }
}
