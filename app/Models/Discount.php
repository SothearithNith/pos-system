<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Discount extends Model
{
    use BelongsToClient,LogsActivity;

    protected $fillable = [
        'client_id',
        'code',
        'name_en',
        'name_kh',
        'type',
        'value',
        'scope',
        'customer_group_id',
        'min_order_amount',
        'max_discount_amount',
        'starts_at',
        'ends_at',
        'usage_limit',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'value'  => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'max_discount_amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'discount_products');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'discount_categories');
    }

    /** Active, inside the date window, and not over its usage limit. */
    public function scopeCurrentlyValid(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }

    public function calculate(float $amount): float
    {
        $off = $this->type === 'percent'
            ? $amount * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->type === 'percent' && $this->max_discount_amount !== null) {
            $off = min($off, (float) $this->max_discount_amount);
        }

        return round(min($off, $amount), 2);
    }
}
