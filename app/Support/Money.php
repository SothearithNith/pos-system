<?php

namespace App\Support;

use App\Models\ExchangeRate;

/** USD / KHR rules. $rate is always "riel per 1 USD". Save as app/Support/Money.php */
class Money
{
    /** The client's rate row: the latest one effective today or earlier */
    public static function currentRate(int|string $clientId): ?ExchangeRate
    {
        return ExchangeRate::withoutGlobalScopes()
            ->where('client_id', $clientId)
            ->whereDate('effective_date', '<=', now()->toDateString())
            ->orderByDesc('effective_date')
            ->orderByDesc('created_at')
            ->first();
    }

    /** Riel per 1 USD (0 = not set) */
    public static function usdToKhr(int|string $clientId): float
    {
        return (float) self::currentRate($clientId)?->usd_to_khr;
    }

    /** Columns to store on a sale or payment (rate 1 + no id = no rate set) */
    public static function snapshot(int|string $clientId): array
    {
        $row = self::currentRate($clientId);
        $rate = (float) $row?->usd_to_khr;

        return $rate > 0
            ? ['exchange_rate_id' => $row->getKey(), 'exchange_rate' => $rate]
            : ['exchange_rate_id' => null, 'exchange_rate' => 1];
    }

    public static function format(mixed $amount, ?string $currency = 'USD', string $symbol = '$'): string
    {
        $value = (float) $amount;
        $sign = $value < 0 ? '−' : '';

        return $currency === 'KHR'
            ? $sign . number_format(abs($value)) . '៛'
            : $sign . $symbol . number_format(abs($value), 2);
    }

    /** "41,000៛" for a USD amount, rounded up to 100៛. Null when the row has no real rate. */
    public static function riel(mixed $usd, mixed $rate): ?string
    {
        if ((float) $rate <= 1) {
            return null;
        }

        return number_format(ceil(round((float) $usd * (float) $rate, 2) / 100) * 100) . '៛';
    }

    /** Accepts 10000, "10,000" and "១០០០០" */
    public static function number(mixed $value): float
    {
        $digits = [
            '០' => '0',
            '១' => '1',
            '២' => '2',
            '៣' => '3',
            '៤' => '4',
            '៥' => '5',
            '៦' => '6',
            '៧' => '7',
            '៨' => '8',
            '៩' => '9'
        ];

        return max(0, (float) str_replace([',', ' ', '៛'], '', strtr((string) $value, $digits)));
    }

    public static function convert(float $amount, string $from, string $to, float $rate): float
    {
        if ($from === $to) {
            return $amount;
        }
        if ($rate <= 0) {
            return 0.0;
        }

        return match ([$from, $to]) {
            ['KHR', 'USD'] => $amount / $rate,
            ['USD', 'KHR'] => $amount * $rate,
            default => 0.0,
        };
    }

    /** A shortfall under 100៛ cannot be paid in cash, so it counts as paid */
    public static function isRoundingShort(float $due, float $paid, float $khr, string $currency, float $rate): bool
    {
        $short = self::convert($due - $paid, $currency, 'KHR', $rate);

        return $khr > 0 && $short > 0 && $short < 100;
    }

    /** Change = whole dollars + the cents in riel (rounded down to 100៛) */
    public static function splitChange(float $change, string $currency, float $rate): array
    {
        $cents = (int) round(self::convert($change, $currency, 'USD', $rate) * 100);

        if ($rate <= 0) {
            return ['usd' => $cents / 100, 'khr' => 0];
        }

        return [
            'usd' => intdiv($cents, 100),
            'khr' => (int) floor(($cents % 100) * $rate / 10000) * 100,
        ];
    }
}
