<?php

namespace App\Http\Requests\Api\V1;

use App\Models\SerialNumber;
use App\Models\Unit;
use App\Models\Variant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $own = $this->user()?->client_id;
        $product = $this->route('product');

        abort_if($own && $product && (int) $product->client_id !== (int) $own, 404);

        return true;
    }

    protected function prepareForValidation(): void
    {
        // a client user can never create for another client
        if ($own = $this->user()?->client_id) {
            $this->merge(['client_id' => (int) $own]);
        }
    }

    public function rules(): array
    {
        $isPost = $this->isMethod('POST') && ! $this->route('product');
        $product = $this->route('product');
        $clientId = (int) ($product?->client_id ?? $this->input('client_id'));
        $type = (int) $this->input('type', $product?->type ?? 0);
        $required = $isPost ? 'required' : 'sometimes';

        // shared rows (no client) or this client's own
        $owned = fn (string $table) => Rule::exists($table, 'id')->where(
            fn ($q) => $q->where(fn ($w) => $w->whereNull('client_id')->orWhere('client_id', $clientId))
        );

        return [
            'client_id' => [$isPost ? 'required' : 'sometimes', 'integer', 'exists:clients,id'],
            'type' => ['sometimes', 'integer', Rule::in([0, 1, 2])],
            'unit_id' => [$required, 'integer', $owned('units')],
            'category_id' => ['sometimes', 'nullable', 'integer', $owned('categories')],
            'brand_id' => ['sometimes', 'nullable', 'integer', $owned('brands')],
            'has_serial' => ['sometimes', 'boolean', function ($attribute, $value, $fail) use ($product, $type) {
                $on = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                $unit = Unit::find((int) $this->input('unit_id', $product?->unit_id));

                if ($on && $type !== 0) {
                    $fail('Only standard products can use serial numbers.');
                } elseif ($on && $unit?->allow_decimal) {
                    $fail('Serial numbers need a unit without decimals.');
                } elseif (! $on && $product && SerialNumber::whereIn('variant_id', Variant::where('product_id', $product->id)->select('id'))->exists()) {
                    $fail('This product already has serial numbers, so this cannot be turned off.');
                }
            }],
            'name_en' => [$required, 'string', 'max:255',
                Rule::unique('products', 'name_en')->where('client_id', $clientId)->ignore($product?->id)],
            'name_kh' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'base_price' => [$required, 'numeric', 'min:0'],
            'cost_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],

            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_link' => ['nullable', 'url', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],

            'color_ids' => ['sometimes', 'array'],
            'color_ids.*' => ['integer', 'distinct', $owned('colors')],
            'size_ids' => ['sometimes', 'array'],
            'size_ids.*' => ['integer', 'distinct', $owned('sizes')],
            'color_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'color_links.*' => ['nullable', 'url:http,https', 'max:2048'],
            'variants' => ['sometimes', 'array'],
            'variants.*.color_id' => ['nullable', 'integer'],
            'variants.*.size_id' => ['nullable', 'integer'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.sku' => ['nullable', 'string', 'max:100', 'distinct:ignore_case', Rule::unique('variants', 'sku')],
            'variants.*.barcode' => ['nullable', 'string', 'max:100', 'distinct', Rule::unique('variants', 'barcode')],

            'combo_items' => [
                Rule::requiredIf($type === 2 && ($isPost || (int) $product?->type !== 2)),
                'array', 'min:1',
            ],
            'combo_items.*.variant_id' => ['bail', 'required', 'uuid', 'distinct', function ($attribute, $value, $fail) use ($clientId) {
                $ok = Variant::whereKey($value)->whereHas('product', fn ($q) => $q
                    ->where('client_id', $clientId)
                    ->where(fn ($t) => $t->whereNull('type')->orWhere('type', '!=', 2)))->exists();

                if (! $ok) {
                    $fail('This item cannot be put in the set.');
                }
            }],
            'combo_items.*.quantity' => ['required', 'integer', 'min:1'],
            'combo_items.*.group_no' => ['nullable', 'integer', 'min:1'],
            'combo_items.*.group_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $groups = collect($this->input('combo_items', []))->whereNotNull('group_no')->groupBy('group_no');

            if ($groups->contains(fn ($rows) => $rows->pluck('quantity')->unique()->count() > 1)) {
                $validator->errors()->add('combo_items', 'Choices in one group must have the same quantity.');
            }
        }];
    }
    public function messages(): array
    {
        return [
            'client_id.required' => 'Client is required.',
            'client_id.exists' => 'Selected client does not exist.',
            'category_id.exists' => 'Selected category does not belong to this client.',
            'brand_id.exists' => 'Selected brand is invalid for this client.',
            'type.in' => 'Product type must be 0 (standard), 1 (service), or 2 (combo).',
            'name_en.required' => 'English product name is required.',
            'name_en.unique' => 'This product name already exists for this client.',
            'base_price.required' => 'Product base price is required.',
            'image.image' => 'The uploaded file must be an image.',
            'image.max' => 'Image size cannot exceed 5MB.',
            'image_link.url' => 'Image link must be a valid URL.',
            'combo_items.required' => 'Combo products must have at least one component item.',
            'combo_items.*.variant_id.exists' => 'One or more selected combo variants do not exist.',
            'combo_items.*.quantity.min' => 'Combo item quantity must be at least 1.',
        ];
    }
}
