<?php

namespace App\Services;

use App\Models\StockAdjustment;
use App\Models\StockLocation;

class StockAdjustmentTelegramMessage
{
    private const ITEMS_LIMIT = 3000;

    public static function send(StockAdjustment $adjustment, string $event): void
    {
        try {
            // a deleted model cannot be re-read, so keep the instance we have
            if ($adjustment->exists) {
                $adjustment = StockAdjustment::withoutGlobalScopes()->findOrFail($adjustment->getKey());
            }

            $message = self::build($adjustment, $event);
            $clientId = (int) $adjustment->client_id;
            $locationId = (int) $adjustment->location_id;

            dispatch(fn() => app(TelegramNotificationService::class)
                ->send($clientId, $locationId, 'stock_adjustment', $message, 'HTML'))
                ->afterResponse();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function build(StockAdjustment $adjustment, string $event): string
    {
        $title = match ($event) {
            'created' => '📝 ' . __('STOCK ADJUSTMENT CREATED'),
            'updated' => '✏️ ' . __('STOCK ADJUSTMENT UPDATED'),
            'approved' => '✅ ' . __('STOCK ADJUSTMENT APPROVED'),
            'cancelled' => '❌ ' . __('STOCK ADJUSTMENT CANCELLED'),
            'deleted' => '🗑 ' . __('STOCK ADJUSTMENT DELETED'),
            default => __('STOCK ADJUSTMENT'),
        };

        $reason = match ($adjustment->reason) {
            'damaged' => __('Damaged'),
            'expired' => __('Expired'),
            'lost' => __('Lost'),
            'found' => __('Found'),
            'stock_count' => __('Stock count'),
            default => __('Other'),
        };

        $location = StockLocation::withoutGlobalScopes()->find($adjustment->location_id);

        $lines = [
            '<b>' . e($title) . '</b>',
            '',
            self::row('🧾', __('Adjustment'), $adjustment->adjustment_no),
            self::row('📍', __('Location'), $location?->name_en ?? '—'),
            self::row('🏷', __('Reason'), $reason),
            self::row('👤', __('By'), auth()->user()?->name_en ?? '—'),
            self::row('📅', __('Date'), now()->format('d/m/Y H:i')),
        ];

        if (in_array($event, ['created', 'updated', 'approved'], true)) {
            array_push($lines, ...self::items($adjustment));
        }

        if ($adjustment->note) {
            array_push($lines, '', '📝 ' . e(mb_strimwidth($adjustment->note, 0, 300, '…')));
        }

        return implode("\n", $lines);
    }

    private static function items(StockAdjustment $adjustment): array
    {
        $rows = $adjustment->items()
            ->with(['variant.product', 'variant.color', 'variant.size'])
            ->where('difference_qty', '!=', 0)
            ->get()
            ->sortByDesc(fn($row) => abs((int) $row->difference_qty))
            ->values();

        if ($rows->isEmpty()) {
            return [];
        }

        $lines = ['', '<b>' . e(__('Items')) . ' (' . $rows->count() . ')</b>'];
        $length = 0;

        foreach ($rows as $index => $row) {
            $variant = $row->variant;
            $name = $variant?->product?->name_en ?? $variant?->sku ?? __('Unknown product');
            $meta = collect([$variant?->color?->name_en, $variant?->size?->name_en])->filter()->implode(' · ')
                ?: (string) $variant?->name_en;

            $difference = (int) $row->difference_qty;

            $text = ($difference > 0 ? '🔵 ' : '🔴 ') . '<b>' . e(trim("{$name} · {$meta}", ' ·')) . '</b>'
                . "\n    " . (int) $row->qty_before . ' → ' . (int) $row->qty_after
                . '  (' . self::signed($difference) . ')'
                . ($row->note ? "\n    📝 " . e(mb_strimwidth($row->note, 0, 80, '…')) : '');

            $length += mb_strlen($text);

            if ($length > self::ITEMS_LIMIT) {
                $lines[] = e(__('+ :n more items', ['n' => $rows->count() - $index]));
                break;
            }

            $lines[] = $text;
        }

        $added = (int) $rows->where('difference_qty', '>', 0)->sum('difference_qty');
        $removed = (int) $rows->where('difference_qty', '<', 0)->sum('difference_qty');
        $value = $rows->sum(fn($row) => (int) $row->difference_qty * (float) ($row->unit_cost ?? 0));

        array_push(
            $lines,
            '──────────────',
            e(__('Added')) . ': ' . self::signed($added),
            e(__('Removed')) . ': ' . self::signed($removed),
            '<b>' . e(__('Net change')) . ': ' . self::signed($added + $removed) . '</b>',
            e(__('Value change')) . ': ' . number_format($value, 2),
        );

        return $lines;
    }

    private static function signed(int $value): string
    {
        return ($value > 0 ? '+' : '') . number_format($value);
    }

    private static function row(string $icon, string $label, ?string $value): string
    {
        return $icon . ' <b>' . e($label) . ':</b> ' . e($value);
    }
}
