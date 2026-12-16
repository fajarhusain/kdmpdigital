<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lpg_products', function (Blueprint $table) {
            $table->decimal('cost_price', 15, 2)->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('lpg_products', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });
    }
};
