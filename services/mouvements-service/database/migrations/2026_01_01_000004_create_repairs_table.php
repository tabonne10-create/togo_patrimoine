<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repairs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('movement_id')->unique()->constrained('movements')->cascadeOnDelete();
            $table->uuid('asset_uuid');
            $table->text('description');
            $table->timestamp('reported_at');
            $table->decimal('cost', 15, 2)->nullable();       // coût de la réparation (FCFA)
            $table->timestamp('returned_at')->nullable();      // null = toujours en réparation
            $table->string('return_condition', 50)->nullable(); // bon, usage, abime, hors_service
            $table->timestamps();

            $table->index(['asset_uuid', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repairs');
    }
};
