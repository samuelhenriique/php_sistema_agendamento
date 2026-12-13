<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InscricaoPush;
use App\Services\EnvioPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Liga/desliga as notificações de novo agendamento neste aparelho. */
class NotificacaoController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
            'device' => ['nullable', 'string', 'max:120'],
        ]);

        InscricaoPush::updateOrCreate(
            ['endpoint_hash' => InscricaoPush::hashFor($data['endpoint'])],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'device' => $data['device'] ?? null,
            ],
        );

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:1000']]);
        InscricaoPush::where('endpoint_hash', InscricaoPush::hashFor($data['endpoint']))->delete();

        return response()->json(['ok' => true]);
    }

    public function test(EnvioPush $push): JsonResponse
    {
        $sent = $push->notify('Notificações ligadas ✓', 'É assim que você vai saber de cada novo agendamento.', route('admin.dashboard'), 'teste');

        return response()->json(['sent' => $sent]);
    }
}
