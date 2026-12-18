<?php

namespace App\Services;

use App\Exceptions\StockException;
use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    public function open(User $user, int $registerId, float $openingCash, ?string $note): CashShift
    {
        return DB::transaction(function () use ($user, $registerId, $openingCash, $note) {
            $register = CashRegister::whereKey($registerId)->where('is_active', true)->lockForUpdate()->firstOrFail();

            // honour user_locations when the user has any
            $allowed = $user->locations()->pluck('stock_locations.id')->push($user->default_location_id)->filter()->unique();
            if ($allowed->isNotEmpty() && ! $allowed->contains($register->location_id)) {
                throw new StockException('You are not allowed to work in this location.');
            }

            if (CashShift::withoutGlobalScopes()->where('cash_register_id', $register->id)->where('status', 'open')->exists()) {
                throw new StockException('This cash register already has an open shift.');
            }
            if (CashShift::withoutGlobalScopes()->where('cashier_id', $user->id)->where('status', 'open')->exists()) {
                throw new StockException('You already have an open shift. Close it first.');
            }

            return CashShift::create([
                'client_id' => $user->client_id,
                'cash_register_id' => $register->id,
                'cashier_id' => $user->id,
                'opening_cash' => $openingCash,
                'status' => 'open',
                'note' => $note,
            ]);
        });
    }

    public function close(CashShift $shift, float $closingCash, ?string $note): CashShift
    {
        return DB::transaction(function () use ($shift, $closingCash, $note) {
            $s = CashShift::withoutGlobalScopes()->whereKey($shift->id)->lockForUpdate()->first();

            if ($s->status !== 'open') {
                throw new StockException('This shift is already closed.');
            }

            $holdCount = DB::table('sales')
                ->where('cash_shift_id', $s->id)
                ->where('status', 'hold')
                ->count();

            if ($holdCount > 0) {
                throw new StockException(
                    "Cannot close shift: {$holdCount} held sale(s) must be completed or deleted first."
                );
            }

            $expected = round((float) $s->opening_cash + $this->cashIn($s->id), 2);

            $s->update([
                'expected_cash' => $expected,
                'closing_cash' => $closingCash,
                'difference' => round($closingCash - $expected, 2),
                'status' => 'closed',
                'closed_at' => now(),
                'note' => $note ?? $s->note,
            ]);

            return $s;
        });
    }

    /** cash taken in completed sales minus change given back (void sales are ignored) */
    public function cashIn(int $shiftId): float
    {
        $cash = DB::table('sale_payments as sp')
            ->join('sales as s', 's.id', '=', 'sp.sale_id')
            ->join('payment_methods as pm', 'pm.id', '=', 'sp.payment_method_id')
            ->where('s.cash_shift_id', $shiftId)
            ->where('s.status', 'completed')
            ->where('pm.is_cash', true)
            ->sum('sp.amount_base');

        $change = DB::table('sales')
            ->where('cash_shift_id', $shiftId)
            ->where('status', 'completed')
            ->sum('change_amount');

        return round((float) $cash - (float) $change, 2);
    }

    public function summary(CashShift $shift): array
    {
        $sales = DB::table('sales')->where('cash_shift_id', $shift->id);
        $cashIn = $this->cashIn($shift->id);

        return [
            'sales_count' => (clone $sales)->where('status', 'completed')->count(),
            'sales_total' => round((float) (clone $sales)->where('status', 'completed')->sum('total'), 2),
            'void_count' => (clone $sales)->where('status', 'void')->count(),
            'hold_count' => (clone $sales)->where('status', 'hold')->count(),
            'cash_in' => $cashIn,
            'expected_cash' => round((float) $shift->opening_cash + $cashIn, 2),
            'by_payment_method' => DB::table('sale_payments as sp')
                ->join('sales as s', 's.id', '=', 'sp.sale_id')
                ->join('payment_methods as pm', 'pm.id', '=', 'sp.payment_method_id')
                ->where('s.cash_shift_id', $shift->id)
                ->where('s.status', 'completed')
                ->groupBy('pm.code', 'pm.name_en')
                ->selectRaw('pm.code, pm.name_en, count(*) as payments, sum(sp.amount_base) as amount')
                ->get(),
        ];
    }
}
