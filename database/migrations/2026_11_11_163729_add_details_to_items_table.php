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
            $table->string('sku', 30)->nullable()->unique()->after('id');
            $table->foreignId('supplier_id')->nullable()->after('category_id')->constrained('suppliers')->nullOnDelete();
            $table->unsignedBigInteger('default_unit_price')->nullable()->after('min_stock');
            $table->string('storage_location', 100)->nullable()->after('default_unit_price');
            $table->string('notes')->nullable()->after('storage_location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropUnique(['sku']);
            $table->dropColumn(['sku', 'default_unit_price', 'storage_location', 'notes']);
        });
    }
};
