<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TelegramNotificationSetting extends Model
{
    use LogsActivity;
    protected $fillable = [
        'client_id',
        'bot_token',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'bot_token' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function routes(): HasMany
    {
        return $this->hasMany(
            TelegramNotificationRoute::class,
            'client_id',
            'client_id'
        );
    }
}
