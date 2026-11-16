<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('write_offs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('movement_id')->unique()->constrained('movements')->cascadeOnDelete();
            $table->uuid('asset_uuid');
            $table->string('writeoff_type', 50);              // reforme, cession, destruction, perte, sortie_definitive
            $table->string('decision_reference')->nullable();  // n° de décision administrative
            $table->date('effective_date')->nullable();
            $table->uuid('decided_by')->nullable();            // uuid décideur (auth-service)
            $table->string('decided_by_name')->nullable();
            $table->timestamps();

            $table->index(['asset_uuid', 'writeoff_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('write_offs');
    }
};
