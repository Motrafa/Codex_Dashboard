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
        Schema::table('products', function (Blueprint $table) {
            $table->integer('sales_count')->default(0)->after('stock_quantity');
            $table->decimal('discount_percent', 5, 2)->default(0)->after('price');
            $table->boolean('is_on_sale')->default(false)->after('discount_percent');
            $table->timestamp('sale_ends_at')->nullable()->after('is_on_sale');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'sales_count',
                'discount_percent',
                'is_on_sale',
                'sale_ends_at'
            ]);
        });
    }
};