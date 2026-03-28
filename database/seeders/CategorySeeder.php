<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Top-level categories
        $papel = Category::create(['name' => 'Papel', 'parent_id' => null, 'path' => '1']);
        $embalagem = Category::create(['name' => 'Embalagem', 'parent_id' => null, 'path' => '2']);

        // Subcategories of Papel
        Category::create(['name' => 'Resmas',  'parent_id' => $papel->entity_id,    'path' => '1/3']);
        Category::create(['name' => 'Bobines', 'parent_id' => $papel->entity_id,    'path' => '1/4']);

        // Subcategories of Embalagem
        Category::create(['name' => 'Envelopes', 'parent_id' => $embalagem->entity_id, 'path' => '2/5']);
    }
}
