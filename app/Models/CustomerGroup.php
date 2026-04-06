<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerGroup extends Model
{
    public $timestamps = false;

    protected $fillable = ['code'];

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function companies()
    {
        return $this->hasMany(\App\Models\Company::class);
    }
}
