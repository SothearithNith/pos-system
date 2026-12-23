<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramNotificationRoute extends Model
{
    protected $fillable = [
        'client_id',
        'location_id',
        'group_id',
        'message_thread_id',

        'allow_sale',
        'allow_sale_void',

        'allow_purchase',
        'allow_payment',
        'allow_expense',
        'allow_refund',

        'allow_stock_transfer',
        'allow_stock_adjustment',
        'allow_stock_count',
        'allow_low_stock',

        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'message_thread_id' => 'integer',

            'allow_sale' => 'boolean',
            'allow_sale_void' => 'boolean',

            'allow_purchase' => 'boolean',
            'allow_payment' => 'boolean',
            'allow_expense' => 'boolean',
            'allow_refund' => 'boolean',

            'allow_stock_transfer' => 'boolean',
            'allow_stock_adjustment' => 'boolean',
            'allow_stock_count' => 'boolean',
            'allow_low_stock' => 'boolean',

            'is_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(
            StockLocation::class,
            'location_id'
        );
    }

    public function setting(): BelongsTo
    {
        return $this->belongsTo(
            TelegramNotificationSetting::class,
            'client_id',
            'client_id'
        );
    }
}
