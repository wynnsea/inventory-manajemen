<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Orders can now be cancelled for real (kept with a reason) and stock movements can be
     * voided when entered by mistake, or partly returned through a linked stock-in movement.
     */
    public function up(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            $table->enum('status', ['ordered', 'received', 'cancelled'])->default('ordered')->change();
            $table->timestamp('cancelled_at')->nullable()->after('receipt_note');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable()->after('cancelled_by');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('returned_from_id')->nullable()->after('restock_order_id')->constrained('stock_movements')->nullOnDelete();
            $table->timestamp('voided_at')->nullable()->after('note');
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            $table->string('void_reason', 100)->nullable()->after('voided_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Fails while cancelled orders still exist; remove or restore them first.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('returned_from_id');
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['voided_at', 'void_reason']);
        });

        Schema::table('restock_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['cancelled_at', 'cancel_reason']);
            $table->enum('status', ['ordered', 'received'])->default('ordered')->change();
        });
    }
};
