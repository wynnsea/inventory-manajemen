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
     * Orders can arrive in several deliveries: each receipt is a stock movement carrying its own
     * photo and note, and the order tracks how much has arrived so far.
     */
    public function up(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            $table->unsignedInteger('qty_received')->default(0)->after('qty_ordered');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('receipt_photo_path')->nullable()->after('note');
            $table->string('receipt_note')->nullable()->after('receipt_photo_path');
        });

        DB::table('restock_orders')->where('status', 'received')->update(['qty_received' => DB::raw('qty_ordered')]);
        DB::table('stock_movements')
            ->whereNotNull('restock_order_id')
            ->whereNull('voided_at')
            ->update([
                'receipt_photo_path' => DB::raw('(select receipt_photo_path from restock_orders where restock_orders.id = stock_movements.restock_order_id)'),
                'receipt_note' => DB::raw('(select receipt_note from restock_orders where restock_orders.id = stock_movements.restock_order_id)'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn(['receipt_photo_path', 'receipt_note']);
        });

        Schema::table('restock_orders', function (Blueprint $table) {
            $table->dropColumn('qty_received');
        });
    }
};
