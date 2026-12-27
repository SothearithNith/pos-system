<?php // app/Support/PaymentRules.php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The web's USD + KHR payment rules, for the API */
class PaymentRules
{
    public static function rules(int|string $clientId, string $presence): array
    {
        // without these lines validated() drops the fields
        return [
            ...Rules::payments($clientId, $presence),
            'payments.*.currency' => ['sometimes', Rule::in(['USD', 'KHR'])],
            'payments.*.change_usd' => ['nullable', 'numeric', 'min:0'],
            'payments.*.change_khr' => ['nullable', 'numeric', 'min:0', 'multiple_of:100'],
        ];
    }

    /** Riel is cash only, in steps of 100, and needs an exchange rate */
    public static function check(array $rows, int|string $clientId): void
    {
        foreach ($rows as $i => $row) {
            if (($row['currency'] ?? 'USD') !== 'KHR') {
                continue;
            }

            $isCash = DB::table('payment_methods')
                ->where('id', $row['payment_method_id'] ?? null)
                ->where('is_cash', true)
                ->exists();

            $error = match (true) {
                ! $isCash => __('Riel can only be paid in cash.'),
                Money::usdToKhr($clientId) <= 0 => __('Set the exchange rate before taking riel.'),
                fmod((float) ($row['amount'] ?? 0), 100) != 0 => __('Riel must be in steps of 100.'),
                default => null,
            };

            if ($error) {
                throw ValidationException::withMessages(["payments.$i.amount" => $error]);
            }
        }
    }

    /** What the web shows while the cashier types: paid, balance and change */
    public static function tender(float $due, array $rows, float $rate): array
    {
        $rows = collect($rows);
        $paid = $rows->sum(fn($p) => Money::convert((float) ($p['amount'] ?? 0), $p['currency'] ?? 'USD', 'USD', $rate));
        $khr = (float) $rows->where('currency', 'KHR')->sum('amount');

        if (Money::isRoundingShort($due, $paid, $khr, 'USD', $rate)) {
            $paid = $due;
        }

        $change = max(round($paid - $due, 2), 0);
        $typed = $rows->first(fn($p) => isset($p['change_usd']) || isset($p['change_khr'])) ?? [];

        return [
            'paid' => round($paid, 2),
            'remaining' => max(round($due - $paid, 2), 0),
            'change' => $change,
            'change_back' => Money::resolveChange($change, $rate, $typed['change_usd'] ?? '', $typed['change_khr'] ?? ''),
        ];
    }
}
