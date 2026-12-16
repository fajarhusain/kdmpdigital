<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lpg_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lpg_product_id')->constrained('lpg_products')->restrictOnDelete();
            $table->enum('type', ['masuk', 'keluar', 'koreksi']);
            $table->unsignedInteger('quantity');
            $table->integer('balance_after');
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['lpg_product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lpg_stock_movements');
    }
};
