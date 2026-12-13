<?php

namespace App\Models;

use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'phone', 'email', 'notes', 'winback_at'])]
class Cliente extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'customers';

    /** @use HasFactory<ClienteFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['winback_at' => 'datetime'];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Veiculo::class, 'customer_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Agendamento::class, 'customer_id');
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

    /** Link para ligar direto do celular. */
    public function telUrl(): string
    {
        return 'tel:+'.(str_starts_with($this->phone, '55') && strlen($this->phone) > 11 ? $this->phone : '55'.$this->phone);
    }

    public function whatsappUrl(?string $text = null): string
    {
        $number = str_starts_with($this->phone, '55') && strlen($this->phone) > 11 ? $this->phone : '55'.$this->phone;

        return 'https://wa.me/'.$number.($text ? '?text='.rawurlencode($text) : '');
    }

    /** Mensagem para chamar de volta um cliente que sumiu. */
    public function winbackMessage(): string
    {
        $first = Str::before(trim($this->name), ' ');
        $car = $this->vehicles->first()?->model;

        return "Olá, {$first}! Aqui é da ".config('negocio.name').". Faz um tempinho que não cuidamos "
            .($car ? "do seu {$car}" : 'do seu carro').". Que tal deixar ele brilhando de novo? "
            .'Dá para agendar em 1 minuto pelo site: '.route('home').'#agendar';
    }
}
