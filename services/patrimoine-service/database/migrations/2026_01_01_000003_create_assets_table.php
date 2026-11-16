<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference')->unique(); // PAT-2026-00001
            $table->string('name');
            $table->string('type');                 // meuble, immeuble
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('serial_number')->nullable();
            $table->date('acquisition_date')->nullable();
            $table->decimal('acquisition_value', 15, 2)->nullable();
            $table->string('condition')->default('bon'); // bon, usage, abime, hors_service
            $table->string('status')->default('actif');  // actif, en_panne, reforme, perdu, sorti, archive
            $table->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('assigned_service')->nullable();        // service affectataire
            $table->uuid('responsible_user_uuid')->nullable();     // uuid dans auth-service (pas de FK)
            $table->string('responsible_name')->nullable();        // nom dénormalisé pour affichage hors ligne
            $table->string('qr_code')->nullable()->unique();       // payload du QR code
            $table->timestamp('last_inventory_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index('location_id');
            $table->index('responsible_user_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
