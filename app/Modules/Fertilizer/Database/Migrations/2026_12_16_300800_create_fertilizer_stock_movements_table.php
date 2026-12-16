<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fertilizer_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fertilizer_id')->constrained('fertilizers')->restrictOnDelete();
            $table->enum('type', ['masuk', 'keluar', 'koreksi']);
            $table->decimal('quantity', 12, 3);
            $table->decimal('balance_after', 12, 3);
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['fertilizer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fertilizer_stock_movements');
    }
};
