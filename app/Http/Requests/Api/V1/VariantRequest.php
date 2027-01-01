<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $own = $this->user()?->client_id;
        $variant = $this->route('variant');

        abort_if($own && $variant && (int) $variant->product?->client_id !== (int) $own, 404);

        return true;
    }

    public function rules(): array
    {
        $isCreating = ! $this->route('variant');
        $variant = $this->route('variant');
        $own = $this->user()?->client_id;
        $product = Product::find($this->input('product_id', $variant?->product_id));
        $clientId = (int) ($own ?? $product?->client_id);

        $owned = fn (string $table) => Rule::exists($table, 'id')->where(
            fn ($q) => $q->where(fn ($w) => $w->whereNull('client_id')->orWhere('client_id', $clientId))
        );
        $productRule = Rule::exists('products', 'id');
        if ($own) {
            $productRule->where('client_id', $own);
        }

        // with size_ids, sku is only a prefix and the service checks it
        $sku = $this->filled('size_ids')
            ? ['sometimes', 'nullable', 'string', 'max:80']
            : [$isCreating ? 'required' : 'sometimes', 'string', 'max:100', Rule::unique('variants', 'sku')->ignore($variant)];

        return [
            'product_id' => [$isCreating ? 'required' : 'sometimes', 'uuid', $productRule],
            'color_id' => ['sometimes', 'nullable', 'integer', $owned('colors')],
            'size_id' => ['sometimes', 'nullable', 'integer', $owned('sizes')],
            'size_ids' => ['sometimes', 'array', 'min:1'],
            'size_ids.*' => ['integer', 'distinct', $owned('sizes')],
            'sku' => $sku,
            'barcode' => ['sometimes', 'nullable', 'string', 'max:100', Rule::unique('variants', 'barcode')->ignore($variant)],
            'name_en' => [$isCreating ? 'required' : 'sometimes', 'string', 'max:255'],
            'name_kh' => ['sometimes', 'nullable', 'string', 'max:255'],
            'price' => [$isCreating ? 'required' : 'sometimes', 'numeric', 'min:0'],
            'cost_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_link' => ['nullable', 'url', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
            'apply_to_group' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Please select a product.',
            'product_id.exists' => 'The selected product does not exist.',
            'color_id.exists' => 'The selected color does not exist.',
            'size_id.exists' => 'The selected size does not exist.',
            'size_ids.*.exists' => 'A selected size does not exist.',
            'sku.required' => 'The SKU field is required.',
            'sku.unique' => 'This SKU already exists.',
            'barcode.unique' => 'This barcode already exists.',
            'name_en.required' => 'The English name is required.',
            'price.required' => 'The selling price is required.',
        ];
    }
}
