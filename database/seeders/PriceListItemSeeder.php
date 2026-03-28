<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PriceListItem;
use App\Models\Product;
use App\Models\CustomerGroup;

class PriceListItemSeeder extends Seeder
{
    public function run(): void
    {
        $standard = CustomerGroup::where('code', 'STANDARD')->first();
        $gold     = CustomerGroup::where('code', 'GOLD')->first();

        $prices = [
            // [sku, standard_price, gold_price]
            ['RESMA-A4-500', 4.50,  3.80],
            ['RESMA-A4-250', 2.50,  2.00],
            ['BOB-TERM-80',  3.20,  2.70],
            ['BOB-TERM-57',  2.80,  2.30],
            ['ENV-C4',       6.00,  5.00],
            ['ENV-DL',       4.00,  3.30],
        ];

        foreach ($prices as [$sku, $standardPrice, $goldPrice]) {
            $product = Product::where('sku', $sku)->first();

            PriceListItem::create([
                'product_id'        => $product->entity_id,
                'customer_group_id' => $standard->id,
                'price'             => $standardPrice,
            ]);

            PriceListItem::create([
                'product_id'        => $product->entity_id,
                'customer_group_id' => $gold->id,
                'price'             => $goldPrice,
            ]);
        }
    }
}
