<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** Mantém só os dígitos: "(48) 99833-5184" → "48998335184". */
    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone);
    }

    public function formattedPhone(): string
    {
        $d = $this->phone;

        return match (strlen($d)) {
            11 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7)),
            10 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6)),
            default => $d,
        };
    }

    public function whatsappUrl(?string $text = null): string
    {
        $number = str_starts_with($this->phone, '55') && strlen($this->phone) > 11 ? $this->phone : '55'.$this->phone;

        return 'https://wa.me/'.$number.($text ? '?text='.rawurlencode($text) : '');
    }
}
