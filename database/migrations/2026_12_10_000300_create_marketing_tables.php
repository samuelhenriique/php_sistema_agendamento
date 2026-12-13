<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Leva e traz: bairros atendidos e taxa de cada um.
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('fee_cents');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->boolean('pickup')->default(false)->after('payment_method');
            $table->foreignId('delivery_zone_id')->nullable()->after('pickup')->constrained()->nullOnDelete();
            $table->unsignedInteger('delivery_fee_cents')->default(0)->after('delivery_zone_id');
        });

        // Galeria de antes e depois.
        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('before_path');
            $table->string('after_path');
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Depoimentos de clientes (copiados do Google/Instagram pelo dono).
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('author');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('body');
            $table->string('source', 20)->default('google');
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('gallery_items');

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_zone_id');
            $table->dropColumn(['pickup', 'delivery_fee_cents']);
        });

        Schema::dropIfExists('delivery_zones');
    }
};
