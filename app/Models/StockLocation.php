<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockLocation extends Model
{
    use LogsActivity;
    protected $fillable = [
        'client_id',
        'branch_id',
        'name_en',
        'name_kh',
        'code',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'location_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
    public function telegramNotificationRoute(): HasOne
    {
        return $this->hasOne(
            TelegramNotificationRoute::class,
            'location_id'
        );
    }
}
