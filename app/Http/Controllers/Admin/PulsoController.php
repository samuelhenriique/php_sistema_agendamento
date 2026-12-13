<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Sinal leve que o painel consulta a cada minuto para saber se a agenda mudou. */
class PulsoController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $since = (int) $request->query('desde', 0);

        return response()->json([
            'sig' => Agendamento::pulseSignature(),
            'pending' => Agendamento::pendingCount(),
            'new' => $since > 0 ? Agendamento::where('id', '>', $since)->count() : 0,
        ])->header('Cache-Control', 'no-store');
    }
}
