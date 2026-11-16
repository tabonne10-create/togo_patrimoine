<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('event_type'); // creation, modification, affectation, transfert, etat, localisation, inventaire, document, alerte
            $table->string('description')->nullable();
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->uuid('performed_by')->nullable();       // uuid utilisateur (auth-service)
            $table->string('performed_by_name')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_histories');
    }
};
