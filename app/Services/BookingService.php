<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\DeliveryZone;
use App\Models\Service;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private Availability $availability) {}

    /**
     * @param  array{name: string, phone: string, email?: ?string, vehicle_model: string, plate?: ?string,
     *               vehicle_size: string, services: list<int>, date: string, time: string, payment_method: string, pickup?: bool, delivery_zone_id?: ?int, address?: ?string, notes?: ?string}  $data
     * @param  array{admin?: bool, force?: bool, total_cents?: ?int}  $options
     *                                                                          admin: feito pelo painel (já confirmado, sem antecedência mínima);
     *                                                                          force: encaixe, ignora conflito de horário;
     *                                                                          total_cents: valor final combinado (desconto ou extra).
     */
    public function book(array $data, array $options = []): Appointment
    {
        /** @var Collection<int, Service> $services */
        $services = Service::active()->whereIn('id', $data['services'])->get();

        if ($services->isEmpty() || $services->count() !== count(array_unique($data['services']))) {
            throw ValidationException::withMessages(['services' => 'Um dos serviços escolhidos não está mais disponível.']);
        }

        // Preço de cada serviço para o porte do carro (null = a definir, só sob consulta).
        $size = $data['vehicle_size'];
        $prices = $services->mapWithKeys(fn (Service $s) => [$s->id => $s->priceFor($size)]);

        $admin = (bool) ($options['admin'] ?? false);
        $force = $admin && (bool) ($options['force'] ?? false);
        $totalOverride = $admin ? ($options['total_cents'] ?? null) : null;

        // No painel, serviço "a definir" pode ser agendado se o valor final for informado.
        if ($totalOverride !== null) {
            $prices = $prices->map(fn ($p) => $p ?? 0);
        }

        if ($onRequest = $services->first(fn (Service $s) => $prices[$s->id] === null)) {
            throw ValidationException::withMessages([
                'services' => "{$onRequest->name} para ".mb_strtolower(config("business.vehicle_sizes.{$size}.label")).' é sob consulta. Fale com a gente no WhatsApp.',
            ]);
        }

        $zone = null;
        if (! empty($data['pickup'])) {
            $zone = DeliveryZone::active()->find($data['delivery_zone_id'] ?? null);

            if (! $zone) {
                throw ValidationException::withMessages(['delivery_zone_id' => 'Esse bairro não está mais disponível para leva e traz.']);
            }
        }

        $duration = self::totalDuration($services->sum('duration_minutes'), (bool) $zone);
        $start = Carbon::parse($data['date'].' '.$data['time']);

        return DB::transaction(function () use ($data, $services, $duration, $start, $zone, $prices, $size, $admin, $force, $totalOverride) {
            // Trava as linhas do dia para evitar dois agendamentos no mesmo horário.
            Appointment::query()->onDate($start)->lockForUpdate()->get(['id']);

            if (! $force && ! $this->availability->isAvailable($start, $duration, null, $admin)) {
                throw ValidationException::withMessages([
                    'time' => 'Esse horário acabou de ser ocupado. Escolha outro, por favor.',
                ]);
            }

            $customer = Customer::updateOrCreate(
                ['phone' => Customer::normalizePhone($data['phone'])],
                array_filter(['name' => $data['name'], 'email' => $data['email'] ?? null]),
            );

            $plate = Vehicle::normalizePlate($data['plate'] ?? null);
            $vehicle = $plate
                ? $customer->vehicles()->updateOrCreate(['plate' => $plate], ['model' => $data['vehicle_model']])
                : $customer->vehicles()->firstOrCreate(['model' => $data['vehicle_model'], 'plate' => null]);

            $appointment = Appointment::create([
                'code' => $this->newCode(),
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'vehicle_size' => $size,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes($duration),
                'status' => $admin ? AppointmentStatus::Confirmed : AppointmentStatus::Pending,
                'source' => $admin ? 'admin' : 'site',
                'total_cents' => $totalOverride ?? $prices->sum() + ($zone?->fee_cents ?? 0),
                'payment_method' => $data['payment_method'],
                'pickup' => (bool) $zone,
                'delivery_zone_id' => $zone?->id,
                'delivery_fee_cents' => $zone?->fee_cents ?? 0,
                'duration_minutes' => $duration,
                'address' => $data['address'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $appointment->services()->attach($services->mapWithKeys(fn (Service $s) => [
                $s->id => ['price_cents' => $prices[$s->id], 'duration_minutes' => $s->duration_minutes],
            ]));

            return $appointment->load(['customer', 'vehicle', 'services']);
        });
    }

    /** Muda o dia/horário mantendo serviços e valores. */
    public function reschedule(Appointment $appointment, Carbon $start, bool $force = false): Appointment
    {
        return DB::transaction(function () use ($appointment, $start, $force) {
            Appointment::query()->onDate($start)->lockForUpdate()->get(['id']);

            if (! $force && ! $this->availability->isAvailable($start, $appointment->duration_minutes, $appointment->id, admin: true)) {
                throw ValidationException::withMessages(['time' => 'Esse horário não está livre. Escolha outro ou marque como encaixe.']);
            }

            $appointment->update([
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes($appointment->duration_minutes),
            ]);

            return $appointment;
        });
    }

    /** Tempo que o agendamento ocupa na agenda (leva e traz reserva uma folga). */
    public static function totalDuration(int $servicesMinutes, bool $pickup): int
    {
        return $servicesMinutes + ($pickup ? (int) config('business.pickup_buffer') : 0);
    }

    public function cancel(Appointment $appointment): void
    {
        $appointment->update([
            'status' => AppointmentStatus::Canceled,
            'canceled_at' => now(),
        ]);
    }

    private function newCode(): string
    {
        // Sem caracteres ambíguos (0/O, 1/I/L).
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = collect(range(1, 8))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->join('');
        } while (Appointment::where('code', $code)->exists());

        return $code;
    }
}
