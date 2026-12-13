<?php

namespace App\Models;

use App\Enums\StatusAgendamento;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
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

    /** Telefone dos clientes que pediram para apagar os dados (LGPD). */
    public const APAGADO = 'apagado-';

    public function isApagado(): bool
    {
        return str_starts_with((string) $this->phone, self::APAGADO);
    }

    /** Tem horário marcado daqui para frente (aí não dá para apagar ainda). */
    public function temHorarioFuturo(): bool
    {
        return $this->appointments()
            ->whereIn('status', [StatusAgendamento::Pending, StatusAgendamento::Confirmed, StatusAgendamento::InProgress])
            ->where('starts_at', '>=', now()->startOfDay())
            ->exists();
    }

    /**
     * Apaga os dados pessoais a pedido do cliente (LGPD, art. 18).
     * Os atendimentos continuam, sem nome, contato, endereço, placa, observações e fotos,
     * para o caixa e os números da loja não mudarem.
     */
    public function apagarDadosPessoais(): void
    {
        DB::transaction(function () {
            foreach ($this->appointments()->with('photos')->get() as $appointment) {
                $appointment->photos->each->delete(); // apaga também os arquivos
                $appointment->update(['address' => null, 'notes' => null]);
            }
            $this->vehicles()->update(['plate' => null]);
            $this->update([
                'name' => 'Cliente apagado',
                'phone' => self::APAGADO.$this->id,
                'email' => null,
                'notes' => null,
                'winback_at' => null,
            ]);
        });
    }

    /** Mantém só os dígitos: "(48) 99833-5184" → "48998335184". */
    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone);
    }

    public function formattedPhone(): string
    {
        if ($this->isApagado()) {
            return '—';
        }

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
