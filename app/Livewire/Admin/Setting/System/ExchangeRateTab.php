<?php

namespace App\Livewire\Admin\Setting\System;

use App\Models\Client;
use App\Models\ExchangeRate;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ExchangeRateTab extends Component
{
    public ?int $selectedClientId = null;

    public string $baseCurrency = 'USD';

    public string $secondaryCurrency = 'KHR';

    public $exchangeRate = 4100;

    public string $effectiveDate = '';

    public int $khmerDecimals = 0;

    public bool $collapsed = false;

    /**
     * Check whether the current user is Master Admin.
     */
    public function isMasterAdmin(): bool
    {
        return auth()->user()?->hasRole('Master Admin') ?? false;
    }

    /**
     * Available clients for Master Admin.
     */
    #[Computed]
    public function clients()
    {
        abort_unless($this->isMasterAdmin(), 403);

        return Client::query()
            ->select('id', 'name_en', 'name_kh', 'base_currency')
            ->orderBy('name_en')
            ->get();
    }

    /**
     * Get the client ID this component is allowed to manage.
     */
    public function scopedClientId(): ?int
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        if ($user->hasRole('Master Admin')) {
            return $this->selectedClientId
                ? (int) $this->selectedClientId
                : null;
        }

        return $user->client_id
            ? (int) $user->client_id
            : null;
    }

    /**
     * Initialize component.
     */
    public function mount(): void
    {
        $user = auth()->user();

        abort_unless(
            $user && ($user->hasRole('Master Admin') || $user->client_id),
            403
        );

        // Normal users automatically use their own client.
        if (! $user->hasRole('Master Admin')) {
            $this->selectedClientId = (int) $user->client_id;
        }

        $this->effectiveDate = today()->toDateString();

        // Master Admin can select a client first.
        if ($this->scopedClientId()) {
            $this->loadClientSettings();
        }
    }

    /**
     * Load settings when Master Admin changes the selected client.
     */
    public function updatedSelectedClientId(): void
    {
        abort_unless($this->isMasterAdmin(), 403);

        $this->resetValidation();

        unset($this->rateHistory, $this->currentRate);

        if (! $this->selectedClientId) {
            $this->baseCurrency = 'USD';
            $this->secondaryCurrency = 'KHR';
            $this->exchangeRate = 4100;

            return;
        }

        $this->loadClientSettings();
    }

    /**
     * Show the rate that applies to the newly picked date.
     */
    public function updatedEffectiveDate(): void
    {
        $this->resetValidation();

        if ($this->effectiveDate) {
            $this->loadLatestRate();
        }
    }

    /**
     * Load the selected client's currency and latest exchange rate.
     */
    private function loadClientSettings(): void
    {
        $clientId = $this->scopedClientId();

        abort_unless($clientId, 403);

        $client = Client::query()->findOrFail($clientId);

        $this->baseCurrency = strtoupper($client->base_currency ?: 'USD');
        $this->secondaryCurrency = 'KHR';

        $this->effectiveDate = today()->toDateString();

        $this->loadLatestRate();

        unset($this->rateHistory, $this->currentRate);
    }

    /**
     * Load the latest rate effective on or before the selected date.
     */
    private function loadLatestRate(): void
    {
        $clientId = $this->scopedClientId();

        if (! $clientId) {
            return;
        }

        $rate = ExchangeRate::query()
            ->where('client_id', $clientId)
            ->whereDate('effective_date', '<=', $this->effectiveDate)
            ->orderByDesc('effective_date')
            ->first();

        $this->exchangeRate = $rate
            ? (float) $rate->usd_to_khr
            : 4100;
    }

    /**
     * Save daily exchange rate.
     */
    public function save(): void
    {
        $clientId = $this->scopedClientId();

        abort_unless($clientId, 403);

        // Ensure the selected client exists.
        Client::query()->findOrFail($clientId);

        $this->validate(
            [
                'exchangeRate' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
                'effectiveDate' => ['required', 'date'],
                'khmerDecimals' => ['required', 'integer', 'min:0', 'max:2'],
            ],
            attributes: [
                'exchangeRate' => __('Exchange Rate'),
                'effectiveDate' => __('Effective Date'),
            ]
        );

        $rate = round((float) $this->exchangeRate, 2);

        DB::transaction(function () use ($clientId, $rate) {
            ExchangeRate::updateOrCreate(
                [
                    'client_id' => $clientId,
                    'effective_date' => $this->effectiveDate,
                ],
                [
                    'usd_to_khr' => $rate,
                    'created_by' => auth()->id(),
                ]
            );

            // Ensure the client's base currency is USD.
            DB::table('clients')
                ->where('id', $clientId)
                ->update([
                    'base_currency' => 'USD',
                    'updated_at' => now(),
                ]);
        });

        $this->baseCurrency = 'USD';
        $this->secondaryCurrency = 'KHR';
        $this->exchangeRate = $rate;

        unset($this->rateHistory, $this->currentRate);

        $this->dispatch(
            'setting-toast',
            type: 'success',
            message: __('Exchange rate saved successfully.')
        );
    }

    /**
     * The rate in effect today.
     */
    #[Computed]
    public function currentRate()
    {
        $clientId = $this->scopedClientId();

        if (! $clientId) {
            return null;
        }

        return ExchangeRate::query()
            ->where('client_id', $clientId)
            ->whereDate('effective_date', '<=', today())
            ->orderByDesc('effective_date')
            ->first();
    }

    /**
     * Rate history for the selected client.
     */
    #[Computed]
    public function rateHistory()
    {
        $clientId = $this->scopedClientId();

        if (! $clientId) {
            return collect();
        }

        return ExchangeRate::query()
            ->with('creator:id,name_en')
            ->where('client_id', $clientId)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();
    }

    public function render()
    {
        return view('livewire.admin.setting.system.exchange-rate-tab');
    }
}
