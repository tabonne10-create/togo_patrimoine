<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('type');      // non_localise, inventaire_retard, pannes_frequentes, sans_responsable, sans_document, a_reformer
            $table->string('severity')->default('warning'); // info, warning, critical
            $table->string('message');
            $table->boolean('is_resolved')->default(false);
            $table->timestamp('detected_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->uuid('resolved_by')->nullable();
            $table->string('resolved_by_name')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'type', 'is_resolved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_alerts');
    }
};
