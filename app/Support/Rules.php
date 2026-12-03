<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class Rules
{
    public static function variant(int $clientId)
    {
        return Rule::exists('variants', 'id')->where(fn($q) => $q->whereIn(
            'product_id',
            DB::table('products')->where('client_id', $clientId)->select('id')
        ));
    }

    public static function supplier(int $clientId)
    {
        return Rule::exists('suppliers', 'id')->where(fn($q) => $q->where('client_id', $clientId)->orWhereNull('client_id'));
    }

    public static function paymentMethod(int $clientId)
    {
        return Rule::exists('payment_methods', 'id')->where(fn($q) => $q->where('is_active', true)
            ->where(fn($q) => $q->where('client_id', $clientId)->orWhereNull('client_id')));
    }

    public static function payments(int $clientId, string $required = 'nullable'): array
    {
        return [
            'payments' => [$required, 'array'],
            'payments.*.payment_method_id' => ['required', self::paymentMethod($clientId)],
            'payments.*.amount' => ['required', 'numeric', 'gt:0'],
            'payments.*.currency' => ['nullable', 'string', 'size:3'],
            'payments.*.exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'payments.*.reference_no' => ['nullable', 'string', 'max:255'],
        ];
    }
}
