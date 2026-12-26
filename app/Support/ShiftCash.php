<?php

namespace App\Support;

use App\Models\CashShift;
use Illuminate\Support\Facades\DB;

class ShiftCash
{
    /** What should be in the drawer, each currency on its own */
    public static function expected(CashShift $shift): array
    {
        $r = DB::table('sale_payments as p')
            ->join('sales as s', 's.id', '=', 'p.sale_id')
            ->join('payment_methods as m', 'm.id', '=', 'p.payment_method_id')
            ->whereRaw('COALESCE(p.cash_shift_id, s.cash_shift_id) = ?', [$shift->id])
            ->where('s.status', '!=', 'void')
            ->where('m.is_cash', true)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN p.currency = 'USD' THEN p.amount ELSE 0 END), 0) as in_usd,
                COALESCE(SUM(CASE WHEN p.currency = 'KHR' THEN p.amount ELSE 0 END), 0) as in_khr,
                COALESCE(SUM(p.change_usd), 0) as out_usd,
                COALESCE(SUM(p.change_khr), 0) as out_khr")
            ->first();

        $data = array_map('floatval', (array) $r);

        return $data + [
            'usd' => round((float) $shift->opening_cash + $data['in_usd'] - $data['out_usd'], 2),
            'khr' => round((float) $shift->opening_cash_khr + $data['in_khr'] - $data['out_khr']),
        ];
    }

    /** Every payment method, with dollars and riel kept apart */
    public static function byMethod(int $shiftId): \Illuminate\Support\Collection
    {
        return DB::table('sale_payments as p')
            ->join('sales as s', 's.id', '=', 'p.sale_id')
            ->join('payment_methods as m', 'm.id', '=', 'p.payment_method_id')
            ->whereRaw('COALESCE(p.cash_shift_id, s.cash_shift_id) = ?', [$shiftId])
            ->where('s.status', '!=', 'void')
            ->groupBy('m.id', 'm.name_en')
            ->orderBy('m.name_en')
            ->selectRaw("m.name_en, COUNT(*) as payments,
                SUM(CASE WHEN p.currency = 'USD' THEN p.amount ELSE 0 END) as usd,
                SUM(CASE WHEN p.currency = 'KHR' THEN p.amount ELSE 0 END) as khr")
            ->get();
    }

    /** After ShiftService::close(): store each currency's figures. Web and API both use this. */
    public static function finalize(CashShift $shift, float $countedUsd, float $countedKhr): CashShift
    {
        $drawer = self::expected($shift);

        $shift->forceFill([
            'expected_cash' => $drawer['usd'],
            'difference' => round($countedUsd - $drawer['usd'], 2),
            'closing_cash_khr' => $countedKhr,
            'expected_cash_khr' => $drawer['khr'],
            'difference_khr' => round($countedKhr - $drawer['khr']),
        ])->save();

        return $shift;
    }
}
