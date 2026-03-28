<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceListItem extends Model
{
    protected $fillable = [
        'product_id',
        'customer_group_id',
        'price',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'entity_id');
    }

    public function customerGroup()
    {
        return $this->belongsTo(CustomerGroup::class);
    }
}
