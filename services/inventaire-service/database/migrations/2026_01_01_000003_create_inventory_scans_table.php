<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_scans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->nullable()->constrained('inventory_campaigns')->nullOnDelete();
            $table->string('client_ref')->nullable();        // uuid généré par l'appareil (idempotence hors ligne)
            $table->uuid('asset_uuid')->nullable();          // résolu via patrimoine (null si inconnu)
            $table->string('qr_code')->nullable();           // contenu brut du QR scanné
            $table->string('result')->default('inconnu');    // trouve, absent, inconnu
            $table->timestamp('scanned_at');                 // heure réelle du scan (terrain)
            $table->timestamp('synced_at')->nullable();      // heure de réception serveur (sync hors ligne)
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->uuid('scanned_by')->nullable();
            $table->string('scanned_by_name')->nullable();
            $table->string('device_id')->nullable();         // identifiant de l'appareil Android
            $table->string('source')->default('live');       // live ou offline
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('client_ref');                   // déduplication des syncs hors ligne
            $table->index(['campaign_id', 'scanned_at']);
            $table->index('asset_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_scans');
    }
};
