<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Orders: most common query patterns
        Schema::table('orders', function (Blueprint $table) {
            $table->index('customer_id');
            $table->index('status');
            $table->index(['customer_id', 'status']);
        });

        // Products: catalog filters
        Schema::table('products', function (Blueprint $table) {
            $table->index('is_in_stock');
            $table->index('name');
        });

        // Order items: order detail loads
        Schema::table('order_items', function (Blueprint $table) {
            $table->index('order_id');
            $table->index('product_id');
        });

        // Order status history: timeline queries
        Schema::table('order_status_history', function (Blueprint $table) {
            $table->index('order_id');
        });

        // Company customer pivot: lookups in both directions
        Schema::table('company_customer', function (Blueprint $table) {
            $table->index('company_id');
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['customer_id', 'status']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['is_in_stock']);
            $table->dropIndex(['name']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['order_id']);
            $table->dropIndex(['product_id']);
        });

        Schema::table('order_status_history', function (Blueprint $table) {
            $table->dropIndex(['order_id']);
        });

        Schema::table('company_customer', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['customer_id']);
        });
    }
};
