<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lpg_distributions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('registration_id')->constrained('lpg_registrations')->restrictOnDelete();
            $table->foreignId('lpg_product_id')->constrained('lpg_products')->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('total', 15, 2);
            $table->string('idempotency_key', 100)->unique();
            $table->enum('status', ['selesai', 'dibatalkan'])->default('selesai')->index();
            $table->foreignId('distributed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('distributed_at')->index();
            $table->text('notes')->nullable();
            $table->string('proof_path')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['registration_id', 'distributed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lpg_distributions');
    }
};
