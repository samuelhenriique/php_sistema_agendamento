@props(['appointment', 'compact' => false])
@php
    use App\Enums\StatusAgendamento as S;
    $a = $appointment;
    // Próximo passo natural de cada status: um toque e pronto.
    $next = match ($a->status) {
        S::Pending => ['confirmed', 'Confirmar', 'check', 'btn-ghost bg-white'],
        S::Confirmed => ['in_progress', 'Chegou', 'car', 'btn-ghost bg-white'],
        S::InProgress => ['completed', 'Pronto', 'check-circle', 'btn-dark'],
        default => null,
    };
@endphp
<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }} onclick="event.stopPropagation()">
    @if ($next)
        <form method="POST" action="{{ route('admin.appointments.status', $a) }}">
            @csrf @method('PATCH')
            <button name="status" value="{{ $next[0] }}" class="btn btn-sm whitespace-nowrap {{ $next[3] }}">
                <x-icone :name="$next[2]" class="size-4"/> {{ $next[1] }}
            </button>
        </form>
    @endif

    @if ($a->status === S::Completed)
        <form method="POST" action="{{ route('admin.appointments.ready', $a) }}" target="_blank" x-data @submit="setTimeout(() => location.reload(), 800)">
            @csrf
            @if ($a->ready_notified_at)
                <button class="btn-ghost btn-sm whitespace-nowrap bg-white text-emerald-700" title="Avisado às {{ $a->ready_notified_at->format('H:i') }}">
                    <x-icone name="check" class="size-4"/> Avisado
                </button>
            @else
                <button class="btn btn-sm whitespace-nowrap bg-[#25D366] text-white hover:bg-[#1ebe5b]">
                    <x-marca name="whatsapp" class="size-4"/> Avisar pronto
                </button>
            @endif
        </form>
    @elseif ($a->status->blocksSchedule())
        <a href="{{ $a->customer->whatsappUrl() }}" target="_blank" rel="noopener" aria-label="WhatsApp de {{ $a->customer->name }}"
           class="grid size-9 shrink-0 place-items-center rounded-xl text-[#1ebe5b] ring-1 ring-zinc-200 hover:bg-emerald-50">
            <x-marca name="whatsapp" class="size-4"/>
        </a>
    @endif
</div>
