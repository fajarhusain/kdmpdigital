<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('relation', 30);
            $table->boolean('is_dependent')->default(false);
            $table->timestamps();

            $table->unique(['family_id', 'person_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_members');
    }
};
