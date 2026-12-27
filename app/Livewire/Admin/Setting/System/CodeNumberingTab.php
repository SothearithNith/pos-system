<?php

namespace App\Livewire\Admin\Setting\System;

use App\Livewire\Concerns\WithAlerts;
use App\Services\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class CodeNumberingTab extends Component
{
    use WithAlerts;
    public array $rows = [];

    public array $collapsed = [];

    private const TYPES = [
        'invoice' => [
            'label' => 'Invoice (Sales)',
            'desc' => 'Used on POS receipts and sales invoices',
            'icon' => 'bi-receipt',
            'default_prefix' => 'INV',
        ],
        'stock_adjustment' => [
            'label' => 'Stock Adjustment',
            'desc' => 'Used when adjusting inventory quantities',
            'icon' => 'bi-sliders',
            'default_prefix' => 'ADJ',
        ],
        'stock_transfer' => [
            'label' => 'Stock Transfer',
            'desc' => 'Used when transferring stock between locations',
            'icon' => 'bi-arrow-left-right',
            'default_prefix' => 'TRF',
        ],
        'customer' => [
            'label' => 'Customer',
            'desc' => 'Used when creating customer profiles',
            'icon' => 'bi-person-badge',
            'default_prefix' => 'CUS',
        ],
        'purchase' => [
            'label' => 'Purchase',
            'desc' => 'Used on supplier purchase orders',
            'icon' => 'bi-bag-check',
            'default_prefix' => 'PO',
        ],
    ];

    #[Computed]
    public function scopedClientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    public function mount(): void
    {
        if (!auth()->user()->hasRole('Master Admin')) {
            abort_unless($this->scopedClientId, 403);
        }

        $this->loadRows();
    }

    private function loadRows(): void
    {
        $existing = DB::table('code_sequences')
            ->where('client_id', $this->scopedClientId)
            ->get()
            ->keyBy('type');

        $this->rows = [];
        foreach (self::TYPES as $type => $meta) {
            $saved = $existing->get($type);

            $this->rows[$type] = [
                'type' => $type,
                'label' => $meta['label'],
                'desc' => $meta['desc'],
                'icon' => $meta['icon'],
                'default_prefix' => $meta['default_prefix'],
                'prefix' => $saved->prefix ?? $meta['default_prefix'],
                'pattern' => $saved->pattern ?? '{PREFIX}-{YEAR}-{SEQ:4}',
                'pad_length' => (int) ($saved->pad_length ?? 4),
                'reset_period' => $saved->reset_period ?? 'never',
                'last_number' => (int) ($saved->last_number ?? 0),
                'period_key' => $saved->period_key ?? null,
            ];

            $this->collapsed[$type] ??= false;
        }
    }

    public function toggleCollapse(string $type): void
    {
        if (array_key_exists($type, $this->collapsed)) {
            $this->collapsed[$type] = ! $this->collapsed[$type];
        }
    }

    public function expandAll(): void
    {
        foreach (array_keys($this->rows) as $type) {
            $this->collapsed[$type] = false;
        }
    }

    public function collapseAll(): void
    {
        foreach (array_keys($this->rows) as $type) {
            $this->collapsed[$type] = true;
        }
    }

    public function appendToken(string $type, string $token): void
    {
        if (! isset($this->rows[$type])) {
            return;
        }

        $current = trim((string) ($this->rows[$type]['pattern'] ?? ''));
        $this->rows[$type]['pattern'] = $current === ''
            ? $token
            : $current . '-' . $token;
    }

    public function applyStyle(string $type, string $pattern): void
    {
        if (isset($this->rows[$type])) {
            $this->rows[$type]['pattern'] = $pattern;
        }
    }

    public function humanFormat(array $row): string
    {
        $pattern = trim((string) ($row['pattern'] ?? ''));
        if ($pattern === '') {
            return __('Prefix + Client + Running Number');
        }

        $parts = explode('-', $pattern);
        $friendly = array_map(function (string $part): string {
            return match (true) {
                $part === '{PREFIX}' => __('Prefix'),
                $part === '{YEAR}' => __('Year (2027)'),
                $part === '{YY}' => __('Short Year (27)'),
                $part === '{MONTH}' => __('Month (01)'),
                $part === '{SEQ}' || preg_match('/^\{SEQ:\d+\}$/', $part) === 1 => __('Number'),
                $part === '{CLIENT}' || preg_match('/^\{CLIENT:\d+\}$/', $part) === 1 => __('Shop ID'),
                default => trim($part, '{}'),
            };
        }, $parts);

        return implode(' · ', array_filter($friendly));
    }

    public function previewCode(array $row): string
    {
        $clientId = (int) $this->scopedClientId;
        $prefix = strtoupper(trim((string) ($row['prefix'] ?? ''))) ?: $row['default_prefix'];
        $pad = max(1, min(10, (int) ($row['pad_length'] ?? 4)));
        $next = max(0, (int) ($row['last_number'] ?? 0)) + 1;
        $pattern = trim((string) ($row['pattern'] ?? ''));

        if ($pattern === '') {
            return sprintf(
                '%s-%s-%s',
                $prefix,
                str_pad((string) $clientId, 2, '0', STR_PAD_LEFT),
                str_pad((string) $next, $pad, '0', STR_PAD_LEFT),
            );
        }

        return CodeGenerator::renderPattern($pattern, $prefix, $clientId, $next, $pad);
    }

    public function save(): void
    {
        $clientId = $this->scopedClientId;
        abort_unless($clientId, 403);

        $this->validate([
            'rows.*.prefix' => ['nullable', 'string', 'max:20'],
            'rows.*.pattern' => ['nullable', 'string', 'max:120'],
            'rows.*.pad_length' => ['required', 'integer', 'min:1', 'max:10'],
            'rows.*.reset_period' => ['required', 'in:never,yearly,monthly'],
            'rows.*.last_number' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($clientId) {
            foreach ($this->rows as $type => $row) {
                $prefix = strtoupper(trim((string) ($row['prefix'] ?? '')));
                $pattern = trim((string) ($row['pattern'] ?? ''));
                $pad = (int) $row['pad_length'];
                $resetPeriod = (string) $row['reset_period'];
                $lastNumber = (int) $row['last_number'];

                $periodKey = match ($resetPeriod) {
                    'yearly' => now()->format('Y'),
                    'monthly' => now()->format('Y-m'),
                    default => null,
                };

                DB::table('code_sequences')->upsert(
                    [
                        'client_id' => $clientId,
                        'type' => $type,
                        'last_number' => $lastNumber,
                        'pattern' => $pattern !== '' ? $pattern : null,
                        'prefix' => $prefix !== '' ? $prefix : null,
                        'pad_length' => $pad,
                        'reset_period' => $resetPeriod,
                        'period_key' => $periodKey,
                    ],
                    ['client_id', 'type'],
                    ['last_number', 'pattern', 'prefix', 'pad_length', 'reset_period', 'period_key'],
                );
            }
        });

        $this->loadRows();
        $this->toast('success', __('Code numbering saved.')); 
    }

    public function render()
    {
        return view('livewire.admin.setting.system.code-numbering-tab');
    }
}
