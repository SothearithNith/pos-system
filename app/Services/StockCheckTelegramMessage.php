<?php

namespace App\Services;

use App\Models\Stock;
use App\Models\StockCheck;
use App\Models\StockLocation;

/**
 * Telegram messages for a stock check. All go to the Stock Count topic.
 * The check's item rows hold only the counts that differ from the system.
 */
class StockCheckTelegramMessage
{
    /** Telegram allows 4096 characters; leave room for the header and totals. */
    private const ITEMS_LIMIT = 3000;

    /**
     * Call after the action succeeded. Never throws: Telegram must not break a stock check.
     *
     * @param  array  $summary  for 'completed': the page stats (total, counted, pending, matched, value)
     */
    public static function send(StockCheck $check, string $event, array $summary = []): void
    {
        try {
            // a deleted check cannot be reloaded
            if ($check->exists) {
                $check = StockCheck::withoutGlobalScopes()->findOrFail($check->getKey());
            }

            $message = self::build($check, $event, $summary);
            $clientId = (int) $check->client_id;
            $locationId = (int) $check->location_id;

            // sent after the response, so the user never waits for Telegram
            dispatch(fn() => app(TelegramNotificationService::class)
                ->send($clientId, $locationId, 'stock_count', $message, 'HTML'))
                ->afterResponse();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function build(StockCheck $check, string $event, array $summary): string
    {
        $title = match ($event) {
            'created' => '📝 ' . __('STOCK CHECK CREATED'),
            'started' => '🔢 ' . __('STOCK COUNT STARTED'),
            'completed' => '✅ ' . __('STOCK COUNT COMPLETED'),
            'cancelled' => '❌ ' . __('STOCK CHECK CANCELLED'),
            'deleted' => '🗑 ' . __('STOCK CHECK DELETED'),
            default => __('STOCK CHECK'),
        };

        $location = StockLocation::withoutGlobalScopes()->find($check->location_id);

        $lines = [
            '<b>' . e($title) . '</b>',
            '',
            self::row('🧾', __('Check'), $check->check_no),
            self::row('📍', __('Location'), $location?->name_en ?? '—'),
            self::row('👤', __('By'), auth()->user()?->name_en ?? '—'),
            self::row('📅', __('Date'), now()->format('d/m/Y H:i')),
        ];

        if ($event === 'started') {
            $count = Stock::withoutGlobalScopes()->where('location_id', $check->location_id)->count();
            $lines[] = self::row('📦', __('Items to count'), number_format($count));
        }

        if ($event === 'completed') {
            array_push($lines, ...self::result($check, $summary));
        }

        if ($check->note) {
            array_push($lines, '', '📝 ' . e(mb_strimwidth($check->note, 0, 300, '…')));
        }

        return implode("\n", $lines);
    }

    private static function result(StockCheck $check, array $summary): array
    {
        $rows = $check->items()
            ->with(['variant.product', 'variant.color', 'variant.size'])
            ->where('difference_qty', '!=', 0)
            ->get()
            ->sortByDesc(fn($row) => abs((int) $row->difference_qty))
            ->values();

        $lines = [''];

        if ($summary) {
            $lines[] = e(__('Counted')) . ': ' . number_format($summary['counted']) . ' / ' . number_format($summary['total']);
            $lines[] = e(__('Matching')) . ': ' . number_format($summary['matched']);

            if ($summary['pending'] > 0) {
                $lines[] = '⚠️ ' . e(__('Not counted')) . ': ' . number_format($summary['pending']);
            }
        }

        if ($rows->isEmpty()) {
            array_push($lines, '', '🎉 ' . e(__('No differences. Stock was not changed.')));

            return $lines;
        }

        array_push($lines, '', '<b>' . e(__('Differences')) . ' (' . $rows->count() . ')</b>');

        $length = 0;

        foreach ($rows as $index => $row) {
            $variant = $row->variant;
            $name = $variant?->product?->name_en ?? $variant?->sku ?? __('Unknown product');
            $meta = collect([$variant?->color?->name_en, $variant?->size?->name_en])->filter()->implode(' · ')
                ?: (string) $variant?->name_en;

            $difference = (int) $row->difference_qty;

            $text = ($difference > 0 ? '🔵 ' : '🔴 ') . '<b>' . e(trim("{$name} · {$meta}", ' ·')) . '</b>'
                . "\n    " . (int) $row->system_qty . ' → ' . (int) $row->counted_qty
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

        array_push(
            $lines,
            '──────────────',
            e(__('Added')) . ': ' . self::signed($added),
            e(__('Removed')) . ': ' . self::signed($removed),
            '<b>' . e(__('Net change')) . ': ' . self::signed($added + $removed) . '</b>',
        );

        if (isset($summary['value'])) {
            $lines[] = e(__('Value change')) . ': ' . number_format($summary['value'], 2);
        }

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
