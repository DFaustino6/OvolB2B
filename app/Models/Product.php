<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $primaryKey = 'entity_id';

    protected $fillable = [
        'sku',
        'name',
        'base_price',
        'qty',
        'is_in_stock',
        'is_active',
    ];

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_product', 'product_id', 'category_id', 'entity_id', 'entity_id');
    }

    public function priceItems()
    {
        return $this->hasMany(PriceListItem::class, 'product_id', 'entity_id');
    }

    public function gallery()
    {
        return $this->hasMany(ProductImage::class, 'product_id', 'entity_id')->orderBy('position');
    }
}
