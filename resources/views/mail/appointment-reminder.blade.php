<x-mail::message>
# Olá, {{ \Illuminate\Support\Str::before(trim($a->customer->name), ' ') }}!

Passando para lembrar do seu horário {{ $a->starts_at->isTomorrow() ? 'amanhã' : 'em breve' }} na {{ config('business.name') }}.

<x-mail::table>
| | |
|:--|:--|
| **Quando** | {{ ucfirst($a->starts_at->translatedFormat('l, d/m')) }}, às {{ $a->starts_at->format('H:i') }} |
| **Carro** | {{ $a->vehicle->model }}{{ $a->vehicle->plate ? ' · '.$a->vehicle->plate : '' }} |
| **Serviços** | {{ $a->serviceNames() }} |
| **Total** | {{ $a->totalLabel() }} ({{ $a->paymentLabel() }}, na entrega) |
@if ($a->pickup)
| **Leva e traz** | Buscamos em {{ $a->address }} |
@endif
</x-mail::table>

Vai dar certo? Confirme sua presença pelo link abaixo. Se precisar, por ele você também pode cancelar e liberar o horário.

<x-mail::button :url="route('booking.show', $a)" color="primary">
Confirmar ou cancelar
</x-mail::button>

Qualquer dúvida, é só chamar no WhatsApp: [{{ preg_replace('/^55(\d{2})(\d{5})(\d{4})$/', '($1) $2-$3', config('business.whatsapp')) }}](https://wa.me/{{ config('business.whatsapp') }}).

Até lá!<br>
{{ config('business.name') }}
</x-mail::message>
