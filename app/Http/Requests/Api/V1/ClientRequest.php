<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Livewire\Attributes\Rule;

class ClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {
        $isPost = $this->Method('post');
        return [
            'name_en' => [
                $isPost ? 'required' : 'sometimes',
                'required',
                'string',
                Rule::unique('clients', 'name_en')->ignore($this->route('clients')),
            ],
            'name_kh' => [$isPost ? 'nullable' : 'sometimes', 'nullable', 'string'],
            'tin_no' => [
                $isPost ? 'nullable' : 'sometimes',
                'nullable',
                'string',
                Rule::unique('clients', 'tin_no')->ignore($this->route('clients')),
            ],
            'contact' => [$isPost ? 'nullable' : 'sometimes', 'nullable', 'string'],
            'address' => [$isPost ? 'nullable' : 'sometimes', 'nullable', 'string'],
            'logo' => [$isPost ? 'nullable' : 'sometimes', 'nullable', 'string'],
            'base_currency' => [$isPost ? 'required' : 'sometimes', 'nullable', 'string', Rule::in(['USD', 'KHR'])],
            'expired_at' => [$isPost ? 'nullable' : 'sometimes', 'nullable', 'datetime'],
            'is_active' => [$isPost ? 'required' : 'sometimes', 'boolean']
        ];
    }
}
