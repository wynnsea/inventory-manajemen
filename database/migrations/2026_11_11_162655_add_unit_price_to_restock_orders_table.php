<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Nullable so orders created before prices were tracked stay valid; new orders require it.
     */
    public function up(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_price')->nullable()->after('qty_ordered');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            $table->dropColumn('unit_price');
        });
    }
};
