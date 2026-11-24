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
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->timestamp('expiry_cleared_at')->nullable()->after('expires_at');
            $table->foreignId('expiry_cleared_by')->nullable()->after('expiry_cleared_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('expiry_cleared_by');
            $table->dropColumn('expiry_cleared_at');
        });
    }
};
