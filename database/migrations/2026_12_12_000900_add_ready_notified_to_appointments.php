<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quando o dono avisou pelo WhatsApp que o carro está pronto.
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('ready_notified_at')->nullable()->after('customer_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('ready_notified_at');
        });
    }
};
