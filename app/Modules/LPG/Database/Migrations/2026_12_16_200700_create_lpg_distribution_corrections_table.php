<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lpg_distribution_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lpg_distribution_id')->constrained('lpg_distributions')->restrictOnDelete();
            $table->string('action', 30);
            $table->string('reason');
            $table->json('data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lpg_distribution_corrections');
    }
};
