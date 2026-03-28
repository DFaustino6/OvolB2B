<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $primaryKey = 'entity_id';

    protected $fillable = [
        'name',
        'parent_id',
        'path',
    ];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id', 'entity_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id', 'entity_id');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'category_product', 'category_id', 'product_id', 'entity_id', 'entity_id');
    }
}
