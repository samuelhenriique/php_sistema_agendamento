<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['appointment_id', 'kind', 'path'])]
class AppointmentPhoto extends Model
{
    public const KINDS = ['before' => 'Antes', 'after' => 'Depois'];

    protected static function booted(): void
    {
        static::deleted(fn (self $photo) => Storage::disk('public')->delete($photo->path));
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}