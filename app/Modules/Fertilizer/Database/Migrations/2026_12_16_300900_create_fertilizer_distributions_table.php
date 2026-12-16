<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fertilizer_distributions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('farmer_id')->constrained('farmers')->restrictOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->decimal('total', 15, 2)->default(0);
            $table->enum('status', ['selesai', 'dibatalkan'])->default('selesai')->index();
            $table->foreignId('distributed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('distributed_at')->index();
            $table->text('notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('fertilizer_distribution_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fertilizer_distribution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farmer_allocation_id')->constrained('farmer_allocations')->restrictOnDelete();
            $table->foreignId('fertilizer_id')->constrained('fertilizers')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fertilizer_distribution_items');
        Schema::dropIfExists('fertilizer_distributions');
    }
};
