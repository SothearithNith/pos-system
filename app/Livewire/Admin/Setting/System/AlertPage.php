<?php

namespace App\Livewire\Admin\Setting\System;

use App\Livewire\Concerns\WithAlerts;
use App\Models\StockLocation;
use App\Models\TelegramNotificationRoute;
use App\Models\TelegramNotificationSetting;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AlertPage extends Component
{
    use WithAlerts;

    /** Notification switches, one column each on the route. */
    private const TYPES = [
        'allow_sale',
        'allow_sale_void',
        'allow_refund',
        'allow_purchase',
        'allow_payment',
        'allow_expense',
        'allow_stock_transfer',
        'allow_stock_adjustment',
        'allow_stock_count',
        'allow_low_stock',
    ];

    public string $bot_token = '';
    public bool $is_active = true;

    public string $location_id = '';
    public string $group_id = '';
    public string $message_thread_id = '';

    public bool $allow_sale = true;
    public bool $allow_sale_void = true;
    public bool $allow_refund = true;
    public bool $allow_purchase = true;
    public bool $allow_payment = true;
    public bool $allow_expense = true;
    public bool $allow_stock_transfer = true;
    public bool $allow_stock_adjustment = true;
    public bool $allow_stock_count = true;
    public bool $allow_low_stock = true;

    public bool $route_active = true;

    /** Topic ID per notification type, e.g. ['allow_sale' => '2', 'allow_sale_void' => '5']. */
    public array $topics = [];

    #[Locked]
    public ?int $editingRouteId = null;

    private function clientId(): ?int
    {
        return auth()->user()->client_id ? (int) auth()->user()->client_id : null;
    }

    /** Every write needs a client: Master users have none. */
    private function requireClientId(): int
    {
        abort_unless($this->clientId(), 403);

        return $this->clientId();
    }

    private function findRoute(int $id): TelegramNotificationRoute
    {
        return TelegramNotificationRoute::where('client_id', $this->requireClientId())->findOrFail($id);
    }

    public function mount(): void
    {
        // The token itself is never sent to the browser.
        $this->is_active = (bool) (TelegramNotificationSetting::where('client_id', $this->clientId())
            ->first()?->is_active ?? true);
    }

    public function saveBot(): void
    {
        $clientId = $this->requireClientId();
        $exists = TelegramNotificationSetting::where('client_id', $clientId)->exists();

        $this->bot_token = trim($this->bot_token);

        $this->validate([
            // required the first time only, so the bot can be switched on/off later
            'bot_token' => [$exists ? 'nullable' : 'required', 'string', 'max:1000', 'regex:/^\d+:[A-Za-z0-9_-]+$/'],
            'is_active' => ['boolean'],
        ], [
            'bot_token.required' => __('The bot token is required.'),
            'bot_token.regex' => __('The bot token format is not valid.'),
        ]);

        $data = ['is_active' => $this->is_active];

        if ($this->bot_token !== '') {
            $data['bot_token'] = $this->bot_token;
        }

        TelegramNotificationSetting::updateOrCreate(['client_id' => $clientId], $data);

        $this->bot_token = '';

        $this->toast('success', __('Telegram bot saved successfully.'));
    }

    public function editRoute(int $id): void
    {
        $route = $this->findRoute($id);

        $this->resetValidation();

        $this->editingRouteId = $route->id;
        $this->location_id = (string) $route->location_id;
        $this->group_id = (string) $route->group_id;
        $this->message_thread_id = (string) ($route->message_thread_id ?? '');

        foreach (self::TYPES as $type) {
            $this->{$type} = (bool) $route->{$type};
        }

        $this->route_active = (bool) $route->is_active;
        $this->topics = array_map('strval', $route->topic_ids ?? []);
    }

    public function resetRouteForm(): void
    {
        $this->reset(['editingRouteId', 'location_id', 'group_id', 'message_thread_id', 'route_active', 'topics', ...self::TYPES]);
        $this->resetValidation();
    }

    public function saveRoute(): void
    {
        $clientId = $this->requireClientId();

        $this->group_id = trim($this->group_id);

        $this->validate([
            'location_id' => [
                'required',
                'integer',
                Rule::exists('stock_locations', 'id')->where('client_id', $clientId),
            ],
            // numeric chat id (-100123456789) or @channelname
            'group_id' => ['required', 'string', 'max:100', 'regex:/^(-?\d+|@[A-Za-z][A-Za-z0-9_]{4,})$/'],
            'message_thread_id' => ['nullable', 'integer', 'min:1'],
            'route_active' => ['boolean'],
            'topics' => ['array'],
            'topics.*' => ['nullable', 'integer', 'min:1'],
            ...array_fill_keys(self::TYPES, ['boolean']),
        ], [
            'location_id.required' => __('Please select a location.'),
            'location_id.exists' => __('The selected location does not exist.'),
            'group_id.required' => __('The Telegram group ID is required.'),
            'group_id.regex' => __('Enter a group ID such as -100123456789.'),
            'message_thread_id.integer' => __('The topic ID must be a number.'),
            'message_thread_id.min' => __('The topic ID must be a number.'),
            'topics.*.integer' => __('The topic ID must be a number.'),
            'topics.*.min' => __('The topic ID must be a number.'),
        ]);

        $hasBot = TelegramNotificationSetting::where('client_id', $clientId)->where('is_active', true)->exists();

        if (! $hasBot) {
            $this->toast('error', __('Please configure and activate your Telegram bot first.'));
            return;
        }

        // One route per location (ignoring the one being edited).
        $taken = TelegramNotificationRoute::where('client_id', $clientId)
            ->where('location_id', (int) $this->location_id)
            ->when($this->editingRouteId, fn($q) => $q->where('id', '!=', $this->editingRouteId))
            ->exists();

        if ($taken) {
            $this->addError('location_id', __('This location already has a Telegram group.'));
            return;
        }

        $data = [
            'client_id' => $clientId,
            'location_id' => (int) $this->location_id,
            'group_id' => $this->group_id,
            'message_thread_id' => $this->message_thread_id !== '' ? (int) $this->message_thread_id : null,
            'is_active' => $this->route_active,
            // only filled boxes are kept; empty ones use the default topic
            'topic_ids' => collect($this->topics)
                ->only(self::TYPES)
                ->filter(fn($id) => filled($id))
                ->map(fn($id) => (int) $id)
                ->all(),
        ];

        foreach (self::TYPES as $type) {
            $data[$type] = $this->{$type};
        }

        // Editing updates that same row, even when its location was changed.
        if ($this->editingRouteId) {
            $this->findRoute($this->editingRouteId)->update($data);
        } else {
            TelegramNotificationRoute::create($data);
        }

        $this->resetRouteForm();

        $this->toast('success', __('Telegram notification route saved successfully.'));
    }

    public function deleteRoute(int $id): void
    {
        $this->findRoute($id)->delete();

        if ($this->editingRouteId === $id) {
            $this->resetRouteForm();
        }

        $this->toast('success', __('Telegram notification route deleted successfully.'));
    }

    public function render()
    {
        $clientId = $this->clientId();

        return view('livewire.admin.setting.system.alert-page', [
            'hasClient' => (bool) $clientId,
            'locations' => StockLocation::where('client_id', $clientId)
                ->where(fn($q) => $q->where('is_active', true)
                    // keep the edited location selectable even if it was deactivated
                    ->when($this->location_id !== '', fn($w) => $w->orWhere('id', (int) $this->location_id)))
                ->orderBy('name_en')
                ->get(),
            'setting' => TelegramNotificationSetting::where('client_id', $clientId)->first(),
            'routes' => TelegramNotificationRoute::with('location')
                ->where('client_id', $clientId)
                ->latest()
                ->get(),
        ]);
    }
}
