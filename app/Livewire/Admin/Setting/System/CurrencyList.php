<?php

namespace App\Livewire\Admin\Setting\System;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Client;
use App\Models\ExchangeRate;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Exchange Rates')]
class CurrencyList extends Component
{
    use WithAlerts;

    private const DEFAULT_RATE = 4100;

    private const HISTORY_LIMIT = 30;

    public ?int $selectedClientId = null;

    public $exchangeRate = self::DEFAULT_RATE;

    public string $effectiveDate = '';

    public bool $collapsed = false;

    public function mount(): void
    {
        $this->authorizePermission('currencies.view');

        $user = auth()->user();
        abort_unless($this->isMasterAdmin() || $user->client_id, 403);

        if (! $this->isMasterAdmin()) {
            $this->selectedClientId = (int) $user->client_id;
        }

        $this->effectiveDate = today()->toDateString();
        $this->loadRate();
    }

    public function isMasterAdmin(): bool
    {
        return auth()->user()?->hasRole('Master Admin') ?? false;
    }

    public function scopedClientId(): ?int
    {
        $id = $this->isMasterAdmin() ? $this->selectedClientId : auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    #[Computed]
    public function clients()
    {
        abort_unless($this->isMasterAdmin(), 403);

        return Client::query()
            ->select('id', 'name_en', 'name_kh', 'base_currency')
            ->orderBy('name_en')
            ->get();
    }

    public function updatedSelectedClientId(): void
    {
        abort_unless($this->isMasterAdmin(), 403);

        $this->resetValidation();
        $this->effectiveDate = today()->toDateString();
        unset($this->currentRate, $this->rateHistory);
        $this->loadRate();
    }

    public function updatedEffectiveDate(): void
    {
        $this->resetValidation();
        $this->loadRate();
    }

    public function save(): void
    {
        // Checked again here: mount() does not run on later actions.
        $this->authorizePermission('currencies.update');

        $clientId = $this->scopedClientId();
        abort_unless($clientId, 403);
        $client = Client::query()->findOrFail($clientId);

        $this->validate(
            [
                'exchangeRate' => ['required', 'numeric', 'min:0.01', 'max:999999999999'],
                'effectiveDate' => ['required', 'date'],
            ],
            attributes: [
                'exchangeRate' => __('Exchange Rate'),
                'effectiveDate' => __('Effective Date'),
            ]
        );

        $rate = round((float) $this->exchangeRate, 2);

        DB::transaction(function () use ($client, $rate) {
            $record = ExchangeRate::query()
                ->where('client_id', $client->id)
                ->whereDate('effective_date', $this->effectiveDate)
                ->first()
                ?? new ExchangeRate([
                    'client_id' => $client->id,
                    'effective_date' => $this->effectiveDate,
                ]);

            $record->fill(['usd_to_khr' => $rate, 'created_by' => auth()->id()])->save();

            // Saved through the model so that model events still fire.
            $client->forceFill(['base_currency' => 'USD'])->save();
        });

        $this->exchangeRate = $rate;
        unset($this->currentRate, $this->rateHistory);

        $this->toast('success', __('Exchange rate saved successfully.'));
    }

    #[Computed]
    public function currentRate()
    {
        $clientId = $this->scopedClientId();

        return $clientId ? $this->rateOn($clientId, today()->toDateString()) : null;
    }

    /** One extra row is loaded so the oldest visible row can show its change. */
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
            ->limit(self::HISTORY_LIMIT + 1)
            ->get();
    }

    public function render()
    {
        return view('livewire.admin.setting.system.currency-list');
    }

    private function loadRate(): void
    {
        $clientId = $this->scopedClientId();
        $rate = $clientId && $this->effectiveDate
            ? $this->rateOn($clientId, $this->effectiveDate)
            : null;

        $this->exchangeRate = $rate ? (float) $rate->usd_to_khr : self::DEFAULT_RATE;
    }

    private function rateOn(int $clientId, string $date): ?ExchangeRate
    {
        return ExchangeRate::query()
            ->where('client_id', $clientId)
            ->whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')
            ->first();
    }

    private function authorizePermission(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission), 403);
    }
}
