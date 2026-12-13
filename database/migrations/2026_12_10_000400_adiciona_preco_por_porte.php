<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preço por porte: {"small": 6000, "medium": 8000, "large": null}; null = a definir.
        // Sem tabela (null), o serviço tem preço único em price_cents.
        Schema::table('services', function (Blueprint $table) {
            $table->json('size_prices')->nullable()->after('price_cents');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->string('vehicle_size', 10)->nullable()->after('vehicle_id');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn('vehicle_size'));
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn('size_prices'));
    }
};
