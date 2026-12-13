<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['customer_id', 'model', 'plate'])]
class Veiculo extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'vehicles';

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Agendamento::class, 'vehicle_id');
    }

    /** "abc-1d23" → "ABC1D23" (aceita placa antiga e Mercosul). */
    public static function normalizePlate(?string $plate): ?string
    {
        $plate = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $plate));

        return $plate === '' ? null : $plate;
    }
}
