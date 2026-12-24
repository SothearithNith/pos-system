<?php

namespace App\Services;

use App\Models\PaymentMethod;
use App\Models\Purchase;

/**
 * Telegram messages for a purchase. Every step (ordered, received, paid,
 * cancelled, deleted) is sent as type 'purchase', so all land in one topic.
 */
class PurchaseTelegramMessage
{
    /** Telegram allows 4096 characters; leave room for the totals. */
    private const ITEMS_LIMIT = 2600;

    private const RELATIONS = ['supplier', 'location', 'items.variant.product'];

    /**
     * Call after the action succeeded. Never throws: Telegram must not break a purchase.
     *
     * @param  array  $extra  'received' => lines received now, 'payment' => payment data
     */
    public static function send(Purchase $purchase, string $event, array $extra = []): void
    {
        try {
            // a deleted purchase cannot be reloaded: use what was loaded before deleting
            if ($purchase->exists) {
                $purchase = Purchase::withoutGlobalScopes()->with(self::RELATIONS)->findOrFail($purchase->getKey());
            }

            $message = self::build($purchase, $event, $extra);
            $clientId = (int) $purchase->client_id;
            $locationId = (int) $purchase->getAttribute($purchase->location()->getForeignKeyName());

            // sent after the response, so the user never waits for Telegram
            dispatch(fn() => app(TelegramNotificationService::class)
                ->send($clientId, $locationId, 'purchase', $message, 'HTML'))
                ->afterResponse();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function build(Purchase $p, string $event, array $extra): string
    {
        $title = match ($event) {
            'ordered' => '📦 ' . __('PURCHASE ORDERED'),
            'received' => $p->status === 'received'
                ? '✅ ' . __('STOCK FULLY RECEIVED')
                : '📥 ' . __('STOCK PARTLY RECEIVED'),
            'paid' => '💵 ' . __('PURCHASE PAYMENT'),
            'cancelled' => '❌ ' . __('PURCHASE CANCELLED'),
            'deleted' => '🗑 ' . __('PURCHASE DELETED'),
            default => __('PURCHASE'),
        };

        $lines = [
            '<b>' . e($title) . '</b>',
            '',
            self::row('🧾', __('Purchase'), $p->purchase_no),
        ];

        if ($p->supplier_invoice_no) {
            $lines[] = self::row('📄', __('Supplier invoice'), $p->supplier_invoice_no);
        }

        array_push(
            $lines,
            self::row('🏭', __('Supplier'), $p->supplier?->name_en ?? '—'),
            self::row('📍', __('Location'), $p->location?->name_en ?? '—'),
            self::row('👤', __('By'), auth()->user()?->name_en ?? '—'),
            self::row('📅', __('Date'), now()->format('d/m/Y H:i')),
        );

        if ($event === 'ordered') {
            array_push($lines, '', '<b>' . e(__('Items')) . '</b>', ...self::orderedItems($p));
        }

        if ($event === 'received') {
            array_push($lines, '', '<b>' . e(__('Received now')) . '</b>', ...self::receivedItems($p, $extra['received'] ?? []));
        }

        if ($event === 'paid') {
            array_push($lines, '', ...self::payment($p, $extra['payment'] ?? []));
        }

        $lines[] = '──────────────';
        $lines[] = '💰 <b>' . e(__('Total')) . ': ' . e(self::money($p->total, $p->currency)) . '</b>';

        if (! in_array($event, ['cancelled', 'deleted'], true)) {
            $lines[] = e(__('Paid')) . ': ' . e(self::money($p->paid_amount, $p->currency));

            $due = round((float) $p->total - (float) $p->paid_amount, 2);

            if ($due > 0) {
                $lines[] = '⚠️ <b>' . e(__('Due')) . ': ' . e(self::money($due, $p->currency)) . '</b>';
            }
        }

        return implode("\n", $lines);
    }

    private static function row(string $icon, string $label, ?string $value): string
    {
        return $icon . ' <b>' . e($label) . ':</b> ' . e($value);
    }

    private static function money($value, ?string $currency = null): string
    {
        $decimals = $currency === 'KHR' ? 0 : 2;

        return number_format((float) $value, $decimals) . ($currency ? " {$currency}" : '');
    }

    private static function itemName($item): string
    {
        $name = $item->product_name_en ?? $item->variant?->product?->name_en ?? '—';
        $variant = $item->variant_name_en ?? $item->variant?->name_en;

        return $variant && $variant !== $name ? "{$name} - {$variant}" : $name;
    }

    private static function orderedItems(Purchase $p): array
    {
        return self::limit($p->items->map(function ($item) {
            $row = $item->getAttributes();
            $cost = $row['unit_cost'] ?? $row['unit_price'] ?? $row['cost_price'] ?? null;

            return e(self::itemName($item)) . "\n    " . (int) $item->quantity
                . ($cost !== null
                    ? ' × ' . self::money($cost) . ' = ' . self::money($row['line_total'] ?? $cost * $item->quantity)
                    : '');
        }));
    }

    private static function receivedItems(Purchase $p, array $received): array
    {
        $items = $p->items->keyBy('id');

        return self::limit(collect($received)->map(function ($line) use ($items) {
            $item = $items->get($line['item_id']);

            if (! $item) {
                return null;
            }

            return e(self::itemName($item)) . "\n    +" . (int) $line['quantity']
                . '  (' . (int) $item->received_qty . '/' . (int) $item->quantity . ')';
        })->filter());
    }

    private static function limit($texts): array
    {
        $lines = [];
        $length = 0;

        foreach ($texts->values() as $index => $text) {
            $length += mb_strlen($text);

            if ($length > self::ITEMS_LIMIT) {
                $lines[] = e(__('+ :n more items', ['n' => $texts->count() - $index]));
                break;
            }

            $lines[] = ($index + 1) . '. ' . $text;
        }

        return $lines;
    }

    private static function payment(Purchase $p, array $payment): array
    {
        $method = PaymentMethod::withoutGlobalScopes()->find($payment['payment_method_id'] ?? null);

        $lines = [
            '💳 <b>' . e($method?->name_en ?? __('Payment')) . ':</b> '
                . e(self::money($payment['amount'] ?? 0, $payment['currency'] ?? $p->currency)),
        ];

        if (! empty($payment['reference_no'])) {
            $lines[] = e(__('Reference')) . ': ' . e($payment['reference_no']);
        }

        return $lines;
    }
}
