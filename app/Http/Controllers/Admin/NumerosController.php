<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Numeros;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NumerosController extends Controller
{
    /** Períodos do ranking de serviços (dias => rótulo). */
    public const PERIODS = [30 => '30 dias', 90 => '3 meses', 365 => '12 meses'];

    public function __invoke(Request $request, Numeros $insights): View
    {
        $period = (int) $request->query('periodo', 90);
        $period = array_key_exists($period, self::PERIODS) ? $period : 90;

        return view('admin.numeros', [
            'revenue' => $insights->revenue(),
            'monthExpenses' => (int) \App\Models\Despesa::inMonth(now())->sum('amount_cents'),
            'weekly' => $insights->weekly(),
            'topServices' => $insights->topServices($period),
            'period' => $period,
            'periods' => self::PERIODS,
            'lapsed' => $insights->lapsedCustomers(config('negocio.lapsed_after_days', 60)),
            'lapsedDays' => config('negocio.lapsed_after_days', 60),
        ]);
    }
}
