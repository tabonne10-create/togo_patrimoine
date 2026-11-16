<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('movement_id')->unique()->constrained('movements')->cascadeOnDelete();
            $table->uuid('asset_uuid');
            $table->string('from_service')->nullable();
            $table->string('to_service');
            $table->timestamp('assigned_at');
            $table->timestamp('confirmed_at')->nullable(); // confirmation d'arrivée du bien
            $table->timestamps();

            $table->index('asset_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
