<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Parte secreta do link da página do cliente: /agendamento/1042-k7q9xp (o "código" antigo continua abrindo a página).
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('token', 12)->nullable()->after('code');
        });

        DB::table('appointments')->whereNull('token')->orderBy('id')->each(function ($row) {
            DB::table('appointments')->where('id', $row->id)->update(['token' => \App\Models\Agendamento::newToken()]);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->unique('token');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique(['token']);
            $table->dropColumn('token');
        });
    }
};
