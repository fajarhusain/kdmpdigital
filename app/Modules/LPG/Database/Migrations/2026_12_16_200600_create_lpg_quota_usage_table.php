<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lpg_quota_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->foreignId('lpg_distribution_id')->unique()->constrained('lpg_distributions')->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->date('window_start');
            $table->date('window_end');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['family_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lpg_quota_usage');
    }
};
