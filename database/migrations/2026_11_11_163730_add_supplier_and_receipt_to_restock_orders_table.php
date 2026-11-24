<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * supplier_name is a snapshot so the history keeps the sender even if the supplier is renamed or deleted.
     */
    public function up(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            $table->string('supplier_name', 150)->nullable()->after('item_id');
            $table->string('receipt_photo_path')->nullable()->after('received_at');
            $table->string('receipt_note')->nullable()->after('receipt_photo_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            $table->dropColumn(['supplier_name', 'receipt_photo_path', 'receipt_note']);
        });
    }
};
