<?php

namespace App\Providers;

use App\Support\ConfiguracoesNegocio;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Horários, contato e Pix editados pelo painel (Configurações).
        ConfiguracoesNegocio::apply();
    }
}
