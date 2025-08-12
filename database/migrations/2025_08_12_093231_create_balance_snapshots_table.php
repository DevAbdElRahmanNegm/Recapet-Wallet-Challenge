<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('balance_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->onDelete('cascade');
            $table->bigInteger('balance_cents');
            $table->date('snapshot_date');
            $table->enum('type', ['daily', 'weekly', 'monthly', 'manual'])->default('daily');
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->unique(['wallet_id', 'snapshot_date', 'type']);
            $table->index(['wallet_id', 'snapshot_date']);
            $table->index(['snapshot_date', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balance_snapshots');
    }
};
