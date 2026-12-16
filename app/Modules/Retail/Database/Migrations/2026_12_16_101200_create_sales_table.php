<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->string('idempotency_key', 100)->unique();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->enum('status', ['selesai', 'dibatalkan', 'retur_sebagian', 'retur'])->default('selesai')->index();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_total', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_total', 15, 2)->default(0);
            $table->decimal('change_total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('sold_at')->useCurrent()->index();
            $table->timestamps();

            $table->index(['sold_at', 'warehouse_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
