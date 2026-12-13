<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\WebPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Liga/desliga as notificações de novo agendamento neste aparelho. */
class PushController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
            'device' => ['nullable', 'string', 'max:120'],
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashFor($data['endpoint'])],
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
        PushSubscription::where('endpoint_hash', PushSubscription::hashFor($data['endpoint']))->delete();

        return response()->json(['ok' => true]);
    }

    public function test(WebPush $push): JsonResponse
    {
        $sent = $push->notify('Notificações ligadas ✓', 'É assim que você vai saber de cada novo agendamento.', route('admin.dashboard'), 'teste');

        return response()->json(['sent' => $sent]);
    }
}
