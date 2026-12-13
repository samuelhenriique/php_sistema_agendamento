<?php

namespace App\Support;

use App\Models\Configuracao;

/**
 * Configurações do negócio editáveis pelo painel. Ficam no banco (chave
 * "business") e, a cada requisição, sobrepõem os valores de config/negocio.php.
 */
class ConfiguracoesNegocio
{
    /** Campo do formulário => caminho em config(). */
    public const FIELDS = [
        'whatsapp' => 'negocio.whatsapp',
        'instagram' => 'negocio.instagram',
        'address' => 'negocio.address',
        'city' => 'negocio.city',
        'google_url' => 'negocio.google_url',
        'notify_email' => 'negocio.notify_email',
        'pix_key' => 'negocio.pix.key',
        'pix_name' => 'negocio.pix.name',
        'pix_city' => 'negocio.pix.city',
        'hours' => 'negocio.hours',
        'last_start' => 'negocio.last_start',
        'capacity' => 'negocio.capacity',
        'slot_interval' => 'negocio.slot_interval',
        'min_notice' => 'negocio.min_notice',
        'max_days_ahead' => 'negocio.max_days_ahead',
        'cancel_notice' => 'negocio.cancel_notice',
    ];

    public static function apply(): void
    {
        Configuracao::flushCache();

        foreach ((array) Configuracao::get('business', []) as $field => $value) {
            if (isset(self::FIELDS[$field])) {
                config([self::FIELDS[$field] => $value]);
            }
        }
    }

    /** Valores atuais (banco ou, se nunca salvos, os do arquivo de configuração). */
    public static function current(): array
    {
        return collect(self::FIELDS)->map(fn (string $path) => config($path))->all();
    }

    public static function save(array $values): void
    {
        $values = array_intersect_key($values, self::FIELDS);
        Configuracao::put('business', array_merge((array) Configuracao::get('business', []), $values));
        self::apply();
    }
}
