<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['appointment_id', 'kind', 'path'])]
class FotoAgendamento extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'appointment_photos';

    public const KINDS = ['before' => 'Antes', 'after' => 'Depois'];

    protected static function booted(): void
    {
        static::deleted(fn (self $photo) => Storage::disk('public')->delete($photo->path));
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Agendamento::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}