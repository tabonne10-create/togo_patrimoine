<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Fan-out à l'écriture : une ligne par destinataire,
            // user_id non nullable — read_at est personnel.
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 100);          // ex: movement.created
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('link', 255)->nullable(); // chemin interne uniquement
            $table->string('dedupe_key', 64)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // Compteur de non-lus et liste par utilisateur.
            $table->index(['user_id', 'read_at']);
            // Fenêtre de déduplication (type + lien + destinataire).
            $table->index(['user_id', 'dedupe_key', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
