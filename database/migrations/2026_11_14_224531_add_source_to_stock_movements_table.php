<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tags where each movement came from (manual, order, return, opname, initial) so the
     * history can label it and the usage forecast can count only real consumption.
     */
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('type')->index();
        });

        DB::table('stock_movements')->whereNotNull('restock_order_id')->update(['source' => 'order']);
        DB::table('stock_movements')->whereNotNull('returned_from_id')->update(['source' => 'return']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
