<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\StockLocation;
use App\Models\User;

/**
 * Telegram messages for a sale. Types: 'sale', 'sale_void', 'payment'.
 * Each type goes to the topic chosen for it on the Alert page.
 */
class SaleTelegramMessage
{
    /** Telegram allows 4096 characters; leave room for the totals. */
    private const ITEMS_LIMIT = 2600;

    /**
     * Call after the sale is saved. Never throws: Telegram must not break a sale.
     *
     * @param  array  $newPaymentIds  for 'payment': the payments just recorded
     */
    public static function send(Sale $sale, string $type, array $newPaymentIds = []): void
    {
        try {
            $sale = Sale::withoutGlobalScopes()->with('items')->findOrFail($sale->getKey());

            $message = self::build($sale, $type, $newPaymentIds);
            $clientId = (int) $sale->client_id;
            $locationId = (int) $sale->location_id;

            // sent after the response, so the cashier never waits for Telegram
            dispatch(fn() => app(TelegramNotificationService::class)
                ->send($clientId, $locationId, $type, $message, 'HTML'))
                ->afterResponse();
        } catch (\Throwable $e) {
            report($e);
        }

        // a completed sale may have taken items down to their low stock level
        if ($type === 'sale') {
            LowStockTelegramMessage::send($sale);
        }
    }

    private static function build(Sale $sale, string $type, array $newPaymentIds): string
    {
        $title = [
            'sale' => '🛒 ' . __('NEW SALE'),
            'sale_void' => '❌ ' . __('SALE VOIDED'),
            'payment' => '💵 ' . __('PAYMENT RECEIVED'),
        ][$type] ?? $type;

        $location = StockLocation::withoutGlobalScopes()->find($sale->location_id);
        $customer = $sale->customer_id ? Customer::withoutGlobalScopes()->find($sale->customer_id) : null;
        $userId = $type === 'sale_void' ? $sale->voided_by : ($type === 'payment' ? auth()->id() : $sale->created_by);
        $user = User::withoutGlobalScopes()->find($userId);

        $lines = [
            '<b>' . e($title) . '</b>',
            '',
            self::row('🧾', __('Invoice'), $sale->invoice_no),
            self::row('📅', __('Date'), now()->format('d/m/Y H:i')),
            self::row('📍', __('Location'), $location?->name_en ?? '—'),
            self::row('👤', $type === 'sale_void' ? __('Voided by') : __('Cashier'), $user?->name_en ?? '—'),
            self::row('🙋', __('Customer'), ($customer?->name_en ?? __('Walk-in customer'))
                . ($customer?->phone ? " ({$customer->phone})" : '')),
        ];

        if ($type === 'sale_void') {
            $lines[] = self::row('📝', __('Reason'), mb_strimwidth((string) $sale->void_reason, 0, 300, '…'));
        }

        if ($type !== 'payment') {
            array_push($lines, '', '<b>' . e(__('Items')) . '</b>', ...self::items($sale));
        }

        array_push($lines, '──────────────', ...self::totals($sale));

        if ($type !== 'sale_void') {
            array_push($lines, '', ...self::payments($sale, $type, $newPaymentIds));
        }

        if ($type === 'sale' && $sale->note) {
            array_push($lines, '', '📝 ' . e(mb_strimwidth($sale->note, 0, 300, '…')));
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

    private static function items(Sale $sale): array
    {
        $lines = [];
        $length = 0;

        foreach ($sale->items->values() as $index => $item) {
            $name = $item->product_name_en;

            if ($item->variant_name_en && $item->variant_name_en !== $name) {
                $name .= ' - ' . $item->variant_name_en;
            }

            $text = ($index + 1) . '. ' . e($name) . "\n    "
                . (int) $item->quantity . ' × ' . self::money($item->unit_price)
                . ((float) $item->discount_amount > 0 ? ' - ' . self::money($item->discount_amount) : '')
                . ' = ' . self::money($item->line_total);

            $length += mb_strlen($text);

            if ($length > self::ITEMS_LIMIT) {
                $lines[] = e(__('+ :n more items', ['n' => $sale->items->count() - $index]));
                break;
            }

            $lines[] = $text;
        }

        return $lines;
    }

    /** subtotal is already after line discounts; discount_amount is the order-level discount. */
    private static function totals(Sale $sale): array
    {
        $lines = [e(__('Subtotal')) . ': ' . self::money($sale->subtotal)];

        if ((float) $sale->discount_amount > 0) {
            $lines[] = e(__('Order discount')) . ': -' . self::money($sale->discount_amount);
        }

        if ((float) $sale->tax_amount > 0) {
            $lines[] = e(__('Tax')) . ': ' . self::money($sale->tax_amount);
        }

        $lines[] = '💰 <b>' . e(__('Total')) . ': ' . e(self::money($sale->total, $sale->currency)) . '</b>';

        return $lines;
    }

    private static function payments(Sale $sale, string $type, array $newPaymentIds): array
    {
        $status = [
            'paid' => __('Paid in full'),
            'partial' => __('Partial payment'),
            'unpaid' => __('Pay later (due)'),
        ][$sale->payment_status] ?? $sale->payment_status;

        $lines = ['💳 <b>' . e(__('Payment')) . ':</b> ' . e($status)];

        $payments = $sale->payments()
            ->with('paymentMethod')
            ->when($type === 'payment', fn($q) => $q->whereKey($newPaymentIds))
            ->get();

        foreach ($payments as $payment) {
            $method = $payment->paymentMethod?->getAttributes() ?? [];

            $lines[] = '• ' . e($method['name_en'] ?? $method['name'] ?? __('Payment')) . ': '
                . e(self::money($payment->amount, $payment->currency));
        }

        $lines[] = e(__('Total paid')) . ': ' . e(self::money($sale->paid_amount, $sale->currency));

        if ((float) $sale->change_amount > 0) {
            $lines[] = e(__('Change')) . ': ' . e(self::money($sale->change_amount, $sale->currency));
        }

        $due = round((float) $sale->total - (float) $sale->paid_amount, 2);

        if ($due > 0) {
            $lines[] = '⚠️ <b>' . e(__('Due')) . ': ' . e(self::money($due, $sale->currency)) . '</b>';
        }

        return $lines;
    }
}
