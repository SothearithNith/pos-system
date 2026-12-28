<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Services\TelegramNotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramNotificationRoute extends Model
{
    use LogsActivity;
    protected $fillable = [
        'client_id',
        'location_id',
        'group_id',
        'message_thread_id',
        'topic_ids',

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
            'topic_ids' => 'array',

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

    /**
     * Topic for one switch, such as 'allow_sale'.
     * Falls back to the default topic; null means General.
     */
    public function threadFor(string $permission): ?int
    {
        $id = ($this->topic_ids[$permission] ?? null) ?: $this->message_thread_id;

        return $id ? (int) $id : null;
    }

    /** Kept for existing callers: HTML messages, sent by the service. */
    public static function sendToTelegram(
        int $clientId,
        int $locationId,
        string $type,
        string $message
    ): bool {
        return app(TelegramNotificationService::class)
            ->send($clientId, $locationId, $type, $message, 'HTML');
    }
}
