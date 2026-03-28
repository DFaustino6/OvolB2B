<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $papel    = Category::where('name', 'Papel')->first();
        $embalagem = Category::where('name', 'Embalagem')->first();
        $resmas   = Category::where('name', 'Resmas')->first();
        $bobines  = Category::where('name', 'Bobines')->first();
        $envelopes = Category::where('name', 'Envelopes')->first();

        $products = [
            ['sku' => 'RESMA-A4-500', 'name' => 'Resma A4 500 Folhas', 'base_price' => 4.00, 'qty' => 200, 'categories' => [$papel->entity_id, $resmas->entity_id]],
            ['sku' => 'RESMA-A4-250', 'name' => 'Resma A4 250 Folhas', 'base_price' => 2.20, 'qty' => 150, 'categories' => [$papel->entity_id, $resmas->entity_id]],
            ['sku' => 'BOB-TERM-80',  'name' => 'Bobine Térmica 80mm', 'base_price' => 2.90, 'qty' => 300, 'categories' => [$papel->entity_id, $bobines->entity_id]],
            ['sku' => 'BOB-TERM-57',  'name' => 'Bobine Térmica 57mm', 'base_price' => 2.50, 'qty' => 300, 'categories' => [$papel->entity_id, $bobines->entity_id]],
            ['sku' => 'ENV-C4',       'name' => 'Envelope C4',         'base_price' => 5.50, 'qty' => 500, 'categories' => [$embalagem->entity_id, $envelopes->entity_id]],
            ['sku' => 'ENV-DL',       'name' => 'Envelope DL',         'base_price' => 3.90, 'qty' => 500, 'categories' => [$embalagem->entity_id, $envelopes->entity_id]],
        ];

        foreach ($products as $data) {
            $product = Product::create([
                'sku'         => $data['sku'],
                'name'        => $data['name'],
                'base_price'  => $data['base_price'],
                'qty'         => $data['qty'],
                'is_in_stock' => $data['qty'] > 0,
            ]);

            $product->categories()->attach($data['categories']);
        }
    }
}
