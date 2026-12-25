<?php

namespace App\Services;

use App\Models\StockLocation;
use App\Models\StockTransfer;
use App\Models\TelegramNotificationRoute;
class StockTransferTelegramMessage
{
    /** Telegram allows 4096 characters; leave room for the header. */
    private const ITEMS_LIMIT = 3000;

    private const RELATIONS = ['items.variant.product', 'items.variant.color', 'items.variant.size']; 
    public static function send(StockTransfer $transfer, string $event): void
    {
        try {
            // a deleted transfer cannot be reloaded
            if ($transfer->exists) {
                $transfer = StockTransfer::withoutGlobalScopes()->with(self::RELATIONS)->findOrFail($transfer->getKey());
            }

            $message = self::build($transfer, $event);
            $clientId = (int) $transfer->client_id;

            // one message per destination: two locations may share a group and topic
            $locationIds = TelegramNotificationRoute::withoutGlobalScopes()
                ->where('client_id', $clientId)
                ->whereIn('location_id', [$transfer->from_location_id, $transfer->to_location_id])
                ->where('is_active', true)
                ->where('allow_stock_transfer', true)
                ->get()
                ->unique(fn($route) => $route->group_id . '|' . $route->threadFor('allow_stock_transfer'))
                ->pluck('location_id')
                ->all();

            foreach ($locationIds as $locationId) {
                // sent after the response, so the user never waits for Telegram
                dispatch(fn() => app(TelegramNotificationService::class)
                    ->send($clientId, (int) $locationId, 'stock_transfer', $message, 'HTML'))
                    ->afterResponse();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function build(StockTransfer $t, string $event): string
    {
        $title = match ($event) {
            'created' => '📝 ' . __('TRANSFER CREATED'),
            'updated' => '✏️ ' . __('TRANSFER UPDATED'),
            'shipped' => '🚚 ' . __('TRANSFER SHIPPED'),
            'received' => '✅ ' . __('TRANSFER RECEIVED'),
            'cancelled' => '❌ ' . __('TRANSFER CANCELLED'),
            'deleted' => '🗑 ' . __('TRANSFER DELETED'),
            default => __('STOCK TRANSFER'),
        };

        $name = fn($id) => StockLocation::withoutGlobalScopes()->find($id)?->name_en ?? '—';

        $lines = [
            '<b>' . e($title) . '</b>',
            '',
            self::row('🧾', __('Transfer'), $t->transfer_no),
            self::row('📤', __('From'), $name($t->from_location_id)),
            self::row('📥', __('To'), $name($t->to_location_id)),
            self::row('👤', __('By'), auth()->user()?->name_en ?? '—'),
            self::row('📅', __('Date'), now()->format('d/m/Y H:i')),
            '',
            '<b>' . e(__('Items')) . '</b>',
        ];

        $length = 0;

        foreach ($t->items->values() as $index => $item) {
            $variant = $item->variant;
            $product = $variant?->product?->name_en ?? $variant?->sku ?? __('Unknown product');
            $meta = collect([$variant?->color?->name_en, $variant?->size?->name_en])->filter()->implode(' · ')
                ?: (string) $variant?->name_en;

            $text = ($index + 1) . '. ' . e(trim("{$product} · {$meta}", ' ·')) . ' × <b>' . (int) $item->quantity . '</b>';

            $length += mb_strlen($text);

            if ($length > self::ITEMS_LIMIT) {
                $lines[] = e(__('+ :n more items', ['n' => $t->items->count() - $index]));
                break;
            }

            $lines[] = $text;
        }

        $lines[] = '──────────────';
        $lines[] = '📦 <b>' . e(__('Total units')) . ': ' . number_format((int) $t->items->sum('quantity')) . '</b>';

        if ($t->note) {
            array_push($lines, '', '📝 ' . e(mb_strimwidth($t->note, 0, 300, '…')));
        }

        return implode("\n", $lines);
    }

    private static function row(string $icon, string $label, ?string $value): string
    {
        return $icon . ' <b>' . e($label) . ':</b> ' . e($value);
    }
}
