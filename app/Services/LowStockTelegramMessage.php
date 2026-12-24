<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Stock;
use App\Models\StockLocation;

class LowStockTelegramMessage
{
    private const ITEMS_LIMIT = 3300;
    public static function send(Sale $sale): void
    {
        try {
            $variantIds = collect($sale->stockMovements())
                ->where('type', 'sale')
                ->pluck('variant_id')
                ->filter()
                ->unique()
                ->values();

            if ($variantIds->isEmpty()) {
                return;
            }

            $stocks = Stock::withoutGlobalScopes()
                ->with('variant.product')
                ->where('location_id', $sale->location_id)
                ->whereIn('variant_id', $variantIds)
                ->whereColumn('quantity', '<=', 'min_quantity')
                ->orderBy('quantity')
                ->get();

            if ($stocks->isEmpty()) {
                return;
            }

            $message = self::build($sale, $stocks);
            $clientId = (int) $sale->client_id;
            $locationId = (int) $sale->location_id;

            dispatch(fn() => app(TelegramNotificationService::class)
                ->send($clientId, $locationId, 'low_stock', $message, 'HTML'))
                ->afterResponse();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function build(Sale $sale, $stocks): string
    {
        $location = StockLocation::withoutGlobalScopes()->find($sale->location_id);

        $lines = [
            '<b>⚠️ ' . e(__('LOW STOCK ALERT')) . '</b>',
            '',
            '📍 <b>' . e(__('Location')) . ':</b> ' . e($location?->name_en ?? '—'),
            '🧾 <b>' . e(__('After sale')) . ':</b> ' . e($sale->invoice_no),
            '',
        ];

        $length = 0;

        foreach ($stocks->values() as $index => $stock) {
            $variant = $stock->variant;
            $name = $variant?->product?->name_en ?? $variant?->name_en ?? '—';

            if ($variant?->name_en && $variant->name_en !== $name) {
                $name .= ' - ' . $variant->name_en;
            }

            $quantity = (int) $stock->quantity;

            $text = ($quantity <= 0 ? '🔴 ' : '🟠 ') . '<b>' . e($name) . '</b>'
                . ($variant?->sku ? ' (' . e($variant->sku) . ')' : '')
                . "\n    " . e($quantity <= 0 ? __('Out of stock') : __('Left')) . ': ' . $quantity
                . ' · ' . e(__('Minimum')) . ': ' . (int) $stock->min_quantity;

            $length += mb_strlen($text);

            if ($length > self::ITEMS_LIMIT) {
                $lines[] = e(__('+ :n more items', ['n' => $stocks->count() - $index]));
                break;
            }

            $lines[] = $text;
        }

        return implode("\n", $lines);
    }
}
