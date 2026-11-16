<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->string('type')->default('autre');      // photo, facture, contrat, pv, garantie, justificatif, autre
            $table->text('description')->nullable();
            $table->uuid('asset_uuid')->nullable()->index(); // bien concerné (patrimoine-service)
            $table->string('asset_reference')->nullable();   // cache : référence métier du bien
            $table->string('asset_name')->nullable();        // cache : nom du bien
            $table->string('region', 50)->nullable();       // cache : région du bien (filtrage régional)
            $table->string('reference_type', 30)->nullable(); // asset | campaign | movement
            $table->uuid('reference_uuid')->nullable()->index();
            $table->string('file_path');                    // storage/app/documents/...
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size')->default(0); // octets
            $table->string('checksum', 64)->nullable();     // sha256
            $table->uuid('uploaded_by')->nullable();
            $table->string('uploaded_by_name')->nullable();
            $table->string('status')->default('actif');     // actif, archive
            $table->date('expires_at')->nullable();         // fin de validité (garantie, contrat…)
            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
