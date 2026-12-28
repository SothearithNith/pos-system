<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'slug', 'name_en', 'name_kh', 'price_monthly',
        'max_branches', 'max_users', 'max_products', 'is_active',
    ];

    protected $casts = ['price_monthly' => 'decimal:2', 'is_active' => 'boolean'];

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}
