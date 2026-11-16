<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_discrepancies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('inventory_campaigns')->cascadeOnDelete();
            $table->foreignUuid('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->uuid('asset_uuid')->nullable();          // référence patrimoine-service
            $table->string('type');                          // manquant, endommage, localisation_douteuse, hors_campagne, doublon
            $table->text('description')->nullable();
            $table->string('status')->default('ouvert');     // ouvert, en_cours, resolu, clos
            $table->uuid('reported_by')->nullable();
            $table->string('reported_by_name')->nullable();
            $table->uuid('resolved_by')->nullable();
            $table->string('resolved_by_name')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status', 'type']);
            $table->index('asset_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_discrepancies');
    }
};
