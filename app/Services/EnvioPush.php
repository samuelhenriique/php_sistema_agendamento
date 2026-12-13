<?php

namespace App\Services;

use App\Models\InscricaoPush;
use App\Models\Configuracao;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush as Sender;
use RuntimeException;
use Throwable;

/**
 * Notificação no celular do dono (Web Push), sem serviço pago: o próprio
 * navegador entrega. As chaves (VAPID) são geradas uma vez e ficam no banco.
 */
class EnvioPush
{
    /** @return array{publicKey: string, privateKey: string} */
    public function keys(): array
    {
        $keys = Configuracao::get('vapid');

        if (! $keys) {
            $keys = $this->generateKeys();
            Configuracao::put('vapid', $keys);
        }

        return $keys;
    }

    public function publicKey(): string
    {
        return $this->keys()['publicKey'];
    }

    /** Envia para todos os aparelhos inscritos. Retorna quantos receberam. */
    public function notify(string $title, string $body, ?string $url = null, ?string $tag = null): int
    {
        $subscriptions = InscricaoPush::all();

        if ($subscriptions->isEmpty()) {
            return 0;
        }

        try {
            $sender = new Sender(['VAPID' => $this->keys() + ['subject' => config('app.url') ?: 'mailto:contato@example.com']]);
            $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url ?? route('admin.dashboard'), 'tag' => $tag], JSON_UNESCAPED_UNICODE);

            foreach ($subscriptions as $s) {
                $sender->queueNotification(Subscription::create([
                    'endpoint' => $s->endpoint,
                    'publicKey' => $s->public_key,
                    'authToken' => $s->auth_token,
                    'contentEncoding' => 'aes128gcm',
                ]), $payload, ['TTL' => 3600, 'urgency' => 'high']);
            }

            $sent = 0;
            foreach ($sender->flush() as $report) {
                if ($report->isSuccess()) {
                    $sent++;
                } elseif ($report->isSubscriptionExpired()) {
                    // Aparelho desinstalou/bloqueou: some da lista.
                    InscricaoPush::where('endpoint_hash', InscricaoPush::hashFor($report->getEndpoint()))->delete();
                } else {
                    Log::warning('Falha ao enviar notificação', ['reason' => $report->getReason()]);
                }
            }

            return $sent;
        } catch (Throwable $e) {
            Log::error('Falha ao enviar notificações', ['error' => $e->getMessage()]);

            return 0;
        }
    }

    /** @return array{publicKey: string, privateKey: string} */
    private function generateKeys(): array
    {
        $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        // No Windows o PHP nem sempre acha o openssl.cnf sozinho.
        if (is_file($cnf = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf')) {
            $options['config'] = $cnf;
        }

        $key = openssl_pkey_new($options);
        $ec = $key ? openssl_pkey_get_details($key)['ec'] ?? null : null;

        if (! $ec) {
            throw new RuntimeException('Não foi possível gerar as chaves de notificação.');
        }

        $pad = fn (string $bin) => str_pad($bin, 32, "\0", STR_PAD_LEFT);
        $b64 = fn (string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

        return [
            'publicKey' => $b64("\x04".$pad($ec['x']).$pad($ec['y'])),
            'privateKey' => $b64($pad($ec['d'])),
        ];
    }
}
