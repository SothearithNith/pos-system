<?php

namespace App\Livewire\Concerns;

use App\Models\Client;
use App\Models\ExchangeRate;

/**
 * People read a rate as "1 USD = 4100 KHR". The database stores
 * "1 unit of this currency = X of the client's base currency".
 */
trait UsesExchangeRate
{
    public function baseCurrency(): string
    {
        return once(fn() => strtoupper(Client::whereKey(auth()->user()?->client_id)->value('base_currency') ?: 'USD'));
    }

    /** Today's KHR per 1 USD, or the latest one before today. */
    public function latestRate(): ?ExchangeRate
    {
        return ExchangeRate::where('client_id', auth()->user()?->client_id)
            ->whereDate('effective_date', '<=', now())
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();
    }

    /** Link to the saved record only when its rate was not changed by hand. */
    public function rateId($khrPerUsd): ?int
    {
        $rate = $this->latestRate();

        return $rate && abs((float) $rate->usd_to_khr - (float) $khrPerUsd) < 0.005 ? $rate->id : null;
    }

    /** 0 means a rate is needed and missing. */
    public function toBase(string $currency, $khrPerUsd): float
    {
        if ($currency === $this->baseCurrency()) {
            return 1;
        }

        $khr = (float) $khrPerUsd;

        if ($khr <= 0) {
            return 0;
        }

        return $this->baseCurrency() === 'KHR' ? $khr : round(1 / $khr, 8);
    }
}
