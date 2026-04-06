<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'nif',
        'street',
        'city',
        'postcode',
        'telephone',
        'country_id',
        'customer_group_id',
        'status',
        'admin_customer_id',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function credit(): HasOne
    {
        return $this->hasOne(CompanyCredit::class);
    }

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'company_customer');
    }

    public function adminCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'admin_customer_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(CompanyRole::class);
    }
}
