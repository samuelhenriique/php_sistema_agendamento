<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAgendamento;
use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Despesa;
use App\Support\Dinheiro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Despesas do mês e o lucro (faturado com serviços concluídos − despesas). */
class DespesaController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->filled('mes') && preg_match('/^\d{4}-\d{2}$/', (string) $request->query('mes'))
            ? Carbon::createFromFormat('Y-m-d', $request->query('mes').'-01')->startOfMonth()
            : now()->startOfMonth();

        $expenses = Despesa::inMonth($month)->orderByDesc('spent_on')->orderByDesc('id')->get();
        $revenue = (int) Agendamento::where('status', StatusAgendamento::Completed)
            ->whereBetween('starts_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->sum('total_cents');
        $spent = (int) $expenses->sum('amount_cents');

        return view('admin.despesas.lista', [
            'month' => $month,
            'expenses' => $expenses,
            'revenue' => $revenue,
            'spent' => $spent,
            'profit' => $revenue - $spent,
            'byCategory' => $expenses->groupBy('category')->map->sum('amount_cents')->sortDesc(),
            'categories' => Despesa::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(array_keys(Despesa::CATEGORIES))],
            'amount' => ['required', 'regex:/^\d{1,7}([.,]\d{1,2})?$/'],
            'spent_on' => ['required', 'date_format:Y-m-d'],
        ], ['amount.regex' => 'Valor inválido. Use 120 ou 120,00.'], ['description' => 'descrição', 'category' => 'categoria', 'amount' => 'valor', 'spent_on' => 'data']);

        $expense = Despesa::create([
            'description' => $data['description'],
            'category' => $data['category'],
            'amount_cents' => Dinheiro::toCents($data['amount']),
            'spent_on' => $data['spent_on'],
        ]);

        return redirect()->route('admin.expenses.index', ['mes' => $expense->spent_on->format('Y-m')])
            ->with('status', "Despesa de {$expense->amountLabel()} lançada.");
    }

    public function destroy(Despesa $expense): RedirectResponse
    {
        $expense->delete();

        return back()->with('status', 'Despesa apagada.');
    }
}