<?php

namespace App\Livewire\Concerns;

use App\Support\Money;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;

/**
 * Riel cash next to the normal payment row. Save as app/Livewire/Concerns/PaysInKhr.php
 * Needs InteractsWithSales ($payments, $scopedClientId, paymentMethods()).
 */
trait PaysInKhr
{
    public string $khrReceived = '';

    // change handed back, as typed by the cashier
    public string $changeUsd = '';

    public string $changeKhr = '';

    public function changeIn(string $currency): void
    {
        [$this->changeUsd, $this->changeKhr] = $currency === 'KHR' ? ['0', ''] : ['', '0'];
    }

    #[Computed]
    public function khrRate(): float
    {
        return $this->scopedClientId ? Money::usdToKhr($this->scopedClientId) : 0.0;
    }

    /** The selected payment method, only when it is cash (is_cash = 1) */
    protected function cashMethod()
    {
        $id = (string) ($this->payments[0]['payment_method_id'] ?? '');

        return $this->paymentMethods()->first(fn($m) => (string) $m->id === $id && $m->is_cash);
    }

    /** Riel counts only while a cash method is selected */
    protected function khr(): float
    {
        return $this->cashMethod() ? Money::number($this->khrReceived) : 0.0;
    }

    /** Drop empty rows and add the riel as its own CASH payment */
    protected function withKhr(array $rows): array
    {
        $rows = collect($rows)
            ->map(fn($p) => [...$p, 'amount' => Money::number($p['amount'] ?? 0)])
            ->filter(fn($p) => $p['amount'] > 0)
            ->values()
            ->all();

        $khr = $this->khr();
        if ($khr <= 0) {
            return $this->withChange($rows);
        }

        $error = match (true) {
            $this->khrRate <= 0 => __('Set the exchange rate before taking riel.'),
            fmod($khr, 100) != 0 => __('Riel must be in steps of 100.'),
            default => null,
        };
        if ($error) {
            throw ValidationException::withMessages(['khrReceived' => $error]);
        }

        $rows[] = [
            'payment_method_id' => $this->cashMethod()->id,
            'amount' => $khr,
            'currency' => 'KHR',
            'exchange_rate' => $this->khrRate, // the service reads its own rate again
        ];

        return $this->withChange($rows);
    }

    /** Send the typed change along with the cash row */
    protected function withChange(array $rows): array
    {
        $cashId = (string) $this->cashMethod()?->id;

        foreach ($rows as $i => $row) {
            if ($cashId !== '' && (string) $row['payment_method_id'] === $cashId) {
                $rows[$i] = [...$row, 'change_usd' => $this->changeUsd, 'change_khr' => $this->changeKhr];
                break;
            }
        }

        return $rows;
    }

    /** Screen totals for USD + KHR together */
    protected function tender(float $due, string $currency = 'USD'): array
    {
        $rate = $this->khrRate;
        $other = collect($this->payments)->sum(fn($p) => Money::convert(
            Money::number($p['amount'] ?? 0),
            ($p['currency'] ?? '') ?: $currency,
            $currency,
            $rate
        ));
        $riel = Money::convert($this->khr(), 'KHR', $currency, $rate);
        $paid = $other + $riel;

        if (Money::isRoundingShort($due, $paid, $this->khr(), $currency, $rate)) {
            $paid = $due;
        }

        $paid = round($paid, 2);
        $balance = round($due - $paid, 2);
        $change = max(-$balance, 0);

        return [
            'currency' => $currency,
            'due' => $due,
            'paid' => $paid,
            'balance' => $balance,
            'change' => $change,
            'change_split' => Money::resolveChange($change, $rate, $this->changeUsd, $this->changeKhr),
            'usd_needed' => max(round($due - $riel, 2), 0),
        ];
    }

    /** Button: the customer pays whatever the USD does not cover in riel */
    public function payRestInKhr(float $due, string $currency = 'USD'): void
    {
        $usd = Money::number($this->payments[0]['amount'] ?? 0);
        $riel = Money::convert(max($due - $usd, 0), $currency, 'KHR', $this->khrRate);
        $this->khrReceived = $riel > 0 ? (string) (int) (ceil(round($riel, 2) / 100) * 100) : '';
    }

    public function payAllInKhr(float $due, string $currency = 'USD'): void
    {
        if (isset($this->payments[0])) {
            $this->payments[0]['amount'] = '';
        }
        $this->payRestInKhr($due, $currency);
    }
}
