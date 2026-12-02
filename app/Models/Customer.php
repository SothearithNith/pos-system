<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    use BelongsToClient; 
    protected $fillable = [
        'client_id',
        'customer_group_id',
        'code',
        'name_en',
        'name_kh',
        'phone',
        'email',
        'address',
        'birthday',
        'note',
        'discount_type',
        'discount_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'birthday' => 'date:Y-m-d',
            'discount_value' => 'decimal:2',
            'total_spent' => 'decimal:2',
            'total_discount' => 'decimal:2',
            'total_orders' => 'integer',
            'first_purchase_at' => 'datetime',
            'last_purchase_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }
}
