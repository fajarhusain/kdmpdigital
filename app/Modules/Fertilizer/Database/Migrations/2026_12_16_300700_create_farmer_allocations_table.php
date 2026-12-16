<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farmer_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allocation_period_id')->constrained('allocation_periods')->restrictOnDelete();
            $table->foreignId('farmer_id')->constrained('farmers')->restrictOnDelete();
            $table->foreignId('fertilizer_id')->constrained('fertilizers')->restrictOnDelete();
            $table->decimal('allocated_quantity', 12, 3);
            $table->decimal('redeemed_quantity', 12, 3)->default(0);
            $table->string('reference_number', 100)->nullable();
            $table->string('source', 100)->nullable();
            $table->enum('verification_status', ['menunggu', 'terverifikasi', 'ditolak'])->default('menunggu')->index();
            $table->foreignId('import_batch_id')->nullable()->index();
            $table->timestamps();

            $table->unique(['allocation_period_id', 'farmer_id', 'fertilizer_id'], 'farmer_alloc_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farmer_allocations');
    }
};
