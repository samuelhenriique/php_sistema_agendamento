<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['customer_id', 'model', 'plate'])]
class Vehicle extends Model
{
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** "abc-1d23" → "ABC1D23" (aceita placa antiga e Mercosul). */
    public static function normalizePlate(?string $plate): ?string
    {
        $plate = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $plate));

        return $plate === '' ? null : $plate;
    }
}
