<x-mail::message>
# {{ $booked ? 'Novo agendamento pelo site' : ($confirmed ? 'Cliente confirmou presença' : 'Agendamento cancelado pelo cliente') }}

@if ($confirmed)
O cliente confirmou pelo site que vem no horário marcado.
@elseif (! $booked)
O horário foi liberado na agenda.
@endif

<x-mail::table>
| | |
|:--|:--|
| **Quando** | {{ ucfirst($a->starts_at->translatedFormat('l, d/m/Y')) }}, {{ $a->starts_at->format('H:i') }}–{{ $a->ends_at->format('H:i') }} |
| **Cliente** | {{ $a->customer->name }} · {{ $a->customer->formattedPhone() }} |
| **Carro** | {{ $a->vehicle->model }}{{ $a->vehicle->plate ? ' · '.$a->vehicle->plate : '' }}{{ $a->vehicleSizeLabel() ? ' · '.$a->vehicleSizeLabel() : '' }} |
| **Serviços** | {{ $a->serviceNames() }} |
| **Total** | {{ $a->totalLabel() }} ({{ $a->paymentLabel() }}, na hora) |
@if ($a->pickup)
| **Leva e traz** | {{ $a->deliveryZone?->name }} · {{ $a->address }} |
@endif
@if ($a->notes)
| **Obs.** | {{ $a->notes }} |
@endif
</x-mail::table>

<x-mail::button :url="route('admin.appointments.show', $a)">
Abrir no painel
</x-mail::button>

@if ($booked)
<x-mail::button :url="$a->customer->whatsappUrl('Olá, '.\Illuminate\Support\Str::before($a->customer->name, ' ').'! Aqui é da '.config('business.name').'. Seu horário '.$a->starts_at->translatedFormat('l, d/m \à\s H:i').' está confirmado. Até lá!')" color="success">
Confirmar pelo WhatsApp
</x-mail::button>
@endif

Agendamento nº {{ $a->number }}
</x-mail::message>
