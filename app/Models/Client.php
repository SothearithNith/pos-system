<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use  LogsActivity;
    protected $fillable = [
        'plan_id',
        'name_kh',
        'name_en',
        'tin_no',
        'contact',
        'address',
        'logo',
        'base_currency',
        'plan_expires_at',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['plan_expires_at' => 'date', 'is_active' => 'boolean'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Null means unlimited: no plan, or a plan without a user limit. */
    public function maxUsers(): ?int
    {
        return $this->plan?->max_users;
    }

    public function userLimitReached(): bool
    {
        $max = $this->maxUsers();

        return $max !== null && $this->users()->count() >= $max;
    }
    public function maxBranches(): ?int
    {
        return $this->plan?->max_branches;
    }

    public function branchLimitReached(): bool
    {
        $max = $this->maxBranches();

        return $max !== null && $this->branches()->count() >= $max;
    }
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Null means unlimited: no plan, or a plan without a product limit. */
    public function maxProducts(): ?int
    {
        $max = $this->plan?->max_products;

        return $max === null ? null : (int) $max;
    }

    public function productLimitReached(): bool
    {
        $max = $this->maxProducts();

        return $max !== null && $this->products()->count() >= $max;
    }
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    public function stockLocations(): HasMany
    {
        return $this->hasMany(StockLocation::class);
    }

    public function telegramNotificationSetting()
    {
        return $this->hasOne(TelegramNotificationSetting::class);
    }

    public function telegramNotificationRoutes()
    {
        return $this->hasMany(TelegramNotificationRoute::class);
    }
}
