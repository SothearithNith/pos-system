<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\LogsActivity;
use App\Services\CodeGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    use BelongsToClient, LogsActivity;

    protected $fillable = [
        'client_id',
        'customer_group_id',
        'name_en',
        'name_kh',
        'phone',
        'email',
        'address',
        'birthday',
        'note',
        'is_default',
        'discount_type',
        'discount_value',
        'is_active',
    ];

    protected $attributes = [
        'discount_value' => 0,
        'total_spent' => 0,
        'total_orders' => 0,
        'total_discount' => 0,
        'is_active' => true,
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

    protected static function booted(): void
    {
        static::creating(function (Customer $customer) {
            $customer->client_id ??= auth()->user()?->client_id;
            if (! $customer->client_id) {
                throw new \DomainException('A customer needs a client_id before it can be created.');
            }
            $customer->discount_value ??= 0;
            $customer->total_spent ??= 0;
            $customer->total_orders ??= 0;
            $customer->total_discount ??= 0;

            $customer->code ??= CodeGenerator::generate((int) $customer->client_id, 'customer', 'CUS');
        });
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }
}
