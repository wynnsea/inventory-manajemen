<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->foreignId('updated_by')->nullable()->after('needs_manual_order')->constrained('users')->nullOnDelete();
        });

        Schema::table('restock_orders', function (Blueprint $table) {
            $table->foreignId('ordered_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->after('ordered_by')->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable()->after('received_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('restock_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ordered_by');
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn('received_at');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
        });
    }
};
