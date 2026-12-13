<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Configurações do negócio editáveis pelo painel. Ficam no banco (chave
 * "business") e, a cada requisição, sobrepõem os valores de config/business.php.
 */
class BusinessSettings
{
    /** Campo do formulário => caminho em config(). */
    public const FIELDS = [
        'whatsapp' => 'business.whatsapp',
        'instagram' => 'business.instagram',
        'address' => 'business.address',
        'city' => 'business.city',
        'google_url' => 'business.google_url',
        'notify_email' => 'business.notify_email',
        'pix_key' => 'business.pix.key',
        'pix_name' => 'business.pix.name',
        'pix_city' => 'business.pix.city',
        'hours' => 'business.hours',
        'capacity' => 'business.capacity',
        'slot_interval' => 'business.slot_interval',
        'min_notice' => 'business.min_notice',
        'max_days_ahead' => 'business.max_days_ahead',
        'cancel_notice' => 'business.cancel_notice',
    ];

    public static function apply(): void
    {
        Setting::flushCache();

        foreach ((array) Setting::get('business', []) as $field => $value) {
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
        Setting::put('business', array_merge((array) Setting::get('business', []), $values));
        self::apply();
    }
}
