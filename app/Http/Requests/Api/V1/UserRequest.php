<?php

namespace App\Http\Requests\Api\V1;

use App\Models\StockLocation;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // add policy / permission middleware (users.create, users.update)
    }

    protected function prepareForValidation(): void
    {
        $actor = $this->user();

        // Client users can only manage users of their own client
        if ($actor && $actor->client_id) {
            $this->merge(['client_id' => $actor->client_id]);
        } elseif ($this->exists('client_id') && $this->input('client_id') === '') {
            $this->merge(['client_id' => null]);
        }

        if ($this->exists('default_location_id') && $this->input('default_location_id') === '') {
            $this->merge(['default_location_id' => null]);
        }
    }

    /** null = Master user (not under any client) */
    private function effectiveClientId(): ?int
    {
        $user = $this->route('user');

        $value = $this->exists('client_id')
            ? $this->input('client_id')
            : $user?->client_id;

        return $value === null ? null : (int) $value;
    }

    public function rules(): array
    {
        $user      = $this->route('user');           // bound User on update, null on store
        $isUpdate  = $user !== null;
        $required  = $isUpdate ? 'sometimes' : 'required';
        $clientId  = $this->effectiveClientId();
        $isMaster  = is_null($clientId);

        // On update, role is only mandatory when the user moves to another client / Master,
        // because the old role may no longer be valid.
        $clientChanged = $isUpdate
            && $this->exists('client_id')
            && $clientId !== ($user->client_id === null ? null : (int) $user->client_id);

        $roleRule = $clientChanged ? 'required' : $required;

        $rules = [
            // `present` on create: you must send client_id (null = Master) to avoid creating Master users by accident
            'client_id' => [
                $isUpdate ? 'sometimes' : 'present',
                'nullable',
                'integer',
                Rule::exists('clients', 'id'),
            ],

            'name_en'   => [$required, 'string', 'max:255'],
            'name_kh'   => ['nullable', 'string', 'max:255'],
            'username'  => [
                $required,
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user?->id),
            ],
            'password'  => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],

            // single role, integer id
            'role_id' => [
                $roleRule,
                'integer',
                Rule::exists('roles', 'id')->where(function ($q) use ($isMaster, $clientId) {
                    $q->where('guard_name', 'web')->where('is_active', true);

                    if ($isMaster) {
                        // Master users: platform roles only
                        $q->where('is_platform', true)->whereNull('client_id');
                    } else {
                        // Client users: default roles + this client's own roles
                        $q->where('is_platform', false)
                            ->where(fn($w) => $w->whereNull('client_id')->orWhere('client_id', $clientId));
                    }
                }),
            ],
        ];

        if (! $isMaster) {
            $location = Rule::exists('stock_locations', 'id')->where(
                fn($q) => $q->where('client_id', $clientId)->where('is_active', true)
            );

            // effective default location: request value if sent, otherwise the stored one
            $defaultLocationId = $this->exists('default_location_id')
                ? $this->input('default_location_id')
                : $user?->default_location_id;

            $pinRequired = $defaultLocationId !== null;
            $alreadyHasPin = $isUpdate && filled($user->pos_pin);

            $pinPresence = match (true) {
                ! $pinRequired  => 'nullable',
                $alreadyHasPin  => 'sometimes',   // keep the existing PIN if not sent...
                default => 'required',    // ...otherwise it must be provided
            };

            $rules += [
                'pos_pin' => array_filter([
                    $pinPresence,
                    $pinRequired && $alreadyHasPin ? 'required' : null, // if sent, can't be blank
                    'digits_between:4,6',
                ]),
                'default_location_id' => ['nullable', 'integer', $location],
                'locations' => ['sometimes', 'array'],
                'locations.*' => ['integer', 'distinct', $location],
            ];
        }
        return $rules;
    }
}
