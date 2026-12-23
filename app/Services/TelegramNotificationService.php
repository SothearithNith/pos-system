<?php

namespace App\Services;

use App\Models\TelegramNotificationRoute;
use App\Models\TelegramNotificationSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramNotificationService
{
    protected array $notificationTypes = [
        'sale' => 'allow_sale',
        'sale_void' => 'allow_sale_void',
        'purchase' => 'allow_purchase',
        'payment' => 'allow_payment',
        'expense' => 'allow_expense',
        'refund' => 'allow_refund',
        'stock_transfer' => 'allow_stock_transfer',
        'stock_adjustment' => 'allow_stock_adjustment',
        'stock_count' => 'allow_stock_count',
        'low_stock' => 'allow_low_stock',
    ];

    /**
     * Send a Telegram notification to a stock location's group,
     * in the topic chosen for this notification type.
     */
    public function send(
        int $clientId,
        int $locationId,
        string $type,
        string $message,
        ?string $parseMode = null
    ): bool {
        $permission = $this->notificationTypes[$type] ?? null;

        if (!$permission) {
            return false;
        }

        $setting = TelegramNotificationSetting::query()
            ->where('client_id', $clientId)
            ->where('is_active', true)
            ->first();

        if (!$setting || empty($setting->bot_token)) {
            return false;
        }

        $route = TelegramNotificationRoute::query()
            ->where('client_id', $clientId)
            ->where('location_id', $locationId)
            ->where('is_active', true)
            ->first();

        if (!$route || !$route->{$permission}) {
            return false;
        }

        $payload = [
            'chat_id' => $route->group_id,
            'text' => $message,
        ];

        if ($parseMode) {
            $payload['parse_mode'] = $parseMode;
        }

        if ($threadId = $route->threadFor($permission)) {
            $payload['message_thread_id'] = $threadId;
        }

        try {
            $response = Http::asJson()
                ->timeout(10)
                ->post(
                    "https://api.telegram.org/bot{$setting->bot_token}/sendMessage",
                    $payload
                );

            if (!$response->successful() || !$response->json('ok')) {
                Log::warning('Telegram notification failed.', [
                    'client_id' => $clientId,
                    'location_id' => $locationId,
                    'type' => $type,
                    'thread_id' => $threadId,
                    'status' => $response->status(),
                    'description' => $response->json('description'),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Telegram notification connection failed.', [
                'client_id' => $clientId,
                'location_id' => $locationId,
                'type' => $type,
            ]);

            return false;
        }
    }
}
