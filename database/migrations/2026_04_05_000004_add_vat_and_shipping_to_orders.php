<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // VAT fields (EU legal requirement)
            $table->decimal('subtotal', 10, 2)->default(0)->after('total');
            $table->decimal('vat_rate', 5, 2)->default(23.00)->after('subtotal');
            $table->decimal('vat_amount', 10, 2)->default(0)->after('vat_rate');

            // Shipping address (snapshot at time of order, independent of company address)
            $table->string('shipping_name')->nullable()->after('notes');
            $table->string('shipping_street')->nullable()->after('shipping_name');
            $table->string('shipping_city')->nullable()->after('shipping_street');
            $table->string('shipping_postcode')->nullable()->after('shipping_city');
            $table->string('shipping_country')->nullable()->after('shipping_postcode');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'subtotal',
                'vat_rate',
                'vat_amount',
                'shipping_name',
                'shipping_street',
                'shipping_city',
                'shipping_postcode',
                'shipping_country',
            ]);
        });
    }
};
