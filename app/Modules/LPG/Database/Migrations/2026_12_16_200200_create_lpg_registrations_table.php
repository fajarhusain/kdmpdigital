<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lpg_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('person_id')->constrained('people')->restrictOnDelete();
            $table->foreignId('family_id')->constrained('families')->restrictOnDelete();
            $table->string('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->enum('status', ['menunggu_verifikasi', 'terverifikasi', 'ditolak'])->default('menunggu_verifikasi')->index();
            $table->timestamp('submitted_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('person_id');
            $table->unique('family_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lpg_registrations');
    }
};
