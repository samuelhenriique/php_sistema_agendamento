<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'service_id', 'before_path', 'after_path', 'active', 'sort_order'])]
class ItemGaleria extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'gallery_items';

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('active', true)->orderBy('sort_order')->latest();
    }

    public function beforeUrl(): string
    {
        return asset('storage/'.$this->before_path);
    }

    public function afterUrl(): string
    {
        return asset('storage/'.$this->after_path);
    }

    protected static function booted(): void
    {
        // Apaga os arquivos junto com o registro.
        static::deleted(fn (self $item) => Storage::disk('public')->delete([$item->before_path, $item->after_path]));
    }
}
