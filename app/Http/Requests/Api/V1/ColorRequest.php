<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Color;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ColorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // client users always own what they create
        if ($this->user()?->client_id) {
            $this->merge(['client_id' => $this->user()->client_id]);
        }

        if ($this->exists('client_id') && $this->input('client_id') === '') {
            $this->merge(['client_id' => null]);
        }
    }

    public function rules(): array
    {
        $color = $this->route('color'); // null on store
        $isUpdate = $color !== null;
        $required = $isUpdate ? 'sometimes' : 'required';

        // the owner never changes after creation (null = default color)
        $ownerId = $isUpdate ? $color->client_id : $this->input('client_id');
        $ownerId = $ownerId ?: null;

        $rules = [
            'name_en' => [
                $required,
                'string',
                'max:255',
                Rule::unique('colors', 'name_en')
                    ->where(fn($q) => $ownerId ? $q->where('client_id', $ownerId) : $q->whereNull('client_id'))
                    ->ignore($color?->id),
                // a client color cannot repeat a default color
                function (string $attribute, mixed $value, \Closure $fail) use ($ownerId) {
                    if ($ownerId && Color::whereNull('client_id')->where('name_en', $value)->exists()) {
                        $fail('This color is already available as a default color.');
                    }
                },
            ],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:30'],
            'is_active' => [$required, 'boolean'],
        ];

        if (! $isUpdate) {
            // platform users: null = default color, or pick a client
            $rules['client_id'] = ['nullable', 'integer', Rule::exists('clients', 'id')];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name_en.required' => 'The English name is required.',
            'name_en.string' => 'The English name must be a string.',
            'name_en.unique' => 'This color name already exists.',

            'name_kh.string' => 'The Khmer name must be a string.',

            'code.string' => 'The color code must be a string.',

            'is_active.required' => 'The status is required.',
            'is_active.boolean' => 'The status must be true or false.',
        ];
    }
}
