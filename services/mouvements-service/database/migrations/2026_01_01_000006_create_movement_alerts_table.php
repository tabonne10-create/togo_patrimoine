<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movement_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('asset_uuid')->nullable();
            $table->foreignUuid('movement_id')->nullable()->constrained('movements')->nullOnDelete();
            $table->string('type');
            $table->string('severity')->default('info');
            $table->text('message');
            $table->timestamp('detected_at');
            $table->boolean('is_resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->uuid('resolved_by')->nullable();
            $table->timestamps();

            $table->index(['type', 'is_resolved']);
            $table->index('asset_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movement_alerts');
    }
};
