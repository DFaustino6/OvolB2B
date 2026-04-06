<?php

namespace App\Models;

use App\Enums\OrderStatus as OrderStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    /** @var string[] */
    protected $fillable = [
        'customer_id',
        'status',
        'subtotal',
        'vat_rate',
        'vat_amount',
        'total',
        'notes',
        'shipping_name',
        'shipping_street',
        'shipping_city',
        'shipping_postcode',
        'shipping_country',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatusEnum::class,
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function orderStatus()
    {
        return $this->belongsTo(OrderStatus::class, 'status', 'status');
    }
}
