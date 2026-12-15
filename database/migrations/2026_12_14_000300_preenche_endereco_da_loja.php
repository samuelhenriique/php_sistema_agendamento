<?php

use App\Models\Configuracao;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Endereço e link do Google da loja. Se as configurações já foram salvas pelo painel com esses
     * campos vazios, o vazio passaria por cima do padrão: preenche só o que estiver vazio.
     */
    private const VALORES = [
        'address' => 'R. Antônio Rossi, 99 - Vila Zuleima',
        'city' => 'Criciúma - SC',
        'google_url' => 'https://maps.app.goo.gl/j7KDZ6GHHHiuAsPb8',
    ];

    public function up(): void
    {
        Configuracao::flushCache();
        $business = Configuracao::get('business');

        if (! is_array($business)) {
            return; // nunca salvo pelo painel: vale o padrão do config/negocio.php
        }

        foreach (self::VALORES as $field => $value) {
            if (array_key_exists($field, $business) && blank($business[$field])) {
                $business[$field] = $value;
            }
        }

        Configuracao::put('business', $business);
    }

    public function down(): void
    {
        // Não apaga o endereço de volta.
    }
};
