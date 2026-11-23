<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotence des anomalies hors ligne : chaque signalement issu de
 * l'outbox navigateur porte un client_ref uuid unique. Une violation
 * de contrainte signifie « déjà synchronisé », jamais une 500.
 *
 * À exécuter manuellement sur inventaire_db.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_discrepancies', function (Blueprint $table) {
            $table->uuid('client_ref')->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_discrepancies', function (Blueprint $table) {
            $table->dropUnique(['client_ref']);
            $table->dropColumn('client_ref');
        });
    }
};
