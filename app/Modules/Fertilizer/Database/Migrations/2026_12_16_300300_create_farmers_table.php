<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farmers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained('people')->restrictOnDelete();
            $table->foreignId('farmer_group_id')->nullable()->constrained('farmer_groups')->nullOnDelete();
            $table->string('registration_number', 50)->nullable()->unique();
            $table->string('erdkk_reference', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->enum('verification_status', ['menunggu', 'terverifikasi', 'ditolak'])->default('menunggu')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farmers');
    }
};
