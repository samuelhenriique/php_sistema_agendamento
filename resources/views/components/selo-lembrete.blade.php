{{-- Situação do lembrete / confirmação de presença de um agendamento --}}
@props(['appointment'])
@php $a = $appointment; @endphp
@if ($a->customer_confirmed_at)
    <span {{ $attributes->merge(['class' => 'badge bg-emerald-50 text-emerald-700 ring-emerald-600/20']) }} title="Confirmou em {{ $a->customer_confirmed_at->format('d/m H:i') }}">Confirmou presença</span>
@elseif ($a->reminded_at)
    <span {{ $attributes->merge(['class' => 'badge bg-sky-50 text-sky-700 ring-sky-600/20']) }}>Lembrado {{ $a->reminded_at->isToday() ? 'às '.$a->reminded_at->format('H:i') : 'em '.$a->reminded_at->format('d/m') }}</span>
@else
    <span {{ $attributes->merge(['class' => 'badge bg-amber-50 text-amber-700 ring-amber-600/20']) }}>Sem lembrete</span>
@endif
