<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('asset_uuid');                    // référence patrimoine-service (pas de FK)
            $table->foreignUuid('movement_type_id')->constrained('movement_types')->restrictOnDelete();
            $table->string('origin_service')->nullable();
            $table->string('destination_service')->nullable();
            $table->text('motif');                          // obligatoire : traçabilité des décisions
            $table->timestamp('movement_date');
            $table->string('region', 50)->nullable();      // région du bien (filtrage responsable régional)
            $table->string('status')->default('en_attente'); // en_attente, valide, rejete, confirme
            $table->text('comment')->nullable();

            // Demandeur / valideur / confirmant (uuid depuis auth-service, pas de FK)
            $table->uuid('requested_by')->nullable();
            $table->string('requested_by_name')->nullable();
            $table->uuid('validated_by')->nullable();
            $table->string('validated_by_name')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->uuid('confirmed_by')->nullable();
            $table->string('confirmed_by_name')->nullable();
            $table->timestamp('confirmed_at')->nullable();

            $table->timestamps();

            $table->index('asset_uuid');
            $table->index('status');
            $table->index('movement_date');
            $table->index('region');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movements');
    }
};
