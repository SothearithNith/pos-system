<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'name_kh',
        'name_en',
        'tin_no',
        'contact',
        'address',
        'logo',
        'base_currency',
        'expired_at',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expired_at' => 'datetime',
            'is_active' => 'boolean',
        ];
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
