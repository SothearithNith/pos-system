<?php

namespace App\Livewire\Admin\Setting\System;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ExchangeRateTab extends Component
{
    public string $baseCurrency = 'USD';

    public string $secondaryCurrency = 'KHR';

    public $exchangeRate = 4100;

    public int $khmerDecimals = 0;

    public bool $collapsed = false;

    #[Computed]
    public function scopedClientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    public function mount(): void
    {
        abort_unless(
            auth()->user()->hasRole('Master Admin') || $this->scopedClientId,
            403
        );

        $client = DB::table('clients')->where('id', $this->scopedClientId)->first();
        if (! $client) {
            return;
        }

        if (Schema::hasColumn('clients', 'default_currency') && ! empty($client->default_currency)) {
            $this->baseCurrency = strtoupper((string) $client->default_currency);
        }

        if (Schema::hasColumn('clients', 'exchange_rate') && (float) $client->exchange_rate > 0) {
            $this->exchangeRate = (float) $client->exchange_rate;
        }

        if (Schema::hasColumn('clients', 'settings') && ! empty($client->settings)) {
            $decoded = is_array($client->settings) ? $client->settings : json_decode((string) $client->settings, true);
            if (is_array($decoded)) {
                $this->baseCurrency = strtoupper((string) ($decoded['base_currency'] ?? $this->baseCurrency));
                $this->secondaryCurrency = strtoupper((string) ($decoded['secondary_currency'] ?? $this->secondaryCurrency));
                if (! empty($decoded['exchange_rate']) && (float) $decoded['exchange_rate'] > 0) {
                    $this->exchangeRate = (float) $decoded['exchange_rate'];
                }
                if (isset($decoded['khmer_decimals'])) {
                    $this->khmerDecimals = (int) $decoded['khmer_decimals'];
                }
            }
        }
    }

    public function setPresetRate($rate): void
    {
        $this->exchangeRate = (float) $rate;
    }

    public function save(): void
    {
        $clientId = $this->scopedClientId;
        abort_unless($clientId, 403);

        $this->validate([
            'baseCurrency' => ['required', 'string', 'size:3'],
            'secondaryCurrency' => ['required', 'string', 'size:3'],
            'exchangeRate' => ['required', 'numeric', 'gt:0'],
            'khmerDecimals' => ['required', 'integer', 'min:0', 'max:2'],
        ]);

        $base = strtoupper(trim($this->baseCurrency));
        $secondary = strtoupper(trim($this->secondaryCurrency));
        $rate = round((float) $this->exchangeRate, 4);

        $updates = [];

        if (Schema::hasColumn('clients', 'default_currency')) {
            $updates['default_currency'] = $base;
        }

        if (Schema::hasColumn('clients', 'exchange_rate')) {
            $updates['exchange_rate'] = $rate;
        }

        if (Schema::hasColumn('clients', 'settings')) {
            $current = DB::table('clients')->where('id', $clientId)->value('settings');
            $settings = is_array($current) ? $current : (json_decode((string) $current, true) ?: []);
            $settings['base_currency'] = $base;
            $settings['secondary_currency'] = $secondary;
            $settings['exchange_rate'] = $rate;
            $settings['khmer_decimals'] = (int) $this->khmerDecimals;
            $updates['settings'] = json_encode($settings);
        }

        if ($updates !== []) {
            $updates['updated_at'] = now();
            DB::table('clients')->where('id', $clientId)->update($updates);
        }

        $this->baseCurrency = $base;
        $this->secondaryCurrency = $secondary;
        $this->exchangeRate = $rate;

        $this->dispatch('setting-toast', type: 'success', message: __('Exchange rate saved.'));
    }

    public function render()
    {
        return view('livewire.admin.setting.system.exchange-rate-tab');
    }
}
