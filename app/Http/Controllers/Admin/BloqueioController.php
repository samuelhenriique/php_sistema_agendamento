<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\BloqueioAgenda;
use App\Support\Feriados;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BloqueioController extends Controller
{
    public function index(): View
    {
        $blocks = BloqueioAgenda::query()->where('kind', 'block')->get();
        $opened = BloqueioAgenda::query()->where('kind', 'open')->pluck('date')->map->toDateString()->all();

        // Feriados nacionais e municipais dos próximos 12 meses.
        $holidays = collect(Feriados::forYear(today()->year) + Feriados::forYear(today()->year + 1))
            ->filter(fn ($name, $date) => $date >= today()->toDateString() && $date <= today()->addYear()->toDateString())
            ->map(fn ($name, $date) => [
                'date' => Carbon::parse($date),
                'name' => $name,
                'local' => Feriados::isLocal(Carbon::parse($date)),
                'opened' => in_array($date, $opened, true),
                'workday' => (bool) (config('negocio.hours')[Carbon::parse($date)->dayOfWeek] ?? null),
            ]);

        return view('admin.bloqueios.lista', [
            'upcoming' => $blocks->where('recurring', false)->filter(fn ($b) => $b->date->gte(today()))->sortBy([['date', 'asc'], ['start_time', 'asc']]),
            'recurring' => $blocks->where('recurring', true)->sortBy('start_time'),
            'holidays' => $holidays,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recurring' => ['required', 'boolean'],
            'date' => ['exclude_if:recurring,1', 'required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'weekdays' => ['exclude_unless:recurring,1', 'required', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:0,6'],
            'full_day' => ['boolean'],
            'start_time' => ['exclude_if:full_day,1', 'required', 'date_format:H:i'],
            'end_time' => ['exclude_if:full_day,1', 'required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['nullable', 'string', 'max:120'],
        ], [
            'date.after_or_equal' => 'Escolha uma data a partir de hoje.',
            'weekdays.required' => 'Marque pelo menos um dia da semana.',
            'end_time.after' => 'O fim precisa ser depois do início.',
        ], ['date' => 'data', 'start_time' => 'início', 'end_time' => 'fim', 'reason' => 'motivo']);

        $recurring = (bool) $data['recurring'];

        if ($recurring && ! empty($data['full_day'])) {
            return back()->withInput()->withErrors(['start_time' => 'Bloqueio fixo precisa de horário (ex.: almoço). Para fechar um dia da semana inteiro, ajuste o horário de funcionamento.']);
        }

        $block = BloqueioAgenda::create([
            'kind' => 'block',
            'recurring' => $recurring,
            'date' => $recurring ? null : $data['date'],
            'weekdays' => $recurring ? array_map('intval', $data['weekdays']) : null,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'reason' => $data['reason'] ?? null,
        ]);

        $conflicts = $this->conflicts($block);

        return back()->with('status', $conflicts
            ? "Bloqueio salvo. Atenção: {$conflicts} agendamento(s) já marcado(s) nesse período continuam valendo. Remarque ou avise o cliente."
            : 'Bloqueio salvo. Esses horários não aparecem mais no site.');
    }

    public function destroy(BloqueioAgenda $block): RedirectResponse
    {
        $block->delete();

        return back()->with('status', 'Bloqueio removido. Os horários voltaram a ficar livres.');
    }

    /** Liga/desliga o trabalho num feriado nacional. */
    public function toggleHoliday(Request $request): RedirectResponse
    {
        $date = $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];
        abort_unless(Feriados::name(Carbon::parse($date)), 404);

        $existing = BloqueioAgenda::where('kind', 'open')->whereDate('date', $date)->first();

        if ($existing) {
            $existing->delete();

            return back()->with('status', 'Feriado fechado de novo.');
        }

        BloqueioAgenda::create(['kind' => 'open', 'date' => $date, 'reason' => Feriados::name(Carbon::parse($date))]);

        return back()->with('status', 'Feriado liberado: o site aceita agendamentos nesse dia.');
    }

    /** Agendamentos ativos que caem dentro do bloqueio (próximos 60 dias para os fixos). */
    private function conflicts(BloqueioAgenda $block): int
    {
        $days = $block->recurring
            ? collect(range(0, 60))->map(fn ($i) => today()->addDays($i))->filter(fn ($d) => $block->appliesTo($d))
            : collect([$block->date]);

        return $days->sum(function (Carbon $day) use ($block) {
            [$start, $end] = $block->isFullDay() ? [$day->copy()->startOfDay(), $day->copy()->endOfDay()] : $block->intervalOn($day);

            return Agendamento::query()->overlapping($start, $end)->count();
        });
    }
}
