<?php

namespace App\Http\Requests\Api\V1;

use App\Support\PermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $actor = $this->user();

        if ($actor && $actor->client_id) {
            $this->merge(['client_id' => $actor->client_id]);
        } elseif ($this->exists('client_id') && $this->input('client_id') === '') {
            $this->merge(['client_id' => null]);
        }
    }

    public function rules(): array
    {
        $role = $this->route('role');   // bound Role on update, null on store
        $isUpdate = $role !== null;
        $actor = $this->user();
        $isMasterActor = ! $actor->client_id;

        // owner never changes after creation
        $clientId = $isUpdate ? $role->client_id : $this->input('client_id');

        $isPlatform = $isUpdate
            ? (bool) $role->is_platform
            : ($isMasterActor && is_null($clientId) && $this->boolean('is_platform'));

        $allowed = PermissionCatalog::grantableBy($actor, $isPlatform)->pluck('name')->all();

        // ---- name ----
        $name = [$isUpdate ? 'sometimes' : 'required', 'string', 'max:191'];

        if ($role?->is_system) {
            // default role names are fixed (sending the same name is fine)
            $name[] = Rule::in([$role->name]);
        } else {
            // unique inside the same client (or among default roles when client_id is null)
            $name[] = Rule::unique('roles', 'name')
                ->where('guard_name', 'web')
                ->where('client_id', $clientId)
                ->ignore($role?->id);

            // a client role cannot reuse a default role name
            if (! is_null($clientId)) {
                $name[] = Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->whereNull('client_id');
            }
        }

        $rules = [
            'name' => $name,
            'name_kh' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'permissions' => [$isUpdate ? 'sometimes' : 'required', 'array', 'min:1'],
            'permissions.*' => ['string', 'distinct', Rule::in($allowed)],
        ];

        if (! $isUpdate) {
            // null = default (system) role, only a Master user can create it
            $rules['client_id'] = ['present', 'nullable', 'integer', Rule::exists('clients', 'id')];

            if ($isMasterActor) {
                $rules['is_platform'] = ['sometimes', 'boolean'];
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.in' => 'The name of a default role cannot be changed.',
            'permissions.*.in' => 'You cannot grant the permission ":input".',
        ];
    }
}
