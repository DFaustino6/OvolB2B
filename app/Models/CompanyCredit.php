<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyCredit extends Model
{
    protected $table = 'company_credit';

    protected $fillable = [
        'company_id',
        'credit_limit',
        'balance',
        'payment_days',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function canCover(float $amount): bool
    {
        return ($this->credit_limit - $this->balance) >= $amount;
    }
}
