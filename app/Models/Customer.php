<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Customer extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_customer');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function company(): ?Company
    {
        return $this->relationLoaded('companies')
            ? $this->companies->first()
            : $this->companies()->first();
    }

    public function companyRoles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(CompanyRole::class, 'company_customer_roles', 'customer_id', 'role_id');
    }

    public function getNameAttribute(): string
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function isCompanyAdmin(int $companyId): bool
    {
        return $this->companies()->where('companies.id', $companyId)->wherePivot('customer_id', $this->id)
            ->whereExists(function ($q) use ($companyId) {
                $q->from('companies')->where('id', $companyId)->where('admin_customer_id', $this->id);
            })->exists();
    }

    public function hasPermission(int $companyId, string $permission): bool
    {
        return $this->companyRoles()
            ->whereHas('company', fn($q) => $q->where('id', $companyId))
            ->whereHas('permissions', fn($q) => $q->where('permission', $permission))
            ->exists();
    }
}
