<x-mail::message>
# Agenda de {{ $date->translatedFormat('l, d/m') }}

@if ($appointments->isEmpty())
Nenhum carro agendado. Dia livre para encaixes!
@else
{{ $appointments->count() === 1 ? '1 carro agendado' : $appointments->count().' carros agendados' }} · previsão de {{ \App\Support\Dinheiro::format($appointments->sum('total_cents')) }}.

<x-mail::table>
| Hora | Cliente | Carro | Serviços | Total |
|:--|:--|:--|:--|--:|
@foreach ($appointments as $a)
| {{ $a->starts_at->format('H:i') }} | {{ $a->customer->name }}{{ $a->customer_confirmed_at ? ' ✅' : ($a->status === \App\Enums\StatusAgendamento::Pending ? ' ⚠️' : '') }} | {{ $a->vehicle->model }} | {{ $a->serviceNames() }}{{ $a->pickup ? ' · leva e traz' : '' }} | {{ $a->totalLabel() }} |
@endforeach
</x-mail::table>

✅ = cliente confirmou presença pelo site @if ($appointments->contains(fn ($a) => $a->status === \App\Enums\StatusAgendamento::Pending)) · ⚠️ = ainda pendente de confirmação @endif
@endif

<x-mail::button :url="route('admin.appointments.index', ['date' => $date->toDateString()])">
Ver no painel
</x-mail::button>
</x-mail::message>
