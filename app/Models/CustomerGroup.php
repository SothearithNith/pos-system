<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerGroup extends Model
{
    use BelongsToClient,LogsActivity;

    protected $fillable = [
        'client_id',
        'name_en',
        'name_kh',
        'discount_type',
        'discount_value',
        'min_total_spent',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'min_total_spent' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }
    public function discounts(): HasMany
    {
        return $this->hasMany(Discount::class, 'customer_group_id');
    }
}
