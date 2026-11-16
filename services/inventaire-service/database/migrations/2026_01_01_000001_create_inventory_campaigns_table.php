<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('region', 50)->nullable();   // maritime, plateaux, centrale, kara, savanes, ou null = national
            $table->string('status')->default('brouillon'); // brouillon, en_cours, terminee, cloturee
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->uuid('created_by')->nullable();
            $table->string('created_by_name')->nullable();
            $table->uuid('validated_by')->nullable();
            $table->string('validated_by_name')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'region']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_campaigns');
    }
};
