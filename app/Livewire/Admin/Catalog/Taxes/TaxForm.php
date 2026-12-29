<?php

namespace App\Livewire\Admin\Catalog\Taxes;

use App\Models\Tax;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Form;

class TaxForm extends Form
{
    /** Change these if your tax_type column stores other values. */
    public const TYPES = [
        'exclusive' => 'Exclusive',
        'inclusive' => 'Inclusive',
    ];

    public ?Tax $tax = null;

    public string $client_id = '';
    public string $name_en = '';
    public string $name_kh = '';
    public string $code = '';
    public string $rate = '';
    public string $tax_type = 'exclusive';
    public string $description = '';
    public bool $is_default = false;
    public bool $is_active = true;

    private function ownerId(): ?int
    {
        return $this->client_id !== '' ? (int) $this->client_id : null;
    }

    public function rules(): array
    {
        $ownerId = $this->ownerId();

        return [
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'name_en' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('taxes', 'code')
                    ->where(fn($q) => $ownerId
                        ? $q->where('client_id', $ownerId)
                        : $q->whereNull('client_id'))
                    ->ignore($this->tax?->id),
                function (string $attribute, mixed $value, \Closure $fail) use ($ownerId) {
                    if ($ownerId && Tax::whereNull('client_id')->where('code', $value)->exists()) {
                        $fail(__('This code is already used by a shared tax.'));
                    }
                },
            ],
            'rate' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'tax_type' => ['required', Rule::in(array_keys(self::TYPES))],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name_en.required' => __('The English name is required.'),
            'code.unique' => __('This tax code already exists.'),
        ];
    }

    public function setTax(Tax $tax): void
    {
        $this->tax = $tax;
        $this->client_id = (string) ($tax->client_id ?? '');
        $this->name_en = (string) $tax->name_en;
        $this->name_kh = (string) $tax->name_kh;
        $this->code = (string) $tax->code;
        $this->rate = (string) $tax->rate;
        $this->tax_type = (string) $tax->tax_type;
        $this->description = (string) $tax->description;
        $this->is_default = (bool) $tax->is_default;
        $this->is_active = (bool) $tax->is_active;
    }

    /** Creates or updates the tax. A scoped client can only save as itself. */
    public function save(?int $scopedClientId): void
    {
        // The owner never changes after creation.
        if ($this->tax) {
            $this->client_id = (string) ($this->tax->client_id ?? '');
        } elseif ($scopedClientId) {
            $this->client_id = (string) $scopedClientId;
        }

        $this->name_en = trim($this->name_en);
        $this->name_kh = trim($this->name_kh);
        $this->code = mb_strtoupper(trim($this->code));
        $this->description = trim($this->description);

        $data = $this->validate();

        $data['client_id'] = $this->ownerId();
        $data['name_kh'] = $data['name_kh'] ?: null;
        $data['description'] = $data['description'] ?: null;

        // A default tax must be usable at checkout.
        if ($data['is_default']) {
            $data['is_active'] = true;
        }

        DB::transaction(function () use ($data) {
            $tax = $this->tax ?? new Tax();
            $tax->fill($data)->save();

            if ($tax->is_default) {
                self::clearOtherDefaults($tax);
            }
        });
    }

    /** Keeps one default per owner (each client, plus the shared list). */
    public static function clearOtherDefaults(Tax $tax): void
    {
        Tax::query()
            ->when(
                $tax->client_id,
                fn($q, $id) => $q->where('client_id', $id),
                fn($q) => $q->whereNull('client_id'),
            )
            ->whereKeyNot($tax->id)
            ->where('is_default', true)
            ->get()
            ->each->update(['is_default' => false]); // one by one, so activity is logged
    }
}
