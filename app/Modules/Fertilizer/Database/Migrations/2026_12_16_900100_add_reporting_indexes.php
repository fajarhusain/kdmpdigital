<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farmer_allocations', function (Blueprint $table) {
            $table->index('verification_status', 'farmer_alloc_verif_idx');
        });

        Schema::table('fertilizer_distributions', function (Blueprint $table) {
            $table->index(['status', 'distributed_at'], 'fert_dist_status_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('farmer_allocations', function (Blueprint $table) {
            $table->dropIndex('farmer_alloc_verif_idx');
        });
        Schema::table('fertilizer_distributions', function (Blueprint $table) {
            $table->dropIndex('fert_dist_status_date_idx');
        });
    }
};
