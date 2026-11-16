<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('inventory_campaigns')->cascadeOnDelete();
            $table->uuid('asset_uuid');                    // référence patrimoine-service (pas de FK)
            $table->string('asset_reference')->nullable();  // cache : référence métier du bien
            $table->string('asset_name')->nullable();       // cache : nom du bien
            $table->string('expected_service')->nullable(); // service attendu
            $table->string('status')->default('en_attente'); // en_attente, present, absent, endommage, non_concerne
            $table->timestamp('scanned_at')->nullable();
            $table->uuid('scanned_by')->nullable();
            $table->string('scanned_by_name')->nullable();
            $table->decimal('latitude', 10, 7)->nullable(); // GPS du scan
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'asset_uuid']);
            $table->index('asset_uuid');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
